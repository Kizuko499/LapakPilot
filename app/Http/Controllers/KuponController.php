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
        $kupons = Kupon::with('product')->where('store_id', $toko->id)->latest()->get()
            ->each(fn ($k) => $k->statistik = KuponPromo::statistik($k));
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
        ], ['kode.unique' => 'Kode itu sudah dipakai kupon lain di tokomu. Pakai kode lain atau ubah kupon yang ada.']);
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
        if (($data['status'] ?? 'aktif') === 'draft') return null;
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

    public function toggle(Kupon $kupon) {
        abort_unless($kupon->store_id === $this->tokoAktif()->id, 403);
        $hidup = ! $kupon->berlaku();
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
     * mengikuti pagar, dan pembuatannya tercatat di jurnal agen.
     */
    public function pagarAgen(Request $request) {
        $data = $request->validate([
            'kupon_otomatis_maks_persen' => ['required', 'integer', 'min:1', 'max:50'],
            'kupon_otomatis_min_belanja' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'kupon_otomatis_kuota' => ['required', 'integer', 'min:1', 'max:10000'],
            'kupon_otomatis_hari' => ['required', 'integer', 'min:1', 'max:90'],
        ]);
        $toko = $this->tokoAktif();
        $guardrail = $toko->guardrail()->firstOrCreate([], [
            'max_discount_percent' => 20, 'auto_order_limit' => 500000, 'allow_orders' => true,
            'platform_fee_percent' => 6, 'min_margin_percent' => 15]);
        $aktif = $request->boolean('kupon_otomatis');
        $guardrail->update($data + ['kupon_otomatis' => $aktif]);
        if (! $aktif) {
            return back()->with('sukses', 'Kupon otomatis agen dimatikan. Agen tidak akan membuat kupon baru.');
        }
        // Persen agen dibatasi pagar pemilik dan pagar diskon agen yang ada.
        $persen = min((int) $data['kupon_otomatis_maks_persen'], (int) ($guardrail->max_discount_percent ?: 50));
        $persen = max(1, $persen);
        $catatan = 'Disetujui pemilik: maks. ' . $data['kupon_otomatis_maks_persen'] . ' persen, min. belanja '
            . KuponPromo::rp((int) ($data['kupon_otomatis_min_belanja'] ?? 0)) . ', kuota '
            . $data['kupon_otomatis_kuota'] . ', berlaku ' . $data['kupon_otomatis_hari'] . ' hari.';
        $kupon = Kupon::create([
            'store_id' => $toko->id, 'kode' => KuponPromo::kodeAcak($toko, 'AGEN'),
            'jenis' => 'persen', 'persen' => $persen, 'aktif' => true, 'status' => 'aktif',
            'min_belanja' => (int) ($data['kupon_otomatis_min_belanja'] ?? 0),
            'kuota_total' => (int) $data['kupon_otomatis_kuota'],
            'kuota_per_pembeli' => 1, 'target' => 'semua',
            'berlaku_sampai' => now()->addDays((int) $data['kupon_otomatis_hari']),
            'sumber' => 'agen', 'catatan_pagar' => $catatan, 'statistik_mulai_at' => now(),
        ]);
        AgentLog::create(['store_id' => $toko->id, 'action' => 'kupon_otomatis:dibuat',
            'context' => $kupon->kode, 'reason' => $catatan,
            'result' => 'Kupon agen ' . $kupon->kode . ' diskon ' . $persen . ' persen aktif dalam pagar pemilik.']);
        return back()->with('sukses', 'Pagar kupon otomatis disetujui dan tercatat. Agen membuat kupon '
            . $kupon->kode . ' diskon ' . $persen . ' persen dalam pagar itu.');
    }

    /** Data ekspor kupon toko sendiri beserta statistik event tercatat. */
    private function dataEkspor(): array {
        $kupons = Kupon::with('product')->where('store_id', $this->tokoAktif()->id)->latest()->get();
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
            $st = KuponPromo::statistik($k);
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
