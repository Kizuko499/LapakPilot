<?php
namespace App\Http\Controllers;
use App\Models\AgentLog;
use App\Models\Kupon;
use App\Models\KuponEvent;
use App\Models\Order;
use App\Models\Product;
use App\Support\KuponPromo;
use App\Support\QrSvg;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KuponController extends Controller {
    public function index(Request $request) {
        $toko = $this->tokoAktif();
        $kupons = Kupon::with('product')->where('store_id', $toko->id)->latest()->get();
        KuponPromo::statistikBanyak($kupons);
        // Prioritas tampilan awal: berlaku dulu, lalu paling dekat kedaluwarsa, lalu terbaru.
        $kupons = $kupons->sortBy(fn ($k) => [
            $k->berlaku() ? 0 : 1,
            $k->berlaku_sampai?->timestamp ?? PHP_INT_MAX,
            -$k->id,
        ])->values();
        $ubah = null;
        if ($request->query('ubah')) {
            $ubah = $kupons->firstWhere('id', (int) $request->query('ubah'));
        }
        $template = null;
        if ($request->query('template') !== null) {
            $template = KuponPromo::template()[(int) $request->query('template')] ?? null;
        }
        $guardrail = $toko->guardrail()->firstOrCreate([], [
            'max_discount_percent' => 20, 'auto_order_limit' => 500000, 'allow_orders' => true,
            'platform_fee_percent' => 6, 'min_margin_percent' => 15]);
        return view('kupon.index', ['title' => 'Kupon Promo', 'kupons' => $kupons,
            'ubah' => $ubah, 'template' => $template, 'templates' => KuponPromo::template(),
            'produks' => Product::where('store_id', $toko->id)->where('is_active', true)->orderBy('name')->get(),
            'kategoris' => Product::where('store_id', $toko->id)->whereNotNull('category')
                ->distinct()->orderBy('category')->pluck('category'),
            'guardrail' => $guardrail,
            'riwayat' => KuponEvent::with('kupon')->whereHas('kupon', fn ($q) => $q->where('store_id', $toko->id))
                ->latest()->limit(10)->get(),
            'kuponsTampil' => $kupons->take(4), 'kuponAktif' => $kupons->filter(fn ($k) => $k->berlaku())->count(),
            'totalStatistik' => [
                'dilihat' => $kupons->sum(fn ($k) => $k->statistik['dilihat']),
                'klaim' => $kupons->sum(fn ($k) => $k->statistik['klaim']),
                'pakai' => $kupons->sum(fn ($k) => $k->statistik['pakai']),
                'potongan' => $kupons->sum(fn ($k) => $k->statistik['potongan']),
                'omzet' => $kupons->sum(fn ($k) => $k->statistik['omzet']),
            ]]);
    }

    private function validasi(Request $request, ?Kupon $kupon = null): array {
        $toko = $this->tokoAktif();
        // Normalisasi sebelum unique: kode disimpan uppercase, jadi cek
        // unik juga harus uppercase agar abc tidak lolos menabrak ABC
        // di database yang unique-nya peka huruf besar kecil.
        if (is_string($request->input('kode'))) {
            $request->merge(['kode' => strtoupper(trim($request->input('kode')))]);
        }
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/',
                Rule::unique('kupons', 'kode')->where('store_id', $toko->id)->ignore($kupon?->id)],
            'jenis' => ['nullable', Rule::in(KuponPromo::JENIS)],
            'persen' => ['nullable', 'integer', 'min:0', 'max:90'],
            'nominal' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'maks_potongan' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'min_belanja' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'maks_belanja' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'min_qty' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('store_id', $toko->id)],
            'kategori' => ['nullable', 'string', 'max:60'],
            'target' => ['nullable', Rule::in(KuponPromo::TARGET)],
            'kuota_total' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'kuota_per_pembeli' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'status' => ['nullable', Rule::in(['draft', 'terjadwal', 'aktif', 'nonaktif'])],
            'mulai_pada' => ['nullable', 'date'],
            'berlaku_sampai' => ['nullable', 'date'],
            'beli_qty' => ['nullable', 'integer', 'min:1', 'max:100'],
            'gratis_qty' => ['nullable', 'integer', 'min:1', 'max:100'],
            'paket_qty' => ['nullable', 'integer', 'min:0', 'max:100'],
            'paket_harga' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ], ['kode.unique' => 'Kode itu sudah dipakai kupon lain di tokomu. Pakai kode lain atau ubah kupon yang ada.',
            'kode.max' => 'Kode kupon maksimal 30 karakter. Pendekkan kodenya lalu simpan lagi.']);
        $jenis = $data['jenis'] ?? 'persen';
        $salah = [];
        if ($jenis === 'persen' && (int) ($data['persen'] ?? 0) < 1) $salah['persen'] = 'Diskon persen wajib 1 sampai 90.';
        if ($jenis === 'nominal' && (int) ($data['nominal'] ?? 0) < 1) $salah['nominal'] = 'Nominal potongan wajib diisi.';
        if ($jenis === 'paket' && ((int) ($data['paket_qty'] ?? 0) < 2 || (int) ($data['paket_harga'] ?? 0) < 1)) {
            $salah['paket_qty'] = 'Paket wajib berisi min. 2 item dengan harga paket di atas Rp0.';
        }
        if (! empty($data['maks_belanja']) && (int) $data['maks_belanja'] < (int) ($data['min_belanja'] ?? 0)) {
            $salah['maks_belanja'] = 'Maks. belanja tidak boleh di bawah min. belanja.';
        }
        if (! empty($data['mulai_pada']) && ! empty($data['berlaku_sampai'])
            && strtotime($data['berlaku_sampai']) <= strtotime($data['mulai_pada'])) {
            $salah['berlaku_sampai'] = 'Berlaku sampai harus sesudah waktu mulai.';
        }
        if ($salah) throw \Illuminate\Validation\ValidationException::withMessages($salah);
        $status = $data['status'] ?? 'aktif';
        if ($status === 'aktif' && ! empty($data['mulai_pada']) && strtotime($data['mulai_pada']) > time()) {
            $status = 'terjadwal';
        }
        return [
            'kode' => strtoupper($data['kode']), 'jenis' => $jenis,
            'persen' => $jenis === 'persen' ? (int) $data['persen'] : (int) ($data['persen'] ?? 0),
            'nominal' => (int) ($data['nominal'] ?? 0),
            'maks_potongan' => ! empty($data['maks_potongan']) ? (int) $data['maks_potongan'] : null,
            'min_belanja' => (int) ($data['min_belanja'] ?? 0),
            'maks_belanja' => ! empty($data['maks_belanja']) ? (int) $data['maks_belanja'] : null,
            'min_qty' => (int) ($data['min_qty'] ?? 0),
            'product_id' => ! empty($data['product_id']) ? (int) $data['product_id'] : null,
            'kategori' => ! empty($data['kategori']) ? trim($data['kategori']) : null,
            'target' => $data['target'] ?? 'semua',
            'kuota_total' => ! empty($data['kuota_total']) ? (int) $data['kuota_total'] : null,
            'kuota_per_pembeli' => ! empty($data['kuota_per_pembeli']) ? (int) $data['kuota_per_pembeli'] : null,
            'status' => $status, 'aktif' => in_array($status, ['aktif', 'terjadwal'], true),
            'mulai_pada' => $data['mulai_pada'] ?? null,
            'berlaku_sampai' => $data['berlaku_sampai'] ?? null,
            'beli_qty' => max(1, (int) ($data['beli_qty'] ?? 1)),
            'gratis_qty' => max(1, (int) ($data['gratis_qty'] ?? 1)),
            'paket_qty' => (int) ($data['paket_qty'] ?? 0),
            'paket_harga' => (int) ($data['paket_harga'] ?? 0),
        ];
    }

    /** Peringatan margin wajib dikonfirmasi penjual sebelum kupon hidup. */
    private function perluKonfirmasiMargin(Request $request, array $data) {
        if ($request->boolean('konfirmasi_margin')) return null;
        if (in_array($data['status'] ?? 'aktif', ['draft', 'nonaktif'], true)) return null;
        $peringatan = KuponPromo::peringatanMargin($this->tokoAktif(), $data);
        if ($peringatan === []) return null;
        return back()->withInput()->with('peringatan_margin', $peringatan)
            ->with('gagal', 'Kupon belum disimpan. Periksa peringatan margin di bawah, lalu centang konfirmasi bila memang disengaja.');
    }

    public function store(Request $request) {
        $data = $this->validasi($request);
        if ($tahan = $this->perluKonfirmasiMargin($request, $data)) return $tahan;
        $kupon = Kupon::create($data + ['store_id' => $this->tokoAktif()->id,
            'sumber' => $request->input('sumber') === 'template' ? 'template' : 'manual',
            'statistik_mulai_at' => now()]);
        return redirect('/kupon')->with('sukses', 'Kupon ' . $kupon->kode . ' tersimpan: ' . $kupon->jenisLabel() . ', status ' . $kupon->statusLabel() . '.');
    }

    public function update(Request $request, Kupon $kupon) {
        abort_unless($kupon->store_id === $this->tokoAktif()->id, 403);
        $data = $this->validasi($request, $kupon);
        if ($tahan = $this->perluKonfirmasiMargin($request, $data)) return $tahan;
        $kupon->update($data);
        return redirect('/kupon')->with('sukses', 'Kupon ' . $kupon->kode . ' diperbarui: ' . $kupon->jenisLabel() . ', status ' . $kupon->statusLabel() . '.');
    }

    public function toggle(Request $request, Kupon $kupon) {
        abort_unless($kupon->store_id === $this->tokoAktif()->id, 403);
        // Kupon yang sedang berlaku dimatikan. Selain itu toggle berarti
        // menghidupkan, dan itu wajib melewati pagar yang sama dengan
        // simpan aktif: kedaluwarsa, kuota habis, dan peringatan margin.
        $sedangHidup = $kupon->aktif && in_array($kupon->status ?? 'aktif', ['aktif', 'terjadwal'], true);
        if (! $sedangHidup) {
            if ($kupon->kedaluwarsa()) {
                return back()->with('gagal', 'Kupon ' . $kupon->kode . ' sudah kedaluwarsa, tidak diaktifkan. Perpanjang masa berlakunya dulu.');
            }
            if ($kupon->kuotaHabis()) {
                return back()->with('gagal', 'Kuota kupon ' . $kupon->kode . ' sudah habis, tidak diaktifkan. Naikkan kuotanya dulu.');
            }
            if (! $request->boolean('konfirmasi_margin')) {
                $peringatan = KuponPromo::peringatanMargin($this->tokoAktif(), $kupon->only([
                    'jenis', 'persen', 'nominal', 'maks_potongan', 'product_id', 'kategori',
                    'min_belanja', 'beli_qty', 'gratis_qty', 'paket_qty', 'paket_harga']));
                if ($peringatan !== []) {
                    return back()->with('peringatan_margin', $peringatan)
                        ->with('gagal', 'Kupon ' . $kupon->kode . ' belum diaktifkan. Periksa peringatan margin, lalu aktifkan dengan konfirmasi margin bila memang disengaja.');
                }
            }
        }
        $hidup = ! $sedangHidup;
        $kupon->update(['aktif' => $hidup,
            'status' => $hidup ? ($kupon->belumMulai() ? 'terjadwal' : 'aktif') : 'nonaktif']);
        return back()->with('sukses', 'Kupon ' . $kupon->kode . ($hidup ? ' diaktifkan.' : ' dimatikan.'));
    }

    public function duplikat(Kupon $kupon) {
        abort_unless($kupon->store_id === $this->tokoAktif()->id, 403);
        $salinan = $kupon->replicate(['terpakai_count', 'statistik_mulai_at']);
        $salinan->kode = KuponPromo::kodeAcak($this->tokoAktif(), $kupon->kode . '-SALIN');
        $salinan->terpakai_count = 0;
        $salinan->status = 'draft'; $salinan->aktif = false;
        $salinan->statistik_mulai_at = now();
        $salinan->save();
        return redirect('/kupon?ubah=' . $salinan->id)
            ->with('sukses', 'Duplikat tersimpan sebagai draft ' . $salinan->kode . '. Periksa lalu aktifkan.');
    }

    public function hapus(Kupon $kupon) {
        abort_unless($kupon->store_id === $this->tokoAktif()->id, 403);
        $kode = $kupon->kode;
        // Riwayat pesanan tetap utuh: orders.kupon_id nullOnDelete, kode dan
        // potongan di pesanan tidak berubah. Event statistik ikut terhapus.
        $kupon->delete();
        return back()->with('sukses', 'Kupon ' . $kode . ' dihapus. Riwayat pesanan yang pernah memakainya tetap tercatat di pesanan.');
    }

    /** Pratinjau persis yang dilihat pembeli, tanpa harga lantai atau modal. */
    public function pratinjau(Kupon $kupon) {
        abort_unless($kupon->store_id === $this->tokoAktif()->id, 403);
        $kupon->load(['store', 'product']);
        $tautan = url('/toko/kupon') . '?kode=' . urlencode($kupon->kode);
        return view('kupon.pratinjau', ['title' => 'Pratinjau Kupon', 'kupon' => $kupon,
            'tautan' => $tautan, 'qr' => QrSvg::svg($tautan, 180),
            'statistik' => KuponPromo::statistik($kupon),
            'riwayat' => $kupon->events()->latest()->limit(10)->get()]);
    }

    public function acak(Request $request) {
        $kode = KuponPromo::kodeAcak($this->tokoAktif(), (string) $request->query('awalan', 'HEMAT'));
        return response()->json(['ok' => true, 'kode' => $kode]);
    }

    /**
     * Kupon otomatis agen: hanya lahir bila pemilik menyetujui pagarnya di
     * sini. Persen tidak boleh melewati pagar, kuota dan masa berlaku
     * mengikuti pagar, dan pembuatannya tercatat di jurnal Nara.
     */
    public function pagarAgen(Request $request) {
        $data = $request->validate([
            'kupon_otomatis_maks_persen' => ['required', 'integer', 'min:1', 'max:50'],
            'kupon_otomatis_min_belanja' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'kupon_otomatis_kuota' => ['required', 'integer', 'min:1', 'max:10000'],
            'kupon_otomatis_hari' => ['required', 'integer', 'min:1', 'max:90'],
            'pemicu' => ['nullable', 'array'],
            'pemicu.*' => ['string', Rule::in(array_keys(KuponPromo::PEMICU))],
        ]);
        $pemicu = array_values(array_unique($data['pemicu'] ?? []));
        unset($data['pemicu']);
        $toko = $this->tokoAktif();
        $guardrail = $toko->guardrail()->firstOrCreate([], [
            'max_discount_percent' => 20, 'auto_order_limit' => 500000, 'allow_orders' => true,
            'platform_fee_percent' => 6, 'min_margin_percent' => 15]);
        $aktif = $request->boolean('kupon_otomatis');
        $guardrail->update($data + ['kupon_otomatis' => $aktif, 'kupon_otomatis_pemicu' => $pemicu]);
        if (! $aktif) {
            return back()->with('sukses', 'Kupon otomatis agen dimatikan. Agen tidak akan membuat kupon baru.');
        }
        // Persen agen dibatasi pagar pemilik dan pagar diskon agen yang
        // ada. Batas diskon agen 0 tetap 0, tidak pernah berubah jadi 50:
        // setelan tersimpan, tetapi tidak ada kupon aktif yang dibuat.
        $persen = min((int) $data['kupon_otomatis_maks_persen'],
            $guardrail->max_discount_percent === null ? 0 : (int) $guardrail->max_discount_percent);
        if ($persen < 1) {
            return back()->with('gagal', 'Pagar kupon otomatis tersimpan, tetapi kupon tidak dibuat karena batas diskon agen pemilik 0 persen. Naikkan batas diskon agen dulu bila memang ingin kupon otomatis.');
        }
        // Peringatan margin menahan kupon jadi draf, pemilik meninjau dulu
        // di menu Kupon sebelum mengaktifkan.
        $peringatanMargin = KuponPromo::peringatanMargin($toko, ['jenis' => 'persen', 'persen' => $persen]);
        $aktifKupon = $peringatanMargin === [];
        $maksPotongan = (int) $guardrail->auto_order_limit > 0
            ? intdiv((int) $guardrail->auto_order_limit * $persen, 100) : null;
        if ($maksPotongan !== null && $maksPotongan < 1) $maksPotongan = null;
        if ($maksPotongan === null) $aktifKupon = false;
        $catatan = 'Disetujui pemilik: maks. ' . $data['kupon_otomatis_maks_persen'] . ' persen, min. belanja '
            . KuponPromo::rp((int) ($data['kupon_otomatis_min_belanja'] ?? 0)) . ', kuota '
            . $data['kupon_otomatis_kuota'] . ', berlaku ' . $data['kupon_otomatis_hari'] . ' hari.';
        // Simpan ulang pagar yang sama tidak membuat kupon baru berkuota
        // penuh. Kupon agen yang masih hidup atau draf dengan pagar persis
        // sama dipakai ulang, kupon baru hanya lahir bila yang lama sudah
        // kedaluwarsa, kuotanya habis, atau pagarnya berubah.
        $cariSama = function (string $target, ?string $catatanPersis, ?string $catatanMengandung) use ($toko, $persen, $data, $maksPotongan) {
            return Kupon::where('store_id', $toko->id)->where('sumber', 'agen')
                ->where('jenis', 'persen')->where('persen', $persen)
                ->where('min_belanja', (int) ($data['kupon_otomatis_min_belanja'] ?? 0))
                ->where('maks_potongan', $maksPotongan)
                ->where('kuota_total', (int) $data['kupon_otomatis_kuota'])
                ->where('target', $target)
                ->whereIn('status', ['aktif', 'terjadwal', 'draft'])
                ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>', now()))
                ->whereColumn('terpakai_count', '<', 'kuota_total')
                ->when($catatanPersis !== null, fn ($q) => $q->where('catatan_pagar', $catatanPersis))
                ->when($catatanMengandung !== null, fn ($q) => $q->where('catatan_pagar', 'like', '%' . addcslashes($catatanMengandung, '%_\\') . '%'))
                ->latest('id')->first();
        };
        $kupon = $cariSama('semua', $catatan, null) ?? Kupon::create([
            'store_id' => $toko->id, 'kode' => KuponPromo::kodeAcak($toko, 'AGEN'),
            'jenis' => 'persen', 'persen' => $persen,
            'aktif' => $aktifKupon, 'status' => $aktifKupon ? 'aktif' : 'draft',
            'min_belanja' => (int) ($data['kupon_otomatis_min_belanja'] ?? 0),
            'maks_potongan' => $maksPotongan,
            'kuota_total' => (int) $data['kupon_otomatis_kuota'],
            'kuota_per_pembeli' => 1, 'target' => 'semua',
            'berlaku_sampai' => now()->addDays((int) $data['kupon_otomatis_hari']),
            'sumber' => 'agen', 'catatan_pagar' => $catatan, 'statistik_mulai_at' => now(),
        ]);
        // Kupon per pemicu yang disetujui pemilik, tetap di dalam pagar yang sama.
        $kodePemicu = [];
        foreach ($pemicu as $p) {
            $targetPemicu = match ($p) {
                'pengikut' => 'pengikut',
                'keranjang_ditinggalkan' => 'pernah_beli',
                default => 'semua',
            };
            $kp = $cariSama($targetPemicu, null, 'Kupon otomatis Nara pemicu ' . KuponPromo::PEMICU[$p] . '. ' . $catatan) ?? Kupon::create([
                'store_id' => $toko->id, 'kode' => KuponPromo::kodeAcak($toko, 'NARA'),
                'jenis' => 'persen', 'persen' => $persen,
                'aktif' => $aktifKupon, 'status' => $aktifKupon ? 'aktif' : 'draft',
                'min_belanja' => (int) ($data['kupon_otomatis_min_belanja'] ?? 0),
                'maks_potongan' => $maksPotongan,
                'kuota_total' => (int) $data['kupon_otomatis_kuota'],
                'kuota_per_pembeli' => 1, 'target' => $targetPemicu,
                'berlaku_sampai' => $p === 'promo_kilat' ? now()->addHours(3) : now()->addDays((int) $data['kupon_otomatis_hari']),
                'sumber' => 'agen', 'statistik_mulai_at' => now(),
                'catatan_pagar' => 'Kupon otomatis Nara pemicu ' . KuponPromo::PEMICU[$p] . '. ' . $catatan
                    . ($p === 'ulang_tahun' ? ' Bagikan saat ulang tahun pembeli, tanggal lahir tidak dikarang server.' : '')
                    . ($p === 'keranjang_ditinggalkan' ? ' Untuk pembeli yang pernah pesan dan belum checkout lagi.' : ''),
            ]);
            $kodePemicu[] = $kp->kode . ' (' . KuponPromo::PEMICU[$p] . ')';
        }
        AgentLog::create(['store_id' => $toko->id, 'action' => 'kupon_otomatis:dibuat',
            'context' => $kupon->kode, 'reason' => $catatan,
            'result' => 'Kupon agen ' . $kupon->kode . ' diskon ' . $persen . ' persen '
                . ($aktifKupon ? 'aktif dalam pagar pemilik.' : 'dibuat sebagai draf menunggu tinjauan margin pemilik.')]);
        return back()->with('sukses', 'Pagar kupon otomatis Nara disetujui dan tercatat. Nara membuat kupon '
            . $kupon->kode . ' diskon ' . $persen . ' persen dalam pagar itu'
            . ($aktifKupon ? '.' : ' sebagai draf nonaktif, peringatan margin perlu kamu tinjau dulu di menu Kupon sebelum mengaktifkan.')
            . ($kodePemicu ? ' Kupon pemicu: ' . implode(', ', $kodePemicu) . '.' : ''));
    }

    /** Data ekspor kupon toko sendiri beserta statistik event tercatat. */
    private function dataEkspor(): array {
        $kupons = Kupon::with('product')->where('store_id', $this->tokoAktif()->id)->latest()->get();
        KuponPromo::statistikBanyak($kupons);
        $kolom = [
            ['label' => 'Kode', 'jenis' => 'teks'],
            ['label' => 'Jenis Potongan', 'jenis' => 'teks'],
            ['label' => 'Diskon (%)', 'jenis' => 'persen'],
            ['label' => 'Nominal (Rp)', 'jenis' => 'rp'],
            ['label' => 'Maks. Potongan (Rp)', 'jenis' => 'rp'],
            ['label' => 'Min. Belanja (Rp)', 'jenis' => 'rp'],
            ['label' => 'Maks. Belanja (Rp)', 'jenis' => 'rp'],
            ['label' => 'Produk', 'jenis' => 'teks'],
            ['label' => 'Kategori', 'jenis' => 'teks'],
            ['label' => 'Status', 'jenis' => 'teks'],
            ['label' => 'Mulai', 'jenis' => 'tanggal_jam'],
            ['label' => 'Berlaku Sampai', 'jenis' => 'tanggal_jam'],
            ['label' => 'Kuota Total', 'jenis' => 'angka'],
            ['label' => 'Kuota per Pembeli', 'jenis' => 'angka'],
            ['label' => 'Terpakai', 'jenis' => 'angka'],
            ['label' => 'Dilihat', 'jenis' => 'angka'],
            ['label' => 'Diklaim', 'jenis' => 'angka'],
            ['label' => 'Dipakai', 'jenis' => 'angka'],
            ['label' => 'Total Potongan (Rp)', 'jenis' => 'rp'],
            ['label' => 'Omzet (Rp)', 'jenis' => 'rp'],
            ['label' => 'Konversi Klaim (%)', 'jenis' => 'persen'],
        ];
        $baris = $kupons->map(function ($k) {
            $st = $k->statistik;
            return [$k->kode, $k->jenisLabel(), (int) $k->persen, (int) $k->nominal > 0 ? (int) $k->nominal : null,
                $k->maks_potongan !== null ? (int) $k->maks_potongan : null,
                (int) $k->min_belanja,
                $k->maks_belanja !== null ? (int) $k->maks_belanja : null,
                $k->product?->name ?? '', $k->kategori ?? '', $k->statusLabel(),
                $k->mulai_pada, $k->berlaku_sampai,
                $k->kuota_total !== null ? (int) $k->kuota_total : null,
                $k->kuota_per_pembeli !== null ? (int) $k->kuota_per_pembeli : null,
                (int) $k->terpakai_count, $st['dilihat'], $st['klaim'], $st['pakai'],
                $st['potongan'], $st['omzet'], $st['konversi']];
        })->all();
        return [$kolom, $baris];
    }

    public function eksporXlsx(Request $request) {
        [$kolom, $baris] = $this->dataEkspor();
        return \App\Support\EksporSpreadsheet::xlsx('kupon-promo.xlsx', 'Kupon Promo', $kolom, $baris);
    }

    public function eksporCsv(Request $request) {
        [$kolom, $baris] = $this->dataEkspor();
        return \App\Support\EksporSpreadsheet::csv('kupon-promo.csv', $kolom, $baris);
    }
}
