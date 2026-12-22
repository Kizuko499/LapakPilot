<?php
namespace App\Http\Controllers;
use App\Models\Review;
use App\Models\ReviewAudit;
use App\Models\ReviewTemplate;
use App\Support\UlasanPenjual;
use Illuminate\Http\Request;

/**
 * Konsol Ulasan Pembeli penjual. Semua data hanya toko sendiri, IDOR ditolak.
 * Sembunyi tidak menghapus permanen dan alasan internal tidak ke pembeli.
 * Usulan agen wajib disetujui atau diedit penjual sebelum terkirim.
 */
class UlasanController extends Controller {
    private function milik(Review $review): Review {
        $review->loadMissing('product');
        abort_unless($review->product && $review->product->store_id === $this->tokoAktif()->id, 403);
        return $review;
    }
    private function jejak(Review $review, string $aksi, ?string $catatan = null): void {
        ReviewAudit::create(['review_id' => $review->id, 'store_id' => $this->tokoAktif()->id,
            'aksi' => $aksi, 'catatan' => $catatan, 'aktor' => auth()->user()?->name]);
    }
    private function semuaToko() {
        return Review::with(['product', 'order', 'audits'])->withCount('helpfuls')
            ->whereHas('product', fn ($q) => $q->where('store_id', $this->tokoAktif()->id))
            ->latest()->get();
    }

    public function index(Request $request) {
        $toko = $this->tokoAktif();
        $semua = $this->semuaToko();
        $publik = $semua->whereNull('disembunyikan_pada')->values();

        // Ringkasan rating, distribusi, dan tren 6 bulan dari ulasan tampil.
        $distribusi = [];
        for ($b = 5; $b >= 1; $b--) $distribusi[$b] = $publik->where('rating', $b)->count();
        $tren = [];
        for ($i = 5; $i >= 0; $i--) {
            $bulan = now()->startOfMonth()->subMonths($i);
            $isi = $publik->filter(fn ($u) => $u->created_at->isSameMonth($bulan));
            $tren[] = ['label' => $bulan->translatedFormat('M Y'), 'jumlah' => $isi->count(),
                'rata' => $isi->count() ? round($isi->avg('rating'), 1) : null];
        }
        $targetJam = max(1, (int) ($toko->ulasan_target_jam ?? 24));
        $belumDibalas = $publik->whereNull('balasan_toko');
        $lewatTarget = $belumDibalas->filter(fn ($u) => $u->created_at->addHours($targetJam)->isPast())->values();
        $bintangRendah = $publik->where('rating', '<=', 2)->whereNull('balasan_toko')->values();
        $fotoTerbaik = $publik->filter(fn ($u) => $u->fotoUrl())
            ->sortByDesc(fn ($u) => [$u->helpfuls_count, $u->rating, $u->created_at->timestamp])->take(6)->values();

        // Saring dan cari.
        $q = trim((string) $request->query('q', ''));
        $rating = in_array((string) $request->query('rating'), ['1','2','3','4','5'], true) ? (int) $request->query('rating') : null;
        $status = in_array($request->query('status'), ['belum', 'sudah', 'rendah', 'foto', 'tersembunyi', 'dilaporkan', 'usulan', 'lewat'], true)
            ? $request->query('status') : 'semua';
        $produkId = $request->query('produk') ? (int) $request->query('produk') : null;
        $urut = in_array($request->query('urut'), ['terbaru', 'terlama', 'rating-tinggi', 'rating-rendah', 'membantu'], true)
            ? $request->query('urut') : 'terbaru';
        $ulasan = $semua
            ->when($status === 'tersembunyi', fn ($c) => $c->whereNotNull('disembunyikan_pada'))
            ->when($status !== 'tersembunyi', fn ($c) => $c->whereNull('disembunyikan_pada'))
            ->when($status === 'belum', fn ($c) => $c->whereNull('balasan_toko'))
            ->when($status === 'sudah', fn ($c) => $c->whereNotNull('balasan_toko'))
            ->when($status === 'rendah', fn ($c) => $c->where('rating', '<=', 2))
            ->when($status === 'foto', fn ($c) => $c->filter(fn ($u) => $u->fotoUrl()))
            ->when($status === 'dilaporkan', fn ($c) => $c->whereNotNull('dilaporkan_pada')->whereNull('ditinjau_pada'))
            ->when($status === 'usulan', fn ($c) => $c->whereNotNull('usulan_balasan'))
            ->when($status === 'lewat', fn ($c) => $c->whereNull('balasan_toko')
                ->filter(fn ($u) => $u->created_at->addHours($targetJam)->isPast()))
            ->when($rating, fn ($c) => $c->where('rating', $rating))
            ->when($produkId, fn ($c) => $c->where('product_id', $produkId))
            ->when($q !== '', fn ($c) => $c->filter(fn ($u) => str_contains(
                mb_strtolower($u->buyer_name . ' ' . $u->body . ' ' . ($u->product?->name ?? '')), mb_strtolower($q))))
            ->values();
        $ulasan = match ($urut) {
            'terlama' => $ulasan->sortBy('created_at')->values(),
            'rating-tinggi' => $ulasan->sortByDesc(fn ($u) => [$u->rating, $u->created_at->timestamp])->values(),
            'rating-rendah' => $ulasan->sortBy(fn ($u) => [$u->rating, -$u->created_at->timestamp])->values(),
            'membantu' => $ulasan->sortByDesc(fn ($u) => [$u->helpfuls_count, $u->created_at->timestamp])->values(),
            default => $ulasan,
        };

        return view('ulasan.index', [
            'title' => 'Ulasan Pembeli', 'toko' => $toko, 'ulasan' => $ulasan,
            'total' => $publik->count(), 'totalSemua' => $semua->count(),
            'rata' => $publik->count() ? round($publik->avg('rating'), 1) : null,
            'distribusi' => $distribusi, 'tren' => $tren,
            'belumDibalas' => $belumDibalas->count(), 'lewatTarget' => $lewatTarget,
            'bintangRendah' => $bintangRendah, 'targetJam' => $targetJam,
            'fotoTerbaik' => $fotoTerbaik,
            'analisisTema' => UlasanPenjual::analisisTema($publik),
            'sentimen' => UlasanPenjual::sentimen($publik),
            'template' => ReviewTemplate::where('store_id', $toko->id)->latest()->get(),
            'daftarProduk' => $semua->pluck('product')->unique('id')->sortBy('name')->values(),
            'q' => $q, 'rating' => $rating, 'status' => $status, 'produkId' => $produkId, 'urut' => $urut,
            'jumlahTersembunyi' => $semua->whereNotNull('disembunyikan_pada')->count(),
            'jumlahDilaporkan' => $semua->whereNotNull('dilaporkan_pada')->whereNull('ditinjau_pada')->count(),
            'jumlahUsulan' => $publik->whereNotNull('usulan_balasan')->count(),
        ]);
    }

    public function balas(Request $request, Review $review) {
        $this->milik($review);
        $data = $request->validate(['balasan' => 'required|string|max:500']);
        $review->update(['balasan_toko' => $data['balasan'], 'dibalas_pada' => now(),
            'usulan_balasan' => null, 'usulan_pada' => null]);
        $this->jejak($review, 'balasan dikirim');
        return back()->with('sukses', 'Balasan toko terkirim dan tampil di bawah ulasan pembeli.');
    }

    /** Agen menyusun usulan. Belum terkirim, penjual wajib setujui atau edit. */
    public function usulan(Review $review) {
        $this->milik($review);
        $review->update(['usulan_balasan' => UlasanPenjual::usulanBalasan($review, $this->tokoAktif()->name),
            'usulan_pada' => now()]);
        $this->jejak($review, 'usulan agen dibuat');
        return back()->with('sukses', 'Usulan balasan agen siap. Periksa, edit bila perlu, lalu setujui untuk mengirim.');
    }

    public function setujuiUsulan(Request $request, Review $review) {
        $this->milik($review);
        abort_unless($review->usulan_balasan, 404);
        // Penjual boleh mengedit isi usulan sebelum menyetujui.
        $data = $request->validate(['balasan' => 'nullable|string|max:500']);
        $isi = trim((string) ($data['balasan'] ?? '')) ?: $review->usulan_balasan;
        $review->update(['balasan_toko' => $isi, 'dibalas_pada' => now(),
            'usulan_balasan' => null, 'usulan_pada' => null]);
        $this->jejak($review, 'usulan agen disetujui penjual');
        return back()->with('sukses', 'Usulan disetujui dan balasan terkirim ke pembeli.');
    }

    public function tolakUsulan(Review $review) {
        $this->milik($review);
        $review->update(['usulan_balasan' => null, 'usulan_pada' => null]);
        $this->jejak($review, 'usulan agen ditolak penjual');
        return back()->with('sukses', 'Usulan agen dibuang. Ulasan tetap belum dibalas.');
    }

    public function simpanTemplate(Request $request) {
        $data = $request->validate(['judul' => 'required|string|max:80', 'isi' => 'required|string|max:500']);
        ReviewTemplate::create(['store_id' => $this->tokoAktif()->id] + $data);
        return back()->with('sukses', 'Template balasan tersimpan untuk tokomu.');
    }

    public function hapusTemplate(ReviewTemplate $template) {
        abort_unless($template->store_id === $this->tokoAktif()->id, 403);
        $template->delete();
        return back()->with('sukses', 'Template balasan dihapus.');
    }

    /** Balas banyak ulasan sekaligus dengan satu isi atau template. Hanya ulasan toko sendiri. */
    public function bulk(Request $request) {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:100', 'ids.*' => 'integer',
            'balasan' => 'nullable|string|max:500', 'template_id' => 'nullable|integer',
            'aksi' => 'nullable|in:balas,usulan',
        ]);
        $isi = trim((string) ($data['balasan'] ?? ''));
        if (($data['template_id'] ?? null)) {
            $tpl = ReviewTemplate::where('store_id', $this->tokoAktif()->id)->find($data['template_id']);
            abort_unless($tpl, 403);
            $isi = $tpl->isi;
        }
        $aksi = $data['aksi'] ?? 'balas';
        if ($aksi === 'balas') abort_unless($isi !== '', 422);
        $daftar = Review::with('product')->whereIn('id', $data['ids'])
            ->whereHas('product', fn ($q) => $q->where('store_id', $this->tokoAktif()->id))
            ->whereNull('disembunyikan_pada')->get();
        foreach ($daftar as $review) {
            if ($aksi === 'usulan') {
                $review->update(['usulan_balasan' => UlasanPenjual::usulanBalasan($review, $this->tokoAktif()->name),
                    'usulan_pada' => now()]);
                $this->jejak($review, 'usulan agen dibuat (bulk)');
            } else {
                $review->update(['balasan_toko' => $isi, 'dibalas_pada' => now(),
                    'usulan_balasan' => null, 'usulan_pada' => null]);
                $this->jejak($review, 'balasan dikirim (bulk)');
            }
        }
        $pesan = $aksi === 'usulan'
            ? 'Usulan agen dibuat untuk ' . $daftar->count() . ' ulasan. Setujui satu per satu sebelum terkirim.'
            : 'Balasan terkirim ke ' . $daftar->count() . ' ulasan.';
        return back()->with('sukses', $pesan);
    }

    /** Sembunyikan dari pembeli. Baris tidak dihapus, alasan internal tidak ditampilkan ke pembeli. */
    public function sembunyi(Request $request, Review $review) {
        $this->milik($review);
        $data = $request->validate(['alasan' => 'required|string|max:200']);
        $review->update(['disembunyikan_pada' => now(), 'alasan_sembunyi' => $data['alasan']]);
        $this->jejak($review, 'disembunyikan dari pembeli', $data['alasan']);
        return back()->with('sukses', 'Ulasan disembunyikan dari pembeli. Data tidak dihapus dan bisa ditampilkan lagi.');
    }

    public function tampilLagi(Review $review) {
        $this->milik($review);
        $review->update(['disembunyikan_pada' => null, 'alasan_sembunyi' => null]);
        $this->jejak($review, 'ditampilkan lagi');
        return back()->with('sukses', 'Ulasan tampil lagi untuk pembeli.');
    }

    /** Laporan tidak pantas dicatat internal lalu ditinjau penjual. */
    public function lapor(Request $request, Review $review) {
        $this->milik($review);
        $data = $request->validate(['alasan' => 'required|string|max:200']);
        $review->update(['dilaporkan_pada' => now(), 'alasan_laporan' => $data['alasan'],
            'ditinjau_pada' => null, 'hasil_tinjau' => null]);
        $this->jejak($review, 'dilaporkan tidak pantas', $data['alasan']);
        return back()->with('sukses', 'Laporan tercatat. Tinjau lalu putuskan sembunyi atau tetap tampil.');
    }

    public function tinjau(Request $request, Review $review) {
        $this->milik($review);
        abort_unless($review->dilaporkan_pada, 404);
        $data = $request->validate(['hasil' => 'required|in:sembunyi,tetap']);
        if ($data['hasil'] === 'sembunyi') {
            $review->update(['ditinjau_pada' => now(), 'hasil_tinjau' => 'sembunyi',
                'disembunyikan_pada' => now(),
                'alasan_sembunyi' => $review->alasan_sembunyi ?: 'Hasil tinjau laporan: ' . $review->alasan_laporan]);
            $this->jejak($review, 'tinjau selesai: disembunyikan', $review->alasan_laporan);
            return back()->with('sukses', 'Hasil tinjau: ulasan disembunyikan dari pembeli, data tetap tersimpan.');
        }
        $review->update(['ditinjau_pada' => now(), 'hasil_tinjau' => 'tetap tampil']);
        $this->jejak($review, 'tinjau selesai: tetap tampil', $review->alasan_laporan);
        return back()->with('sukses', 'Hasil tinjau: ulasan tetap tampil untuk pembeli.');
    }

    public function simpanTarget(Request $request) {
        $data = $request->validate(['target_jam' => 'required|integer|min:1|max:720']);
        $this->tokoAktif()->update(['ulasan_target_jam' => $data['target_jam']]);
        return back()->with('sukses', 'Target respons ulasan disimpan: balas dalam ' . $data['target_jam'] . ' jam.');
    }

    private function dataEkspor(): array {
        $kolom = [
            ['label' => 'ID Ulasan', 'jenis' => 'angka'],
            ['label' => 'Tanggal', 'jenis' => 'tanggal_jam'],
            ['label' => 'Pembeli', 'jenis' => 'teks'],
            ['label' => 'Produk', 'jenis' => 'teks'],
            ['label' => 'Rating', 'jenis' => 'angka'],
            ['label' => 'Isi Ulasan', 'jenis' => 'teks'],
            ['label' => 'Balasan Toko', 'jenis' => 'teks'],
            ['label' => 'Dibalas Pada', 'jenis' => 'tanggal_jam'],
            ['label' => 'Status', 'jenis' => 'teks'],
            ['label' => 'Foto', 'jenis' => 'teks'],
            ['label' => 'Membantu', 'jenis' => 'angka'],
            ['label' => 'ID Pesanan', 'jenis' => 'angka'],
        ];
        $baris = $this->semuaToko()->map(fn ($u) => [
            $u->id, $u->created_at, $u->buyer_name, $u->product?->name,
            (int) $u->rating, $u->body, $u->balasan_toko, $u->dibalas_pada,
            $u->disembunyikan_pada ? 'Tersembunyi' : 'Tampil',
            $u->foto ? 'Ada' : 'Tidak', (int) $u->helpfuls_count, $u->order_id,
        ])->all();
        return [$kolom, $baris];
    }

    public function eksporXlsx(Request $request) {
        [$kolom, $baris] = $this->dataEkspor();
        return \App\Support\EksporSpreadsheet::xlsx('ulasan-pembeli.xlsx', 'Ulasan Pembeli', $kolom, $baris);
    }

    public function eksporCsv(Request $request) {
        [$kolom, $baris] = $this->dataEkspor();
        return \App\Support\EksporSpreadsheet::csv('ulasan-pembeli.csv', $kolom, $baris);
    }
}
