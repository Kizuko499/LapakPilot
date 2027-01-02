<?php
namespace App\Http\Controllers;

use App\Models\AgenChatPesan;
use App\Models\Catatan;
use App\Models\Kupon;
use App\Models\NaraMemori;
use App\Models\Product;
use App\Support\AgenChatService;
use App\Support\CatatanHtml;
use App\Support\NaraDiagram;
use App\Support\NaraFitur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/** Aksi Nara yang mengubah data selalu lewat klik persetujuan pemilik. */
class NaraController extends Controller {
    /**
     * Jalankan usulan Nara dari token sekali pakai server. Klien hanya
     * mengirim token_usulan, payload lain dari klien diabaikan penuh dan
     * payload eksekusi diambil dari usulan yang disimpan server.
     */
    public function aksi(Request $request) {
        $toko = $this->tokoAktif();
        $token = $request->input('token_usulan');
        $token = is_string($token) && strlen($token) <= 200 ? $token : null;
        $periksa = \App\Support\UsulanAksiNara::periksa($token, $toko, auth()->id());
        // Jenis untuk cek pagar dari usulan server. Tanpa token sah, jenis
        // kiriman lama hanya dipakai memilih pesan pagar, tidak pernah
        // dipakai menjalankan apa pun.
        $jenisPagar = $periksa['jenis'] ?? (is_string($request->input('jenis')) ? $request->input('jenis') : '');
        $kemampuanBatas = str_starts_with($jenisPagar, 'drive_') ? 'drive'
            : (in_array($jenisPagar, ['catatan','tugas'], true) ? 'catatan'
            : ($jenisPagar === 'kupon' ? 'kupon'
            : ($jenisPagar === 'pesanan' ? 'nego' : 'katalog')));
        $tolak = \App\Support\BatasanNara::tolakSalahSatu($toko, ['chat', $kemampuanBatas]);
        if ($penolakan = $tolak[0] ?? null) {
            if ($request->expectsJson()) return response()->json(['pesan' => $penolakan, 'batasan_nara' => true], 403);
            return back()->with('galat', $penolakan);
        }
        if (! $periksa['ok']) {
            if ($request->expectsJson()) return response()->json(['pesan' => $periksa['pesan']], 422);
            return back()->with('galat', $periksa['pesan']);
        }
        // Akses halaman dicek ulang saat eksekusi, bukan hanya saat chat.
        // Token berumur 30 menit, pemilik bisa menurunkan aktivitas
        // halaman sesudah usulan terbit. Token belum diklaim di sini.
        $halamanAksi = match (true) {
            str_starts_with($periksa['jenis'], 'drive_') => 'sambungan',
            in_array($periksa['jenis'], ['catatan', 'tugas'], true) => 'catatan',
            $periksa['jenis'] === 'kupon' => 'kupon',
            $periksa['jenis'] === 'pesanan' => 'pesanan',
            default => 'katalog',
        };
        if ($penolakan = \App\Support\BatasanNara::penolakanAksiHalaman($toko, $halamanAksi)) {
            if ($request->expectsJson()) return response()->json(['pesan' => $penolakan, 'batasan_nara' => true], 403);
            return back()->with('galat', $penolakan);
        }
        // Payload server tetap divalidasi ulang sebelum token diklaim.
        $data = \Illuminate\Support\Facades\Validator::make($periksa['payload'], [
            'jenis' => 'required|in:catatan,tugas,kupon,produk,pesanan,drive_folder,drive_buat,drive_upload,drive_rename,drive_pindah,drive_hapus',
            'judul' => 'nullable|string|max:200',
            'isi' => 'nullable|string|max:20000',
            'tugas' => 'nullable|array|max:12',
            'tugas.*' => 'string|max:200',
            'pengingat_at' => 'nullable|date',
            // Kolom kode kupon 30 karakter, usulan lebih panjang ditolak
            // dengan pesan manusia, bukan error server.
            'kode' => 'nullable|string|max:30',
            'persen' => 'nullable|integer|min:1|max:90',
            'min_belanja' => 'nullable|integer|min:0|max:100000000',
            'kuota_total' => 'nullable|integer|min:1|max:1000000',
            'berlaku_hari' => 'nullable|integer|min:1|max:365',
            'maks_potongan' => 'nullable|integer|min:1|max:100000000',
            'nama' => 'nullable|string|max:160',
            'harga' => 'nullable|integer|min:0|max:100000000',
            'file_id' => 'nullable|string|max:200',
            'link' => 'nullable|string|max:500',
            'tujuan_id' => 'nullable|string|max:200',
            'format' => 'nullable|in:dokumen,spreadsheet,presentasi,teks',
            'lampiran_ids' => 'nullable|array|max:5',
            'lampiran_ids.*' => 'integer',
            'product_id' => 'nullable|integer',
            'qty' => 'nullable|integer|min:1|max:999',
        ], [
            'kode.max' => 'Kode kupon maksimal 30 karakter. Pendekkan kodenya, lalu minta Nara membuat usulan baru.',
            'persen.min' => 'Diskon kupon wajib minimal 1 persen, kupon 0 persen tidak dibuat.',
        ])->validate();
        $klaim = \App\Support\UsulanAksiNara::klaim($token, $toko, auth()->id());
        if (! $klaim['ok']) {
            if ($request->expectsJson()) return response()->json(['pesan' => $klaim['pesan']], 422);
            return back()->with('galat', $klaim['pesan']);
        }
        // $data hasil validasi payload server di atas yang dipakai eksekusi.
        $pesan = ''; $url = null;
        if (str_starts_with($data['jenis'], 'drive_')) {
            $drive = app(\App\Services\Sambungan\DriveNaraService::class);
            if ($data['jenis'] === 'drive_folder') {
                // Hanya sampai sini sesudah token usulan sekali pakai diklaim.
                $hasil = $drive->simpanFolder($toko, (string) ($data['link'] ?? ''));
            } elseif ($data['jenis'] === 'drive_buat') {
                $mime = match ($data['format'] ?? 'dokumen') {
                    'spreadsheet' => 'application/vnd.google-apps.spreadsheet',
                    'presentasi' => 'application/vnd.google-apps.presentation',
                    'teks' => 'text/plain',
                    default => 'application/vnd.google-apps.document',
                };
                $hasil = $drive->buatAtauUpload($toko, $data['nama'] ?? 'Dokumen Nara', $data['isi'] ?? '', $mime, $data['file_id'] ?? null);
            } elseif ($data['jenis'] === 'drive_upload') {
                $lampiran = \App\Models\NaraLampiran::where('store_id', $toko->id)->whereIn('id', $data['lampiran_ids'] ?? [])->get();
                $pesanHasil = [];
                foreach ($lampiran as $l) {
                    if ($l->kedaluwarsa() || ! \Illuminate\Support\Facades\Storage::disk('local')->exists($l->path)) { $pesanHasil[] = $l->nama . ' sudah kedaluwarsa.'; continue; }
                    $daftar = $drive->daftar($toko, $l->nama);
                    $ganti = null;
                    foreach (($daftar['files'] ?? []) as $f) if (mb_strtolower($f['name']) === mb_strtolower($l->nama)) $ganti = $f['id'];
                    $hasilUpload = $drive->buatAtauUpload($toko, $l->nama, \Illuminate\Support\Facades\Storage::disk('local')->get($l->path), $l->mime ?: 'application/octet-stream', $ganti);
                    $pesanHasil[] = $hasilUpload['pesan'];
                }
                $hasil = ['ok' => $pesanHasil !== [], 'pesan' => implode("\n", $pesanHasil) ?: 'Lampiran tidak ditemukan.'];
            } elseif ($data['jenis'] === 'drive_rename') {
                $hasil = $drive->ubahNama($toko, $data['file_id'] ?? '', $data['nama'] ?? 'File Drive');
            } elseif ($data['jenis'] === 'drive_hapus') {
                $hasil = $drive->hapus($toko, $data['file_id'] ?? '', $data['nama'] ?? 'File Drive');
            } else {
                $meta = $drive->metadata($toko, $data['file_id'] ?? '');
                $hasil = ($meta['ok'] ?? false) ? $drive->pindah($toko, $meta['file'], $data['tujuan_id'] ?? '') : $meta;
            }
            $pesan = $hasil['pesan'];
            $url = $hasil['file']['webViewLink'] ?? '/sambungan';
        } elseif ($data['jenis'] === 'catatan' || $data['jenis'] === 'tugas') {
            $isi = trim((string) ($data['isi'] ?? ''));
            if ($data['jenis'] === 'tugas') {
                $isi = collect($data['tugas'] ?? [])->map(fn ($t) => '- [ ] ' . $t)->implode("\n");
            }
            $html = CatatanHtml::sanitasi(CatatanHtml::dariTeks($isi ?: 'Catatan dari Nara'));
            $catatan = Catatan::create([
                'store_id' => $toko->id,
                'judul' => mb_substr($data['judul'] ?? 'Catatan dari Nara', 0, 200),
                'isi_html' => $html, 'isi_teks' => CatatanHtml::teks($html),
                'tugas' => collect($data['tugas'] ?? [])->map(fn ($t) => [
                    'teks' => $t, 'selesai' => false, 'status' => 'belum', 'tempo' => $data['pengingat_at'] ?? null,
                ])->all(),
                'pengingat_at' => $data['pengingat_at'] ?? null,
                'pengingat_ulang' => 'tidak',
            ]);
            $pesan = 'Tersimpan ke Catatan sesudah persetujuanmu: ' . $catatan->judul;
            $url = '/catatan/' . $catatan->id;
        } elseif ($data['jenis'] === 'kupon') {
            $toko->loadMissing('guardrail');
            $setelan = \App\Support\PengaturanPersetujuanAgen::dariGuardrail($toko->guardrail);
            $modeKupon = $setelan['modes']['coupon_rescue'];
            // Persen tidak dikarang server, usulan tanpa persen jujur ditolak.
            $persen = (int) ($data['persen'] ?? 0);
            if ($modeKupon === 'reject') {
                $pesan = 'Kupon penyelamat tidak dibuat karena Pengaturan Nara memilih tolak otomatis.';
                $url = '/pengaturan-nara?tab=lanjutan';
            } elseif ($persen < 1) {
                $pesan = 'Kupon tidak dibuat karena diskon usulannya 0 persen. Minta Nara mengusulkan persen di atas 0.';
                $url = '/kupon';
            } else {
                $kode = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) ($data['kode'] ?? ''))) ?: 'NARA' . $persen;
                if (Kupon::where('store_id', $toko->id)->where('kode', $kode)->exists()) {
                    // Akhiran waktu tidak boleh menembus kolom 30 karakter.
                    $kode = substr($kode, 0, 26) . now()->format('Hi');
                }
                // Aktif sendiri hanya bila delegasi pemilik mengizinkan DAN
                // saklar kupon otomatis menyala DAN semua pagar lolos.
                // Selain itu draf nonaktif, tetap membawa pagar pemilik
                // (min. belanja, kuota, masa berlaku, maks. potongan).
                $pagar = \App\Support\KuponPromo::pagarNara($toko, [
                    'persen' => $persen,
                    'min_belanja' => $data['min_belanja'] ?? null,
                    'kuota_total' => $data['kuota_total'] ?? null,
                    'berlaku_hari' => $data['berlaku_hari'] ?? null,
                    'maks_potongan' => $data['maks_potongan'] ?? null,
                ]);
                $bolehAktif = in_array($modeKupon, ['nara','auto'], true) && $pagar['boleh_aktif'];
                $alasanDraf = $pagar['alasan'];
                if (! in_array($modeKupon, ['nara','auto'], true)) {
                    array_unshift($alasanDraf, 'Pengaturan Nara meminta persetujuan pemilik dulu');
                }
                $kupon = Kupon::create($pagar['data'] + [
                    'store_id' => $toko->id, 'kode' => $kode,
                    'aktif' => $bolehAktif, 'status' => $bolehAktif ? 'aktif' : 'draft',
                    'sumber' => 'nara', 'statistik_mulai_at' => now(),
                    'catatan_pagar' => $bolehAktif
                        ? 'Kupon penyelamat diaktifkan Nara dalam pagar pemilik, min. belanja, kuota, masa berlaku, dan maks. potongan mengikuti pagar kupon otomatis.'
                        : 'Draf kupon penyelamat menunggu persetujuan pemilik: ' . implode('; ', $alasanDraf) . '.',
                ]);
                \App\Models\AgentLog::create(['store_id' => $toko->id, 'action' => 'persetujuan:didelegasikan',
                    'context' => json_encode(['type' => 'coupon_rescue', 'mode' => $modeKupon]),
                    'reason' => 'Pengaturan Nara pemilik diterapkan dengan pagar kupon server.',
                    'result' => $bolehAktif ? 'Kupon penyelamat aktif dalam batas pemilik.' : 'Kupon penyelamat dibuat sebagai draf menunggu pemilik.']);
                $pesan = $bolehAktif
                    ? 'Kupon penyelamat ' . $kupon->kode . ' aktif dalam pagar kupon otomatis pemilik, kuota ' . $kupon->kuota_total . ', berlaku s.d. ' . $kupon->berlaku_sampai->translatedFormat('d M Y') . '.'
                    : 'Draf kupon ' . $kupon->kode . ' dibuat nonaktif menunggu persetujuanmu (' . implode('; ', $alasanDraf) . '). Aktifkan sendiri di menu Kupon bila setuju.';
                $url = '/kupon';
            }
        } elseif ($data['jenis'] === 'pesanan') {
            $hasilPesanan = \Illuminate\Support\Facades\DB::transaction(function () use ($toko, $data) {
                $produk = Product::whereKey($data['product_id'] ?? 0)->where('store_id', $toko->id)
                    ->where('is_active', true)->whereNull('archived_at')->lockForUpdate()->first();
                $qty = (int) ($data['qty'] ?? 1);
                if (! $produk) return [null, 'Produk usulan tidak ditemukan atau tidak aktif, pesanan tidak dibuat.'];
                if ($produk->stock < $qty) return [null, 'Stok ' . $produk->name . ' tidak cukup, sisa ' . $produk->stock . ' pcs. Pesanan tidak dibuat.'];
                if ((int) $produk->price < (int) $produk->floor_price) return [null, 'Harga katalog di bawah harga lantai, pesanan ditahan server. Perbaiki harga di Katalog dulu.'];
                $order = \App\Models\Order::create(['store_id' => $toko->id, 'product_id' => $produk->id,
                    'buyer_name' => mb_substr($data['nama'] ?? 'Pembeli manual', 0, 120), 'qty' => $qty,
                    'final_price' => (int) $produk->price * $qty, 'source' => 'nara_manual', 'status' => 'created']);
                $produk->decrement('stock', $qty); $produk->increment('sold_count', $qty);
                return [$order, 'Pesanan manual #' . $order->id . ' dibuat sesudah persetujuanmu, total Rp' . number_format($order->final_price, 0, ',', '.') . '.'];
            });
            $pesan = $hasilPesanan[1];
            $url = $hasilPesanan[0] ? '/pesanan?detail=' . $hasilPesanan[0]->id : '/pesanan';
            \App\Models\AgentLog::create(['store_id' => $toko->id, 'action' => 'nara:pesanan_manual',
                'context' => json_encode(['order_id' => $hasilPesanan[0]?->id]),
                'reason' => 'Pesanan manual disetujui pemilik lewat token usulan server.', 'result' => $pesan]);
        } else {
            $produk = Product::create([
                'store_id' => $toko->id, 'name' => $data['nama'] ?? 'Produk baru dari Nara',
                'description' => 'Draf dari Nara, lengkapi deskripsi, foto, stok, dan pagar harga sebelum diaktifkan.',
                'price' => $data['harga'] ?? 0, 'cost_price' => 0, 'floor_price' => $data['harga'] ?? 0,
                'stock' => 0, 'negotiable' => false, 'is_active' => false,
                'category' => $toko->category, 'statistik_mulai_at' => now(),
            ]);
            $pesan = 'Draf produk ' . $produk->name . ' dibuat nonaktif, belum tampil ke pembeli.';
            $url = '/katalog/' . $produk->id . '/ubah';
        }
        if ($request->expectsJson()) return response()->json(['pesan' => $pesan, 'url' => $url]);
        return redirect($url ?? '/chat-agen')->with('sukses', $pesan);
    }

    /**
     * Kanvas bisa diedit pemilik sebelum disimpan, jadi isi hasil edit
     * didaftarkan dulu sebagai usulan server sekali pakai. Simpan tetap
     * lewat /nara/aksi dengan token saja. Hanya jenis catatan yang boleh
     * didaftarkan lewat jalur ini.
     */
    public function usulanKanvas(Request $request) {
        $toko = $this->tokoAktif();
        $tolak = \App\Support\BatasanNara::tolakSalahSatu($toko, ['chat', 'catatan']);
        if ($penolakan = $tolak[0] ?? null) {
            return response()->json(['pesan' => $penolakan, 'batasan_nara' => true], 403);
        }
        if ($penolakan = \App\Support\BatasanNara::penolakanAksiHalaman($toko, 'catatan')) {
            return response()->json(['pesan' => $penolakan, 'batasan_nara' => true], 403);
        }
        $data = $request->validate([
            'judul' => 'required|string|max:200',
            'isi' => 'required|string|max:20000',
        ]);
        $token = \App\Support\UsulanAksiNara::terbitkan($toko, auth()->id(), [
            'jenis' => 'catatan', 'judul' => $data['judul'], 'isi' => $data['isi'],
        ]);
        if ($token === null) {
            return response()->json(['pesan' => 'Usulan simpan kanvas belum bisa dibuat di server ini. Coba lagi sebentar.'], 503);
        }
        return response()->json(['jenis' => 'catatan', 'label' => 'Simpan ke Catatan', 'token_usulan' => $token]);
    }

    public function kanvasEkspor(Request $request) {
        if ($penolakan = \App\Support\BatasanNara::tolakDanAudit($this->tokoAktif(), 'catatan')) abort(403, $penolakan);
        $data = $request->validate([
            'judul' => 'required|string|max:200',
            'isi' => 'required|string|max:30000',
            'format' => 'required|in:md,docx,pdf,txt',
        ]);
        $nama = \Illuminate\Support\Str::slug($data['judul']) ?: 'kanvas-nara';
        if ($data['format'] === 'md' || $data['format'] === 'txt') {
            return response($data['isi'], 200, [
                'Content-Type' => $data['format'] === 'md' ? 'text/markdown; charset=UTF-8' : 'text/plain; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nama . '.' . $data['format'] . '"',
            ]);
        }
        if ($data['format'] === 'pdf') {
            // PDF dokumen memuat seluruh isi kanvas, bukan 10 baris pertama
            // ala PDF diagram. Semua teks di-escape sebelum masuk HTML.
            $paragraf = collect(preg_split('/\n+/', $data['isi']) ?: [])
                ->map(fn ($b) => '<p>' . e(trim($b, "# \t")) . '</p>')->implode('');
            $html = '<html><head><meta charset="utf-8"><style>'
                . 'body{font-family:sans-serif;color:#1E293B;line-height:1.55}'
                . 'h1{color:#172554;font-size:22px}p{margin:0 0 10px}</style></head><body>'
                . '<h1>' . e($data['judul']) . '</h1>' . $paragraf . '</body></html>';
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4')->output();
            return response($pdf, 200, ['Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $nama . '.pdf"']);
        }
        // DOCX minimal valid: zip OpenXML dengan satu paragraf per baris.
        $paragraf = collect(preg_split('/\n+/', $data['isi']) ?: [])
            ->map(fn ($b) => '<w:p><w:r><w:t xml:space="preserve">' . e(trim($b, "# ")) . '</w:t></w:r></w:p>')->implode('');
        $tmp = tempnam(sys_get_temp_dir(), 'nara');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>' . $paragraf . '</w:body></w:document>');
        $zip->close();
        return response()->download($tmp, $nama . '.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /** Nama berkas aman disimpan dan diunduh: tanpa path, kontrol, atau kutip, maksimal 180 karakter. */
    public static function namaLampiranAman(?string $nama): string {
        $nama = basename(str_replace('\\', '/', (string) $nama));
        $nama = preg_replace('/[\x00-\x1F\x7F"\r\n]+/u', ' ', $nama) ?? '';
        $nama = trim(preg_replace('/\s+/u', ' ', $nama) ?? '');
        if ($nama === '' || $nama === '.' || $nama === '..') return 'lampiran';
        if (mb_strlen($nama) <= 180) return $nama;
        $ext = pathinfo($nama, PATHINFO_EXTENSION);
        $ext = $ext !== '' && mb_strlen($ext) <= 10 ? '.' . $ext : '';
        $dasar = $ext !== '' ? mb_substr($nama, 0, mb_strlen($nama) - mb_strlen($ext)) : $nama;
        return rtrim(mb_substr($dasar, 0, 180 - mb_strlen($ext))) . $ext;
    }

    public function unggah(Request $request) {
        if ($penolakan = \App\Support\BatasanNara::tolakDanAudit($this->tokoAktif(), 'chat')) {
            return response()->json(['pesan' => $penolakan, 'batasan_nara' => true], 403);
        }
        $request->validate([
            'berkas.*' => 'file|max:5120',
            'chat_id' => 'nullable|integer',
            'konteks' => 'nullable|string|max:120',
            'teks_ocr' => 'nullable|string|max:20000',
            'pesan' => 'nullable|string|max:2000',
            'balas_id' => 'nullable|integer',
        ]);
        $files = $request->file('berkas');
        $files = is_array($files) ? array_values(array_filter($files)) : ($files ? [$files] : []);
        if ($files === [] || count($files) > 5) {
            return response()->json(['pesan' => 'Pilih 1 sampai 5 berkas, masing masing maksimal 5 MB.'], 422);
        }
        foreach ($files as $file) {
            if (! \App\Support\NaraBerkasBaca::aman($file->getClientOriginalName(), $file->getMimeType())) {
                return response()->json(['pesan' => 'Berkas ' . self::namaLampiranAman($file->getClientOriginalName())
                    . ' ditolak. Format yang diterima PDF, Word, Excel, CSV, teks, Markdown, JSON, gambar, dan rekaman suara. Berkas berbahaya tidak diterima.'], 422);
            }
        }
        $toko = $this->tokoAktif();
        // Kunci per toko mengelilingi cek kuota dan simpan berkas, supaya
        // unggahan paralel tidak sama sama lolos menembus kuota.
        $kunciLampiran = \Illuminate\Support\Facades\Cache::lock('nara-lampiran-' . $toko->id, 120);
        if (! $kunciLampiran->acquire()) {
            return response()->json(['pesan' => 'Unggahan lampiran lain sedang diproses untuk toko ini. Coba lagi sebentar ya.'], 422);
        }
        // Kuota disk lampiran per toko: bersihkan yang kedaluwarsa dulu,
        // lalu tolak unggahan yang menembus total aktif 50 MB atau 100
        // berkas, sebelum berkas baru ditulis ke disk.
        $kedaluwarsa = \App\Models\NaraLampiran::where('store_id', $toko->id)
            ->where('kedaluwarsa_at', '<=', now())->limit(100)->get();
        foreach ($kedaluwarsa as $lama) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($lama->path);
            $lama->delete();
        }
        $aktifLampiran = \App\Models\NaraLampiran::where('store_id', $toko->id)
            ->where(fn ($q) => $q->whereNull('kedaluwarsa_at')->orWhere('kedaluwarsa_at', '>', now()));
        $totalBaru = collect($files)->sum(fn ($f) => (int) $f->getSize());
        if ((clone $aktifLampiran)->count() + count($files) > 100
            || (int) (clone $aktifLampiran)->sum('ukuran') + $totalBaru > 50 * 1024 * 1024) {
            $kunciLampiran->release();
            return response()->json(['pesan' => 'Kuota lampiran Nara tokomu penuh, maksimal 100 berkas aktif atau total 50 MB selama 7 hari. Tunggu lampiran lama kedaluwarsa, lalu unggah lagi.'], 422);
        }
        $chat = AgenChatService::pastikan($toko, $request->input('chat_id'), $request->input('konteks') ?: 'Nara');
        $pertanyaan = trim((string) $request->input('pesan', ''));
        $namaSemua = collect($files)->map(fn ($f) => self::namaLampiranAman($f->getClientOriginalName()))->implode(', ');
        $kutipan = self::kutipan($toko, $request->input('balas_id'));
        AgenChatService::catat($chat, 'kamu', ($pertanyaan !== '' ? $pertanyaan . "\n" : '') . 'Lampiran: ' . $namaSemua, [
            'konteks' => $request->input('konteks'), 'balas_id' => $kutipan['id'] ?? null,
            'meta' => $kutipan ? ['kutipan' => $kutipan] : null,
        ]);

        $bagian = []; $meta = ['aksi' => []]; $ocrDipakai = false;
        $lampiranModel = [];
        foreach ($files as $file) {
            $nama = self::namaLampiranAman($file->getClientOriginalName());
            $ext = strtolower($file->getClientOriginalExtension());
            $path = $file->store('nara-lampiran/' . $toko->id, 'local');
            $lampiranModel[] = \App\Models\NaraLampiran::create([
                'store_id' => $toko->id, 'nama' => $nama, 'path' => $path,
                'mime' => $file->getMimeType(), 'ukuran' => $file->getSize(),
                'kedaluwarsa_at' => now()->addDays(7),
            ]);
            if (in_array($ext, ['webm', 'm4a', 'ogg', 'mp3', 'wav'], true)) {
                // Rekaman mic fallback browser disimpan sebagai lampiran.
                // Server belum mentranskrip audio, jadi jangan mengarang isi.
                $bagian[] = "**Rekaman suara {$nama} diterima** dan tersimpan untuk toko kamu selama 7 hari. Server belum bisa mentranskrip audio ini, jadi saya tidak mengarang isinya. Ketik ringkasannya atau pakai mic browser yang mendukung transkrip bila mau saya tindak lanjuti.";
                continue;
            }
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                // OCR browser hanya membaca satu gambar. Terapkan ke gambar
                // pertama saja agar ringkasan yang sama tidak diulang.
                $ocr = $ocrDipakai ? '' : trim((string) $request->input('teks_ocr', ''));
                if ($ocr !== '') $ocrDipakai = true;
                if ($ocr === '') {
                    $bagian[] = "**Foto {$nama} diterima.** Saya belum bisa membaca isi foto di server ini, jadi saya tidak mengarang isinya. Bila OCR browser aktif, teksnya diringkas. Lampiran tersimpan untuk toko kamu dan bisa diunduh lagi selama 7 hari.";
                    continue;
                }
                $hasil = NaraFitur::ringkasUnggahan($nama . ' hasil OCR browser', $ocr);
            } else {
                $isi = \App\Support\NaraBerkasBaca::teks($file->getRealPath(), $nama);
                if (trim($isi) === '') {
                    $bagian[] = "**{$nama} diterima**, tetapi teksnya belum bisa diekstrak aman di server ini, misalnya PDF hasil pindai. Saya tidak mengarang isinya. Coba unggah versi teks, CSV, Word, atau Excel.";
                    continue;
                }
                $hasil = NaraFitur::ringkasUnggahan($nama, $isi);
                // Pertanyaan tentang file: buat diagram, grafik, atau tabel dari isi file.
                $q = mb_strtolower($pertanyaan);
                if (preg_match('/flowchart|diagram alur|sop/', $q)) {
                    $langkah = array_slice(array_values(array_filter(array_map(
                        fn ($b) => trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', trim($b)), " ."),
                        preg_split('/\r?\n|;/', $isi) ?: []), fn ($b) => mb_strlen($b) >= 3 && mb_strlen($b) <= 90)), 0, 10);
                    if (count($langkah) >= 2) {
                        $meta['diagram'] = ['jenis' => 'flowchart', 'judul' => 'Flowchart dari ' . $nama,
                            'langkah' => $langkah, 'svg' => NaraDiagram::svg('flowchart', 'Flowchart dari ' . $nama, $langkah)];
                    }
                }
                if (preg_match('/grafik|chart/', $q)) {
                    $data = [];
                    foreach (preg_split('/\r?\n/', $isi) ?: [] as $b) {
                        if (preg_match('/^\s*([^:,]{2,40})[:,]\s*([\d.]+)\s*$/', trim($b), $m)) {
                            $data[] = ['label' => trim($m[1]), 'nilai' => (int) str_replace('.', '', $m[2])];
                        }
                    }
                    if ($data) $meta['grafik'] = ['judul' => 'Grafik dari ' . $nama, 'satuan' => 'angka', 'data' => array_slice($data, 0, 12)];
                }
            }
            $bagian[] = $hasil['teks'];
            if (! empty($hasil['meta']['kanvas'])) $meta['kanvas'] = $hasil['meta']['kanvas'];
            foreach (($hasil['meta']['aksi'] ?? []) as $a) $meta['aksi'][] = $a;
        }
        if (preg_match('/upload|unggah|kirim|taruh|simpan/i', $pertanyaan) && preg_match('/drive|folder bersama/i', $pertanyaan)) {
            $bagian[] = 'Lampiran siap diupload ke folder Drive bersama. Belum diupload dan belum menimpa file nama sama sebelum kamu menekan persetujuan.';
            $meta['aksi'][] = ['jenis' => 'drive_upload', 'label' => 'Setujui, upload lampiran ke Drive',
                'lampiran_ids' => collect($lampiranModel)->pluck('id')->all()];
        }
        if ($pertanyaan !== '') {
            array_unshift($bagian, 'Menjawab pertanyaanmu tentang lampiran: **' . $pertanyaan . '**');
        }
        $teks = implode("\n\n", $bagian);
        // Usulan dari isi berkas dan upload Drive diterbitkan sebagai token
        // sekali pakai, payload lengkapnya tinggal di server.
        $meta = \App\Support\UsulanAksiNara::terbitkanMeta($toko, auth()->id(), $meta);
        $id = AgenChatService::catat($chat, 'agen', $teks, [
            'konteks' => $request->input('konteks'), 'mesin' => 'Nara', 'meta' => $meta,
        ]);
        foreach ($lampiranModel as $l) $l->update(['agen_chat_pesan_id' => $id]);
        $meta['lampiran'] = collect($lampiranModel)->map(fn ($l) => $l->kartu())->all();
        // Simpan kartu lampiran ke meta pesan agar riwayat bisa mengunduh lagi.
        \App\Models\AgenChatPesan::where('id', $id)->update(['meta' => json_encode($meta)]);
        $kunciLampiran->release();
        return response()->json(['teks' => $teks, 'meta' => $meta,
            'pesan_id' => $id, 'chat_id' => $chat?->id, 'chats' => AgenChatService::daftar($toko)]);
    }

    public static function kutipan($toko, $balasId): ?array {
        if (! $balasId) return null;
        $pesan = AgenChatPesan::whereHas('chat', fn ($q) => $q->where('store_id', $toko->id))->find((int) $balasId);
        if (! $pesan) return null;
        return ['id' => $pesan->id, 'peran' => $pesan->peran,
            'teks' => mb_substr(trim(preg_replace('/\s+/', ' ', $pesan->teks)), 0, 220)];
    }

    public function reaksi(Request $request, int $pesan) {
        $data = $request->validate(['emoji' => 'required|string|max:8']);
        $model = AgenChatPesan::whereHas('chat', fn ($q) => $q->where('store_id', $this->tokoAktif()->id))->find($pesan);
        abort_if(! $model, 404);
        $reaksi = $model->reaksi ?? [];
        $emoji = $data['emoji'];
        if (in_array($emoji, $reaksi, true)) $reaksi = array_values(array_diff($reaksi, [$emoji]));
        else $reaksi[] = $emoji;
        $model->update(['reaksi' => array_slice($reaksi, 0, 8)]);
        return response()->json(['reaksi' => $model->fresh()->reaksi ?? []]);
    }

    public function lampiranUnduh(int $id) {
        $lampiran = \App\Models\NaraLampiran::where('store_id', $this->tokoAktif()->id)->find($id);
        abort_if(! $lampiran, 404);
        if ($lampiran->kedaluwarsa()) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($lampiran->path);
            $lampiran->delete();
            abort(410, 'Lampiran sudah kedaluwarsa sesudah 7 hari. Unggah lagi bila masih dibutuhkan.');
        }
        abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($lampiran->path), 404);
        return \Illuminate\Support\Facades\Storage::disk('local')->download($lampiran->path, self::namaLampiranAman($lampiran->nama), [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function driveUnduh(string $fileId) {
        if ($penolakan = \App\Support\BatasanNara::tolakDanAudit($this->tokoAktif(), 'drive')) abort(403, $penolakan);
        abort_unless(preg_match('/^[A-Za-z0-9_-]{10,200}$/', $fileId), 404);
        $drive = app(\App\Services\Sambungan\DriveNaraService::class);
        $meta = $drive->metadata($this->tokoAktif(), $fileId);
        abort_unless($meta['ok'] ?? false, 404);
        $hasil = $drive->unduhBytes($this->tokoAktif(), $meta['file']);
        abort_unless($hasil['ok'] ?? false, 404);
        $nama = self::namaLampiranAman($hasil['nama'] ?? 'berkas-drive');
        return response($hasil['bytes'], 200, [
            'Content-Type' => $hasil['mime'],
            'Content-Disposition' => 'attachment; filename="' . $nama . '"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function diagramUnduh(Request $request, int $pesan, string $format) {
        $model = AgenChatPesan::whereHas('chat', fn ($q) => $q->where('store_id', $this->tokoAktif()->id))->find($pesan);
        // Meta lama bisa rusak bentuknya. Itu 404 manusia, bukan 500.
        $meta = $model?->meta;
        $diagram = is_array($meta) ? ($meta['diagram'] ?? null) : null;
        if (! is_array($diagram)) {
            return response('Diagram ini sudah tidak tersedia. Buat diagram baru lewat chat Nara.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        $langkah = $diagram['langkah'] ?? null;
        $langkah = is_array($langkah)
            ? array_values(array_filter(array_map(fn ($x) => is_scalar($x) ? trim((string) $x) : '', $langkah), fn ($x) => $x !== ''))
            : [];
        $judul = is_scalar($diagram['judul'] ?? null) ? trim((string) $diagram['judul']) : '';
        if ($judul === '') $judul = 'Diagram Nara';
        $jenis = is_scalar($diagram['jenis'] ?? null) ? (string) $diagram['jenis'] : 'flowchart';
        // SVG tersimpan tidak dipercaya, selalu render ulang dari langkah.
        $svg = $langkah !== [] ? NaraDiagram::svg($jenis, $judul, $langkah) : '';
        if ($langkah === [] && $svg === '') {
            return response('Diagram ini sudah tidak tersedia. Buat diagram baru lewat chat Nara.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        $diagram = ['jenis' => $jenis, 'judul' => mb_substr($judul, 0, 160),
            'langkah' => array_slice($langkah, 0, 24), 'svg' => $svg];
        $nama = mb_substr(\Illuminate\Support\Str::slug($diagram['judul']) ?: 'diagram-nara', 0, 80);
        if ($format === 'svg') {
            if ($diagram['svg'] === '') return response('Diagram ini sudah tidak tersedia. Buat diagram baru lewat chat Nara.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
            return response($diagram['svg'], 200, ['Content-Type' => 'image/svg+xml',
                'Content-Disposition' => 'attachment; filename="' . $nama . '.svg"']);
        }
        if ($format === 'pdf') {
            return response(NaraDiagram::pdf($diagram), 200, ['Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $nama . '.pdf"']);
        }
        if ($format === 'png' || $format === 'jpg') {
            $png = NaraDiagram::png($diagram);
            abort_if(! $png, 501, 'PNG server belum tersedia, unduh SVG vektor.');
            if ($format === 'jpg' && function_exists('imagecreatefromstring')) {
                $im = imagecreatefromstring($png);
                ob_start(); imagejpeg($im, null, 92); $png = ob_get_clean(); imagedestroy($im);
            }
            return response($png, 200, ['Content-Type' => $format === 'jpg' ? 'image/jpeg' : 'image/png',
                'Content-Disposition' => 'attachment; filename="' . $nama . '.' . $format . '"']);
        }
        abort(404);
    }

    public function memoriHapus(int $id) {
        abort_unless(Schema::hasTable('nara_memori'), 404);
        NaraMemori::where('store_id', $this->tokoAktif()->id)->where('id', $id)->delete();
        return back()->with('sukses', 'Memori toko dihapus.');
    }

    /** Suara perempuan server untuk Bacakan. Kunci provider tidak pernah keluar. */
    public function suaraBacakan(Request $request) {
        $toko = $this->tokoAktif();
        if ($penolakan = \App\Support\BatasanNara::tolakDanAudit($toko, 'bacakan')) {
            return response()->json(['pesan' => $penolakan, 'fallback' => 'browser'], 403);
        }
        $data = $request->validate([
            'teks' => 'required|string|max:900',
        ], [
            'teks.required' => 'Tidak ada teks yang bisa dibacakan.',
            'teks.max' => 'Teks bacakan terlalu panjang untuk satu potongan.',
        ]);
        $hasil = \App\Support\SuaraNaraTts::buat($toko, $data['teks']);
        if (! ($hasil['ok'] ?? false)) {
            return response()->json([
                'pesan' => $hasil['pesan'] ?? 'Suara server belum tersedia, memakai suara browser.',
                'fallback' => 'browser',
            ], (int) ($hasil['status'] ?? 503));
        }
        return response($hasil['audio'], 200, [
            'Content-Type' => $hasil['mime'],
            'Content-Length' => strlen($hasil['audio']),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Nara-Suara' => 'gemini',
            'X-Nara-Suara-Model' => $hasil['model'] ?? '',
            'X-Nara-Suara-Nama' => $hasil['suara'] ?? '',
            'X-Nara-Suara-Cache' => ! empty($hasil['cache']) ? 'hit' : 'miss',
        ]);
    }
}
