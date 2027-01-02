<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
class ProductController extends Controller {
    /** Harga lantai dan modal hanya untuk pemilik dan Admin, bukan staf lain. */
    private function bolehLantai(): bool { return (bool) auth()->user()?->adminToko(); }
    public function index(\Illuminate\Http\Request $request) {
        $toko = $this->tokoAktif();
        $saring = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', 'semua'),
            'kategori' => trim((string) $request->query('kategori', '')),
            'stok' => (string) $request->query('stok', ''),
            'nego' => (string) $request->query('nego', ''),
            'kesehatan' => (string) $request->query('kesehatan', ''),
            'urut' => (string) $request->query('urut', 'nama'),
        ];
        // Tautan lama Stok menipis dari sidebar tetap bekerja.
        if ($saring['stok'] === 'menipis' && $saring['status'] === 'semua') $saring['status'] = 'aktif';

        $panjang = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'mysql'
            ? 'CHAR_LENGTH(TRIM(COALESCE(description, \'\')))' : 'LENGTH(TRIM(COALESCE(description, \'\')))';
        $skor = "(CASE WHEN (SELECT COUNT(*) FROM product_media WHERE product_media.product_id = products.id AND product_media.type = 'foto') >= 1 THEN 20 ELSE 0 END"
            . " + CASE WHEN (SELECT COUNT(*) FROM product_media WHERE product_media.product_id = products.id AND product_media.type = 'foto') >= 3"
            . " OR (SELECT COUNT(*) FROM product_media WHERE product_media.product_id = products.id) > (SELECT COUNT(*) FROM product_media WHERE product_media.product_id = products.id AND product_media.type = 'foto') THEN 10 ELSE 0 END"
            . " + CASE WHEN {$panjang} >= 50 THEN 20 ELSE 0 END"
            . " + CASE WHEN category IS NOT NULL AND category <> '' THEN 15 ELSE 0 END"
            . " + CASE WHEN cost_price IS NOT NULL AND cost_price <> 0 THEN 10 ELSE 0 END"
            . " + CASE WHEN (panduan IS NOT NULL AND panduan <> '') OR (info_penting IS NOT NULL AND info_penting <> '') THEN 10 ELSE 0 END"
            . " + CASE WHEN stock > 0 THEN 15 ELSE 0 END)";
        $query = $this->kueriKatalog($toko->id, $saring)->select('products.*')->selectRaw("{$skor} as skor_kesehatan")
            ->when($saring['kesehatan'] === 'sehat', fn ($q) => $q->whereRaw("{$skor} >= 85"))
            ->when($saring['kesehatan'] === 'perlu', fn ($q) => $q->whereRaw("{$skor} < 85"));
        match ($saring['urut']) {
            'terbaru' => $query->orderByDesc('id'),
            'harga-rendah' => $query->orderBy('price'),
            'harga-tinggi' => $query->orderByDesc('price'),
            'stok-sedikit' => $query->orderBy('stock'),
            'stok-banyak' => $query->orderByDesc('stock'),
            'terjual' => $query->orderByDesc('sold_count'),
            'kesehatan' => $query->orderBy('skor_kesehatan'),
            default => $query->orderByRaw('LOWER(name)'),
        };
        $products = $query->paginate(12)->withQueryString();
        collect($products->items())->each(fn ($p) => $p->kesehatan = \App\Support\KatalogPenjual::kesehatan($p));

        $basis = Product::where('store_id', $toko->id);
        $ringkasan = [
            'total' => (clone $basis)->whereNull('archived_at')->count(),
            'aktif' => (clone $basis)->where('is_active', true)->whereNull('archived_at')->count(),
            'arsip' => (clone $basis)->whereNotNull('archived_at')->count(),
            'kritis' => (clone $basis)->where('is_active', true)->whereNull('archived_at')->where('stock', '<=', 3)->count(),
        ];
        $restock = Product::where('store_id', $toko->id)->where('is_active', true)
            ->whereNull('archived_at')->where('stock', '<=', 3)->orderBy('stock')->limit(20)->get()
            ->map(fn ($p) => ['produk' => $p, 'usul' => \App\Support\KatalogPenjual::usulRestock($p)])
            ->filter(fn ($r) => $r['usul'] !== null)->values();
        $kategoriAda = Product::where('store_id', $toko->id)->whereNotNull('category')
            ->distinct()->orderBy('category')->pluck('category')->all();

        return view('katalog.index', [
            'title' => 'Produk', 'products' => $products, 'q' => $saring['q'], 'saring' => $saring,
            'statistik' => \App\Support\KatalogPenjual::statistik($products->items()),
            'ringkasan' => $ringkasan, 'restock' => $restock,
            'daftarKategori' => array_values(array_unique(array_merge($kategoriAda, \App\Support\KatalogPenjual::KATEGORI_USULAN))),
            'kategoriAda' => $kategoriAda, 'bolehLantai' => $this->bolehLantai(),
        ]);
    }
    /** Kueri katalog toko sendiri dengan saringan yang sama untuk daftar dan ekspor. */
    private function kueriKatalog(int $storeId, array $saring) {
        return Product::where('store_id', $storeId)
            ->withCount(['media', 'foto', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->when($saring['q'] !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', '%' . addcslashes($saring['q'], '\\%_') . '%')
                ->orWhere('description', 'like', '%' . addcslashes($saring['q'], '\\%_') . '%')
                ->orWhere('category', 'like', '%' . addcslashes($saring['q'], '\\%_') . '%')))
            ->when($saring['status'] === 'aktif', fn ($query) => $query->where('is_active', true)->whereNull('archived_at'))
            ->when($saring['status'] === 'nonaktif', fn ($query) => $query->where('is_active', false)->whereNull('archived_at'))
            ->when($saring['status'] === 'arsip', fn ($query) => $query->whereNotNull('archived_at'))
            ->when($saring['status'] === 'semua', fn ($query) => $query->whereNull('archived_at'))
            ->when($saring['kategori'] === '__tanpa__', fn ($query) => $query->whereNull('category'))
            ->when($saring['kategori'] !== '' && $saring['kategori'] !== '__tanpa__',
                fn ($query) => $query->where('category', $saring['kategori']))
            ->when($saring['stok'] === 'menipis', fn ($query) => $query->where('stock', '<=', 3)->where('stock', '>', 0))
            ->when($saring['stok'] === 'habis', fn ($query) => $query->where('stock', '<=', 0))
            ->when($saring['stok'] === 'aman', fn ($query) => $query->where('stock', '>', 3))
            ->when($saring['nego'] === 'bisa', fn ($query) => $query->where('negotiable', true))
            ->when($saring['nego'] === 'pas', fn ($query) => $query->where('negotiable', false));
    }
    public function create() {
        return view('katalog.form', ['title' => 'Tambah Produk', 'product' => new Product(), 'media' => collect(),
            'daftarKategori' => $this->daftarKategori(), 'bolehLantai' => $this->bolehLantai()]);
    }
    public function store(Request $request) {
        $data = $this->validasi($request);
        $media = $this->validasiMedia($request, null);
        $data['store_id'] = $this->tokoAktif()->id;
        $data['statistik_mulai_at'] = now();
        $product = Product::create($data);
        $this->terapkanMedia($product, $media);
        return redirect('/katalog')->with('sukses', 'Produk baru tersimpan di katalog.');
    }
    public function edit(Product $product) {
        $this->pastikanMilikToko($product);
        return view('katalog.form', ['title' => 'Ubah Produk', 'product' => $product,
            'media' => \App\Support\MediaProduk::daftar($product), 'daftarKategori' => $this->daftarKategori(), 'bolehLantai' => $this->bolehLantai()]);
    }
    public function update(Request $request, Product $product) {
        $this->pastikanMilikToko($product);
        $data = $this->validasi($request, $product);
        $media = $this->validasiMedia($request, $product);
        $stokAwal = $request->input('stok_awal');
        $stokAwal = is_numeric($stokAwal) ? (int) $stokAwal : null;
        $sebelum = \Illuminate\Support\Facades\DB::transaction(function () use ($product, $data, $stokAwal) {
            // Kunci baris yang sama dengan checkout. Stok diterapkan
            // sebagai delta dari nilai saat form dibuka, jadi checkout
            // yang terjadi selama form terbuka tidak tertimpa absolut.
            $terkunci = Product::whereKey($product->id)->where('store_id', $product->store_id)
                ->lockForUpdate()->firstOrFail();
            $sebelum = \App\Support\KatalogPenjual::potret($terkunci);
            if ($stokAwal !== null) {
                $data['stock'] = max(0, (int) $terkunci->stock + ((int) $data['stock'] - $stokAwal));
            }
            $terkunci->update($data);
            $product->refresh();
            return $sebelum;
        });
        \App\Support\KatalogPenjual::catatRiwayat($product->fresh(), $sebelum, 'form');
        $this->terapkanMedia($product, $media);
        return redirect('/katalog')->with('sukses', 'Produk ' . $product->name . ' diperbarui.');
    }
    private function daftarKategori(): array {
        $ada = Product::where('store_id', $this->tokoAktif()->id)->whereNotNull('category')
            ->distinct()->orderBy('category')->pluck('category')->all();
        return array_values(array_unique(array_merge($ada, \App\Support\KatalogPenjual::KATEGORI_USULAN)));
    }
    /** Validasi media di server: tipe, ukuran, dan batas 9 foto 1 video. */
    private function validasiMedia(Request $request, ?Product $product): array {
        $request->validate([
            'foto' => ['nullable', 'array', 'max:' . \App\Support\MediaProduk::MAKS_FOTO],
            'foto.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . \App\Support\MediaProduk::MAKS_FOTO_KB],
            'video' => ['nullable', 'file', 'mimes:mp4,webm', 'max:' . \App\Support\MediaProduk::MAKS_VIDEO_KB],
            'urutan_media' => ['nullable', 'string', 'max:600'],
            'hapus_media' => ['nullable', 'array'],
            'hapus_media.*' => ['integer'],
            'hapus_video' => ['nullable', 'boolean'],
            'utama_media' => ['nullable', 'string', 'max:30'],
        ], [
            'foto.max' => 'Sekali unggah maksimal 9 foto.',
            'foto.*.image' => 'Berkas foto harus berupa gambar JPG, PNG, atau WebP.',
            'foto.*.mimes' => 'Foto hanya boleh JPG, PNG, atau WebP.',
            'foto.*.max' => 'Satu foto maksimal 5 MB.',
            'video.mimes' => 'Video hanya boleh MP4 atau WebM supaya bisa diputar di halaman produk.',
            'video.max' => 'Video maksimal 30 MB.',
        ]);
        $fotoBaru = array_values(array_filter((array) $request->file('foto', [])));
        $hapus = array_map('intval', (array) $request->input('hapus_media', []));
        $fotoLama = $product ? $product->media()->where('type', 'foto')->pluck('id')->all() : [];
        $sisaLama = count(array_diff($fotoLama, $hapus));
        if ($sisaLama + count($fotoBaru) > \App\Support\MediaProduk::MAKS_FOTO) {
            throw ValidationException::withMessages(['foto' =>
                'Produk ini sudah punya ' . $sisaLama . ' foto. Batasnya 9 foto, jadi hapus dulu foto lama atau kurangi unggahan baru.']);
        }
        return [
            'foto' => $fotoBaru,
            'video' => $request->file('video'),
            'urutan' => array_values(array_filter(array_map('trim', explode(',', (string) $request->input('urutan_media', ''))))),
            'hapus' => $hapus,
            'hapus_video' => $request->boolean('hapus_video'),
            'utama' => $request->input('utama_media'),
        ];
    }
    private function terapkanMedia(Product $product, array $media): void {
        \App\Support\MediaProduk::terapkan($product, $media['foto'], $media['video'],
            $media['urutan'], $media['hapus'], $media['hapus_video'], $media['utama']);
    }
    /** Arsip, bukan hapus permanen: pesanan, ulasan, dan media tetap utuh. */
    public function destroy(Product $product) {
        $this->pastikanMilikToko($product);
        $sebelum = \App\Support\KatalogPenjual::potret($product);
        $product->update(['is_active' => false, 'archived_at' => now()]);
        \App\Support\KatalogPenjual::catatRiwayat($product->fresh(), $sebelum, 'form');
        return back()->with('sukses', 'Produk ' . $product->name . ' diarsipkan. Pembeli dan Nara tidak melihatnya, data pesanan dan ulasan tetap utuh dan bisa dipulihkan dari saringan Arsip.');
    }
    public function pulihkan(Product $product) {
        $this->pastikanMilikToko($product);
        if ($product->disembunyikan_admin_pada) {
            return back()->with('gagal', $product->name . ' disembunyikan admin platform. Hanya admin yang bisa memulihkannya.');
        }
        $sebelum = \App\Support\KatalogPenjual::potret($product);
        $product->update(['is_active' => true, 'archived_at' => null]);
        \App\Support\KatalogPenjual::catatRiwayat($product->fresh(), $sebelum, 'form');
        return back()->with('sukses', 'Produk ' . $product->name . ' dipulihkan dari arsip dan aktif lagi.');
    }
    /** Edit inline harga, harga lantai, dan stok dari daftar katalog. */
    public function inline(Request $request, Product $product) {
        $this->pastikanMilikToko($product);
        $data = $request->validate([
            'field' => ['required', 'in:price,floor_price,stock'],
            'value' => ['nullable', 'integer'],
            'nilai_awal' => ['nullable', 'integer'],
        ]);
        $field = $data['field'];
        if ($field === 'floor_price' && ! $this->bolehLantai()) {
            return response()->json(['ok' => false, 'pesan' => 'Harga lantai hanya diubah pemilik atau Admin.'], 403);
        }
        $nilai = $data['value'] ?? null;
        $hasil = \Illuminate\Support\Facades\DB::transaction(function () use ($product, $field, $nilai, $data) {
            // Kunci baris yang sama dengan checkout dan validasi terhadap
            // nilai terkunci, bukan salinan basi dari daftar katalog.
            $p = Product::whereKey($product->id)->where('store_id', $product->store_id)
                ->lockForUpdate()->firstOrFail();
            $pesan = null;
            if ($field === 'price' && ($nilai === null || $nilai < 1000)) $pesan = 'Harga jual minimal Rp1.000.';
            if ($field === 'price' && $p->floor_price && $nilai !== null && $nilai < $p->floor_price) {
                $pesan = $this->bolehLantai()
                    ? 'Harga jual tidak boleh di bawah harga lantai Rp' . number_format($p->floor_price, 0, ',', '.') . '. Turunkan harga lantai dulu.'
                    : 'Harga jual itu di bawah batas aman toko. Minta pemilik atau Admin yang mengubahnya.';
            }
            if ($field === 'floor_price' && $nilai !== null && ($nilai < 0 || $nilai > $p->price)) {
                $pesan = 'Harga lantai harus antara Rp0 dan harga jual Rp' . number_format($p->price, 0, ',', '.') . '.';
            }
            if ($field === 'floor_price' && $nilai !== null && $p->cost_price && $nilai < $p->cost_price) {
                $pesan = 'Harga lantai tidak boleh di bawah harga modal Rp' . number_format($p->cost_price, 0, ',', '.') . '.';
            }
            if ($field === 'stock' && ($nilai === null || $nilai < 0)) $pesan = 'Stok tidak boleh negatif.';
            if ($pesan) return ['ok' => false, 'pesan' => $pesan];
            $sebelum = \App\Support\KatalogPenjual::potret($p);
            $nilaiAkhir = $nilai;
            if ($field === 'stock' && ($data['nilai_awal'] ?? null) !== null) {
                // Delta dari nilai yang dilihat pengguna, diterapkan ke
                // stok terkunci agar checkout bersamaan tidak tertimpa.
                $nilaiAkhir = max(0, (int) $p->stock + ((int) $nilai - (int) $data['nilai_awal']));
            }
            $ubah = [$field => $nilaiAkhir];
            if ($field === 'floor_price' && empty($nilaiAkhir)) $ubah['negotiable'] = false;
            $p->update($ubah);
            return ['ok' => true, 'sebelum' => $sebelum, 'produk' => $p->fresh(), 'nilai' => $nilaiAkhir];
        });
        if (! $hasil['ok']) return response()->json(['ok' => false, 'pesan' => $hasil['pesan']], 422);
        \App\Support\KatalogPenjual::catatRiwayat($hasil['produk'], $hasil['sebelum'], 'inline');
        return response()->json(['ok' => true, 'field' => $field, 'value' => $hasil['nilai'],
            'pesan' => 'Tersimpan.']);
    }
    /** Saklar aktif dan bisa nego dari daftar katalog. */
    public function saklar(Request $request, Product $product) {
        $this->pastikanMilikToko($product);
        $data = $request->validate([
            'jenis' => ['required', 'in:aktif,nego'],
            'nilai' => ['required', 'boolean'],
        ]);
        $sebelum = \App\Support\KatalogPenjual::potret($product);
        if ($data['jenis'] === 'aktif') {
            if ($data['nilai'] && $product->disembunyikan_admin_pada) {
                return back()->with('gagal', $product->name . ' disembunyikan admin platform. Hanya admin yang bisa memulihkannya.');
            }
            if ($data['nilai'] && $product->archived_at) {
                return back()->with('gagal', $product->name . ' masih di arsip. Pulihkan dulu dari saringan Arsip.');
            }
            $product->update(['is_active' => (bool) $data['nilai']]);
            $pesan = $product->name . ($data['nilai'] ? ' diaktifkan.' : ' dinonaktifkan. Agen tidak akan menawarkannya lagi.');
        } else {
            if (! $this->bolehLantai()) {
                return back()->with('gagal', 'Saklar nego hanya diubah pemilik atau Admin.');
            }
            if ($data['nilai'] && empty($product->floor_price)) {
                return back()->with('gagal', 'Isi harga lantai dulu sebelum mengaktifkan nego untuk ' . $product->name . '.');
            }
            $product->update(['negotiable' => (bool) $data['nilai']]);
            $pesan = $data['nilai']
                ? $product->name . ' bisa dinego sampai harga lantai.'
                : $product->name . ' menjadi harga pas. Harga lantai tersimpan untuk nanti, tidak dibuka ke pembeli.';
        }
        \App\Support\KatalogPenjual::catatRiwayat($product->fresh(), $sebelum, 'saklar');
        return back()->with('sukses', $pesan);
    }
    /** Duplikat produk beserta medianya. Salinan mulai nonaktif agar Nara tidak bingung. */
    public function duplikat(Product $product) {
        $this->pastikanMilikToko($product);
        $nama = $product->name . ' (salinan)';
        $n = 2;
        while (Product::where('store_id', $product->store_id)->whereRaw('LOWER(name) = ?', [strtolower($nama)])->exists()) {
            $nama = $product->name . ' (salinan ' . $n . ')';
            $n++;
        }
        $salinan = $product->replicate(['sold_count', 'archived_at']);
        $salinan->name = $nama;
        $salinan->sold_count = 0;
        $salinan->is_active = false;
        $salinan->statistik_mulai_at = now();
        $salinan->save();
        foreach ($product->media()->get() as $m) {
            $path = $m->path;
            if (! $m->is_legacy && \Illuminate\Support\Facades\Storage::disk('public')->exists($m->path)) {
                $path = 'produk/' . $product->store_id . '/' . \Illuminate\Support\Str::random(24)
                    . '.' . pathinfo($m->path, PATHINFO_EXTENSION);
                \Illuminate\Support\Facades\Storage::disk('public')->copy($m->path, $path);
            }
            \App\Models\ProductMedia::create([
                'product_id' => $salinan->id, 'store_id' => $salinan->store_id, 'type' => $m->type,
                'path' => $path, 'is_legacy' => $m->is_legacy, 'mime' => $m->mime, 'size' => $m->size,
                'sort_order' => $m->sort_order, 'is_primary' => $m->is_primary,
            ]);
        }
        \App\Support\MediaProduk::sinkronFotoUtama($salinan);
        return redirect('/katalog/' . $salinan->id . '/ubah')
            ->with('sukses', 'Salinan dibuat sebagai ' . $nama . ' dan masih nonaktif. Periksa harga dan stok, lalu aktifkan dari katalog.');
    }
    /** Aksi massal: aktif, nonaktif, arsip, pulihkan, kategori, ekspor terpilih. */
    public function bulk(Request $request) {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'aksi' => ['required', 'in:aktif,nonaktif,arsip,pulihkan,kategori,ekspor,ekspor-csv'],
            'kategori' => ['nullable', 'string', 'max:60'],
        ], ['ids.required' => 'Centang minimal satu produk dulu.']);
        $toko = $this->tokoAktif();
        $produk = Product::where('store_id', $toko->id)->whereIn('id', $data['ids'])->get();
        if ($produk->isEmpty()) return back()->with('gagal', 'Produk terpilih tidak ditemukan di tokomu.');
        if ($data['aksi'] === 'ekspor') return $this->xlsxProduk($produk, 'katalog-terpilih.xlsx');
        if ($data['aksi'] === 'ekspor-csv') return $this->csvProduk($produk, 'katalog-terpilih.csv');
        if ($data['aksi'] === 'kategori' && trim((string) ($data['kategori'] ?? '')) === '') {
            return back()->with('gagal', 'Isi nama kategori dulu untuk aksi massal kategori.');
        }
        foreach ($produk as $p) {
            $sebelum = \App\Support\KatalogPenjual::potret($p);
            match ($data['aksi']) {
                'aktif' => ($p->archived_at || $p->disembunyikan_admin_pada) ? null : $p->update(['is_active' => true]),
                'nonaktif' => $p->update(['is_active' => false]),
                'arsip' => $p->update(['is_active' => false, 'archived_at' => now()]),
                'pulihkan' => $p->disembunyikan_admin_pada ? null : $p->update(['is_active' => true, 'archived_at' => null]),
                'kategori' => $p->update(['category' => trim($data['kategori'])]),
            };
            \App\Support\KatalogPenjual::catatRiwayat($p->fresh(), $sebelum, 'bulk');
        }
        $label = ['aktif' => 'diaktifkan', 'nonaktif' => 'dinonaktifkan', 'arsip' => 'diarsipkan',
            'pulihkan' => 'dipulihkan dari arsip', 'kategori' => 'dipindah ke kategori ' . trim((string) ($data['kategori'] ?? ''))][$data['aksi']];
        return back()->with('sukses', $produk->count() . ' produk ' . $label . '.');
    }
    private function produkSaringan(Request $request) {
        $saring = [
            'q' => trim((string) $request->query('q', '')), 'status' => (string) $request->query('status', 'semua'),
            'kategori' => trim((string) $request->query('kategori', '')), 'stok' => (string) $request->query('stok', ''),
            'nego' => (string) $request->query('nego', ''), 'kesehatan' => '', 'urut' => 'nama',
        ];
        return $this->kueriKatalog($this->tokoAktif()->id, $saring)->orderBy('name')->get();
    }
    /** Ekspor Excel katalog sesuai saringan, hanya untuk penjual pemilik toko. */
    public function eksporXlsx(Request $request) {
        return $this->xlsxProduk($this->produkSaringan($request), 'katalog-lapakpilot.xlsx');
    }
    /** Ekspor CSV cadangan katalog, kepala kolom sama dengan format impor. */
    public function ekspor(Request $request) {
        return $this->csvProduk($this->produkSaringan($request), 'katalog-lapakpilot.csv');
    }
    public function templateCsv() {
        return \App\Support\EksporSpreadsheet::csv('template-impor-katalog.csv', self::kolomCsvProduk(), [
            ['Sepatu Contoh', 'Olahraga', 'Deskripsi bahan ukuran dan warna produk contoh', 150000, 120000, 90000, 10, 'ya', 'ya', 800],
            ['Produk Harga Pas', 'Fashion', 'Contoh produk tanpa nego harga lantai dikosongkan', 75000, null, 45000, 20, 'tidak', 'ya', 500],
        ]);
    }
    private static function kolomCsvProduk(): array {
        return [
            ['label' => 'nama', 'jenis' => 'teks'], ['label' => 'kategori', 'jenis' => 'teks'],
            ['label' => 'deskripsi', 'jenis' => 'teks'], ['label' => 'harga_jual', 'jenis' => 'angka'],
            ['label' => 'harga_lantai', 'jenis' => 'angka'], ['label' => 'harga_modal', 'jenis' => 'angka'],
            ['label' => 'stok', 'jenis' => 'angka'], ['label' => 'bisa_nego', 'jenis' => 'teks'],
            ['label' => 'aktif', 'jenis' => 'teks'], ['label' => 'berat_gram', 'jenis' => 'angka'],
        ];
    }
    private function barisProduk($produk): array {
        $bolehLantai = $this->bolehLantai();
        return collect($produk)->map(fn ($p) => [$p->name, $p->category, $p->description, (int) $p->price,
            $bolehLantai && ! empty($p->floor_price) ? (int) $p->floor_price : null,
            $bolehLantai && ! empty($p->cost_price) ? (int) $p->cost_price : null,
            (int) $p->stock, $p->negotiable ? 'ya' : 'tidak', $p->is_active ? 'ya' : 'tidak',
            $p->weight_gram !== null ? (int) $p->weight_gram : null])->all();
    }
    private function xlsxProduk($produk, string $namaBerkas) {
        $kolom = [
            ['label' => 'Nama Produk', 'jenis' => 'teks'], ['label' => 'Kategori', 'jenis' => 'teks'],
            ['label' => 'Deskripsi', 'jenis' => 'teks'], ['label' => 'Harga Jual (Rp)', 'jenis' => 'rp'],
            ['label' => 'Harga Lantai (Rp)', 'jenis' => 'rp'], ['label' => 'Harga Modal (Rp)', 'jenis' => 'rp'],
            ['label' => 'Stok', 'jenis' => 'angka'], ['label' => 'Bisa Nego', 'jenis' => 'teks'],
            ['label' => 'Aktif', 'jenis' => 'teks'], ['label' => 'Berat (gram)', 'jenis' => 'angka'],
        ];
        return \App\Support\EksporSpreadsheet::xlsx($namaBerkas, 'Katalog Produk', $kolom, $this->barisProduk($produk));
    }
    private function csvProduk($produk, string $namaBerkas) {
        return \App\Support\EksporSpreadsheet::csv($namaBerkas, self::kolomCsvProduk(), $this->barisProduk($produk));
    }
    /** Impor CSV dengan validasi per baris. Baris salah dilewati dan dilaporkan. */
    public function impor(Request $request) {
        $request->validate([
            'berkas' => ['required', 'file', 'mimes:csv,txt', 'max:1024'],
        ], [
            'berkas.required' => 'Pilih berkas CSV dulu. Unduh templatenya bila belum punya.',
            'berkas.mimes' => 'Berkas impor harus CSV.',
            'berkas.max' => 'Berkas impor maksimal 1 MB.',
        ]);
        $toko = $this->tokoAktif();
        $teks = file_get_contents($request->file('berkas')->getRealPath());
        $teks = preg_replace('/^\xEF\xBB\xBF/', '', (string) $teks);
        $baris = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $teks)), fn ($b) => $b !== ''));
        if (count($baris) < 2) return back()->with('gagal', 'CSV kosong atau hanya berisi kepala kolom. Pakai template impor katalog.');
        $pemisah = substr_count($baris[0], ';') > substr_count($baris[0], ',') ? ';' : ',';
        $kepala = array_map(fn ($h) => strtolower(trim($h)), str_getcsv($baris[0], $pemisah));
        $wajib = ['nama', 'harga_jual', 'stok'];
        foreach ($wajib as $kolom) {
            if (! in_array($kolom, $kepala, true)) {
                return back()->with('gagal', 'Kolom ' . $kolom . ' tidak ada di CSV. Unduh template impor katalog dan ikuti kepala kolomnya.');
            }
        }
        if (count($baris) - 1 > 200) return back()->with('gagal', 'Sekali impor maksimal 200 produk. Bagi berkasnya jadi beberapa bagian.');
        $berhasil = 0;
        $gagal = [];
        $namaAda = Product::where('store_id', $toko->id)->pluck('name')
            ->map(fn ($n) => strtolower(trim($n)))->all();
        foreach (array_slice($baris, 1) as $i => $isiBaris) {
            $no = $i + 2;
            $sel = str_getcsv($isiBaris, $pemisah);
            $r = [];
            foreach ($kepala as $j => $kolom) $r[$kolom] = trim((string) ($sel[$j] ?? ''));
            $nama = $r['nama'] ?? '';
            $harga = filter_var(str_replace(['.', ' '], '', $r['harga_jual'] ?? ''), FILTER_VALIDATE_INT);
            $lantaiMentah = str_replace(['.', ' '], '', $r['harga_lantai'] ?? '');
            $lantai = $lantaiMentah === '' ? null : filter_var($lantaiMentah, FILTER_VALIDATE_INT);
            $modalMentah = str_replace(['.', ' '], '', $r['harga_modal'] ?? '');
            $modal = $modalMentah === '' ? null : filter_var($modalMentah, FILTER_VALIDATE_INT);
            $stok = filter_var($r['stok'] ?? '', FILTER_VALIDATE_INT);
            $beratMentah = str_replace(['.', ' '], '', $r['berat_gram'] ?? '');
            $berat = $beratMentah === '' ? null : filter_var($beratMentah, FILTER_VALIDATE_INT);
            $nego = in_array(strtolower($r['bisa_nego'] ?? ''), ['ya', '1', 'true'], true);
            $aktif = ! in_array(strtolower($r['aktif'] ?? 'ya'), ['tidak', '0', 'false'], true);
            if ($nama === '' || mb_strlen($nama) > 120) { $gagal[] = "Baris $no: nama kosong atau lebih dari 120 karakter."; continue; }
            if (in_array(strtolower($nama), $namaAda, true)) { $gagal[] = "Baris $no: nama $nama sudah ada di katalog tokomu."; continue; }
            if ($harga === false || $harga < 1000) { $gagal[] = "Baris $no: harga_jual harus angka bulat minimal 1000."; continue; }
            if ($lantai === false || ($lantai !== null && ($lantai < 0 || $lantai > $harga))) { $gagal[] = "Baris $no: harga_lantai harus antara 0 dan harga_jual."; continue; }
            if ($modal === false || ($modal !== null && $modal < 0)) { $gagal[] = "Baris $no: harga_modal tidak boleh negatif."; continue; }
            if ($stok === false || $stok < 0) { $gagal[] = "Baris $no: stok harus angka bulat tidak negatif."; continue; }
            if ($berat === false || ($berat !== null && ($berat < 1 || $berat > 1000000))) { $gagal[] = "Baris $no: berat_gram harus angka bulat 1 sampai 1000000, atau kosongkan bila belum ditimbang."; continue; }
            if ($nego && empty($lantai)) { $gagal[] = "Baris $no: bisa_nego ya wajib mengisi harga_lantai."; continue; }
            if ($lantai !== null && $modal !== null && $lantai < $modal) { $gagal[] = "Baris $no: harga_lantai tidak boleh di bawah harga_modal."; continue; }
            Product::create([
                'store_id' => $toko->id, 'name' => $nama,
                'category' => ($r['kategori'] ?? '') !== '' ? mb_substr($r['kategori'], 0, 60) : null,
                'description' => ($r['deskripsi'] ?? '') !== '' ? mb_substr($r['deskripsi'], 0, 1200) : null,
                'price' => $harga, 'floor_price' => $lantai, 'cost_price' => $modal,
                'stock' => $stok, 'weight_gram' => $berat, 'negotiable' => $nego, 'is_active' => $aktif,
                'statistik_mulai_at' => now(),
            ]);
            $namaAda[] = strtolower($nama);
            $berhasil++;
        }
        $pesan = "Impor selesai: $berhasil produk masuk katalog.";
        if ($gagal) $pesan .= ' ' . count($gagal) . ' baris dilewati.';
        return back()->with('sukses', $pesan)->with('impor_gagal', array_slice($gagal, 0, 20));
    }
    /** Pratinjau persis yang dilihat pembeli, plus statistik dan riwayat untuk penjual. */
    public function pratinjau(Product $product) {
        $this->pastikanMilikToko($product);
        $product->load(['media', 'store']);
        $product->loadCount(['media', 'foto', 'reviews'])->loadAvg('reviews', 'rating');
        return view('katalog.pratinjau', [
            'title' => 'Pratinjau ' . $product->name, 'product' => $product,
            'kesehatan' => \App\Support\KatalogPenjual::kesehatan($product),
            'statistik' => \App\Support\KatalogPenjual::statistik([$product])[$product->id],
            'riwayat' => $product->history()->limit(30)->get(),
            'restock' => \App\Support\KatalogPenjual::usulRestock($product),
        ]);
    }
    public function rapikan(Product $product, \App\Services\Agent\Tools\RapikanKatalog $rapikan) {
        $this->pastikanMilikToko($product);
        if ($penolakan = \App\Support\BatasanNara::tolakDanAudit($this->tokoAktif(), 'katalog')) return back()->with('gagal', $penolakan);
        $r = $rapikan->usul($this->tokoAktif(), $product);
        return back()->with('sukses', $r['created']
            ? 'Usul deskripsi terstruktur untuk ' . $product->name . ' dibuat. Bandingkan dan putuskan di Antrean Persetujuan.'
            : 'Deskripsi ' . $product->name . ' sudah terstruktur atau usulnya sedang menunggu keputusan.');
    }
    private function validasi(Request $request, ?Product $produkLama = null): array {
        // Form menampilkan Rupiah berformat 140.000. Server menerima format
        // itu dan angka polos, lalu tetap memvalidasi integer rupiah.
        foreach (['price', 'cost_price', 'floor_price', 'stock', 'weight_gram'] as $kolom) {
            if (is_string($request->input($kolom))) {
                $request->merge([$kolom => str_replace(['Rp', '.', ' '], '', trim($request->input($kolom)))]);
            }
        }
        $storeId = $this->tokoAktif()->id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', function (string $attr, mixed $value, \Closure $fail) use ($storeId, $produkLama) {
                $duplikat = Product::where('store_id', $storeId)->where('is_active', true)
                    ->whereRaw('LOWER(name) = ?', [strtolower(trim((string) $value))])
                    ->when($produkLama, fn ($q) => $q->where('id', '!=', $produkLama->id))
                    ->exists();
                if ($duplikat) {
                    $fail('Nama produk ini sudah ada di katalog tokomu. Agen mencocokkan produk dari nama, jadi nama ganda membuatnya bingung memilih.');
                }
            }],
            'description' => ['nullable', 'string', 'max:1200'],
            'category' => ['nullable', 'string', 'max:60'],
            'panduan' => ['nullable', 'string', 'max:3000'],
            'info_penting' => ['nullable', 'string', 'max:3000'],
            'price' => ['required', 'integer', 'min:1000'],
            'cost_price' => ['nullable', 'integer', 'min:0'],
            'floor_price' => ['nullable', 'integer', 'min:0', 'lte:price'],
            'stock' => ['required', 'integer', 'min:0'],
            'weight_gram' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'name.max' => 'Nama produk maksimal 120 karakter.',
            'description.max' => 'Deskripsi maksimal 1200 karakter.',
            'price.required' => 'Harga jual wajib diisi.',
            'price.integer' => 'Harga jual harus berupa angka bulat rupiah, tanpa titik atau koma.',
            'price.min' => 'Harga jual minimal Rp1.000.',
            'cost_price.integer' => 'Harga modal harus berupa angka bulat rupiah.',
            'cost_price.min' => 'Harga modal tidak boleh negatif.',
            'floor_price.integer' => 'Harga lantai harus berupa angka bulat rupiah.',
            'floor_price.min' => 'Harga lantai tidak boleh negatif.',
            'floor_price.lte' => 'Harga lantai tidak boleh di atas harga jual.',
            'stock.required' => 'Stok wajib diisi.',
            'stock.integer' => 'Stok harus berupa angka bulat.',
            'stock.min' => 'Stok tidak boleh negatif.',
            'weight_gram.integer' => 'Berat harus angka bulat gram.',
            'weight_gram.min' => 'Berat minimal 1 gram. Kosongkan bila belum ditimbang.',
            'weight_gram.max' => 'Berat maksimal 1.000.000 gram per pcs.',
        ]);
        // Saklar pemilik: panduan dan info penting hanya tersimpan bila diaktifkan.
        if (! $request->boolean('pakai_panduan')) $data['panduan'] = null;
        if (! $request->boolean('pakai_info')) $data['info_penting'] = null;
        $data['category'] = filled($data['category'] ?? null) ? trim($data['category']) : null;
        // Harga lantai tetap tersimpan walau nego dimatikan, agen hanya menawar
        // bila negotiable aktif dan lantai tidak pernah dibuka ke pembeli.
        if (! $this->bolehLantai()) {
            // Staf katalog tidak melihat dan tidak mengubah lantai, modal, saklar nego.
            $data['floor_price'] = $produkLama?->floor_price;
            $data['cost_price'] = $produkLama?->cost_price;
            $data['negotiable'] = (bool) ($produkLama?->negotiable ?? false);
            if ($produkLama && $data['price'] < (int) $produkLama->floor_price) {
                throw ValidationException::withMessages(['price' =>
                    'Harga jual itu di bawah batas aman toko. Minta pemilik atau Admin yang mengubahnya.']);
            }
        } else {
            if (! empty($data['floor_price']) && ! empty($data['cost_price'])
                && (int) $data['floor_price'] < (int) $data['cost_price']) {
                throw ValidationException::withMessages(['floor_price' =>
                    'Harga lantai tidak boleh di bawah harga modal Rp' . number_format($data['cost_price'], 0, ',', '.') . '. Naikkan harga lantai agar nego tidak membuatmu rugi.']);
            }
            if ($request->boolean('negotiable') && empty($data['floor_price'])) {
                throw ValidationException::withMessages(['floor_price' =>
                    'Isi harga lantai dulu untuk mengaktifkan Bisa dinego.']);
            }
            $data['negotiable'] = $request->boolean('negotiable') && !empty($data['floor_price']);
        }
        $data['is_active'] = $request->boolean('is_active', true);
        if ($produkLama && $produkLama->disembunyikan_admin_pada) {
            $data['is_active'] = false;
        }
        return $data;
    }
}
