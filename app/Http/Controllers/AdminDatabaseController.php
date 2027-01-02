<?php

namespace App\Http\Controllers;

use App\Models\AuditAdminPlatform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Database khusus Pengelola Utama.
 * Bukan read-only murni: tidak ada SQL bebas dan tidak ada hapus data,
 * tetapi satu sel non-sensitif bisa diedit dengan alasan, konfirmasi,
 * dan backup terenkripsi. Tabel sistem dan kolom sensitif terkunci.
 */
class AdminDatabaseController extends Controller
{
    private function pastikanPengelolaUtama(Request $request): void
    {
        if (! $request->user()?->pengelolaUtama()) {
            abort(403, 'Penampil database hanya untuk Pengelola Utama.');
        }
    }

    /** Nama tabel nyata dari skema, satu satunya sumber whitelist. */
    private function daftarTabel(): array
    {
        $prefix = DB::connection()->getTablePrefix();
        $tabel = collect(Schema::getTableListing())
            ->map(function (string $nama) use ($prefix) {
                $nama = str_contains($nama, '.') ? substr(strrchr($nama, '.'), 1) : $nama;
                if ($prefix !== '' && str_starts_with($nama, $prefix)) {
                    $nama = substr($nama, strlen($prefix));
                }
                return $nama;
            })
            ->filter(fn (string $nama) => preg_match('/^[A-Za-z0-9_]+$/', $nama) === 1)
            ->unique()->sort()->values()->all();
        return $tabel;
    }

    private function kolomSensitif(string $kolom, ?string $tabel = null): bool
    {
        if ($tabel === 'pengaturan_platform' && $kolom === 'nilai') return true;
        if ($tabel === 'sessions' && in_array($kolom, ['id', 'payload'], true)) return true;
        if ($tabel === 'cache' && $kolom === 'value') return true;
        if ($tabel === 'failed_jobs' && in_array($kolom, ['payload', 'exception'], true)) return true;
        return preg_match('/(password|passwd|token|secret|credential|kredensial|encrypted|webhook|api[_-]?key|private[_-]?key|remember|recovery|otp|pin|auth|session|cookie|payload|_hash$|^hash$|^qr$|_qr$)/i', $kolom) === 1;
    }

    /** Kredensial autentikasi tidak pernah dibuka lewat lihat key. */
    private function kolomTerlarangLihatKey(string $tabel, string $kolom): bool
    {
        if (in_array($tabel, ['sessions', 'cache', 'cache_locks', 'password_reset_tokens',
            'personal_access_tokens', 'undangan_admin', 'pengaturan_platform'], true)) return true;
        return in_array($kolom, ['password', 'two_factor_secret', 'two_factor_recovery_codes',
            'remember_token', 'payload', 'value', 'exception'], true)
            || preg_match('/(_hash$|token|secret|recovery)/i', $kolom) === 1;
    }

    public function index(Request $request)
    {
        $this->pastikanPengelolaUtama($request);
        $q = trim((string) $request->query('q', ''));
        $semua = $this->daftarTabel();
        $kelompok = (string) $request->query('kelompok', 'semua');
        $petaKelompok = [
            'pengguna' => ['users', 'sessions', 'personal_access_tokens', 'password_reset_tokens'],
            'toko' => ['stores', 'guardrails', 'sambungan_toko', 'catatans', 'kupons'],
            'produk' => ['products', 'product_media', 'reviews'],
            'transaksi' => ['orders', 'refund_requests', 'conversations', 'messages', 'approvals'],
            'sistem' => ['migrations', 'jobs', 'failed_jobs', 'cache', 'audit_admin_platform', 'pengaturan_platform'],
        ];
        $terfilter = $q === '' ? $semua : array_values(array_filter(
            $semua,
            fn (string $nama) => stripos($nama, $q) !== false
        ));
        if (isset($petaKelompok[$kelompok])) {
            $terfilter = array_values(array_intersect($terfilter, $petaKelompok[$kelompok]));
        }
        // Jumlah baris di-cache 60 detik supaya membuka halaman ini tidak
        // menghitung ulang semua tabel setiap kali.
        $daftar = collect($terfilter)->map(function (string $nama) {
            $baris = \Illuminate\Support\Facades\Cache::remember('admin-db-baris-' . $nama, 60, function () use ($nama) {
                try { return DB::table($nama)->count(); } catch (\Throwable) { return null; }
            });
            return ['nama' => $nama, 'baris' => $baris, 'kolom' => count(Schema::getColumnListing($nama))];
        });
        AuditAdminPlatform::catat($request->user(), 'Membuka penampil database', 'database', null,
            count($daftar) . ' tabel ditampilkan' . ($q !== '' ? ' dengan pencarian nama tabel' : ''));
        return view('admin.database', [
            'statistik' => [],
            'mode' => 'daftar',
            'daftar' => $daftar,
            'totalTabel' => count($semua),
            'q' => $q,
            'kelompok' => $kelompok,
            'riwayatEdit' => $this->riwayatEdit(),
        ]);
    }

    private function riwayatEdit()
    {
        if (! Schema::hasTable('audit_admin_platform')) return collect();
        try {
            return DB::table('audit_admin_platform')
                ->where('aksi', 'like', '%database%')
                ->orderByDesc('id')->limit(10)->get(['aksi', 'alasan', 'created_at']);
        } catch (\Throwable) { return collect(); }
    }

    /** Pencarian isi yang sama untuk halaman tabel dan ekspor CSV. */
    private function terapkanPencarian($kueri, string $tabel, string $q)
    {
        if ($q === '') return $kueri;
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $kolomCari = collect(Schema::getColumns($tabel))
            ->reject(fn (array $k) => $this->kolomSensitif($k['name'], $tabel))
            ->reject(fn (array $k) => preg_match('/(blob|binary|geometry)/i', (string) ($k['type'] ?? '')) === 1)
            ->pluck('name')->all();
        if ($kolomCari !== []) {
            $kueri->where(function ($sub) use ($kolomCari, $like) {
                foreach ($kolomCari as $nama) {
                    $sub->orWhere($nama, 'like', $like);
                }
            });
        }
        return $kueri;
    }

    /**
     * Ekspor CSV khusus Pengelola Utama, kolom sensitif tetap tersamar.
     * Menghormati pencarian isi yang sama dengan halaman tabel dan
     * dibatasi 5.000 baris terbaru. Batas diberitahukan di halaman,
     * header respons, dan catatan audit bila hasil terpotong.
     */
    public function eksporCsv(Request $request, string $tabel)
    {
        $this->pastikanPengelolaUtama($request);
        if (! in_array($tabel, $this->daftarTabel(), true)) abort(404);
        $kolom = Schema::getColumnListing($tabel);
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $batas = 5000;
        $kueri = $this->terapkanPencarian(DB::table($tabel), $tabel, $q);
        if (in_array('id', $kolom, true)) {
            $kueri->orderByDesc('id');
        } elseif (in_array('created_at', $kolom, true)) {
            $kueri->orderByDesc('created_at');
        } elseif ($kolom !== []) {
            $kueri->orderBy($kolom[0]);
        }
        $totalCocok = (clone $kueri)->count();
        $terpotong = $totalCocok > $batas;
        AuditAdminPlatform::catat($request->user(), 'Mengekspor CSV tabel database ' . $tabel, 'database', null,
            'Kolom sensitif tersamar, ' . min($totalCocok, $batas) . ' dari ' . $totalCocok . ' baris'
            . ($q !== '' ? ' cocok pencarian isi' : '')
            . ($terpotong ? ', terpotong batas ' . $batas . ' baris terbaru' : ''));
        return response()->streamDownload(function () use ($kueri, $tabel, $kolom, $batas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $kolom, ';');
            foreach ($kueri->limit($batas)->cursor() as $item) {
                $nilai = [];
                foreach ($kolom as $nama) {
                    $v = $item->{$nama} ?? null;
                    if ($this->kolomSensitif($nama, $tabel) && $v !== null && $v !== '') $v = '••••••••';
                    if (is_string($v) && preg_match('/^[\t\r ]*[=+\-@]/', $v)) $v = "'" . $v;
                    $nilai[] = $v;
                }
                fputcsv($out, $nilai, ';');
            }
            fclose($out);
        }, $tabel . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Ekspor-Batas' => (string) $batas,
            'X-Ekspor-Total-Cocok' => (string) $totalCocok,
            'X-Ekspor-Terpotong' => $terpotong ? '1' : '0',
        ]);
    }

    public function tabel(Request $request, string $tabel)
    {
        $this->pastikanPengelolaUtama($request);
        if (! in_array($tabel, $this->daftarTabel(), true)) {
            abort(404, 'Tabel tidak ditemukan.');
        }
        $kolom = collect(Schema::getColumns($tabel))->map(fn (array $k) => [
            'nama' => $k['name'],
            'tipe' => $k['type'] ?? ($k['type_name'] ?? '-'),
            'boleh_kosong' => (bool) ($k['nullable'] ?? false),
            'bawaan' => $k['default'] ?? null,
            'auto_increment' => (bool) ($k['auto_increment'] ?? false),
            'sensitif' => $this->kolomSensitif($k['name'], $tabel),
        ])->values();
        $indeks = [];
        try {
            $indeks = collect(Schema::getIndexes($tabel))->map(fn (array $i) => [
                'nama' => $i['name'] ?? '-',
                'kolom' => implode(', ', $i['columns'] ?? []),
                'utama' => (bool) ($i['primary'] ?? false),
                'unik' => (bool) ($i['unique'] ?? false),
            ])->values()->all();
        } catch (\Throwable) {
        }
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $kueri = $this->terapkanPencarian(DB::table($tabel), $tabel, $q);
        if ($kolom->contains('nama', 'id')) {
            $kueri->orderByDesc('id');
        } elseif ($kolom->contains('nama', 'created_at')) {
            $kueri->orderByDesc('created_at');
        }
        $baris = $kueri->paginate(25)->withQueryString();
        $baris->getCollection()->transform(function ($item) use ($kolom) {
            $hasil = [];
            foreach ($kolom as $k) {
                $nama = $k['nama'];
                $nilai = $item->{$nama} ?? null;
                if ($k['sensitif']) {
                    $hasil[$nama] = $nilai === null || $nilai === '' ? null : '••••••••';
                } elseif (is_string($nilai) && preg_match('/(blob|binary)/i', (string) $k['tipe']) === 1) {
                    $hasil[$nama] = '[data biner ' . number_format(strlen($nilai), 0, ',', '.') . ' byte]';
                } elseif (is_bool($nilai)) {
                    $hasil[$nama] = $nilai ? '1' : '0';
                } elseif ($nilai !== null) {
                    $teks = (string) $nilai;
                    $hasil[$nama] = mb_strlen($teks) > 300 ? mb_substr($teks, 0, 300) . '…' : $teks;
                } else {
                    $hasil[$nama] = null;
                }
            }
            return $hasil;
        });
        AuditAdminPlatform::catat($request->user(), 'Melihat tabel database ' . $tabel, 'database', null,
            'Halaman ' . $baris->currentPage() . ($q !== '' ? ', dengan pencarian isi' : '') . ', kolom sensitif disamarkan');
        return view('admin.database', [
            'statistik' => [],
            'mode' => 'tabel',
            'tabel' => $tabel,
            'kolom' => $kolom,
            'indeks' => $indeks,
            'baris' => $baris,
            'q' => $q,
        ]);
    }

    private function tabelTerlarangEdit(string $tabel): bool
    {
        return in_array($tabel, ['migrations','sessions','cache','cache_locks','jobs','failed_jobs',
            'job_batches','password_reset_tokens','personal_access_tokens','audit_admin_platform',
            'pengaturan_platform','undangan_admin'], true);
    }

    private function kolomTerlarangEdit(string $kolom): bool
    {
        return $this->kolomSensitif($kolom) || in_array($kolom, ['id','created_at','updated_at',
            'role','admin_tingkat','admin_izin','admin_demo_baca','admin_akses_sampai','email',
            'two_factor_secret','two_factor_recovery_codes','two_factor_confirmed_at'], true);
    }

    private function infoKolom(string $tabel, string $kolom): ?array
    {
        foreach (Schema::getColumns($tabel) as $k) {
            if ($k['name'] === $kolom) return $k;
        }
        return null;
    }

    /** Edit satu sel, khusus Pengelola Utama, backup terenkripsi sebelum ubah. */
    public function ubah(Request $request, string $tabel)
    {
        $this->pastikanPengelolaUtama($request);
        if (! in_array($tabel, $this->daftarTabel(), true)) abort(404, 'Tabel tidak ditemukan.');
        if ($this->tabelTerlarangEdit($tabel)) {
            return back()->with('gagal', 'Tabel sistem ini tidak bisa diedit dari Database.');
        }
        $data = $request->validate([
            'baris_id' => ['required', 'integer', 'min:1'],
            'kolom' => ['required', 'string', 'max:64'],
            'nilai' => ['nullable', 'string', 'max:20000'],
            'alasan' => ['required', 'string', 'min:5', 'max:300'],
            'konfirmasi' => ['accepted'],
        ]);
        $info = $this->infoKolom($tabel, $data['kolom']);
        if (! $info || $this->kolomTerlarangEdit($data['kolom'])) {
            return back()->with('gagal', 'Kolom itu sensitif atau tidak bisa diedit dari Database.');
        }
        if (! Schema::hasColumn($tabel, 'id')) {
            return back()->with('gagal', 'Tabel tanpa kolom id tidak bisa diedit dari Database.');
        }
        $baris = DB::table($tabel)->where('id', $data['baris_id'])->first();
        if (! $baris) return back()->with('gagal', 'Baris tidak ditemukan.');
        $tipe = strtolower((string) ($info['type_name'] ?? $info['type'] ?? ''));
        $nilaiMentah = $data['nilai'] ?? null;
        if ($nilaiMentah === '' || $nilaiMentah === null) {
            if (! ($info['nullable'] ?? false)) {
                return back()->withErrors(['nilai' => 'Kolom ini tidak boleh kosong.']);
            }
            $nilai = null;
        } elseif (preg_match('/^(tinyint|smallint|mediumint|int|integer|bigint)$/', $tipe) && ! str_contains((string)($info['type'] ?? ''), '(1)')) {
            if (! preg_match('/^-?\d+$/', trim($nilaiMentah))) return back()->withErrors(['nilai' => 'Nilai harus bilangan bulat.']);
            $nilai = (int) trim($nilaiMentah);
        } elseif (preg_match('/(decimal|float|double|real|numeric)/', $tipe)) {
            if (! is_numeric(str_replace(',', '.', trim($nilaiMentah)))) return back()->withErrors(['nilai' => 'Nilai harus angka.']);
            $nilai = str_replace(',', '.', trim($nilaiMentah));
        } elseif ($tipe === 'boolean' || str_contains((string)($info['type'] ?? ''), 'tinyint(1)')) {
            if (! in_array(trim($nilaiMentah), ['0','1'], true)) return back()->withErrors(['nilai' => 'Nilai boolean hanya 0 atau 1.']);
            $nilai = (int) trim($nilaiMentah);
        } elseif ($tipe === 'date') {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($nilaiMentah))) return back()->withErrors(['nilai' => 'Tanggal harus format YYYY-MM-DD.']);
            $nilai = trim($nilaiMentah);
        } elseif (preg_match('/(datetime|timestamp)/', $tipe)) {
            if (strtotime($nilaiMentah) === false) return back()->withErrors(['nilai' => 'Tanggal jam tidak valid.']);
            $nilai = date('Y-m-d H:i:s', strtotime($nilaiMentah));
        } elseif ($tipe === 'json') {
            json_decode($nilaiMentah);
            if (json_last_error() !== JSON_ERROR_NONE) return back()->withErrors(['nilai' => 'Nilai JSON tidak valid.']);
            $nilai = $nilaiMentah;
        } else {
            $nilai = $nilaiMentah;
            if (preg_match('/\((\d+)\)/', (string)($info['type'] ?? ''), $m) && mb_strlen($nilai) > (int)$m[1]) {
                return back()->withErrors(['nilai' => 'Nilai melebihi panjang kolom ' . $m[1] . ' karakter.']);
            }
        }
        // Backup baris sebelum ubah, terenkripsi di disk privat.
        $namaBackup = 'database-backup/' . $tabel . '-' . $data['baris_id'] . '-' . now()->format('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.enc';
        Storage::disk('local')->put($namaBackup, Crypt::encryptString(json_encode([
            'tabel' => $tabel, 'baris_id' => $data['baris_id'], 'kolom' => $data['kolom'],
            'baris_sebelum' => (array) $baris, 'pada' => now()->toIso8601String(),
            'oleh' => $request->user()->id,
        ])));
        DB::table($tabel)->where('id', $data['baris_id'])->update([$data['kolom'] => $nilai]);
        AuditAdminPlatform::catat($request->user(), 'Mengedit database ' . $tabel . ' baris #' . $data['baris_id'] . ' kolom ' . $data['kolom'],
            'database', $data['baris_id'], $data['alasan'] . ' Backup: ' . $namaBackup);
        return back()->with('sukses', 'Kolom ' . $data['kolom'] . ' baris #' . $data['baris_id'] . ' diubah. Backup sebelum ubah tersimpan terenkripsi.');
    }

    /** Lihat key sensitif sekali, step-up sandi dan 2FA segar, audit tanpa nilai. */
    public function lihatKey(Request $request, string $tabel)
    {
        $this->pastikanPengelolaUtama($request);
        if (! in_array($tabel, $this->daftarTabel(), true)) abort(404, 'Tabel tidak ditemukan.');
        $data = $request->validate([
            'baris_id' => ['required', 'integer', 'min:1'],
            'kolom' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string'],
            'kode_2fa' => ['required', 'string'],
        ]);
        // Validasi kolom dan baris dulu, kode 2FA baru dikonsumsi sesudah
        // semuanya sah, supaya kode tidak hangus untuk permintaan ditolak.
        $info = $this->infoKolom($tabel, $data['kolom']);
        if (! $info || ! $this->kolomSensitif($data['kolom'], $tabel)
            || $this->kolomTerlarangLihatKey($tabel, $data['kolom'])) {
            return response()->json(['pesan' => 'Kolom itu tidak boleh dibuka lewat lihat key. Kredensial autentikasi tidak pernah ditampilkan.'], 422);
        }
        if (! Schema::hasColumn($tabel, 'id')) {
            return response()->json(['pesan' => 'Tabel tanpa kolom id tidak didukung.'], 422);
        }
        // Cek kosong dulu, sebelum kata sandi diperiksa dan sebelum
        // kode 2FA dikonsumsi. Kode segar tidak boleh hangus hanya
        // karena key pada baris itu ternyata kosong.
        $nilai = DB::table($tabel)->where('id', $data['baris_id'])->value($data['kolom']);
        if ($nilai === null || $nilai === '') {
            return response()->json(['pesan' => 'Key kosong pada baris itu. Kode 2FA kamu belum dipakai.'], 404);
        }
        if (! Hash::check($data['password'], $request->user()->password)) {
            return response()->json(['pesan' => 'Kata sandi salah.'], 422);
        }
        $counter = \App\Support\Totp::counterCocok((string) $request->user()->two_factor_secret, trim($data['kode_2fa']));
        if ($counter === null || ! $request->user()->konsumsiCounterTotp($counter)) {
            return response()->json(['pesan' => 'Kode 2FA tidak cocok atau sudah pernah dipakai.'], 422);
        }
        $teks = (string) $nilai;
        try { $teks = Crypt::decryptString($teks); } catch (\Throwable) { /* nilai mentah */ }
        AuditAdminPlatform::catat($request->user(), 'Melihat key database ' . $tabel . ' baris #' . $data['baris_id'] . ' kolom ' . $data['kolom'],
            'database', $data['baris_id'], 'Step-up kata sandi dan 2FA, nilai tidak dicatat');
        return response()->json(['nilai' => $teks, 'tampil_detik' => 20])
            ->header('Cache-Control', 'no-store, private');
    }
}
