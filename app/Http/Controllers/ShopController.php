<?php
namespace App\Http\Controllers;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Services\Agent\AgentService;
use App\Support\RingkasanUlasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ShopController extends Controller {
    /** Keranjang lama akun penjual dibersihkan saat pratinjau, dengan pesan jujur sekali. */
    private function bersihkanKeranjangAkunPenjual(): void
    {
        if (! auth()->user()?->akunPenjual()) return;
        if (session('cart') || session('cart_pilih') || session('kupon_pilihan')) {
            session()->forget(['cart', 'cart_pilih', 'kupon_pilihan', 'kupon_pilihan_id', 'kupon_sumber']);
            session()->flash('gagal', 'Keranjang lama dibersihkan. Produk toko sendiri tidak bisa dibeli, dan akun penjual hanya bisa pratinjau beranda serta produk.');
        }
    }

    private function tolakAkunPenjual(): void
    {
        abort_if(auth()->user()?->akunPenjual(), 403,
            'Akun penjual tidak bisa melakukan aksi pembeli. Masuk akun pembeli untuk belanja.');
    }

    /** Saring produk ala marketplace: pencarian nama + kategori ikon (nego, harga pas, stok menipis, terlaris). */
    private function saringProduk(Request $request, $query): array {
        $q = trim((string) $request->query('q', ''));
        $kat = (string) $request->query('kategori', 'semua');
        // Etalase publik hanya produk aktif dari toko aktif yang belum
        // diarsipkan. Tanpa ini kartu produk toko nonaktif tampil di
        // beranda lalu berujung 404 saat diklik.
        $query->whereNull('archived_at')
            ->whereHas('store', fn ($t) => $t->where('is_active', true));
        if ($q !== '') {
            // Token warna dan jenis dari cari foto dicocokkan ke nama,
            // deskripsi, dan kategori toko. Bukan pengenalan gambar AI.
            // Wildcard LIKE dari pengguna di-escape supaya "%" atau "_"
            // tidak berubah jadi pencarian semua produk.
            foreach (array_filter(preg_split('/\s+/', strtolower($q))) as $token) {
                $pola = '%' . addcslashes($token, '\\%_') . '%';
                $query->where(fn ($x) => $x->where('name', 'like', $pola)
                    ->orWhere('description', 'like', $pola)
                    ->orWhereHas('store', fn ($t) => $t->where('category', 'like', $pola)));
            }
        }
        if ($kat === 'nego') {
            $query->where('negotiable', true);
        } elseif ($kat === 'pas') {
            $query->where('negotiable', false);
        } elseif ($kat === 'menipis') {
            $query->where('stock', '>', 0)->where('stock', '<=', 3);
        } elseif (in_array($kat, ['elektronik', 'fashion', 'olahraga', 'rumah-tangga'], true)) {
            // Kategori produk mengikuti kategori tokonya: klik Elektronik menampilkan barang elektronik.
            $namaKategori = ['elektronik' => 'Elektronik', 'fashion' => 'Fashion',
                'olahraga' => 'Olahraga', 'rumah-tangga' => 'Rumah Tangga'][$kat];
            $query->whereHas('store', fn ($s) => $s->where('category', $namaKategori));
        } elseif ($kat === 'laris') {
            // Sama dengan hitungan bar kategori: terlaris berarti pernah terjual.
            $query->where('sold_count', '>', 0);
        } else {
            $kat = 'semua';
        }
        // Safe mode dari Pengaturan: hanya produk yang masih berstok yang ditampilkan.
        if ($this->preferensi()['safe_mode']) {
            $query->where('stock', '>', 0);
        }
        return [$query, $q, $kat];
    }

    /** Rating dan hemat hanya untuk produk yang benar-benar tampil, bukan seluruh katalog. */
    private function kayaProduk($daftar)
    {
        $items = $daftar instanceof \Illuminate\Pagination\AbstractPaginator ? collect($daftar->items()) : collect($daftar);
        if ($items->isEmpty()) return $daftar;
        $hemat = Order::query()->join('products', 'products.id', '=', 'orders.product_id')
            ->whereIn('orders.product_id', $items->pluck('id'))
            ->where('orders.status', 'done')
            ->groupBy('orders.product_id')
            ->selectRaw('orders.product_id, AVG(CASE WHEN products.price * orders.qty > orders.final_price THEN products.price * orders.qty - orders.final_price ELSE 0 END) as hemat')
            ->pluck('hemat', 'orders.product_id');
        $items->each(function ($p) use ($hemat) {
            $p->rating_rata = ($p->reviews_count ?? 0) ? round((float) $p->reviews_avg_rating, 1) : null;
            $p->jumlah_ulasan = (int) ($p->reviews_count ?? 0);
            $p->hemat_nego = (int) round((float) ($hemat[$p->id] ?? 0));
        });
        return $daftar;
    }

    /** Tandai ulasan yang sudah dibantu pengguna dengan satu query, bukan satu per ulasan. */
    private function tandaiMembantu($ulasan): void
    {
        $milikSaya = auth()->check() && $ulasan->isNotEmpty()
            ? \App\Models\ReviewHelpful::where('user_id', auth()->id())
                ->whereIn('review_id', $ulasan->pluck('id'))->pluck('review_id')->flip()
            : collect();
        $ulasan->each(fn ($u) => $u->sayaMembantu = $milikSaya->has($u->id));
    }

    private function produkRingkas($query)
    {
        return $query->with('store:id,name,slug,city,category,is_active')
            ->withCount('reviews')->withAvg('reviews', 'rating');
    }

    /** Agregasi toko di SQL agar ribuan produk/ulasan tidak dimuat ke memori PHP. */
    private function queryTokoRingkas()
    {
        return Store::query()->where('stores.is_active', true)->with('pemilik')
            ->select('stores.*')
            ->selectRaw('(SELECT COUNT(*) FROM products WHERE products.store_id = stores.id AND products.is_active = 1 AND products.archived_at IS NULL) as jumlah_produk')
            ->selectRaw('(SELECT COALESCE(SUM(products.sold_count),0) FROM products WHERE products.store_id = stores.id AND products.is_active = 1 AND products.archived_at IS NULL) as total_terjual')
            ->selectRaw('(SELECT COUNT(*) FROM reviews JOIN products ON products.id = reviews.product_id WHERE products.store_id = stores.id AND products.is_active = 1 AND products.archived_at IS NULL AND reviews.disembunyikan_pada IS NULL) as jumlah_ulasan')
            ->selectRaw('(SELECT AVG(reviews.rating) FROM reviews JOIN products ON products.id = reviews.product_id WHERE products.store_id = stores.id AND products.is_active = 1 AND products.archived_at IS NULL AND reviews.disembunyikan_pada IS NULL) as rating')
            ->selectRaw('(SELECT COALESCE(MAX(products.negotiable),0) FROM products WHERE products.store_id = stores.id AND products.is_active = 1 AND products.archived_at IS NULL) as bisa_nego')
            ->selectRaw('(SELECT COUNT(*) FROM toko_diikuti JOIN users ON users.id = toko_diikuti.user_id WHERE toko_diikuti.store_id = stores.id AND users.role <> \'seller\') as jumlah_pengikut')
            ->selectRaw("(SELECT p2.image FROM products p2 WHERE p2.store_id = stores.id AND p2.is_active = 1 AND p2.archived_at IS NULL AND p2.image IS NOT NULL AND p2.image <> '' ORDER BY p2.sold_count DESC, p2.id LIMIT 1) as sampul");
    }

    private function rapikanToko($daftar)
    {
        return collect($daftar)->each(function ($s) {
            // SUM DISTINCT di atas hanya pengaman join ulasan; nilai pasti dihitung subquery terpisah di pemanggil bila perlu urut.
            $s->jumlah_produk = (int) $s->jumlah_produk;
            $s->jumlah_ulasan = (int) $s->jumlah_ulasan;
            $s->jumlah_pengikut = (int) $s->jumlah_pengikut;
            $s->rating = $s->jumlah_ulasan ? round((float) $s->rating, 1) : null;
            $s->bisa_nego = (bool) $s->bisa_nego;
            if ($s->sampul && ! \App\Support\MediaProduk::tampil($s->sampul)) $s->sampul = null;
        });
    }

    public function index(Request $request) {
        $this->bersihkanKeranjangAkunPenjual();
        $urut = in_array($request->query('urut'), ['harga-rendah', 'rating'], true) ? $request->query('urut') : 'terlaris';
        [$query, $q, $kat] = $this->saringProduk($request,
            $this->produkRingkas(Product::query())->where('is_active', true));
        if ($urut === 'harga-rendah') $query->orderBy('price')->orderByDesc('sold_count');
        elseif ($urut === 'rating') $query->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count')->orderByDesc('sold_count');
        else $query->orderByDesc('sold_count')->orderBy('name');
        $products = $this->kayaProduk($query->paginate(24)->withQueryString());

        $hitung = Product::where('is_active', true)->whereNull('archived_at')
            ->whereHas('store', fn ($t) => $t->where('is_active', true))->selectRaw(
            'COUNT(*) as semua, SUM(CASE WHEN negotiable = 1 THEN 1 ELSE 0 END) as nego, ' .
            'SUM(CASE WHEN negotiable = 0 THEN 1 ELSE 0 END) as pas, ' .
            'SUM(CASE WHEN stock BETWEEN 1 AND 3 THEN 1 ELSE 0 END) as menipis, ' .
            'SUM(CASE WHEN sold_count > 0 THEN 1 ELSE 0 END) as laris')->first();
        $stores = $this->rapikanToko($this->queryTokoRingkas()->orderByDesc('total_terjual')->limit(8)->get());
        $grup = fn ($nego) => $this->kayaProduk($this->produkRingkas(Product::query())
            ->where('is_active', true)->whereNull('archived_at')
            ->whereHas('store', fn ($t) => $t->where('is_active', true))
            ->when($nego, fn ($x) => $x->where('negotiable', true))
            ->orderByDesc('sold_count')->limit(10)->get());
        $user = auth()->user();
        $hematSaya = $user ? (int) Order::query()->join('products', 'products.id', '=', 'orders.product_id')
            ->where('orders.user_id', $user->id)->where('orders.status', 'done')
            ->sum(DB::raw('CASE WHEN products.price * orders.qty > orders.final_price THEN products.price * orders.qty - orders.final_price ELSE 0 END')) : 0;
        $saranProduk = Product::where('is_active', true)->whereNull('archived_at')
            ->whereHas('store', fn ($t) => $t->where('is_active', true))
            ->orderByDesc('sold_count')->limit(30)->get(['id', 'name']);
        $saranToko = Store::where('is_active', true)->orderBy('name')->limit(30)->get(['name', 'slug', 'city']);
        return view('shop.index', ['store' => null, 'products' => $products, 'q' => $q, 'kategori' => $kat,
            'stores' => $stores, 'hematSaya' => $hematSaya, 'urut' => $urut,
            'diikuti' => auth()->check() ? \App\Models\TokoDiikuti::pengikutSah()->where('user_id', auth()->id())->pluck('store_id')->all() : [],
            'hitungBar' => ['semua' => (int) $hitung->semua, 'nego' => (int) $hitung->nego, 'pas' => (int) $hitung->pas,
                'menipis' => (int) $hitung->menipis, 'laris' => (int) $hitung->laris],
            // Saat mencari/menyaring, grup rekomendasi umum disembunyikan
            // supaya hasil saringan tidak tercampur produk yang tidak cocok.
            'grupNego' => ($q === '' && $kat === 'semua') ? $grup(true) : collect(),
            'grupLaris' => ($q === '' && $kat === 'semua') ? $grup(false) : collect(),
            'saranCari' => $saranProduk->map(fn ($p) => ['label' => $p->name, 'jenis' => 'Produk', 'url' => '/toko/produk/' . $p->id])
                ->concat($saranToko->map(fn ($t) => ['label' => $t->name, 'jenis' => 'Toko · ' . $t->city, 'url' => '/toko/' . $t->slug]))->values(),
            'kataPopuler' => $saranProduk->take(5)->pluck('name')]);
    }

    public function semuaToko(Request $request) {
        $this->bersihkanKeranjangAkunPenjual();
        $q = trim((string) $request->query('q', ''));
        $kategori = (string) $request->query('kategori', 'semua');
        $kota = (string) $request->query('kota', 'semua');
        $urut = (string) $request->query('urut', 'terlaris');
        $polaToko = '%' . addcslashes(strtolower($q), '\\%_') . '%';
        $query = $this->queryTokoRingkas()
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('stores.name', 'like', $polaToko)
                ->orWhere('stores.category', 'like', $polaToko)->orWhere('stores.city', 'like', $polaToko)))
            ->when($kategori !== 'semua', fn ($x) => $x->where('stores.category', $kategori))
            ->when($kota !== 'semua', fn ($x) => $x->where('stores.city', $kota));
        if ($urut === 'rating') $query->orderByDesc('rating')->orderByDesc('jumlah_ulasan');
        else $query->orderByDesc('total_terjual');
        $toko = $query->paginate(24)->withQueryString();
        $this->rapikanToko($toko->items());
        return view('shop.semua-toko', ['toko' => $toko, 'q' => $q, 'kategori' => $kategori, 'kota' => $kota, 'urut' => $urut,
            'daftarKategori' => Store::where('is_active', true)->distinct()->orderBy('category')->pluck('category'),
            'daftarKota' => Store::where('is_active', true)->distinct()->orderBy('city')->pluck('city'),
            'diikuti' => auth()->check() ? \App\Models\TokoDiikuti::pengikutSah()->where('user_id', auth()->id())->pluck('store_id')->all() : []]);
    }

    public function storefront(Request $request, Store $store) {
        $store->loadMissing('pemilik');
        $this->bersihkanKeranjangAkunPenjual();
        abort_unless($store->is_active, 404);
        [$queryProduk, $q, $kat] = $this->saringProduk($request,
            $this->produkRingkas($store->products())->where('is_active', true));
        $products = $this->kayaProduk($queryProduk->orderByDesc('sold_count')->orderBy('name')->paginate(24)->withQueryString());
        // Tetangga toko cukup tiga query terindeks nama, bukan memuat semua toko.
        $jumlahToko = Store::where('is_active', true)->count();
        $sebelum = fn ($x) => $x->where('name', '<', $store->name)
            ->orWhere(fn ($y) => $y->where('name', $store->name)->where('id', '<', $store->id));
        $sesudah = fn ($x) => $x->where('name', '>', $store->name)
            ->orWhere(fn ($y) => $y->where('name', $store->name)->where('id', '>', $store->id));
        $tokoSebelum = $jumlahToko > 1 ? (Store::where('is_active', true)->where($sebelum)
            ->orderByDesc('name')->orderByDesc('id')->first(['id', 'name', 'slug'])
            ?? Store::where('is_active', true)->orderByDesc('name')->orderByDesc('id')->first(['id', 'name', 'slug'])) : null;
        $tokoSesudah = $jumlahToko > 1 ? (Store::where('is_active', true)->where($sesudah)
            ->orderBy('name')->orderBy('id')->first(['id', 'name', 'slug'])
            ?? Store::where('is_active', true)->orderBy('name')->orderBy('id')->first(['id', 'name', 'slug'])) : null;
        $posisiToko = Store::where('is_active', true)->where($sebelum)->count() + 1;
        return view('shop.store', ['store' => $store, 'products' => $products, 'q' => $q, 'kategori' => $kat,
            'tokoSebelum' => $tokoSebelum,
            'tokoSesudah' => $tokoSesudah,
            'posisiToko' => $posisiToko, 'jumlahToko' => $jumlahToko,
            'diikuti' => auth()->check() && ! auth()->user()->akunPenjual()
                && \App\Models\TokoDiikuti::pengikutSah()->where('user_id', auth()->id())->where('store_id', $store->id)->exists(),
            'tokoSendiri' => auth()->user()?->pemilikToko($store) ?? false,
            'akunPenjual' => auth()->user()?->akunPenjual() ?? false,
            'pengikut' => \App\Models\TokoDiikuti::pengikutSah()->where('store_id', $store->id)->count()]);
    }

    public function product(Product $product) {
        $product->loadMissing('store.pemilik');
        $this->bersihkanKeranjangAkunPenjual();
        abort_unless($product->is_active && ! $product->archived_at && $product->store?->is_active, 404);
        if (! auth()->user()?->akunPenjual()) \App\Models\ProductEvent::catat($product, 'view');
        $lainnya = $product->store->products()->where('is_active', true)->whereNull('archived_at')
            ->whereKeyNot($product->id)->orderByDesc('sold_count')->limit(6)->get();
        $ulasan = $product->reviews()->withCount('helpfuls')->latest()->get();
        $this->tandaiMembantu($ulasan);
        $diWishlist = false; $peringatanAktif = false; $pantauHarga = null;
        if (auth()->check() && ! auth()->user()->akunPenjual()) {
            \App\Models\DilihatProduk::updateOrCreate(
                ['user_id' => auth()->id(), 'product_id' => $product->id], ['dilihat_pada' => now()]);
            $diWishlist = \App\Models\Wishlist::where('user_id', auth()->id())->where('product_id', $product->id)->exists();
            $peringatanAktif = \App\Models\PeringatanProduk::where('user_id', auth()->id())
                ->where('product_id', $product->id)->where('aktif', true)->exists();
            $pantauHarga = \App\Support\PantauHarga::untukProduk(auth()->user(), $product);
        }
        $luarToko = Product::with('store')->where('is_active', true)->whereNull('archived_at')
            ->whereHas('store', fn ($t) => $t->where('is_active', true))->where('stock', '>', 0)
            ->where('store_id', '!=', $product->store_id)
            ->orderByDesc('sold_count')->limit(24)->get()
            ->sortByDesc(fn ($x) => $x->store->category === $product->store->category ? 1 : 0)
            ->take(12)->values();
        $bandingDetail = Product::with('store')->withCount('reviews')->withAvg('reviews', 'rating')
            ->where('is_active', true)->whereNull('archived_at')
            ->whereHas('store', fn ($t) => $t->where('is_active', true))->whereKeyNot($product->id)
            ->where(fn ($q) => $q->where('store_id', $product->store_id)
                ->orWhereHas('store', fn ($x) => $x->where('category', $product->store->category)))
            ->orderByRaw('ABS(CAST(price AS SIGNED) - ?)', [$product->price])->orderByDesc('sold_count')->limit(3)->get()
            ->each(fn ($x) => $x->rating_rata = $x->reviews_count ? round((float) $x->reviews_avg_rating, 1) : null);
        $product->load('media');
        $product->setRelation('reviews', $ulasan);
        $product->rating_rata = $ulasan->isNotEmpty() ? round($ulasan->avg('rating'), 1) : null;
        return view('shop.product', ['store' => $product->store, 'product' => $product, 'lainnya' => $lainnya, 'luarToko' => $luarToko,
            'bandingDetail' => $bandingDetail,
            'diikutiToko' => auth()->check() && ! auth()->user()->akunPenjual()
                && \App\Models\TokoDiikuti::pengikutSah()->where('user_id', auth()->id())->where('store_id', $product->store_id)->exists(),
            'tokoSendiri' => auth()->user()?->pemilikToko($product->store_id) ?? false,
            'akunPenjual' => auth()->user()?->akunPenjual() ?? false,
            'diWishlist' => $diWishlist, 'peringatanAktif' => $peringatanAktif, 'pantauHarga' => $pantauHarga,
            'ulasan' => $ulasan, 'rataUlasan' => $ulasan->isNotEmpty() ? round($ulasan->avg('rating'), 1) : null,
            'ringkasanUlasan' => RingkasanUlasan::ringkasan($ulasan), 'chipUlasan' => RingkasanUlasan::kataKunci($ulasan)]);
    }

    /** Kabari saya: peringatan harga turun atau stok kembali, dicek saat halaman notifikasi dibuka. */
    public function kabari(Product $product) {
        $this->tolakAkunPenjual();
        abort_unless($product->is_active && ! $product->archived_at && $product->store?->is_active, 404);
        if (auth()->user()?->pemilikToko($product->store_id)) {
            \App\Models\PeringatanProduk::where('user_id', auth()->id())->where('product_id', $product->id)->delete();
            abort(403, 'Pemilik tidak bisa membuat peringatan pembeli untuk produk toko sendiri.');
        }
        $jenis = $product->stock < 1 ? 'stok' : 'harga';
        \App\Models\PeringatanProduk::updateOrCreate(
            ['user_id' => auth()->id(), 'product_id' => $product->id, 'jenis' => $jenis],
            ['harga_awal' => $product->price, 'stok_awal' => $product->stock, 'aktif' => true]);
        return back()->with('sukses', $jenis === 'stok'
            ? 'Siap, kamu akan dikabari di Notifikasi saat stok ' . $product->name . ' kembali.'
            : 'Siap, kamu akan dikabari di Notifikasi saat harga ' . $product->name . ' turun dari Rp' . number_format($product->price, 0, ',', '.') . '.');
    }
    public function wishlistToggle(Product $product) {
        $this->tolakAkunPenjual();
        if (auth()->user()?->pemilikToko($product->store_id)) {
            \App\Models\Wishlist::where('user_id', auth()->id())->where('product_id', $product->id)->delete();
            abort(403, 'Pemilik tidak bisa memasukkan produk toko sendiri ke wishlist.');
        }
        $ada = \App\Models\Wishlist::where('user_id', auth()->id())->where('product_id', $product->id)->first();
        if ($ada) { $ada->delete(); return back()->with('sukses', $product->name . ' dihapus dari wishlist.'); }
        abort_unless($product->is_active && ! $product->archived_at && $product->store?->is_active, 404);
        \App\Models\Wishlist::create(['user_id' => auth()->id(), 'product_id' => $product->id]);
        return back()->with('sukses', $product->name . ' masuk wishlist.');
    }
    public function wishlist() {
        $daftarWishlist = \App\Models\Wishlist::with('product.store')->where('user_id', auth()->id())->latest()->get();
        $daftarWishlist->filter(fn ($w) => $w->product && auth()->user()?->pemilikToko($w->product->store_id))
            ->each(fn ($w) => $w->delete());
        $wishlist = $daftarWishlist->pluck('product')->filter()
            ->filter(fn ($p) => $p->is_active && ! $p->archived_at && $p->store?->is_active)
            ->reject(fn ($p) => auth()->user()?->pemilikToko($p->store_id))->values();
        $terakhir = \App\Models\DilihatProduk::with('product.store')->where('user_id', auth()->id())
            ->orderByDesc('dilihat_pada')->limit(12)->get()->pluck('product')->filter()
            ->filter(fn ($p) => $p->is_active && ! $p->archived_at && $p->store?->is_active)
            ->reject(fn ($p) => auth()->user()?->pemilikToko($p->store_id))->values();
        return view('shop.wishlist', ['store' => null, 'wishlist' => $wishlist, 'terakhir' => $terakhir]);
    }
    /** Bandingkan dua produk pilihan dari katalog. */
    public function bandingkan(Request $request) {
        $ids = array_slice(array_map('intval', (array) $request->query('ids', [])), 0, 2);
        $produk = Product::with('store')->withCount('reviews')->withAvg('reviews', 'rating')
            ->whereIn('id', $ids)->where('is_active', true)->whereNull('archived_at')
            ->whereHas('store', fn ($t) => $t->where('is_active', true))->get()
            ->sortBy(fn ($x) => array_search($x->id, $ids))->values();
        $kota = auth()->user()?->city;
        $baris = $produk->map(fn ($x) => ['produk' => $x,
            'rating' => $x->reviews_count ? round((float) $x->reviews_avg_rating, 1) : null,
            'jumlahUlasan' => (int) $x->reviews_count,
            'ongkir' => ($hitung = \App\Support\OngkirToko::hitung($x->store,
                [['product' => $x, 'qty' => 1, 'total' => (int) $x->price]], $kota))['fee'],
            'ongkirLabel' => $kota ? $hitung['label'] : 'perkiraan luar kota (isi kotamu untuk ongkir pasti)']);
        return view('shop.bandingkan', ['store' => null, 'baris' => $baris]);
    }
    /** Chat penjual langsung untuk komplain, terpisah dari chat agen nego. */
    public function chatPenjual(\App\Models\Order $order) {
        $this->tolakAkunPenjual();
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        abort_if(auth()->user()?->pemilikToko($order->store_id), 403, 'Ini pesanan dari toko kamu sendiri.');
        $conv = Conversation::firstOrCreate(
            ['store_id' => $order->store_id, 'user_id' => auth()->id(), 'channel' => 'penjual', 'product_id' => $order->product_id],
            ['buyer_name' => auth()->user()->name, 'status' => 'owner']);
        if ($conv->status === 'agent') $conv->update(['status' => 'owner']);
        return redirect('/toko/chat/' . $conv->id);
    }
    public function simpanAlamat(Request $request) {
        $data = $request->validate(['label' => 'required|string|max:30', 'kota' => 'required|string|max:60',
            'provinsi' => 'nullable|string|max:80',
            'alamat' => 'required|string|max:300', 'utama' => 'nullable|boolean']);
        if (! empty($data['utama'])) \App\Models\Alamat::where('user_id', auth()->id())->update(['utama' => false]);
        \App\Models\Alamat::create($data + ['user_id' => auth()->id(), 'utama' => ! empty($data['utama'])]);
        return back()->with('sukses', 'Alamat ' . $data['label'] . ' tersimpan.');
    }
    public function hapusAlamat(\App\Models\Alamat $alamat) {
        abort_unless($alamat->user_id === auth()->id(), 403);
        $alamat->delete();
        return back()->with('sukses', 'Alamat dihapus.');
    }
    public function utamaAlamat(\App\Models\Alamat $alamat) {
        abort_unless($alamat->user_id === auth()->id(), 403);
        \App\Models\Alamat::where('user_id', auth()->id())->update(['utama' => false]);
        $alamat->update(['utama' => true]);
        auth()->user()->update(['city' => $alamat->kota, 'address' => $alamat->alamat]);
        return back()->with('sukses', 'Alamat ' . $alamat->label . ' jadi alamat utama.');
    }
    public function ubahAlamat(Request $request, \App\Models\Alamat $alamat) {
        abort_unless($alamat->user_id === auth()->id(), 403);
        $data = $request->validate(['label' => 'required|string|max:30', 'kota' => 'required|string|max:60',
            'provinsi' => 'nullable|string|max:80',
            'alamat' => 'required|string|max:300']);
        $alamat->update($data);
        if ($alamat->utama) auth()->user()->update(['city' => $alamat->kota, 'address' => $alamat->alamat]);
        return back()->with('sukses', 'Alamat ' . $alamat->label . ' diperbarui.');
    }
    /** Halaman semua ulasan produk: filter bintang, kata kunci, foto, dan urutan. */
    public function ulasanProduk(Request $request, Product $product) {
        abort_unless($product->is_active && ! $product->archived_at && $product->store?->is_active, 404);
        $rating = $request->query('rating');
        $rating = in_array((string) $rating, ['1','2','3','4','5'], true) ? (int) $rating : null;
        $kata = RingkasanUlasan::labelValid($request->query('kata'));
        $denganFoto = $request->boolean('foto');
        $urut = in_array($request->query('urut'), ['terbaru', 'membantu', 'rating'], true) ? $request->query('urut') : 'terbaru';
        $semua = $product->reviews()->withCount('helpfuls')->latest()->get();
        $this->tandaiMembantu($semua);
        $ulasan = $semua
            ->when($rating, fn ($c) => $c->where('rating', $rating))
            ->when($kata, fn ($c) => $c->filter(fn ($u) => RingkasanUlasan::cocokKataKunci($u, $kata)))
            ->when($denganFoto, fn ($c) => $c->filter(fn ($u) => ! empty($u->foto)))
            ->values();
        $ulasan = match ($urut) {
            'membantu' => $ulasan->sortByDesc(fn ($u) => [$u->helpfuls_count, $u->created_at->timestamp])->values(),
            'rating' => $ulasan->sortByDesc(fn ($u) => [$u->rating, $u->created_at->timestamp])->values(),
            default => $ulasan,
        };
        return view('shop.ulasan', ['store' => $product->store, 'product' => $product, 'ulasan' => $ulasan,
            'rating' => $rating, 'kata' => $kata, 'denganFoto' => $denganFoto, 'urut' => $urut,
            'total' => $semua->count(), 'totalFoto' => $semua->filter(fn ($u) => ! empty($u->foto))->count(),
            'rataUlasan' => $semua->isNotEmpty() ? round($semua->avg('rating'), 1) : null,
            'ringkasanUlasan' => RingkasanUlasan::ringkasan($semua),
            'chipUlasan' => RingkasanUlasan::kataKunci($semua),
            'hitung' => $semua->countBy('rating')]);
    }
    /** Tandai ulasan membantu, satu akun satu suara, bisa dibatalkan. */
    public function ulasanMembantu(\App\Models\Review $review) {
        $this->tolakAkunPenjual();
        $review->loadMissing('product.store');
        abort_unless(! $review->disembunyikan_pada && $review->product?->is_active
            && ! $review->product?->archived_at && $review->product?->store?->is_active, 404);
        if (auth()->user()?->pemilikToko($review->product?->store_id)) {
            \App\Models\ReviewHelpful::where('review_id', $review->id)->where('user_id', auth()->id())->delete();
            abort(403, 'Pemilik tidak bisa menandai ulasan produk toko sendiri sebagai membantu.');
        }
        if ((int) ($review->user_id ?? 0) === (int) auth()->id()) {
            \App\Models\ReviewHelpful::where('review_id', $review->id)->where('user_id', auth()->id())->delete();
            abort(403, 'Ulasan sendiri tidak bisa ditandai membantu.');
        }
        $ada = \App\Models\ReviewHelpful::where('review_id', $review->id)->where('user_id', auth()->id())->first();
        if ($ada) { $ada->delete(); return back()->with('sukses', 'Tanda membantu dibatalkan.'); }
        \App\Models\ReviewHelpful::create(['review_id' => $review->id, 'user_id' => auth()->id()]);
        return back()->with('sukses', 'Terima kasih, ulasan ditandai membantu.');
    }
    public function startChat(Request $request, AgentService $agent) {
        $this->tolakAkunPenjual();
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:60'],
            'product_id' => ['nullable', 'integer'],
            'pesan_awal' => ['nullable', 'string', 'max:300'],
        ]);
        // Chat dilayani agen toko pemilik produk; tanpa produk, pakai toko pertama.
        $produkChat = !empty($data['product_id']) ? Product::with('store')->find($data['product_id']) : null;
        if (!empty($data['product_id'])) {
            abort_unless($produkChat && $produkChat->is_active && ! $produkChat->archived_at && $produkChat->store?->is_active, 404);
            abort_if(auth()->user()?->pemilikToko($produkChat->store_id), 403, 'Pemilik tidak bisa menawar produk toko sendiri.');
        }
        if ($produkChat) \App\Models\ProductEvent::catat($produkChat, 'chat');
        $tokoChat = $produkChat?->store_id ?? Store::where('is_active', true)->orderBy('id')->value('id');
        abort_unless($tokoChat, 404, 'Belum ada toko yang buka untuk diajak chat.');
        $conv = Conversation::create(['store_id' => $tokoChat,
            'user_id' => auth()->id(),
            'buyer_name' => $data['buyer_name'], 'product_id' => $data['product_id'] ?? null, 'status' => 'agent']);
        session(['buyer_name' => $data['buyer_name']]);
        if (!empty($data['pesan_awal'])) $agent->handle($conv, $data['pesan_awal']);
        return redirect('/toko/chat/' . $conv->id);
    }
    public function chat(Conversation $conversation) {
        // Hanya pemilik percakapan; data lama tanpa user_id tidak dibuka ke akun mana pun.
        abort_unless($conversation->user_id !== null && $conversation->user_id === auth()->id(), 403);
        \App\Support\DealKedaluwarsa::cek(auth()->id(), $conversation->id);
        $deal = Order::with('product')->where('conversation_id', $conversation->id)
            ->whereNotNull('deal_expires_at')->latest('id')->first();
        return view('shop.chat', ['store' => $conversation->store, 'conversation' => $conversation,
            'messages' => $conversation->messages()->orderBy('id')->get(), 'deal' => $deal,
            'pantauHarga' => $conversation->product
                ? \App\Support\PantauHarga::untukProduk(auth()->user(), $conversation->product) : null]);
    }
    /** Metode pembayaran terakhir yang benar-benar pernah dipakai pembeli. */
    private function metodePembayaranTerakhir(?int $userId): ?string {
        if (! $userId) return null;
        return Order::where('user_id', $userId)
            ->whereNotNull('payment_method')
            ->whereNotNull('deal_checkout_at')
            ->latest('id')
            ->value('payment_method');
    }
    /**
     * Snapshot alamat pengiriman untuk pesanan. Kode pos dan patokan
     * opsional ikut tersimpan, tanpa kolom baru dan tanpa melebihi
     * batas shipping_address yang sudah ada.
     */
    private function alamatPengiriman(string $alamat, ?string $kota, ?string $provinsi,
        ?string $kodePos, ?string $patokan): string
    {
        $bagian = [trim($alamat)];
        foreach ([$kota, $provinsi] as $wilayah) {
            $wilayah = trim((string) $wilayah);
            if ($wilayah !== '' && stripos($bagian[0], $wilayah) === false) {
                $bagian[] = $wilayah;
            }
        }
        $kodePos = trim((string) $kodePos);
        if ($kodePos !== '' && strpos($bagian[0], $kodePos) === false) {
            $bagian[] = $kodePos;
        }
        $hasil = implode(', ', array_filter($bagian));
        $patokan = trim((string) $patokan);
        if ($patokan !== '') {
            $tambahan = ' Patokan: ' . $patokan;
            $sisa = 300 - mb_strlen($hasil);
            if ($sisa > 12) {
                $hasil .= mb_substr($tambahan, 0, $sisa);
            }
        }
        return mb_substr($hasil, 0, 300);
    }

    /** Checkout khusus pesanan deal: harga deal terkunci, manusia menekan bayar. */
    public function dealCheckoutForm(\App\Models\Order $order) {
        $this->tolakAkunPenjual();
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        abort_if(auth()->user()?->pemilikToko($order->store_id), 403, 'Pemilik tidak bisa checkout produk toko sendiri.');
        \App\Support\DealKedaluwarsa::cek(auth()->id());
        $order->refresh()->load(['product', 'store']);
        if ($order->status === 'waiting_approval') return redirect('/toko/chat/' . $order->conversation_id)
            ->with('gagal', 'Deal masih menunggu persetujuan toko. Bar Beli muncul sesudah toko menyetujui.');
        if ($order->status !== 'created' || $order->deal_checkout_at) return redirect('/toko/pesanan/' . $order->id)
            ->with('gagal', $order->status === 'cancelled'
                ? 'Harga deal sudah kedaluwarsa, harga kembali normal. Nego lagi untuk harga baru.'
                : 'Pesanan ini sudah checkout.');
        $user = auth()->user();
        $alamats = \App\Models\Alamat::where('user_id', $user->id)->orderByDesc('utama')->get();
        $utama = $alamats->firstWhere('utama', true) ?? $alamats->first();
        $rincian = \App\Support\OngkirToko::hitung($order->store,
            [['product' => $order->product, 'qty' => (int) $order->qty, 'total' => (int) $order->final_price]],
            $utama?->kota ?? $user?->city, $utama?->provinsi);
        return view('shop.deal-checkout', ['store' => null, 'o' => $order, 'profil' => $user,
            'ongkir' => $rincian['fee'], 'rincianOngkir' => $rincian, 'alamatUtama' => $utama,
            'alamats' => $alamats, 'metodeTerakhir' => $this->metodePembayaranTerakhir($user->id)]);
    }
    /** Pratinjau ongkir deal saat kota, provinsi, alamat, atau kurir berubah. */
    public function pratinjauOngkirDeal(Request $request, \App\Models\Order $order) {
        $this->tolakAkunPenjual();
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        $data = $request->validate([
            'kota' => ['nullable', 'string', 'max:80'],
            'provinsi' => ['nullable', 'string', 'max:80'],
            'alamat_id' => ['nullable', 'integer'],
            'kurir' => ['nullable', 'string', 'max:60'],
        ]);
        $alamatPilih = (! empty($data['alamat_id']))
            ? \App\Models\Alamat::where('user_id', auth()->id())->find($data['alamat_id']) : null;
        $order->load(['product', 'store.zonaOngkir']);
        $rincian = \App\Support\OngkirToko::hitung($order->store,
            [['product' => $order->product, 'qty' => (int) $order->qty, 'total' => (int) $order->final_price]],
            $alamatPilih?->kota ?? ($data['kota'] ?? null) ?? auth()->user()?->city,
            $alamatPilih?->provinsi ?? ($data['provinsi'] ?? null),
            $data['kurir'] ?? null);
        return response()->json([
            'fee' => $rincian['fee'], 'label' => $rincian['label'],
            'berat_gram' => $rincian['berat_gram'], 'kg_ditagih' => $rincian['kg_ditagih'],
            'zona' => $rincian['zona'], 'kurir' => $rincian['kurir'],
            'total' => (int) $order->final_price + $rincian['fee'],
        ]);
    }

    public function dealCheckout(Request $request, \App\Models\Order $order) {
        $this->tolakAkunPenjual();
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        abort_if(auth()->user()?->pemilikToko($order->store_id), 403, 'Pemilik tidak bisa checkout produk toko sendiri.');
        \App\Support\DealKedaluwarsa::cek(auth()->id());
        $data = $request->validate(['buyer_name' => 'required|string|max:60', 'alamat' => 'required|string|max:300',
            'alamat_id' => 'nullable|integer', 'kota' => 'nullable|string|max:80',
            'provinsi' => 'nullable|string|max:80', 'kode_pos' => ['nullable', 'digits:5'],
            'patokan' => 'nullable|string|max:100', 'kurir' => 'nullable|string|max:60',
            'metode' => 'required|in:cod,qris_manual,ewallet_gopay,ewallet_ovo,ewallet_dana,ewallet_shopeepay,ewallet_linkaja,va_bca,va_mandiri,va_bri,va_bni,va_bsi,va_permata']);
        if ($data['metode'] === 'qris_manual' && ! \App\Support\PembayaranQris::qrisSiap($order->store)) {
            return back()->withInput()->with('gagal', 'QRIS manual toko ini belum aktif. Pilih metode lain atau chat penjual.');
        }
        $berhasil = DB::transaction(function () use ($order, $data) {
            $o = \App\Models\Order::whereKey($order->id)->lockForUpdate()->first();
            if ($o) {
                // Kunci toko agar kode unik QRIS tidak kembar dengan checkout lain.
                \App\Models\Store::whereKey($o->store_id)->lockForUpdate()->first(['id']);
            }
            if (! $o || $o->user_id !== auth()->id() || $o->status !== 'created' || $o->deal_checkout_at) {
                return false;
            }
            if ($o->deal_expires_at && $o->deal_expires_at->isPast()) {
                return false;
            }
            $alamatPilih = (! empty($data['alamat_id']))
                ? \App\Models\Alamat::where('user_id', auth()->id())->find($data['alamat_id']) : null;
            $pengguna = auth()->user();
            // Ongkir deal dihitung ulang di dalam transaksi dari produk dan
            // toko segar, kota dari alamat pilihan atau isian pembeli.
            $o->load(['product', 'store.zonaOngkir']);
            if (! $o->product?->is_active || $o->product?->archived_at
                || ! empty($o->product?->disembunyikan_admin_pada) || ! $o->store?->is_active) {
                return false;
            }
            $rincian = \App\Support\OngkirToko::hitung($o->store,
                [['product' => $o->product, 'qty' => (int) $o->qty, 'total' => (int) $o->final_price]],
                $alamatPilih?->kota ?? ($data['kota'] ?? null) ?? $pengguna?->city,
                $alamatPilih?->provinsi ?? ($data['provinsi'] ?? null),
                $data['kurir'] ?? null);
            $ongkir = (int) $rincian['fee'];
            $dasar = (int) $o->final_price + $ongkir;
            $kode = $data['metode'] === 'qris_manual'
                ? \App\Support\PembayaranQris::kodeUnikBaru($o->store_id, $dasar) : null;
            if ($data['metode'] === 'qris_manual' && $kode === null) return false;
            $o->update([
                'buyer_name' => $data['buyer_name'],
                'deal_checkout_at' => now(),
                'shipping_address' => $this->alamatPengiriman(
                    $alamatPilih ? $alamatPilih->alamat : $data['alamat'],
                    $alamatPilih?->kota ?? ($data['kota'] ?? null),
                    $alamatPilih?->provinsi ?? ($data['provinsi'] ?? null),
                    $data['kode_pos'] ?? null, $data['patokan'] ?? null),
                'status' => in_array($data['metode'], ['cod', 'qris_manual'], true) ? 'created' : 'paid',
                'payment_method' => $data['metode'],
                'shipping_fee' => $ongkir,
                'shipping_weight_gram' => $rincian['berat_gram'],
                'shipping_zone' => $rincian['zona'],
                'shipping_detail' => \App\Support\OngkirToko::snapshot($rincian),
                'courier' => $rincian['kurir'] ?? $o->courier,
                'payment_unique_code' => $kode,
                'payment_total' => $dasar + (int) $kode,
                'payment_status' => $data['metode'] === 'qris_manual' ? 'menunggu_bayar'
                    : ($data['metode'] === 'cod' ? 'bayar_di_tempat' : null),
            ]);
            return true;
        });
        abort_unless($berhasil, 403, 'Deal sudah kedaluwarsa, dibatalkan, atau sudah checkout.');
        $order->refresh();
        return redirect('/toko/pesanan/' . $order->id)->with('sukses',
            'Checkout deal berhasil di harga Rp' . number_format($order->final_price, 0, ',', '.') . '. '
            . ($order->payment_method === 'qris_manual'
                ? 'Pindai QRIS toko dan bayar nominal persis Rp' . number_format($order->payment_total, 0, ',', '.') . ' termasuk kode unik, lalu unggah bukti bayar di halaman ini.'
                : 'Pembayaran simulasi demo, petunjuk dikirim sesudah pesanan dibuat.'));
    }
    public function send(Request $request, Conversation $conversation, AgentService $agent) {
        $this->tolakAkunPenjual();
        abort_unless($conversation->user_id !== null && $conversation->user_id === auth()->id(), 403);
        abort_if($conversation->channel !== 'penjual' && auth()->user()?->pemilikToko($conversation->store_id),
            403, 'Pemilik tidak bisa menawar produk toko sendiri.');
        \App\Support\DealKedaluwarsa::cek(auth()->id(), $conversation->id);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        $menungguNego = \App\Models\NegoLanjutan::where('conversation_id', $conversation->id)->where('status', 'pending')->exists();
        if ($menungguNego && $conversation->channel !== 'penjual') {
            Message::create(['conversation_id' => $conversation->id, 'sender' => 'buyer', 'body' => $data['body']]);
            Message::create(['conversation_id' => $conversation->id, 'sender' => 'system',
                'body' => 'Pengajuan lanjut nego masih menunggu persetujuan penjual. Agen belum membuka nego lagi sampai penjual menyetujui di menu Nego Lanjutan.']);
            return back();
        }
        if ($conversation->status === 'agent') {
            $agent->handle($conversation, $data['body']);
        } else {
            Message::create(['conversation_id' => $conversation->id, 'sender' => 'buyer', 'body' => $data['body']]);
        }
        return back();
    }
    /** Kueri riwayat milik pembeli: terikat akun bila masuk, selain itu cocok nama sesi. */
    private function milikPembeli($query, ?string $nama) {
        $user = auth()->user();
        return $query->where(function ($q) use ($user, $nama) {
            // Login: murni user_id, nama sama tidak lagi mencampur riwayat antar akun.
            if ($user) { $q->where('user_id', $user->id); return; }
            // Tamu tidak boleh membuka record lama hanya dengan menebak
            // nama sesi: nama bukan bukti kepemilikan.
            $q->whereRaw('1 = 0');
        });
    }

    public function orders(Request $request) {
        \App\Support\DealKedaluwarsa::cek(auth()->id());
        $nama = $request->query('nama', session('buyer_name'));
        $status = $request->query('status');
        $cari = trim((string) $request->query('q', ''));
        $urut = (string) $request->query('urut', 'terbaru');
        $tokoId = (int) $request->query('toko', 0);
        $semua = $this->milikPembeli(Order::with(['product', 'store']), auth()->check() ? null : $nama)->latest()->get();
        $orders = $semua
            ->when(in_array($status, ['waiting_approval', 'created', 'paid', 'packed', 'shipped', 'done', 'cancelled'], true),
                fn ($c) => $c->where('status', $status))
            ->when($tokoId > 0, fn ($c) => $c->where('store_id', $tokoId))
            ->when($cari !== '', fn ($c) => $c->filter(fn ($o) => str_contains(strtolower(
                ($o->product->name ?? '') . ' ' . ($o->store->name ?? '') . ' #' . $o->id . ' ' . $o->id), strtolower($cari))));
        $orders = match ($urut) {
            'terlama' => $orders->sortBy('created_at'),
            'total' => $orders->sortByDesc('final_price'),
            default => $orders->sortByDesc('created_at'),
        };
        return view('shop.orders', ['store' => null, 'orders' => $orders->values(), 'status' => $status,
            'nama' => auth()->user()?->name ?? $nama, 'q' => $cari, 'urut' => $urut, 'tokoId' => $tokoId,
            'hitungStatus' => $semua->countBy('status'), 'totalSemua' => $semua->count(),
            'daftarToko' => $semua->pluck('store')->filter()->unique('id')->sortBy('name')->values()]);
    }

    public function orderDetail(\App\Models\Order $order) {
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        $order->load(['product', 'store', 'conversation.messages', 'pengajuanRefund', 'peristiwaPengiriman']);
        $ulasanSaya = \App\Models\Review::where('order_id', $order->id)->first()
            ?? \App\Models\Review::where('user_id', auth()->id())->where('product_id', $order->product_id)
                ->whereNull('order_id')->latest()->first();
        // Rekomendasi menyesuaikan barang yang dibeli: toko dan kategori sama
        // didahulukan, lalu harga terdekat, baru terlaris.
        $hargaAcuan = $order->product->price ?? 0;
        $rekomendasi = \App\Models\Product::with('store')
            ->join('stores', 'stores.id', '=', 'products.store_id')
            ->where('products.is_active', true)->whereNull('products.archived_at')
            ->where('stores.is_active', true)->where('products.stock', '>', 0)
            ->where('products.id', '!=', $order->product_id)
            ->orderByRaw('CASE WHEN products.store_id = ? THEN 0 ELSE 1 END', [$order->store_id])
            ->orderByRaw('CASE WHEN stores.category = ? THEN 0 ELSE 1 END', [$order->store->category ?? ''])
            ->orderByRaw('ABS(CAST(products.price AS SIGNED) - ?)', [$hargaAcuan])
            ->orderByDesc('products.sold_count')
            ->select('products.*')->limit(4)->get();
        return view('shop.order-detail', ['store' => null, 'o' => $order, 'rekomendasi' => $rekomendasi, 'ulasanSaya' => $ulasanSaya,
            'lacak' => \App\Support\LacakPengiriman::buat($order, auth()->user()?->city)]);
    }

    public function orderInvoice(\App\Models\Order $order) {
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        $order->load(['product', 'store']);
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('shop.invoice', ['o' => $order])->download('invoice-pesanan-' . $order->id . '.pdf');
    }

    public function orderReview(Request $request, \App\Models\Order $order) {
        $this->tolakAkunPenjual();
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        abort_if(auth()->user()?->pemilikToko($order->store_id), 403, 'Pemilik tidak bisa mengulas produk toko sendiri.');
        abort_unless($order->status === 'done' && $order->product_id, 403);
        $sudah = \App\Models\Review::where('order_id', $order->id)->exists()
            || \App\Models\Review::where('user_id', auth()->id())->where('product_id', $order->product_id)->whereNull('order_id')->exists();
        if ($sudah) return back()->with('gagal', 'Ulasan untuk pesanan ini sudah terkirim dan hanya bisa dikirim satu kali.');
        $data = $request->validate(['rating' => 'required|integer|min:1|max:5', 'body' => 'required|string|max:500',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048']);
        $foto = $request->hasFile('foto') ? $request->file('foto')->store('ulasan', 'public') : null;
        $dibuat = DB::transaction(function () use ($order, $data, $foto) {
            \App\Models\Order::whereKey($order->id)->lockForUpdate()->first();
            if (\App\Models\Review::where('order_id', $order->id)->exists()) return false;
            \App\Models\Review::create(['product_id' => $order->product_id, 'user_id' => auth()->id(), 'order_id' => $order->id,
                'buyer_name' => auth()->user()->name, 'rating' => $data['rating'], 'body' => $data['body'], 'foto' => $foto]);
            return true;
        });
        if (! $dibuat) return back()->with('gagal', 'Ulasan untuk pesanan ini sudah terkirim dan hanya bisa dikirim satu kali.');
        return back()->with('sukses', 'Ulasanmu terkirim. Terima kasih.');
    }

    public function orderCancel(\App\Models\Order $order) {
        $this->tolakAkunPenjual();
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        abort_if(auth()->user()?->pemilikToko($order->store_id), 403, 'Pemilik tidak bisa membatalkan pesanan toko sendiri lewat akun pembeli.');
        abort_unless($order->status === 'created', 403);
        // Kunci baris dan cek ulang di dalam transaksi: klik ganda atau
        // balapan dengan kedaluwarsa deal tidak mengembalikan stok dua kali.
        $terhalang = false;
        DB::transaction(function () use ($order, &$terhalang) {
            $o = \App\Models\Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $o || $o->user_id !== auth()->id() || $o->status !== 'created') return;
            if ($o->payment_method === 'qris_manual' && ($o->payment_proof_path
                || in_array($o->payment_status, ['menunggu_verifikasi', 'terverifikasi', 'ditolak'], true))) {
                $terhalang = true; return;
            }
            $o->update(['status' => 'cancelled']);
            \App\Support\KuponPromo::pulihkanKuota($o);
            $produk = $o->product_id ? Product::whereKey($o->product_id)->lockForUpdate()->first() : null;
            if ($produk) {
                $produk->increment('stock', $o->qty);
                $produk->decrement('sold_count', min($o->qty, max(0, $produk->sold_count)));
            }
        });
        if ($terhalang) return back()->with('gagal', 'Pesanan QRIS yang buktinya sudah diunggah tidak bisa dibatalkan sendiri supaya danamu tidak hilang. Chat penjual atau ajukan refund sesudah pembayaran terverifikasi.');
        return back()->with('sukses', 'Pesanan dibatalkan dan stok dikembalikan.');
    }

    /** Isi keranjang dari sesi: [product_id => qty] beserta produk dan subtotalnya. */
    private function isiKeranjang(bool $hanyaDipilih = false, bool $sertakanTokoSendiri = false): array {
        if (auth()->user()?->akunPenjual()) {
            session()->forget(['cart', 'cart_pilih', 'kupon_pilihan', 'kupon_pilihan_id', 'kupon_sumber']);
            return [[], 0];
        }
        $cart = session('cart', []);
        $pilih = session('cart_pilih');
        $items = [];
        $subtotal = 0;
        $cartBersih = $cart;
        foreach ($cart as $pid => $qty) {
            $p = Product::with('store')->find($pid);
            // Hanya barang yang benar benar bisa dibeli sekarang: produk
            // dan toko aktif, belum diarsipkan, stok masih ada. Sisanya
            // dibersihkan dari sesi supaya checkout tidak gagal belakangan.
            if (! $p || ! $p->is_active || $p->archived_at || ! $p->store?->is_active || $p->stock < 1) {
                unset($cartBersih[$pid]);
                continue;
            }
            if (! $sertakanTokoSendiri && auth()->user()?->pemilikToko($p->store_id)) {
                unset($cartBersih[$pid]);
                continue;
            }
            // Qty sesi tidak dipercaya: jepit ke 1..stok server.
            $qty = max(1, min((int) $qty, (int) $p->stock));
            $cartBersih[$pid] = $qty;
            $dipilih = $pilih === null || in_array((int) $pid, array_map('intval', (array) $pilih), true);
            if ($hanyaDipilih && ! $dipilih) continue;
            $items[] = ['product' => $p, 'qty' => $qty, 'total' => $p->price * $qty, 'dipilih' => $dipilih];
            if ($dipilih) $subtotal += $p->price * $qty;
        }
        if ($cartBersih !== $cart) {
            session(['cart' => $cartBersih]);
            if (is_array($pilih)) {
                session(['cart_pilih' => array_values(array_filter(
                    array_map('intval', $pilih),
                    fn ($id) => array_key_exists($id, $cartBersih) || array_key_exists((string) $id, $cartBersih)
                ))]);
            }
        }
        return [$items, $subtotal];
    }

    private function tolakProdukTokoSendiri(Product $product): void
    {
        abort_if(auth()->user()?->akunPenjual(), 403,
            'Akun penjual tidak bisa membeli produk toko mana pun. Masuk akun pembeli untuk belanja.');
    }

    public function pilihKeranjang(Request $request) {
        $this->tolakAkunPenjual();
        $diKeranjang = array_map('intval', array_keys((array) session('cart', [])));
        $pilih = array_values(array_intersect(
            array_map('intval', (array) $request->input('pilih', [])), $diKeranjang));
        session(['cart_pilih' => $pilih]);
        return back();
    }

    public function cart() {
        [$items, $subtotal] = $this->isiKeranjang();
        return view('shop.cart', ['store' => null, 'items' => $items, 'subtotal' => $subtotal]);
    }

    /** Qty panel varian wajib bilangan bulat 1 sampai stok, desimal ditolak. */
    private function qtyValid(\Illuminate\Http\Request $request, Product $product): int {
        $data = $request->validate([
            'qty' => ['sometimes', 'integer', 'min:1', 'max:' . $product->stock],
        ], [
            'qty.integer' => 'Jumlah harus bilangan bulat, tidak boleh desimal.',
            'qty.min' => 'Jumlah minimal 1.',
            'qty.max' => 'Jumlah tidak boleh melebihi stok ' . $product->stock . '.',
        ]);
        return (int) ($data['qty'] ?? 1);
    }

    public function addToCart(\Illuminate\Http\Request $request, Product $product) {
        $this->tolakProdukTokoSendiri($product);
        if (! $product->is_active || $product->archived_at || ! $product->store?->is_active) {
            return back()->with('gagal', $product->name . ' sedang tidak dijual.');
        }
        if ($product->stock < 1) {
            return back()->with('gagal', 'Stok ' . $product->name . ' sedang habis. Chat agen untuk kabar restock.');
        }
        $cart = session('cart', []);
        $qty = $this->qtyValid($request, $product);
        $cart[$product->id] = min(($cart[$product->id] ?? 0) + $qty, max($product->stock, 1));
        session(['cart' => $cart]);
        // Barang yang baru ditambah ikut terpilih, walau sebelumnya
        // pembeli melepas centang semua isi keranjang.
        if (is_array(session('cart_pilih'))) {
            session(['cart_pilih' => array_values(array_unique(
                array_merge(array_map('intval', session('cart_pilih')), [$product->id])))]);
        }
        \App\Models\ProductEvent::catat($product, 'cart', $qty);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'total' => array_sum($cart), 'pesan' => $product->name . ' ditambahkan ke keranjang']);
        }
        return back()->with('sukses', $product->name . ' masuk keranjang.');
    }

    // Beli langsung: masuk keranjang lalu lompat ke checkout.
    public function beliLangsung(\Illuminate\Http\Request $request, Product $product) {
        $this->tolakProdukTokoSendiri($product);
        if (! $product->is_active || $product->archived_at || ! $product->store?->is_active) {
            return back()->with('gagal', $product->name . ' sedang tidak dijual.');
        }
        if ($product->stock < 1) {
            return back()->with('gagal', 'Stok ' . $product->name . ' sedang habis. Chat agen untuk kabar restock.');
        }
        $cart = session('cart', []);
        $qty = $this->qtyValid($request, $product);
        $cart[$product->id] = min(($cart[$product->id] ?? 0) + $qty, max($product->stock, 1));
        // Beli langsung hanya barang ini yang dicentang. Tanpa ini
        // checkout bisa berisi barang lain yang terpilih sebelumnya,
        // atau kosong bila barang ini belum terpilih.
        session(['cart' => $cart, 'cart_pilih' => [$product->id]]);
        \App\Models\ProductEvent::catat($product, 'cart', $qty);
        return redirect('/toko/checkout');
    }

    public function updateCart(Request $request) {
        $this->tolakAkunPenjual();
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'aksi' => ['required', 'in:tambah,kurang,hapus'],
        ]);
        $cart = session('cart', []);
        $pid = (int) $data['product_id'];
        if ($data['aksi'] === 'hapus') {
            unset($cart[$pid]);
        } elseif (! array_key_exists($pid, $cart) && ! array_key_exists((string) $pid, $cart)) {
            // Tambah/kurang hanya untuk barang yang sudah di keranjang,
            // bukan jalan memasukkan produk habis atau nonaktif.
        } elseif ($data['aksi'] === 'tambah') {
            $p = Product::with('store')->find($pid);
            if ($p) $this->tolakProdukTokoSendiri($p);
            if (! $p || ! $p->is_active || $p->archived_at || ! $p->store?->is_active || $p->stock < 1) {
                unset($cart[$pid]);
            } else {
                $cart[$pid] = min(((int) ($cart[$pid] ?? $cart[(string) $pid] ?? 0)) + 1, (int) $p->stock);
            }
        } else {
            $cart[$pid] = ((int) ($cart[$pid] ?? $cart[(string) $pid] ?? 1)) - 1;
            if ($cart[$pid] <= 0) unset($cart[$pid]);
        }
        session(['cart' => $cart]);
        return back();
    }

    /**
     * Ongkir per toko dari mesin server: mode flat lama atau berat dan zona.
     * Berat keranjang per toko, zona dari kota dan provinsi alamat pembeli,
     * kurir pilihan divalidasi terhadap pengaturan toko itu sendiri.
     */
    private function ongkirPerToko(array $items, ?string $kotaPembeli, ?string $tujuan,
        ?string $provinsiPembeli = null, array $kurirPerToko = []): array {
        $perToko = [];
        foreach (collect($items)->groupBy(fn ($it) => $it['product']->store_id) as $storeId => $grup) {
            $toko = $grup->first()['product']->store;
            if (! $toko) continue;
            $hasil = \App\Support\OngkirToko::hitung($toko, $grup->values()->all(),
                $kotaPembeli, $provinsiPembeli, $kurirPerToko[$storeId] ?? null, $tujuan);
            if ($kotaPembeli && $hasil['mode'] === 'flat') {
                $hasil['label'] .= ' (otomatis dari kotamu)';
            }
            $perToko[$toko->id] = $hasil;
        }
        return $perToko;
    }

    /** Ongkir per toko untuk evaluasi kupon, selalu dari server. */
    private function ongkirUntukKupon(array $items, ?string $tujuan = null,
        ?string $kota = null, ?string $provinsi = null, array $kurirPerToko = []): array {
        $user = auth()->user();
        $utama = $user ? \App\Models\Alamat::where('user_id', $user->id)
            ->orderByDesc('utama')->first() : null;
        return $this->ongkirPerToko($items, $kota ?? $utama?->kota ?? $user?->city,
            $tujuan, $provinsi ?? $utama?->provinsi, $kurirPerToko);
    }

    /** Pratinjau ongkir checkout saat kota, provinsi, alamat, atau kurir berubah. */
    public function pratinjauOngkir(Request $request) {
        $this->tolakAkunPenjual();
        $data = $request->validate([
            'kota' => ['nullable', 'string', 'max:80'],
            'provinsi' => ['nullable', 'string', 'max:80'],
            'alamat_id' => ['nullable', 'integer'],
            'tujuan' => ['nullable', 'in:semarang,luar'],
            'kurir' => ['nullable', 'array'],
            'kurir.*' => ['nullable', 'string', 'max:60'],
            'kupon' => ['nullable', 'string', 'max:30'],
            'checkout_token' => ['nullable', 'string', 'max:60'],
        ]);
        [$items, $subtotal] = $this->isiKeranjang(true);
        $user = auth()->user();
        $alamatPilih = (! empty($data['alamat_id']) && $user)
            ? \App\Models\Alamat::where('user_id', $user->id)->find($data['alamat_id']) : null;
        $kota = $alamatPilih?->kota ?? ($data['kota'] ?? null) ?? $user?->city;
        $provinsi = $alamatPilih?->provinsi ?? ($data['provinsi'] ?? null);
        $ongkir = $this->ongkirPerToko($items, $kota, $data['tujuan'] ?? null, $provinsi,
            array_map(fn ($v) => $v ?: null, (array) ($data['kurir'] ?? [])));
        $diskonKupon = null;
        if (! empty($data['kupon'])) {
            $evaluasi = $this->evaluasiRedeemKupon($data['kupon'], $items,
                (int) session('kupon_pilihan_id', 0) ?: null, $data['tujuan'] ?? null,
                $kota, $provinsi, (array) ($data['kurir'] ?? []));
            $diskonKupon = $evaluasi['ok'] ? (int) $evaluasi['diskon'] : 0;
        }
        return response()->json([
            'subtotal' => $subtotal,
            'total_ongkir' => array_sum(array_column($ongkir, 'fee')),
            'diskon_kupon' => $diskonKupon,
            'per_toko' => collect($ongkir)->map(fn ($o) => [
                'store_id' => $o['toko']->id, 'nama_toko' => $o['toko']->name,
                'fee' => $o['fee'], 'label' => $o['label'], 'mode' => $o['mode'],
                'zona' => $o['zona'], 'berat_gram' => $o['berat_gram'],
                'kg_ditagih' => $o['kg_ditagih'], 'kurir' => $o['kurir'],
                'gratis_ambang' => $o['gratis_ambang'],
            ])->values(),
        ]);
    }

    /** Catat kupon dilihat sekali per sesi per kupon, statistik jujur. */
    private function catatKuponDilihat($kupons): void {
        $sudah = session('kupon_dilihat_ids', []);
        foreach ($kupons as $k) {
            if (in_array($k->id, $sudah, true)) continue;
            \App\Models\KuponEvent::catat($k, 'dilihat', auth()->id());
            $sudah[] = $k->id;
        }
        session(['kupon_dilihat_ids' => $sudah]);
    }

    /** Evaluasi redeem satu kode terhadap keranjang terpilih, semua angka dari server. */
    private function evaluasiRedeemKupon(string $kode, array $items, ?int $kuponIdPilihan = null, ?string $tujuan = null,
        ?string $kota = null, ?string $provinsi = null, array $kurirPerToko = []): array {
        $kode = strtoupper(trim($kode));
        $semua = \App\Models\Kupon::with(['store', 'product'])->where('kode', $kode)->get();
        if ($semua->isEmpty()) return ['ok' => false, 'pesan' => 'Kode kupon ' . $kode . ' tidak ditemukan. Periksa lagi tulisannya ya.'];
        if ($kuponIdPilihan) {
            $khusus = $semua->firstWhere('id', $kuponIdPilihan);
            if ($khusus) $semua = collect([$khusus]);
        }
        $ongkir = $this->ongkirUntukKupon($items, $tujuan, $kota, $provinsi, $kurirPerToko);
        if ($items === []) {
            $berlaku = $semua->filter(fn ($k) => $k->berlaku())->values();
            if ($berlaku->isEmpty()) {
                $k = $semua->first();
                $cek = \App\Support\KuponPromo::evaluasi($k, [['product' => (object) ['id' => 0, 'store_id' => $k->store_id, 'category' => $k->kategori, 'price' => 0, 'store' => $k->store], 'qty' => 0, 'total' => 0]], auth()->id(), 0);
                return ['ok' => false, 'pesan' => $cek['alasan'] ?? ('Kupon ' . $kode . ' sudah tidak aktif.')];
            }
            if ($berlaku->count() > 1) return ['ok' => false, 'pesan' => 'Kode ' . $kode . ' dipakai lebih dari satu toko. Pilih kuponnya dari daftar di bawah supaya tokonya jelas.'];
            $k = $berlaku->first();
            [$cocok, $alasan] = \App\Support\KuponPromo::targetCocok($k, auth()->id());
            if (! $cocok) return ['ok' => false, 'pesan' => $alasan];
            if ($k->kuota_per_pembeli !== null && \App\Support\KuponPromo::pakaiOleh($k, auth()->id()) >= $k->kuota_per_pembeli) {
                return ['ok' => false, 'pesan' => 'Kupon ' . $kode . ' sudah kamu pakai ' . $k->kuota_per_pembeli . ' kali, batas per pembeli tercapai.'];
            }
            return ['ok' => true, 'kupon' => $k, 'diskon' => 0, 'alokasi' => [],
                'pesan' => 'Kupon ' . $k->kode . ' dari ' . ($k->store?->name ?? 'LapakPilot') . ' (' . $k->jenisLabel() . ') berhasil di-redeem dan sedang dipakai. Syarat: ' . $k->syaratTeks() . '.'];
        }
        $hasil = $semua->map(function ($k) use ($items, $ongkir) {
            $cek = \App\Support\KuponPromo::evaluasi($k, $items, auth()->id(), (int) ($ongkir[$k->store_id]['fee'] ?? 0));
            return ['kupon' => $k] + $cek;
        });
        $layak = $hasil->filter(fn ($h) => $h['ok'])->sortByDesc('diskon')->values();
        if ($layak->isNotEmpty()) {
            $pilih = $layak->first();
            return ['ok' => true, 'kupon' => $pilih['kupon'], 'diskon' => $pilih['diskon'], 'alokasi' => $pilih['alokasi'],
                'pesan' => 'Kupon ' . $pilih['kupon']->kode . ' dari ' . ($pilih['kupon']->store?->name ?? 'LapakPilot') . ' (' . $pilih['kupon']->jenisLabel() . ') berhasil di-redeem. Hemat Rp' . number_format($pilih['diskon'], 0, ',', '.') . ' untuk keranjang ini.'];
        }
        // Alasan paling relevan: kupon yang tokonya ada di keranjang dulu.
        $diKeranjang = $hasil->first(fn ($h) => collect($items)->contains(fn ($it) => (int) $it['product']->store_id === (int) $h['kupon']->store_id));
        return ['ok' => false, 'pesan' => ($diKeranjang ?? $hasil->first())['alasan']];
    }

    /** Daftar kupon aktif untuk checkout: kelayakan dan potongan dihitung server dari isi keranjang. */
    private function daftarKuponCheckout(array $items): array {
        $ongkir = $this->ongkirUntukKupon($items);
        $kupons = \App\Models\Kupon::with(['store', 'product'])->berlaku()
            ->where(fn ($q) => $q->whereNull('store_id')
                ->orWhereHas('store', fn ($t) => $t->where('is_active', true)))->get();
        $this->catatKuponDilihat($kupons);
        return $kupons->map(function ($k) use ($items, $ongkir) {
                $cek = \App\Support\KuponPromo::evaluasi($k, $items, auth()->id(), (int) ($ongkir[$k->store_id]['fee'] ?? 0));
                return ['kupon' => $k, 'bisa' => $cek['ok'], 'diskon' => $cek['diskon'], 'alasan' => $cek['alasan']];
            })
            ->sortByDesc(fn ($d) => [$d['bisa'] ? 1 : 0, $d['diskon']])
            ->values()->all();
    }

    public function checkoutForm() {
        $this->tolakAkunPenjual();
        [$items, $subtotal] = $this->isiKeranjang(true);
        if ($items === []) {
            [$semuaItem] = $this->isiKeranjang();
            return redirect('/toko/keranjang')->with('gagal', $semuaItem === []
                ? 'Keranjang masih kosong. Tambahkan produk dulu sebelum checkout.'
                : 'Belum ada barang yang dicentang untuk checkout. Centang dulu barangnya di keranjang.');
        }
        $storesToko = collect($items)->pluck('product.store')->filter()->unique('id')->values();
        $user = auth()->user();
        $alamats = $user ? \App\Models\Alamat::where('user_id', $user->id)->orderByDesc('utama')->get() : collect();
        $alamatUtama = $alamats->firstWhere('utama', true) ?? $alamats->first();
        $kotaAwal = $alamatUtama?->kota ?? $user?->city;
        $ongkirAuto = $kotaAwal ? $this->ongkirPerToko($items, $kotaAwal, null, $alamatUtama?->provinsi) : null;
        session(['checkout_token' => \Illuminate\Support\Str::random(40)]);
        $daftarKupon = $this->daftarKuponCheckout($items);
        $kodeTerpilih = strtoupper(trim((string) session('_old_input.kupon', session('kupon_pilihan', ''))));
        $idTerpilih = (int) session('kupon_pilihan_id', 0);
        $kuponTerpilih = collect($daftarKupon)->first(fn ($d) => $d['bisa'] && ($idTerpilih ? $d['kupon']->id === $idTerpilih : $d['kupon']->kode === $kodeTerpilih));
        return view('shop.checkout', ['store' => null, 'items' => $items, 'subtotal' => $subtotal, 'storesToko' => $storesToko,
            'profil' => $user, 'ongkirAuto' => $ongkirAuto, 'alamatUtama' => $alamatUtama,
            'daftarKupon' => $daftarKupon, 'kuponTerpilih' => $kuponTerpilih,
            'alamats' => $alamats, 'metodeTerakhir' => $this->metodePembayaranTerakhir($user?->id),
            'qrisSiap' => $storesToko->isNotEmpty() && $storesToko->every(fn ($t) => \App\Support\PembayaranQris::qrisSiap($t))]);
    }

    public function checkout(Request $request) {
        $this->tolakAkunPenjual();
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:60'],
            'alamat' => ['required', 'string', 'max:300'],
            'tujuan' => ['nullable', 'in:semarang,luar'],
            'alamat_id' => ['nullable', 'integer'],
            'kota' => ['nullable', 'string', 'max:80'],
            'provinsi' => ['nullable', 'string', 'max:80'],
            'kode_pos' => ['nullable', 'digits:5'],
            'patokan' => ['nullable', 'string', 'max:100'],
            'kurir' => ['nullable', 'array'],
            'kurir.*' => ['nullable', 'string', 'max:60'],
            'kupon' => ['nullable', 'string', 'max:30'],
            'checkout_token' => ['nullable', 'string', 'max:60'],
            'metode' => ['required', 'in:cod,qris_manual,ewallet_gopay,ewallet_ovo,ewallet_dana,ewallet_shopeepay,ewallet_linkaja,va_bca,va_mandiri,va_bri,va_bni,va_bsi,va_permata'],
        ]);
        if (! session('checkout_token') || ! hash_equals((string) session('checkout_token'), (string) ($data['checkout_token'] ?? ''))) {
            return redirect('/toko/checkout')->with('gagal', 'Checkout ini sudah terkirim atau kedaluwarsa. Periksa Pesanan Saya, jangan kirim dua kali.');
        }
        // Token baru hangus sesudah pesanan benar benar dibuat. Bila kupon,
        // QRIS, atau stok gagal, pembeli bisa memperbaiki lalu kirim ulang
        // dari form yang sama tanpa token mati.
        [$items] = $this->isiKeranjang(true, true);
        if ($items === []) return redirect('/toko/keranjang');
        foreach ($items as $it) $this->tolakProdukTokoSendiri($it['product']);
        $user = auth()->user();
        $alamatPilih = (! empty($data['alamat_id']) && $user)
            ? \App\Models\Alamat::where('user_id', $user->id)->find($data['alamat_id']) : null;
        $kotaTujuan = $alamatPilih?->kota ?? ($data['kota'] ?? null) ?? $user?->city;
        $provinsiTujuan = $alamatPilih?->provinsi ?? ($data['provinsi'] ?? null);
        $data['alamat'] = $this->alamatPengiriman(
            $alamatPilih ? $alamatPilih->alamat : $data['alamat'],
            $kotaTujuan, $provinsiTujuan,
            $data['kode_pos'] ?? null, $data['patokan'] ?? null);
        $kurirPerToko = array_map(fn ($v) => $v ?: null, (array) ($data['kurir'] ?? []));
        $kupon = null;
        if (! empty($data['kupon'])) {
            $idPilihan = (int) session('kupon_pilihan_id', 0);
            $evaluasi = $this->evaluasiRedeemKupon($data['kupon'], $items, $idPilihan ?: null, $data['tujuan'] ?? null,
                $kotaTujuan, $provinsiTujuan, $kurirPerToko);
            if (! $evaluasi['ok']) return back()->withInput()->with('gagal', $evaluasi['pesan']);
            $kupon = $evaluasi['kupon'];
        }
        if ($data['metode'] === 'qris_manual') {
            foreach (collect($items)->pluck('product.store')->unique('id') as $tokoQris) {
                if (! \App\Support\PembayaranQris::qrisSiap($tokoQris)) {
                    return back()->withInput()->with('gagal',
                        'QRIS manual ' . $tokoQris->name . ' belum aktif, jadi checkout QRIS belum bisa untuk toko itu. Pilih metode lain.');
                }
            }
        }
        $ongkir = $this->ongkirPerToko($items, $kotaTujuan, $data['tujuan'] ?? null, $provinsiTujuan, $kurirPerToko);
        // Transaksi + kunci baris produk: stok dicek ulang di dalam kunci,
        // jadi dua checkout bersamaan tidak bisa membuat stok minus.
        try {
        $hasil = DB::transaction(function () use ($items, $data, $user, $kupon, $kotaTujuan, $provinsiTujuan, $kurirPerToko) {
            $dibuat = [];
            // Kunci baris toko lebih dulu (urut id, anti deadlock) supaya
            // kode unik QRIS dua checkout bersamaan tidak kembar.
            $idToko = collect($items)->map(fn ($it) => (int) $it['product']->store_id)
                ->unique()->sort()->values()->all();
            if ($idToko !== []) {
                \App\Models\Store::whereIn('id', $idToko)->orderBy('id')->lockForUpdate()->get(['id']);
            }
            // Kunci baris kupon dan produk: kuota, syarat, dan potongan
            // dihitung ulang dari data terkunci, jadi checkout bersamaan
            // tidak bisa melewati kuota atau memakai potongan basi.
            $kuponSegar = $kupon ? \App\Models\Kupon::with(['store', 'product'])->whereKey($kupon->id)->lockForUpdate()->first() : null;
            $produkTerkunci = [];
            foreach ($items as $it) {
                $produk = Product::with('store')->whereKey($it['product']->id)->lockForUpdate()->first();
                if ($produk && $user?->pemilikToko($produk->store_id)) {
                    return ['gagal' => 'Pemilik tidak bisa checkout produk toko sendiri.'];
                }
                if (! $produk || ! $produk->is_active || $produk->archived_at
                    || ! $produk->store?->is_active || $it['qty'] < 1 || $it['qty'] > $produk->stock) {
                    return ['gagal' => 'Stok ' . $it['product']->name . ' tinggal ' . ($produk->stock ?? 0) . ' pcs atau produk tidak tersedia, periksa keranjangmu dulu ya.'];
                }
                $produkTerkunci[] = ['product' => $produk, 'qty' => (int) $it['qty'],
                    'total' => (int) $produk->price * (int) $it['qty']];
            }
            // Ongkir dihitung ulang dari produk dan toko terkunci, bukan
            // dari data sebelum transaksi yang bisa sudah berubah.
            $ongkir = $this->ongkirPerToko($produkTerkunci, $kotaTujuan,
                $data['tujuan'] ?? null, $provinsiTujuan, $kurirPerToko);
            $alokasi = []; $diskonTotal = 0;
            if ($kupon) {
                if (! $kuponSegar) return ['gagal' => 'Kode kupon sudah tidak berlaku, periksa keranjangmu dulu ya.'];
                $cek = \App\Support\KuponPromo::evaluasi($kuponSegar, $produkTerkunci, $user?->id,
                    (int) ($ongkir[$kuponSegar->store_id]['fee'] ?? 0));
                if (! $cek['ok']) return ['gagal' => $cek['alasan']];
                $alokasi = $cek['alokasi']; $diskonTotal = $cek['diskon'];
                // Kuota total atomik: hanya naik bila masih di bawah kuota.
                $naik = \App\Models\Kupon::whereKey($kuponSegar->id)
                    ->when($kuponSegar->kuota_total !== null,
                        fn ($q) => $q->where('terpakai_count', '<', $kuponSegar->kuota_total))
                    ->increment('terpakai_count');
                if ($naik !== 1) return ['gagal' => 'Kuota kupon ' . $kuponSegar->kode . ' baru saja habis dipakai pembeli lain.'];
            }
            $omzetTokoKupon = 0;
            $pesananKuponPertama = null;
            $ongkirTerpakai = [];
            foreach ($produkTerkunci as $it) {
                $produk = $it['product'];
                $subtotalItem = $it['total'];
                $diskon = min((int) ($alokasi[$produk->id] ?? 0), $subtotalItem);
                // Ongkir per toko dibebankan sekali ke pesanan pertama toko
                // itu, supaya jumlah nominal semua pesanan tetap persis.
                $rincianToko = $ongkir[$produk->store_id] ?? null;
                $ongkirPesanan = isset($ongkirTerpakai[$produk->store_id])
                    ? 0 : (int) ($rincianToko['fee'] ?? 0);
                $snapshotOngkir = $rincianToko ? \App\Support\OngkirToko::snapshot($rincianToko) : null;
                if ($snapshotOngkir && isset($ongkirTerpakai[$produk->store_id])) {
                    $snapshotOngkir['fee'] = 0;
                    $snapshotOngkir['digabung_pesanan_pertama_toko'] = true;
                }
                $ongkirTerpakai[$produk->store_id] = true;
                $dasarBayar = $subtotalItem - $diskon + $ongkirPesanan;
                $kodeUnik = $data['metode'] === 'qris_manual'
                    ? \App\Support\PembayaranQris::kodeUnikBaru($produk->store_id, $dasarBayar) : null;
                if ($data['metode'] === 'qris_manual' && $kodeUnik === null) {
                    throw new \RuntimeException('Kode unik QRIS toko ini sedang penuh. Coba lagi nanti atau pilih metode lain.');
                }
                $order = Order::create([
                    'store_id' => $produk->store_id, 'user_id' => $user?->id, 'conversation_id' => null,
                    'product_id' => $produk->id, 'buyer_name' => $data['buyer_name'],
                    'qty' => $it['qty'], 'final_price' => $subtotalItem - $diskon, 'source' => 'human',
                    'status' => in_array($data['metode'], ['cod', 'qris_manual'], true) ? 'created' : 'paid', 'deal_checkout_at' => now(), 'payment_method' => $data['metode'],
                    'shipping_fee' => $ongkirPesanan,
                    'shipping_weight_gram' => (int) (($produk->weight_gram ?? \App\Support\OngkirToko::BERAT_PERKIRAAN_GRAM) * $it['qty']),
                    'shipping_zone' => $rincianToko['zona'] ?? null,
                    'shipping_detail' => $snapshotOngkir,
                    'courier' => $rincianToko['kurir'] ?? null,
                    'payment_unique_code' => $kodeUnik,
                    'payment_total' => $dasarBayar + (int) $kodeUnik,
                    'payment_status' => $data['metode'] === 'qris_manual' ? 'menunggu_bayar'
                        : ($data['metode'] === 'cod' ? 'bayar_di_tempat' : null),
                    'shipping_address' => $data['alamat'],
                    'kupon_kode' => $diskon > 0 ? $kuponSegar->kode : null, 'diskon_kupon' => $diskon,
                    'kupon_id' => $diskon > 0 ? $kuponSegar->id : null,
                ]);
                if ($diskon > 0 && $pesananKuponPertama === null) $pesananKuponPertama = $order->id;
                if ($kuponSegar && (int) $produk->store_id === (int) $kuponSegar->store_id) {
                    $omzetTokoKupon += $subtotalItem - $diskon;
                }
                $produk->decrement('stock', $it['qty']);
                $produk->increment('sold_count', $it['qty']);
                $dibuat[] = $order->id;
            }
            if ($kuponSegar && $diskonTotal > 0) {
                \App\Models\KuponEvent::catat($kuponSegar, 'pakai', $user?->id, $diskonTotal, $omzetTokoKupon, $pesananKuponPertama ?? $dibuat[0] ?? null);
            }
            return ['dibuat' => $dibuat, 'total_ongkir' => array_sum(array_column($ongkir, 'fee'))];
        });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('gagal', $e->getMessage());
        }
        if (isset($hasil['gagal'])) return back()->withInput()->with('gagal', $hasil['gagal']);
        session()->forget('checkout_token');
        $dibuat = $hasil['dibuat'];
        $totalOngkir = (int) ($hasil['total_ongkir'] ?? 0);
        // Alamat checkout pertama disimpan ke profil agar checkout berikutnya terisi sendiri.
        if ($user && ! $user->address) {
            $user->update(['address' => $data['alamat']]);
        }
        $labelMetode = [
            'cod' => 'di tempat (COD)', 'qris_manual' => 'QRIS manual, buka detail pesanan untuk memindai QR toko dan mengunggah bukti bayar',
            'ewallet_gopay' => 'lewat e-wallet GoPay', 'ewallet_ovo' => 'lewat e-wallet OVO',
            'ewallet_dana' => 'lewat e-wallet DANA', 'ewallet_shopeepay' => 'lewat e-wallet ShopeePay',
            'ewallet_linkaja' => 'lewat e-wallet LinkAja',
            'va_bca' => 'lewat Virtual Account BCA', 'va_mandiri' => 'lewat Virtual Account Mandiri',
            'va_bri' => 'lewat Virtual Account BRI', 'va_bni' => 'lewat Virtual Account BNI',
            'va_bsi' => 'lewat Virtual Account BSI', 'va_permata' => 'lewat Virtual Account Permata',
        ][$data['metode']];
        $sisa = array_diff_key(session('cart', []), array_flip(array_map(fn ($it) => $it['product']->id, $items)));
        session(['cart' => $sisa]);
        session()->forget(['cart_pilih', 'kupon_pilihan', 'kupon_pilihan_id', 'kupon_sumber']);
        session(['buyer_name' => $data['buyer_name']]);
        if ($data['metode'] === 'qris_manual' && count($dibuat) === 1) {
            return redirect('/toko/pesanan/' . $dibuat[0])
                ->with('sukses', 'Checkout berhasil. Pindai QRIS toko di bawah ini, bayar nominal persis termasuk kode unik, lalu unggah bukti bayar.');
        }
        return redirect('/toko/pesanan?nama=' . urlencode($data['buyer_name']))
            ->with('sukses', 'Checkout berhasil. ' . count($dibuat) . ' pesanan dibuat (#' . implode(', #', $dibuat) . '). Total ongkir Rp' . number_format($totalOngkir, 0, ',', '.') . ($user?->city ? ' terdeteksi otomatis dari kota profilmu' : '') . ', dibayar ' . $labelMetode . (in_array($data['metode'], ['cod', 'qris_manual'], true) ? '' : ' (simulasi demo, tidak ada saldo dipotong)') . '. Petunjuk pembayaran dikirim sesudah pesanan dibuat.');
    }

    public function notifications() {
        \App\Support\DealKedaluwarsa::cek(auth()->id());
        $user = auth()->user();
        $nama = session('buyer_name') ?: $user?->name;
        $pref = $this->preferensi();
        // Saklar per jenis benar benar menyaring isi halaman ini. Jenis yang
        // mati tidak ditampilkan dan peringatan harga tidak ikut dinonaktifkan,
        // jadi kabarnya tetap ada saat saklar dinyalakan lagi.
        $pesanan = $pref['notif_pesanan']
            ? $this->milikPembeli(Order::with('product'), $user ? null : $nama)->latest()->limit(5)->get()
            : collect();
        $balasan = $pref['notif_chat']
            ? Message::whereIn('sender', ['agent', 'owner'])
                ->whereHas('conversation', fn ($q) => $this->milikPembeli($q, $user ? null : $nama))
                ->latest()->limit(5)->get()
            : collect();
        $peringatan = collect(); $pantauAktif = collect();
        if ($user && $pref['notif_peringatan_harga']) {
            // Cek segar milik akun ini, jadwal lima menit tetap jalur utama.
            \App\Models\PeringatanProduk::where('user_id', $user->id)->where('jenis', 'harga')
                ->where('aktif', true)->limit(50)->get()
                ->each(fn ($x) => \App\Support\PantauHarga::cekSatu($x));
            $pantauAktif = \App\Support\PantauHarga::daftarAktif($user);
            $hargaTercapai = \App\Models\PeringatanProduk::with(['product.store', 'kupon', 'deal'])
                ->where('user_id', $user->id)->where('jenis', 'harga')
                ->whereNotNull('notifikasi_pada')->where('kabari_aplikasi', true)
                ->where('notifikasi_pada', '>=', now()->subDays(30))
                ->latest('notifikasi_pada')->limit(20)->get()
                ->filter(fn ($x) => $x->product && $x->product->is_active && ! $x->product->archived_at
                    && $x->product->store?->is_active);
            $stokKembali = \App\Models\PeringatanProduk::with('product.store')
                ->where('user_id', $user->id)->where('jenis', 'stok')->where('aktif', true)->get()
                ->filter(fn ($x) => $x->product && $x->product->is_active && ! $x->product->archived_at
                    && $x->product->store?->is_active && $x->product->stock > 0
                    && ($x->stok_awal === null || $x->stok_awal < 1));
            $stokKembali->each(fn ($x) => $x->update(['aktif' => false]));
            $peringatan = $hargaTercapai->concat($stokKembali)->values();
        }
        // Promo asli: kupon aktif dari toko yang pernah dibeli akun ini.
        $promo = collect();
        if ($user && $pref['notif_promo']) {
            $tokoPernah = Order::where('user_id', $user->id)->distinct()->pluck('store_id');
            $promo = \App\Models\Kupon::with('store')->whereIn('store_id', $tokoPernah)
                ->berlaku()->latest()->limit(5)->get();
        }
        // Peringatan masuk baru dari catatan keamanan asli akun ini.
        $keamanan = collect();
        if ($user && $pref['notif_keamanan']) {
            try {
                $keamanan = \App\Models\AktivitasKeamanan::where('user_id', $user->id)
                    ->where('jenis', 'like', 'Masuk%')->latest()->limit(5)->get();
            } catch (\Throwable) {}
        }
        $produkBaruToko = collect(); $keputusanNego = collect(); $beliUlang = collect();
        if ($user && $pref['notif_peringatan_harga'] && ($user->preferences['pengingat_beli_ulang'] ?? false)) {
            $kataHabis = ['sabun', 'sampo', 'deterjen', 'tisu', 'kopi', 'teh', 'gula', 'beras', 'minyak',
                'pasta gigi', 'skincare', 'vitamin', 'baterai', 'refill', 'isi ulang', 'susu'];
            $beliUlang = Order::with('product')->where('user_id', $user->id)->where('status', 'done')
                ->where('created_at', '<=', now()->subDays(14))->latest()->get()
                ->filter(fn ($o) => $o->product && collect($kataHabis)->contains(
                    fn ($k) => str_contains(strtolower($o->product->name . ' ' . $o->product->description), $k)))
                ->unique('product_id')->take(3)->values();
        }
        if ($user && $pref['notif_promo']) {
            $ikut = \App\Models\TokoDiikuti::pengikutSah()->where('user_id', $user->id)->get();
            foreach ($ikut as $ik) {
                $produkBaruToko = $produkBaruToko->concat(Product::with('store')->where('store_id', $ik->store_id)
                    ->where('is_active', true)->whereNull('archived_at')
                    ->whereHas('store', fn ($t) => $t->where('is_active', true))
                    ->where('created_at', '>', $ik->created_at)->latest('id')->limit(3)->get());
            }
        }
        if ($user && $pref['notif_chat']) {
            $keputusanNego = \App\Models\NegoLanjutan::with(['store', 'product', 'counterKupon'])->where('user_id', $user->id)
                ->whereIn('status', ['approved', 'counter', 'rejected', 'expired'])->whereNotNull('decided_at')->latest('decided_at')->limit(5)->get();
        }
                $terakhirDibaca = session('notif_terakhir_dibaca');
        $diarsip = session('notif_diarsip', []);
        $item = collect();
        foreach ($keamanan as $a) $item->push(['kunci' => 'keamanan-' . $a->id, 'jenis' => 'keamanan', 'judul' => 'Peringatan masuk baru',
            'isi' => $a->jenis . ($a->ip_address ? ' · IP ' . $a->ip_address : ''), 'waktu' => $a->created_at,
            'url' => '/toko/pengaturan/keamanan', 'aksi' => 'Keamanan akun', 'gambar' => null]);
        foreach ($peringatan as $x) {
            $waktuPantau = $x->notifikasi_pada ?? $x->updated_at;
            $hargaPantau = $x->harga_terakhir_dicek ?? $x->product->price;
            $urlPantau = $x->deal_order_id ? '/toko/pesanan/' . $x->deal_order_id . '/checkout'
                : ($x->kupon ? '/toko/kupon?kode=' . urlencode($x->kupon->kode) : '/toko/produk/' . $x->product_id);
            $item->push(['kunci' => 'peringatan-' . $x->id . '-' . $waktuPantau->timestamp, 'jenis' => 'harga',
                'judul' => ($x->jenis === 'stok' ? 'Stok kembali: ' : 'Harga turun melewati targetmu: ') . $x->product->name,
                'isi' => $x->jenis === 'stok'
                    ? 'Sekarang Rp' . number_format($x->product->price, 0, ',', '.') . ', stok ' . $x->product->stock . ' pcs.'
                    : 'Sekarang Rp' . number_format($hargaPantau, 0, ',', '.') . ' lewat ' . ($x->sumber_terakhir ?? 'harga katalog')
                        . ', targetmu Rp' . number_format((int) $x->harga_target, 0, ',', '.')
                        . ', hemat Rp' . number_format(max(0, $x->harga_awal - $hargaPantau), 0, ',', '.') . '. Stok ' . $x->product->stock . ' pcs.',
                'waktu' => $waktuPantau, 'url' => $urlPantau,
                'aksi' => $x->deal_order_id ? 'Lanjut Checkout' : 'Lihat Produk', 'gambar' => $x->product->image]);
        }
        foreach ($promo as $k) $item->push(['kunci' => 'promo-' . $k->id, 'jenis' => 'promo',
            'judul' => 'Promo ' . ($k->store?->name ?? 'LapakPilot') . ': kupon ' . $k->kode,
            'isi' => $k->jenisLabel() . ' untuk barang dari toko ini. Pakai kodenya saat checkout.',
            'waktu' => $k->created_at, 'url' => '/toko/' . $k->store->slug, 'aksi' => 'Lihat toko', 'gambar' => null]);
        foreach ($produkBaruToko as $pr) $item->push(['kunci' => 'toko-baru-' . $pr->id, 'jenis' => 'promo',
            'judul' => 'Produk baru di ' . $pr->store->name . ': ' . $pr->name,
            'isi' => 'Rp' . number_format($pr->price, 0, ',', '.') . ($pr->negotiable ? ', bisa nego ke agen.' : ', harga pas.'),
            'waktu' => $pr->created_at, 'url' => '/toko/produk/' . $pr->id, 'aksi' => 'Lihat produk', 'gambar' => $pr->image]);
        foreach ($keputusanNego as $n) $item->push(['kunci' => 'nego-lanjutan-' . $n->id . '-' . $n->status, 'jenis' => 'chat',
            'judul' => match ($n->status) {
                'approved' => 'Lanjut nego disetujui penjual',
                'counter' => 'Counter lanjut nego dari penjual',
                'expired' => 'Lanjut nego kedaluwarsa',
                default => 'Lanjut nego ditolak penjual',
            },
            'isi' => ($n->product->name ?? 'Produk') . ' di ' . ($n->store->name ?? 'toko')
                . ($n->status === 'counter' && $n->counter_harga
                    ? ', tawaran spesial Rp' . number_format($n->counter_harga, 0, ',', '.')
                        . ($n->counterKupon ? ' dengan kupon ' . $n->counterKupon->kode : '') . '.'
                    : ', harga terakhir Rp' . number_format($n->harga_terakhir, 0, ',', '.') . '.'),
            'waktu' => $n->decided_at, 'url' => '/toko/chat/' . $n->conversation_id, 'aksi' => 'Buka chat', 'gambar' => $n->product->image ?? null]);
        foreach ($beliUlang as $o) $item->push(['kunci' => 'beli-ulang-' . $o->product_id . '-' . $o->id, 'jenis' => 'promo',
            'judul' => 'Waktunya beli ulang: ' . $o->product->name,
            'isi' => 'Terakhir dibeli ' . $o->created_at->translatedFormat('d M Y') . ', harga sekarang Rp'
                . number_format($o->product->price, 0, ',', '.') . '. Perintah Asisten Belanja: siapkan beli ulang.',
            'waktu' => $o->created_at->copy()->addDays(14), 'url' => '/toko/asisten', 'aksi' => 'Buka Asisten',
            'gambar' => $o->product->image]);
        foreach ($pesanan as $o) $item->push(['kunci' => 'pesanan-' . $o->id . '-' . $o->status, 'jenis' => 'pesanan',
            'judul' => 'Pesanan #' . $o->id . ' · ' . ($o->product->name ?? 'Produk'),
            'isi' => 'Status: ' . \App\Support\StatusPesanan::labelPesanan($o) . ' · Rp' . number_format($o->final_price, 0, ',', '.'),
            'waktu' => $o->updated_at,
            'url' => $o->status === 'created' && ! $o->deal_checkout_at ? '/toko/pesanan/' . $o->id . '/checkout' : '/toko/pesanan/' . $o->id,
            'aksi' => $o->status === 'created' && ! $o->deal_checkout_at ? 'Bayar Sekarang' : 'Lihat pesanan',
            'gambar' => $o->product->image ?? null]);
        foreach ($balasan as $m) $item->push(['kunci' => 'chat-' . $m->id, 'jenis' => 'chat', 'judul' => 'Balasan agen',
            'isi' => strlen($m->body) > 110 ? substr($m->body, 0, 110) . '…' : $m->body,
            'waktu' => $m->created_at, 'url' => '/toko/chat/' . $m->conversation_id, 'aksi' => 'Buka chat', 'gambar' => null]);
        foreach (\App\Models\PengumumanPlatform::tayang('pembeli') as $umum) $item->push(['kunci' => 'pengumuman-' . $umum->id, 'jenis' => 'pengumuman',
            'judul' => $umum->jenisLabel() . ': ' . $umum->judul, 'isi' => $umum->isi,
            'waktu' => $umum->mulai_pada ?? $umum->created_at, 'url' => $umum->tautan ?: '/toko', 'aksi' => $umum->label_tombol ?: 'Lihat beranda', 'gambar' => null]);
        $item = $item->unique('kunci')->reject(fn ($x) => in_array($x['kunci'], $diarsip, true))
            ->map(fn ($x) => $x + ['belum' => ! $terakhirDibaca || $x['waktu']->gt($terakhirDibaca)])
            ->sortByDesc('waktu')->values();
        $saring = (string) request()->query('jenis', 'semua');
        return view('shop.notifications', ['store' => null, 'nama' => $user?->name ?? $nama,
            'pesanan' => $pesanan, 'balasan' => $balasan, 'peringatan' => $peringatan,
            'promo' => $promo, 'keamanan' => $keamanan, 'pref' => $pref, 'item' => $item, 'pantauAktif' => $pantauAktif,
            'saring' => $saring, 'belumDibaca' => $item->where('belum', true)->count(),
            'hitungJenis' => $item->countBy('jenis')]);
    }

    /** Kunci notifikasi hanya boleh dihapus pemilik akunnya sendiri. */
    private function kunciNotifikasiMilik(string $kunci): bool {
        $uid = auth()->id();
        if (! $uid) return false;
        if (preg_match('/^pesanan-(\d+)-/', $kunci, $m)) return Order::whereKey($m[1])->where('user_id', $uid)->exists();
        if (preg_match('/^chat-(\d+)$/', $kunci, $m)) return Message::whereKey($m[1])->whereHas('conversation', fn ($q) => $q->where('user_id', $uid))->exists();
        if (preg_match('/^keamanan-(\d+)$/', $kunci, $m)) return \App\Models\AktivitasKeamanan::whereKey($m[1])->where('user_id', $uid)->exists();
        if (preg_match('/^peringatan-(\d+)-/', $kunci, $m)) return \App\Models\PeringatanProduk::whereKey($m[1])->where('user_id', $uid)->exists();
        if (preg_match('/^nego-lanjutan-(\d+)-/', $kunci, $m)) return \App\Models\NegoLanjutan::whereKey($m[1])->where('user_id', $uid)->exists();
        if (preg_match('/^beli-ulang-\d+-(\d+)$/', $kunci, $m)) return Order::whereKey($m[1])->where('user_id', $uid)->exists();
        if (preg_match('/^pengumuman-(\d+)$/', $kunci, $m)) {
            return \App\Models\PengumumanPlatform::tayang('pembeli')->contains('id', (int) $m[1]);
        }
        if (preg_match('/^promo-(\d+)$/', $kunci, $m)) {
            $kupon = \App\Models\Kupon::find($m[1]);
            return $kupon && Order::where('user_id', $uid)->where('store_id', $kupon->store_id)->exists();
        }
        if (preg_match('/^toko-baru-(\d+)$/', $kunci, $m)) {
            $produk = Product::find($m[1]);
            return $produk && \App\Models\TokoDiikuti::pengikutSah()->where('user_id', $uid)->where('store_id', $produk->store_id)->exists();
        }
        return false;
    }

    public function notifikasiTandai(Request $request) {
        if ($request->input('aksi') === 'semua') {
            session(['notif_terakhir_dibaca' => now()]);
        } elseif (in_array($request->input('aksi'), ['hapus', 'arsip'], true)) {
            $kunci = (string) $request->input('kunci');
            abort_unless($this->kunciNotifikasiMilik($kunci), 403);
            $diarsip = session('notif_diarsip', []);
            $diarsip[] = $kunci;
            session(['notif_diarsip' => array_values(array_unique($diarsip))]);
            return back()->with('sukses', '1 notifikasi terhapus.');
        } elseif ($request->input('aksi') === 'bersihkan') {
            $diarsip = array_merge(session('notif_diarsip', []), array_filter((array) $request->input('kunci', []), fn ($k) => $this->kunciNotifikasiMilik((string) $k)));
            session(['notif_diarsip' => array_values(array_unique($diarsip)), 'notif_terakhir_dibaca' => now()]);
        }
        return back()->with('sukses', 'Notifikasi diperbarui.');
    }

    public function hapusChat(Conversation $conversation) {
        // Wajib login (middleware auth) dan murni milik akun sendiri.
        // Kecocokan buyer_name sesi tidak lagi diterima, nama bisa ditiru tamu.
        abort_unless($conversation->user_id !== null && $conversation->user_id === auth()->id(), 403);
        $pending = \App\Models\NegoLanjutan::where('conversation_id', $conversation->id)->where('status', 'pending')->exists()
            || \App\Models\Approval::where('conversation_id', $conversation->id)->where('status', 'pending')->exists();
        if ($pending) return back()->with('gagal', 'Chat ini masih punya pengajuan menunggu keputusan penjual, belum bisa dihapus supaya buktinya tidak hilang.');
        \App\Models\Order::where('conversation_id', $conversation->id)->update(['conversation_id' => null]);
        $conversation->messages()->delete();
        $conversation->delete();
        return back()->with('sukses', 'Chat nego dihapus dari daftarmu. Pesanan yang sudah jadi tidak ikut terhapus.');
    }

    public function kuponPembeli(\Illuminate\Http\Request $request) {
        $kupon = \App\Models\Kupon::with(['store', 'product'])->berlaku()
            ->whereHas('store', fn ($t) => $t->where('is_active', true))->latest()->get()
            ->filter(fn ($k) => \App\Support\KuponPromo::targetCocok($k, auth()->id())[0])->values();
        $this->catatKuponDilihat($kupon);
        $idDipakai = (int) session('kupon_pilihan_id', 0);
        $kodeDipakai = strtoupper(trim((string) session('kupon_pilihan', '')));
        $terpakai = $kupon->first(fn ($k) => $idDipakai ? $k->id === $idDipakai : $k->kode === $kodeDipakai);
        return view('shop.kupon', ['store' => null, 'kupon' => $kupon,
            'kodeDariTautan' => strtoupper(trim((string) $request->query('kode', ''))),
            'kuponDipakai' => $terpakai?->kode ?? $kodeDipakai, 'kuponTerpakai' => $terpakai,
            'poin' => auth()->check() ? \App\Support\PoinHemat::ringkasan(auth()->id()) : null]);
    }

    /** Redeem kode kupon manual: validasi aktif, kedaluwarsa, toko, dan syarat belanja di server. */
    public function kuponRedeem(Request $request) {
        $this->tolakAkunPenjual();
        $data = $request->validate(['kode' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
            'asal' => ['nullable', 'in:kupon,checkout']]);
        [$items] = $this->isiKeranjang(true);
        $hasil = $this->evaluasiRedeemKupon($data['kode'], $items);
        if (! $hasil['ok']) {
            if ($request->expectsJson()) return response()->json(['ok' => false, 'pesan' => $hasil['pesan']], 422);
            return back()->withInput()->with('gagal', $hasil['pesan']);
        }
        $kupon = $hasil['kupon'];
        \App\Models\KuponEvent::catat($kupon, 'klaim', auth()->id(), (int) ($hasil['diskon'] ?? 0));
        session(['kupon_pilihan' => $kupon->kode, 'kupon_pilihan_id' => $kupon->id, 'kupon_sumber' => 'redeem']);
        if ($request->expectsJson()) return response()->json(['ok' => true, 'kode' => $kupon->kode,
            'kupon_id' => $kupon->id, 'toko' => $kupon->store?->name ?? 'LapakPilot', 'persen' => $kupon->persen,
            'diskon' => $hasil['diskon'], 'pesan' => $hasil['pesan']]);
        if (($data['asal'] ?? null) === 'kupon') return redirect('/toko/kupon')->with('sukses', $hasil['pesan']);
        if ($items !== []) return redirect('/toko/checkout')->with('sukses', $hasil['pesan']);
        return redirect('/toko/kupon')->with('sukses', $hasil['pesan']);
    }

    /** Pilih kupon dari daftar untuk checkout berikutnya; redeem manual lewat kuponRedeem. */
    public function kuponPakai(Request $request) {
        $this->tolakAkunPenjual();
        $data = $request->validate(['kode' => ['required', 'string', 'max:30'],
            'kupon_id' => ['nullable', 'integer']]);
        if (! empty($data['kupon_id'])) {
            $kupon = \App\Models\Kupon::with('store')->whereKey($data['kupon_id'])->first();
            if (! $kupon || strtoupper($kupon->kode) !== strtoupper(trim($data['kode'])) || ! $kupon->berlaku()) {
                $pesan = $kupon && $kupon->kedaluwarsa() ? 'Kupon ' . $kupon->kode . ' sudah kedaluwarsa.' : 'Kupon tidak ditemukan atau sudah tidak aktif.';
                if ($request->expectsJson()) return response()->json(['ok' => false, 'pesan' => $pesan], 422);
                return back()->with('gagal', $pesan);
            }
            [$items] = $this->isiKeranjang(true);
            {
                $hasil = $this->evaluasiRedeemKupon($kupon->kode, $items, $kupon->id);
                // Kode sama di toko lain tidak boleh menggantikan kupon yang diklik.
                if (! $hasil['ok'] || $hasil['kupon']->id !== $kupon->id) {
                    $pesan = $hasil['ok'] ? 'Kupon itu belum memenuhi syarat untuk keranjangmu.' : $hasil['pesan'];
                    if ($request->expectsJson()) return response()->json(['ok' => false, 'pesan' => $pesan], 422);
                    return back()->with('gagal', $pesan);
                }
            }
            \App\Models\KuponEvent::catat($kupon, 'klaim', auth()->id());
            session(['kupon_pilihan' => $kupon->kode, 'kupon_pilihan_id' => $kupon->id, 'kupon_sumber' => 'daftar']);
            if ($request->expectsJson()) return response()->json(['ok' => true, 'kode' => $kupon->kode, 'kupon_id' => $kupon->id]);
            [$items] = $this->isiKeranjang(true);
            return $items !== [] ? redirect('/toko/checkout')->with('sukses', 'Kupon ' . $kupon->kode . ' sedang dipakai di checkout ini.')
                : redirect('/toko/kupon')->with('sukses', 'Kupon ' . $kupon->kode . ' dipilih dan akan terpakai saat checkout.');
        }
        return $this->kuponRedeem($request);
    }

    public function kuponLepas(Request $request) {
        session()->forget(['kupon_pilihan', 'kupon_pilihan_id', 'kupon_sumber']);
        if ($request->expectsJson()) return response()->json(['ok' => true]);
        return back()->with('sukses', 'Kupon dilepas, tidak lagi dipakai di checkout.');
    }

    public function bantuan() {
        return view('shop.bantuan', ['store' => null]);
    }

    /** Statistik akun dari data server: pesanan, hemat nego pesanan selesai, ulasan, wishlist, level. */
    private function statistikPembeli(): array {
        $user = auth()->user();
        $nama = session('buyer_name') ?? $user?->name;
        $pesanan = $this->milikPembeli(Order::with('product'), $user ? null : $nama)->get();
        $selesai = $pesanan->where('status', 'done');
        // Hemat nego hanya dari pesanan selesai: selisih harga katalog dan harga final yang dibayar.
        $hemat = (int) $selesai->sum(fn ($o) => $o->product
            ? max(0, $o->product->price * $o->qty - $o->final_price) : 0);
        // Persen hemat jujur: hemat dibagi total harga katalog pesanan selesai yang sama.
        $totalKatalogSelesai = (int) $selesai->sum(fn ($o) => $o->product ? $o->product->price * $o->qty : 0);
        $persenHemat = $totalKatalogSelesai > 0 ? round($hemat / $totalKatalogSelesai * 100, 1) : 0.0;
        $ulasan = $user ? \App\Models\Review::where('user_id', $user->id)->count() : 0;
        return [
            'pesanan' => $pesanan,
            'jumlahPesanan' => $pesanan->count(),
            'jumlahSelesai' => $selesai->count(),
            'hematNego' => $hemat, 'persenHemat' => $persenHemat,
            'jumlahUlasan' => $ulasan,
            'jumlahWishlist' => $user ? \App\Models\Wishlist::where('user_id', $user->id)->count() : 0,
            'level' => \App\Support\LevelPembeli::hitung($selesai->count(), $hemat),
            'poin' => $user ? \App\Support\PoinHemat::ringkasan($user->id) : null,
        ];
    }

    public function account() {
        $user = auth()->user();
        $nama = session('buyer_name') ?? $user?->name;
        $urutChat = request('urutChat') === 'terlama' ? 'terlama' : 'terbaru';
        $chatAktif = $this->milikPembeli(Conversation::with(['product', 'store']), $user ? null : $nama)
            ->when($urutChat === 'terlama', fn ($q) => $q->oldest(), fn ($q) => $q->latest())->get();
        $statistik = $this->statistikPembeli();
        return view('shop.account', ['store' => null, 'nama' => $nama, 'user' => $user, 'chatAktif' => $chatAktif,
            'hematNego' => $statistik['hematNego'], 'statistik' => $statistik, 'level' => $statistik['level'],
            'urutChat' => $urutChat,
            'statusCounts' => $statistik['pesanan']->countBy('status'),
            'jumlahPesanan' => $statistik['jumlahPesanan'],
            'jumlahChat' => $this->milikPembeli(Conversation::query(), $user ? null : $nama)->count()]);
    }

    public function updateProfile(Request $request) {
        // Info checkout dan pengiriman hanya milik pembeli. Penjual mengubah
        // kontak, kota, dan alamat toko lewat profil toko.
        if (auth()->user()->adminPlatform()) abort(403, 'Akun admin platform tidak memakai profil pembeli.');
        $this->tolakAkunPenjual();
        // Nomor bisa dipakai masuk, jadi bentuknya dinormalisasi dan
        // tidak boleh sama dengan akun lain. Tanpa ini +62... tersimpan
        // apa adanya lalu tidak ketemu saat masuk pakai 08..., dan nomor
        // ganda membuat masuk ambigu.
        $request->merge(['phone' => \App\Support\NomorIndonesia::normalisasi($request->input('phone'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'regex:/^08\d{8,12}$/',
                \Illuminate\Validation\Rule::unique('users', 'phone')->ignore(auth()->id())],
            'city' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:300'],
        ]);
        // Nomor adalah identitas login: ganti nomor wajib alur persetujuan
        // kontak, profil biasa hanya boleh mengisi nomor yang masih kosong.
        if (! empty(auth()->user()->phone) && ($data['phone'] ?? null) !== auth()->user()->phone) {
            return back()->withErrors(['phone' => 'Nomor yang sudah terdaftar hanya bisa diganti lewat Pengaturan keamanan, menu ganti kontak dengan persetujuan email.']);
        }
        auth()->user()->update($data);
        session(['buyer_name' => $data['name']]);
        return back()->with('sukses', 'Profil tersimpan. Kota dan alamatmu sekarang dipakai otomatis saat checkout.');
    }

    /** Foto profil: karakter bawaan, album, atau kamera HP. */
    public function updateAvatar(Request $request) {
        if (auth()->user()->adminPlatform()) abort(403, 'Akun admin platform tidak memakai avatar pembeli.');
        $request->validate([
            'preset' => ['nullable', 'string', 'in:' . implode(',', \App\Support\AvatarPreset::semuaId())],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $user = auth()->user();
        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('avatars', 'public');
            if ($user->avatar && ! str_starts_with($user->avatar, 'preset:')) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar);
            }
            $user->update(['avatar' => $path]);
            return back()->with('sukses', 'Foto profil tersimpan.');
        }
        if ($request->filled('preset')) {
            if ($user->avatar && ! str_starts_with($user->avatar, 'preset:')) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar);
            }
            $presetId = \App\Support\AvatarPreset::idResmi($request->input('preset'));
            $user->update(['avatar' => 'preset:' . $presetId]);
            $storeId = $user->fresh()->store_id;
            if (\App\Support\AvatarPreset::idPenjualResmi($presetId) && $storeId) {
                \App\Models\Store::whereKey($storeId)->update(['avatar' => 'preset:' . $presetId]);
            }
            return back()->with('sukses', 'Avatar karakter tersimpan.');
        }
        return back()->withErrors(['foto' => 'Pilih karakter bawaan atau unggah foto dulu.']);
    }

    public function setAccount(Request $request) {
        $data = $request->validate(['buyer_name' => ['required', 'string', 'max:60']]);
        session(['buyer_name' => $data['buyer_name']]);
        return back()->with('sukses', 'Nama tersimpan. Pesanan dan notifikasi akan memakai nama ini.');
    }

    /** Preferensi pembeli: tersimpan di akun bila masuk, di sesi bila tamu. */
    public function preferensi(): array {
        $bawaan = ['bahasa' => 'id', 'safe_mode' => false, 'mode_tampilan' => 'terang', 'tema_sidebar' => 'navy',
            'notif_pesanan' => true, 'notif_chat' => true, 'notif_promo' => false,
            'notif_peringatan_harga' => true, 'notif_keamanan' => true,
            'privasi_kota' => true, 'privasi_personalisasi' => true, 'privasi_lokasi' => true,
            'privasi_promo_personal' => false, 'retensi_chat_hari' => 0,
            'nara_aktif' => true, 'nara_preset' => 'custom', 'nara_mic' => true,
            'nara_bacakan' => true, 'nara_notifikasi' => true, 'nara_mode_jam' => 'selalu',
            'nara_jam_mulai' => '07:00', 'nara_jam_selesai' => '23:00', 'nara_batas_nominal' => 500000]
            + \App\Support\IzinAsisten::bawaan();
        $tersimpan = auth()->check() ? (auth()->user()->preferences ?? []) : session('preferensi', []);
        $tersimpan = is_array($tersimpan) ? $tersimpan : [];
        $hasil = array_merge($bawaan, $tersimpan);
        if (! isset($tersimpan['nara_mode_jam'])) {
            // Jam berbeda yang tersimpan sebelum pilihan mode ada adalah
            // pilihan eksplisit. Tanpa jam tersimpan, awalnya selalu 24 jam.
            $hasil['nara_mode_jam'] = isset($tersimpan['nara_jam_mulai'], $tersimpan['nara_jam_selesai'])
                && $tersimpan['nara_jam_mulai'] !== $tersimpan['nara_jam_selesai'] ? 'batas' : 'selalu';
        }
        if (! in_array($hasil['mode_tampilan'], ['terang', 'gelap'], true)) $hasil['mode_tampilan'] = 'terang';
        return array_merge($hasil, \App\Support\IzinAsisten::dariPreferensi($hasil));
    }

    private function simpanPreferensi(array $ubah): void {
        $baru = array_merge($this->preferensi(), $ubah);
        if (auth()->check()) {
            auth()->user()->update(['preferences' => $baru]);
        }
        session(['preferensi' => $baru]);
    }

    public function pengaturan() {
        return view('shop.pengaturan', ['store' => null, 'user' => auth()->user(),
            'nama' => session('buyer_name') ?? auth()->user()?->name, 'pref' => $this->preferensi()]);
    }
    /** Ringkasan profil penjual dari data server toko sendiri, bukan statistik pembeli. */
    private function statistikToko(Store $toko): array {
        $pesanan = Order::where('store_id', $toko->id);
        $ulasan = \App\Models\Review::whereHas('product', fn ($q) => $q->where('store_id', $toko->id));
        return [
            'jumlahPesanan' => (clone $pesanan)->where('status', '!=', 'cancelled')->count(),
            'jumlahSelesai' => (clone $pesanan)->where('status', 'done')->count(),
            'perluProses' => (clone $pesanan)->whereIn('status', ['waiting_approval', 'created', 'paid', 'packed'])->count(),
            // Omzet sah mengikuti ringkasan pesanan penjual: dibayar sampai selesai.
            'omzet' => \App\Support\OmzetSah::totalQuery(clone $pesanan),
            'jumlahUlasan' => (clone $ulasan)->count(),
            'ratingRata' => (clone $ulasan)->count() ? round((float) (clone $ulasan)->avg('rating'), 1) : null,
            'jumlahProduk' => Product::where('store_id', $toko->id)->where('is_active', true)->whereNull('archived_at')->count(),
            'produkHabis' => Product::where('store_id', $toko->id)->where('is_active', true)->whereNull('archived_at')->where('stock', '<=', 0)->count(),
        ];
    }

    public function pengaturanProfil() {
        $user = auth()->user()?->fresh();
        $akunPenjual = $user?->akunPenjual() ?? false;
        $tokoNara = $user?->penjual() ? $user->store()->with('guardrail')->first() : null;
        // Role menentukan data yang dihitung server. Akun penjual tidak pernah
        // menerima level, hemat nego, wishlist, atau alamat checkout pembeli.
        $statistik = $akunPenjual ? null : $this->statistikPembeli();
        return view('shop.pengaturan-profil', ['store' => null, 'user' => $user,
            'akunPenjual' => $akunPenjual,
            'statistik' => $statistik, 'level' => $statistik['level'] ?? null,
            'statistikToko' => $tokoNara ? $this->statistikToko($tokoNara) : null,
            'alamats' => (! $akunPenjual && auth()->check())
                ? \App\Models\Alamat::where('user_id', auth()->id())->orderByDesc('utama')->latest()->get()
                : collect(),
            'nama' => session('buyer_name') ?? $user?->name,
            'pref' => $this->preferensi(),
            'batasanNara' => $tokoNara ? \App\Support\BatasanNara::dariToko($tokoNara) : null,
            'tokoNara' => $tokoNara]);
    }

    /** Batasan Nara di Profil pengguna: penjual per toko, pembeli per akun. */
    public function simpanBatasanNara(Request $request) {
        $data = $request->validate([
            'preset' => ['required', 'in:custom,aman,seimbang,cepat,mati'],
            'aktif' => ['nullable', 'boolean'],
            'kemampuan' => ['nullable', 'array'],
            'kemampuan.*' => ['nullable', 'boolean'],
            'mode_jam' => ['nullable', 'in:selalu,batas,toko'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
            'batas_nominal_persetujuan' => ['required', 'integer', 'min:0', 'max:500000'],
            // Klik preset bernama adalah perintah terapkan langsung, dampaknya
            // tampil di pratinjau kartu. Simpan manual tetap wajib centang paham.
            'terapkan_preset' => ['nullable', 'boolean'],
            'paham_dampak' => [\Illuminate\Validation\Rule::requiredIf(fn () => ! ($request->boolean('terapkan_preset') && $request->input('preset') !== 'custom')), 'nullable', 'accepted'],
            'sumber' => ['nullable', 'in:profil,pagar,pengaturan-nara,izin-ai'],
            'akses_halaman' => ['nullable', 'array'],
            'akses_halaman.*' => ['nullable', 'boolean'],
            'aktivitas_halaman' => ['nullable', 'array'],
            'aktivitas_halaman.*' => ['nullable', 'in:mati,lihat,usul,kendali'],
            'kendali_semua' => ['nullable', 'boolean'],
            'paham_kendali_semua' => ['nullable', 'boolean'],
            'perintah_kustom' => ['nullable', 'array', 'max:' . \App\Support\BatasanNara::MAKS_PERINTAH_KUSTOM],
            'perintah_kustom.*.nama' => ['nullable', 'string', 'max:60'],
            'perintah_kustom.*.pemicu' => ['nullable', 'string', 'max:80'],
            'perintah_kustom.*.instruksi' => ['nullable', 'string', 'max:300'],
            'perintah_kustom.*.aktif' => ['nullable', 'boolean'],
        ]);
        // Perintah kustom tidak boleh menjadi jalan menembus pagar. Yang
        // mencoba mematikan pagar atau membuka rahasia ditolak terang
        // terangan, bukan diam diam dibuang.
        foreach ((array) ($data['perintah_kustom'] ?? []) as $perintah) {
            $gabungan = trim(($perintah['nama'] ?? '') . ' ' . ($perintah['pemicu'] ?? '') . ' ' . ($perintah['instruksi'] ?? ''));
            if ($gabungan !== '' && \App\Support\BatasanNara::perintahKustomDitolak($gabungan)) {
                return back()->withErrors(['perintah_kustom' => 'Perintah kustom tidak boleh mematikan pagar, membuka harga lantai atau modal, menyetujui refund otomatis, atau meminta rahasia. Ubah instruksinya menjadi preferensi cara kerja biasa.'])->withInput();
            }
        }
        $sumberBatasan = ($data['sumber'] ?? 'profil') === 'izin-ai' ? 'Izin Asisten AI, Asisten Nara' : (in_array($data['sumber'] ?? 'profil', ['pagar', 'pengaturan-nara'], true) ? 'Pengaturan Nara terpadu' : 'Profil pengguna');
        $user = auth()->user();
        abort_unless($user, 403);
        $setelan = $data['preset'] !== 'custom'
            ? \App\Support\BatasanNara::preset($data['preset'])
            : \App\Support\BatasanNara::normalisasi([
                'preset' => 'custom',
                'aktif' => $request->boolean('aktif'),
                'kemampuan' => collect(array_keys(\App\Support\BatasanNara::KEMAMPUAN))
                    ->mapWithKeys(fn ($k) => [$k => $request->boolean('kemampuan.' . $k)])->all(),
                'mode_jam' => $data['mode_jam'] ?? null,
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'batas_nominal_persetujuan' => $data['batas_nominal_persetujuan'],
                'akses_halaman' => collect(array_keys(\App\Support\BatasanNara::HALAMAN))
                    ->mapWithKeys(fn ($h) => [$h => $request->has('akses_halaman') ? $request->boolean('akses_halaman.' . $h) : true])->all(),
                'aktivitas_halaman' => collect(array_keys(\App\Support\BatasanNara::HALAMAN))
                    ->mapWithKeys(fn ($h) => [$h => $data['aktivitas_halaman'][$h] ?? 'usul'])->all(),
                'kendali_semua' => $request->boolean('kendali_semua'),
                'perintah_kustom' => $data['perintah_kustom'] ?? [],
            ]);

        if ($user->penjual()) {
            $toko = $user->store()->with('guardrail')->firstOrFail();
            $guardrail = $toko->guardrail ?: $toko->guardrail()->create([
                'max_discount_percent' => 20, 'auto_order_limit' => 500000, 'allow_orders' => true,
                'allow_restock_proposals' => true, 'allow_refund_approval' => false,
                'platform_fee_percent' => 6, 'min_margin_percent' => 15,
            ]);
            if ($data['preset'] !== 'custom') {
                // Preset mengatur saklar dan aktivitas, perintah kustom
                // pemilik tidak ikut terhapus.
                $setelan['perintah_kustom'] = \App\Support\BatasanNara::dariToko($toko)['perintah_kustom'] ?? [];
            }
            $kendaliSebelumnya = (bool) (\App\Support\BatasanNara::dariToko($toko)['kendali_semua'] ?? false);
            if (! empty($setelan['kendali_semua']) && ! $kendaliSebelumnya
                && ! $request->boolean('paham_kendali_semua')) {
                return back()->withErrors(['kendali_semua' => 'Kendali semua butuh konfirmasi peringatan dampak. Centang pernyataan paham kendali semua dulu, baru simpan.'])->withInput();
            }
            $persetujuan = \App\Support\PengaturanPersetujuanAgen::dariGuardrail($guardrail);
            foreach ($persetujuan['limits'] as $jenis => $batas) {
                $persetujuan['limits'][$jenis] = min($batas, $setelan['batas_nominal_persetujuan']);
            }
            if (($setelan['mode_jam'] ?? null) === 'toko') {
                $setelan = \App\Support\BatasanNara::normalisasi($setelan, $toko);
            }
            $guardrail->update([
                'nara_limits' => $setelan,
                'auto_order_limit' => $setelan['batas_nominal_persetujuan'],
                'approval_limits' => $persetujuan['limits'],
            ]);
            // Jam toko disinkronkan untuk semua mode: selalu aktif berarti
            // 00:00 sampai 00:00, supaya dashboard, sidebar, bundaran, dan
            // nego pembeli tidak lagi terkunci jam lama.
            if (($setelan['mode_jam'] ?? null) === 'selalu') {
                $toko->update(['agent_open_time' => '00:00', 'agent_close_time' => '00:00']);
            } elseif (($setelan['mode_jam'] ?? null) === 'batas') {
                $toko->update(['agent_open_time' => $setelan['jam_mulai'], 'agent_close_time' => $setelan['jam_selesai']]);
            }
            \App\Support\BatasanNara::audit($toko, 'nara:batasan_disimpan',
                'Batasan Nara ' . ($setelan['aktif'] ? 'aktif' : 'mati') . ' disimpan pemilik dari ' . $sumberBatasan . '.',
                ['preset' => $setelan['preset'], 'status' => \App\Support\BatasanNara::status($setelan),
                    'kemampuan_mati' => collect($setelan['kemampuan'])->filter(fn ($v) => ! $v)->keys()
                        ->map(fn ($k) => \App\Support\BatasanNara::label($k))->values()->all(),
                    'batas_nominal_persetujuan' => $setelan['batas_nominal_persetujuan'],
                    'halaman_diakses' => collect($setelan['akses_halaman'] ?? [])->filter()->keys()
                        ->map(fn ($h) => \App\Support\BatasanNara::labelHalaman($h))->values()->all(),
                    'kendali_semua' => ! empty($setelan['kendali_semua'])
                        ? 'Kendali semua aktif dalam pagar sesudah peringatan dampak' : 'Kendali semua mati',
                    'perintah_kustom_aktif' => collect($setelan['perintah_kustom'] ?? [])
                        ->filter(fn ($p) => $p['aktif'] ?? true)->count(),
                    'sumber' => $sumberBatasan]);
            return back()->with('sukses', 'Batasan Nara tersimpan untuk ' . $toko->name . '. Status sekarang: '
                . \App\Support\BatasanNara::status($setelan) . '.');
        }

        $this->simpanPreferensi([
            'nara_aktif' => $setelan['aktif'],
            'nara_preset' => $setelan['preset'],
            'nara_mic' => $setelan['kemampuan']['mic'],
            'nara_bacakan' => $setelan['kemampuan']['bacakan'],
            'nara_notifikasi' => $setelan['kemampuan']['notifikasi'],
            'nara_mode_jam' => $setelan['mode_jam'] ?? 'selalu',
            'nara_jam_mulai' => $setelan['jam_mulai'],
            'nara_jam_selesai' => $setelan['jam_selesai'],
            'nara_batas_nominal' => $setelan['batas_nominal_persetujuan'],
        ]);
        \App\Models\AktivitasKeamanan::catat($user,
            'Preset Bila ' . (\App\Support\BatasanNara::PRESET[$setelan['preset']]['label'] ?? 'Custom')
            . ' diterapkan, jam ' . $setelan['jam_mulai'] . ' sampai ' . $setelan['jam_selesai']
            . ', batas nominal Rp' . number_format($setelan['batas_nominal_persetujuan'], 0, ',', '.'),
            $request);
        return back()->with('sukses', 'Preset Bila ' . (\App\Support\BatasanNara::PRESET[$setelan['preset']]['label'] ?? 'Custom')
            . ' diterapkan ke akunmu. Status sekarang: ' . ($setelan['aktif'] ? 'aktif' : 'mati') . '.');
    }
    public function pengaturanLevel() {
        $statistik = $this->statistikPembeli();
        return view('shop.pengaturan-level', ['store' => null, 'user' => auth()->user(),
            'statistik' => $statistik, 'level' => $statistik['level'],
            'daftarLevel' => \App\Support\LevelPembeli::daftar(),
            'nama' => session('buyer_name') ?? auth()->user()?->name]);
    }
    public function pengaturanAlamat() {
        return view('shop.pengaturan-alamat', ['store' => null, 'user' => auth()->user(),
            'alamats' => auth()->check() ? \App\Models\Alamat::where('user_id', auth()->id())->orderByDesc('utama')->latest()->get() : collect(),
            'nama' => session('buyer_name') ?? auth()->user()?->name]);
    }
    public function pengaturanKeamanan(Request $request) {
        $user = auth()->user();
        $sesi = collect(); $aktivitas = collect();
        $driverSesi = (string) config('session.driver', 'database');
        // Daftar perangkat hanya jujur bila sesi memang disimpan di database.
        $sesiTersedia = $driverSesi === 'database';
        if ($user) {
            if ($sesiTersedia) {
                try { $sesi = DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->get(); }
                catch (\Throwable) { $sesiTersedia = false; }
                $sesi->each(fn ($x) => $x->label = $this->labelPerangkat($x->user_agent ?? null));
            }
            try { $aktivitas = \App\Models\AktivitasKeamanan::where('user_id', $user->id)->latest()->limit(8)->get(); } catch (\Throwable) {}
        }
        $kontakPending = collect();
        if ($user) {
            try {
                $kontakPending = \App\Models\PerubahanKontak::where('user_id', $user->id)
                    ->whereNull('disetujui_at')->where('kedaluwarsa_at', '>', now())->latest()->get();
            } catch (\Throwable) {}
        }
        return view('shop.pengaturan-keamanan', ['store' => null, 'user' => $user,
            'sesi' => $sesi, 'aktivitas' => $aktivitas, 'sesiIni' => $request->session()->getId(),
            'sesiTersedia' => $sesiTersedia, 'driverSesi' => $driverSesi,
            'kontakPending' => $kontakPending, 'mailerAktif' => $this->mailerAktif(),
            'secretPending' => ($user && $user->two_factor_secret && ! $user->two_factor_confirmed_at) ? $user->two_factor_secret : null]);
    }
    private function labelPerangkat(?string $ua): string {
        $ua = (string) $ua;
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iPhone atau iPad',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Perangkat lain',
        };
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'browser tidak dikenal',
        };
        return $os . ' · ' . $browser;
    }
    /** Akhiri satu sesi perangkat lain, dari tabel sessions asli. */
    public function akhiriSesi(Request $request, string $id) {
        $data = $request->validate(['sandi' => ['required', 'string']]);
        $user = auth()->user();
        if (! \Illuminate\Support\Facades\Hash::check($data['sandi'], $user->password)) {
            return back()->withErrors(['sandi' => 'Kata sandi tidak cocok.']);
        }
        if ((string) config('session.driver', 'database') !== 'database') {
            return back()->withErrors(['sandi' => 'Driver sesi saat ini bukan database, sesi per perangkat tidak bisa diakhiri dari sini.']);
        }
        if ($id === $request->session()->getId()) {
            return back()->withErrors(['sandi' => 'Ini perangkat yang sedang kamu pakai. Gunakan tombol Keluar untuk mengakhirinya.']);
        }
        $jumlah = 0;
        try { $jumlah = DB::table('sessions')->where('user_id', $user->id)->where('id', $id)->delete(); } catch (\Throwable) {}
        if ($jumlah < 1) return back()->withErrors(['sandi' => 'Sesi perangkat itu sudah tidak ditemukan.']);
        \App\Models\AktivitasKeamanan::catat($user, 'Sesi satu perangkat diakhiri', $request);
        return back()->with('sukses', 'Sesi perangkat itu diakhiri. Perangkat tersebut harus masuk lagi.');
    }
    public function ubahSandi(Request $request) {
        $data = $request->validate([
            'sandi_lama' => ['required', 'string'],
            'sandi_baru' => ['required', 'string', 'confirmed', 'different:sandi_lama',
                \Illuminate\Validation\Rules\Password::min(10)->mixedCase()->numbers()],
        ], ['sandi_baru.different' => 'Kata sandi baru tidak boleh sama dengan kata sandi lama.']);
        $user = auth()->user();
        if (! \Illuminate\Support\Facades\Hash::check($data['sandi_lama'], $user->password)) {
            return back()->withErrors(['sandi_lama' => 'Kata sandi lama tidak cocok.']);
        }
        $user->forceFill(['password' => $data['sandi_baru'], 'password_changed_at' => now(), 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
        try { DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete(); } catch (\Throwable) {}
        \App\Models\AktivitasKeamanan::catat($user, 'Kata sandi diubah, sesi lain diakhiri', $request);
        return back()->with('sukses', 'Kata sandi berhasil diubah. Sesi di perangkat lain sudah diakhiri.');
    }
    public function akhiriSesiLain(Request $request) {
        $data = $request->validate(['sandi' => ['required', 'string']]);
        $user = auth()->user();
        if (! \Illuminate\Support\Facades\Hash::check($data['sandi'], $user->password)) {
            return back()->withErrors(['sandi' => 'Kata sandi tidak cocok.']);
        }
        $jumlah = 0;
        try { $jumlah = DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete(); } catch (\Throwable) {}
        // Cookie remember perangkat lain tidak boleh membuat sesi baru.
        $user->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)])->save();
        \App\Models\AktivitasKeamanan::catat($user, 'Sesi perangkat lain diakhiri', $request);
        return back()->with('sukses', $jumlah . ' sesi perangkat lain diakhiri. Perangkat ini tetap masuk.');
    }
    public function aktifkanDuaFaktor(Request $request) {
        $data = $request->validate(['sandi' => ['required', 'string']]);
        $user = auth()->user();
        if (! \Illuminate\Support\Facades\Hash::check($data['sandi'], $user->password)) {
            return back()->withErrors(['sandi' => 'Kata sandi tidak cocok.']);
        }
        if ($user->two_factor_confirmed_at) return back()->withErrors(['sandi' => 'Verifikasi dua langkah sudah aktif.']);
        $user->forceFill(['two_factor_secret' => \App\Support\Totp::buatSecret(), 'two_factor_confirmed_at' => null])->save();
        \App\Models\AktivitasKeamanan::catat($user, 'Penyiapan verifikasi dua langkah dimulai', $request);
        return back()->with('sukses', 'Kunci penyiapan dibuat. Masukkan ke aplikasi authenticator, lalu konfirmasi dengan kode 6 digit.');
    }
    public function konfirmasiDuaFaktor(Request $request) {
        $data = $request->validate(['kode' => ['required', 'string']]);
        $user = auth()->user();
        if (! $user->two_factor_secret || ! \App\Support\Totp::cocok($user->two_factor_secret, $data['kode'])) {
            return back()->withErrors(['kode' => 'Kode authenticator tidak cocok. Cek jam perangkat lalu coba lagi.']);
        }
        $polos = collect(range(1, 8))->map(fn () => strtoupper(\Illuminate\Support\Str::random(4) . '-' . \Illuminate\Support\Str::random(4)))->all();
        $user->forceFill(['two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => collect($polos)->map(fn ($k) => hash('sha256', $k))->all()])->save();
        \App\Models\AktivitasKeamanan::catat($user, 'Verifikasi dua langkah diaktifkan', $request);
        return back()->with('sukses', 'Verifikasi dua langkah aktif. Simpan kode pemulihan di tempat aman, kode ini hanya ditampilkan sekali.')
            ->with('kode_pemulihan', $polos);
    }
    public function nonaktifkanDuaFaktor(Request $request) {
        $data = $request->validate(['sandi' => ['required', 'string'], 'kode' => ['required', 'string']]);
        $user = auth()->user();
        $kodeOk = ($user->two_factor_secret && \App\Support\Totp::cocok($user->two_factor_secret, $data['kode']))
            || in_array(hash('sha256', strtoupper(trim($data['kode']))), $user->two_factor_recovery_codes ?? [], true);
        if (! \Illuminate\Support\Facades\Hash::check($data['sandi'], $user->password) || ! $kodeOk) {
            return back()->withErrors(['kode' => 'Kata sandi atau kode verifikasi tidak cocok.']);
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        \App\Models\AktivitasKeamanan::catat($user, 'Verifikasi dua langkah dinonaktifkan', $request);
        return back()->with('sukses', 'Verifikasi dua langkah dinonaktifkan.');
    }
    /** Pengirim email benar benar aktif hanya bila mailer bukan log atau array. */
    private function mailerAktif(): bool {
        return ! in_array((string) config('mail.default', 'log'), ['log', 'array', ''], true);
    }

    /**
     * Fondasi persetujuan email untuk tambah atau ganti email dan nomor.
     * Perubahan tidak langsung berlaku: tercatat menunggu persetujuan lewat
     * tautan yang hanya dikirim ke email yang sah. Selama pengirim email
     * belum aktif, statusnya jujur menunggu pengirim aktif dan tidak ada
     * klaim email terkirim. Token tidak pernah ditampilkan di halaman.
     */
    public function mintaUbahKontak(Request $request) {
        $data = $request->validate([
            'jenis' => ['required', 'in:email,nomor,verifikasi_email'],
            'nilai' => ['nullable', 'string', 'max:120'],
            'sandi' => ['required', 'string'],
        ]);
        $user = auth()->user();
        if (! \Illuminate\Support\Facades\Hash::check($data['sandi'], $user->password)) {
            return back()->withErrors(['sandi' => 'Kata sandi tidak cocok, permintaan tidak dibuat.']);
        }
        $jenis = $data['jenis'];
        if ($jenis === 'verifikasi_email') {
            if (! $user->email) return back()->withErrors(['nilai' => 'Akun ini belum punya email. Tambahkan email dulu.']);
            if ($user->email_verified_at) return back()->with('sukses', 'Emailmu sudah terverifikasi.');
            $nilaiBaru = $user->email;
            $emailTujuan = $user->email;
        } elseif ($jenis === 'email') {
            $nilaiBaru = strtolower(trim((string) $data['nilai']));
            if (! filter_var($nilaiBaru, FILTER_VALIDATE_EMAIL)) {
                return back()->withErrors(['nilai' => 'Format email baru tidak valid.']);
            }
            if ($nilaiBaru === strtolower((string) $user->email)) {
                return back()->withErrors(['nilai' => 'Email baru sama dengan email sekarang.']);
            }
            if (\App\Models\User::where('email', $nilaiBaru)->whereKeyNot($user->id)->exists()) {
                return back()->withErrors(['nilai' => 'Email itu sudah dipakai akun lain.']);
            }
            // Persetujuan diminta ke email lama yang sah, atau ke email baru
            // bila akun belum punya email sama sekali.
            $emailTujuan = $user->email ?: $nilaiBaru;
        } else {
            $nilaiBaru = \App\Support\NomorIndonesia::normalisasi($data['nilai'] ?? null);
            if (! \App\Support\NomorIndonesia::valid($nilaiBaru)) {
                return back()->withErrors(['nilai' => 'Nomor harus format Indonesia, misalnya 081234567890 atau +6281234567890.']);
            }
            if ($nilaiBaru === $user->phone) {
                return back()->withErrors(['nilai' => 'Nomor baru sama dengan nomor sekarang.']);
            }
            if (\App\Models\User::where('phone', $nilaiBaru)->whereKeyNot($user->id)->exists()) {
                return back()->withErrors(['nilai' => 'Nomor itu sudah dipakai akun lain.']);
            }
            if (! $user->email) {
                return back()->withErrors(['nilai' => 'Tambahkan dan setujui email dulu, persetujuan nomor dikirim lewat email.']);
            }
            $emailTujuan = $user->email;
        }
        // Permintaan lama sejenis dibatalkan supaya hanya satu tautan berlaku.
        \App\Models\PerubahanKontak::where('user_id', $user->id)->where('jenis', $jenis)
            ->whereNull('disetujui_at')->delete();
        $token = \Illuminate\Support\Str::random(64);
        $permintaan = \App\Models\PerubahanKontak::create([
            'user_id' => $user->id, 'jenis' => $jenis, 'nilai_baru' => $nilaiBaru,
            'email_tujuan' => $emailTujuan, 'token_hash' => hash('sha256', $token),
            'status_kirim' => 'menunggu', 'kedaluwarsa_at' => now()->addHour(),
        ]);
        $tautan = url('/toko/pengaturan/keamanan/kontak/setujui/' . $token);
        $isi = "Halo {$user->name},\n\n"
            . "Ada permintaan {$permintaan->labelJenis()} di akun LapakPilot kamu menjadi {$nilaiBaru}.\n"
            . "Bila ini benar kamu, setujui lewat tautan berikut sebelum "
            . $permintaan->kedaluwarsa_at->translatedFormat('d M Y H:i') . " WIB:\n{$tautan}\n\n"
            . "Bila bukan kamu, abaikan email ini dan segera ganti kata sandimu. Tautan hanya berlaku sekali.";
        if ($this->mailerAktif()) {
            try {
                \Illuminate\Support\Facades\Mail::raw($isi, function ($m) use ($emailTujuan, $permintaan) {
                    $m->to($emailTujuan)->subject('Persetujuan ' . $permintaan->labelJenis() . ' LapakPilot');
                });
                $permintaan->update(['status_kirim' => 'terkirim']);
            } catch (\Throwable) {
                $permintaan->update(['status_kirim' => 'gagal']);
            }
        } else {
            // Fondasi persiapan: pengirim email belum aktif, jadi tautan tidak
            // diklaim terkirim dan tidak ditampilkan di halaman mana pun.
            $permintaan->update(['status_kirim' => 'menunggu_smtp']);
        }
        \App\Models\AktivitasKeamanan::catat($user, 'Permintaan ' . $permintaan->labelJenis() . ' dibuat, menunggu persetujuan email', $request);
        $pesan = match ($permintaan->status_kirim) {
            'terkirim' => 'Permintaan tercatat. Email persetujuan dikirim ke ' . $emailTujuan . ', perubahan berlaku sesudah kamu menyetujui lewat tautan di email itu sebelum kedaluwarsa 1 jam.',
            'gagal' => 'Permintaan tercatat menunggu persetujuan, tetapi email persetujuan gagal dikirim dari server. Coba lagi nanti, perubahan belum berlaku.',
            default => 'Permintaan tercatat menunggu persetujuan. Pengirim email LapakPilot belum aktif, jadi email persetujuan belum terkirim dan perubahan belum berlaku sampai pengirim email aktif dan kamu menyetujui lewat tautannya.',
        };
        return back()->with('sukses', $pesan);
    }

    public function batalUbahKontak(Request $request, int $id) {
        $permintaan = \App\Models\PerubahanKontak::where('user_id', auth()->id())->find($id);
        if ($permintaan && ! $permintaan->disetujui_at) {
            $permintaan->delete();
            \App\Models\AktivitasKeamanan::catat(auth()->user(), 'Permintaan perubahan kontak dibatalkan', $request);
            return back()->with('sukses', 'Permintaan perubahan kontak dibatalkan, tautan persetujuannya tidak berlaku lagi.');
        }
        return back()->withErrors(['nilai' => 'Permintaan itu tidak ditemukan atau sudah disetujui.']);
    }

    /** Halaman konfirmasi dari tautan email. GET tidak mengubah apa pun. */
    public function setujuiKontakForm(Request $request, string $token) {
        $permintaan = \App\Models\PerubahanKontak::where('token_hash', hash('sha256', $token))->first();
        if (! auth()->check()) {
            session(['url.intended' => $request->fullUrl()]);
            return redirect('/toko/masuk')->with('sukses', 'Masuk dulu dengan akun yang sama, lalu tautan persetujuan ini dilanjutkan.');
        }
        if (! $permintaan || $permintaan->user_id !== auth()->id()) abort(403);
        return view('shop.setujui-kontak', ['store' => null, 'permintaan' => $permintaan, 'token' => $token]);
    }

    public function setujuiKontak(Request $request, string $token) {
        $permintaan = \App\Models\PerubahanKontak::where('token_hash', hash('sha256', $token))->first();
        if (! $permintaan || $permintaan->user_id !== auth()->id()) abort(403);
        if (! $permintaan->masihBerlaku()) {
            return redirect('/toko/pengaturan/keamanan')
                ->withErrors(['nilai' => 'Tautan persetujuan sudah kedaluwarsa atau sudah dipakai. Buat permintaan baru dari halaman Keamanan akun.']);
        }
        $user = auth()->user();
        if ($permintaan->jenis === 'email') {
            if (\App\Models\User::where('email', $permintaan->nilai_baru)->whereKeyNot($user->id)->exists()) {
                return redirect('/toko/pengaturan/keamanan')->withErrors(['nilai' => 'Email baru sudah dipakai akun lain, perubahan tidak diterapkan.']);
            }
            // Disetujui dari email lama, email baru sendiri belum terverifikasi.
            $user->forceFill(['email' => $permintaan->nilai_baru, 'email_verified_at' => null])->save();
        } elseif ($permintaan->jenis === 'nomor') {
            if (\App\Models\User::where('phone', $permintaan->nilai_baru)->whereKeyNot($user->id)->exists()) {
                return redirect('/toko/pengaturan/keamanan')->withErrors(['nilai' => 'Nomor baru sudah dipakai akun lain, perubahan tidak diterapkan.']);
            }
            $user->forceFill(['phone' => $permintaan->nilai_baru])->save();
        } else {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        $permintaan->update(['disetujui_at' => now()]);
        \App\Models\AktivitasKeamanan::catat($user, $permintaan->labelJenis() . ' disetujui lewat email', $request);
        return redirect('/toko/pengaturan/keamanan')->with('sukses',
            $permintaan->jenis === 'verifikasi_email'
                ? 'Emailmu sekarang terverifikasi.'
                : $permintaan->labelJenis() . ' berhasil diterapkan sesudah persetujuan email.');
    }

    /** Unduh data akun sendiri sebagai JSON, sesudah konfirmasi kata sandi. */
    public function unduhDataAkun(Request $request) {
        $data = $request->validate(['sandi' => ['required', 'string']]);
        $user = auth()->user();
        if (! \Illuminate\Support\Facades\Hash::check($data['sandi'], $user->password)) {
            return back()->withErrors(['sandi' => 'Kata sandi tidak cocok, data tidak diunduh.']);
        }
        $isi = [
            'diunduh_pada' => now()->toIso8601String(),
            'profil' => ['nama' => $user->name, 'email' => $user->email,
                'email_terverifikasi' => (bool) $user->email_verified_at, 'nomor' => $user->phone,
                'kota' => $user->city, 'alamat' => $user->address, 'peran' => $user->role,
                'bergabung' => $user->created_at?->toIso8601String()],
            'pesanan' => Order::with(['product', 'store'])->where('user_id', $user->id)->latest()->get()
                ->map(fn ($o) => ['id' => $o->id, 'produk' => $o->product->name ?? null,
                    'toko' => $o->store->name ?? null, 'jumlah' => $o->qty, 'total' => $o->final_price,
                    'status' => $o->status, 'tanggal' => $o->created_at?->toIso8601String()])->all(),
            'ulasan' => \App\Models\Review::where('user_id', $user->id)->latest()->get()
                ->map(fn ($r) => ['produk_id' => $r->product_id, 'rating' => $r->rating, 'isi' => $r->body,
                    'tanggal' => $r->created_at?->toIso8601String()])->all(),
            'wishlist' => \App\Models\Wishlist::with('product')->where('user_id', $user->id)->get()
                ->map(fn ($w) => $w->product->name ?? null)->filter()->values()->all(),
            'alamat_tersimpan' => \App\Models\Alamat::where('user_id', $user->id)->get()
                ->map(fn ($a) => ['label' => $a->label ?? null, 'alamat' => $a->alamat, 'kota' => $a->kota])->all(),
            'aktivitas_keamanan' => \App\Models\AktivitasKeamanan::where('user_id', $user->id)->latest()->limit(50)->get()
                ->map(fn ($a) => ['jenis' => $a->jenis, 'ip' => $a->ip_address,
                    'tanggal' => $a->created_at?->toIso8601String()])->all(),
        ];
        \App\Models\AktivitasKeamanan::catat($user, 'Data akun diunduh', $request);
        return response()->streamDownload(function () use ($isi) {
            echo json_encode($isi, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, 'lapakpilot-data-akun.json', ['Content-Type' => 'application/json']);
    }

    /**
     * Hapus akun pembeli: data pribadi dianonimkan dan sesi diakhiri.
     * Catatan pesanan toko tetap ada tanpa nama pembeli, supaya riwayat
     * penjualan toko tidak rusak. Akun penjual tidak bisa dihapus dari sini.
     */
    public function hapusAkun(Request $request) {
        $data = $request->validate(['sandi' => ['required', 'string'], 'konfirmasi' => ['required', 'string']]);
        $user = auth()->user();
        if ($user->penjual() || $user->store_id) {
            return back()->withErrors(['konfirmasi' => 'Akun penjual yang punya toko tidak bisa dihapus dari sini, supaya data toko dan pesanan pembeli tidak rusak.']);
        }
        if (! \Illuminate\Support\Facades\Hash::check($data['sandi'], $user->password)
            || strtoupper(trim($data['konfirmasi'])) !== 'HAPUS') {
            return back()->withErrors(['konfirmasi' => 'Kata sandi tidak cocok atau kata konfirmasi bukan HAPUS. Akun tidak dihapus.']);
        }
        DB::transaction(function () use ($user) {
            \App\Models\Wishlist::where('user_id', $user->id)->delete();
            \App\Models\PeringatanProduk::where('user_id', $user->id)->delete();
            \App\Models\Alamat::where('user_id', $user->id)->delete();
            \App\Models\PerubahanKontak::where('user_id', $user->id)->delete();
            Order::where('user_id', $user->id)->update(['buyer_name' => 'Akun dihapus']);
            \App\Models\Review::where('user_id', $user->id)->update(['buyer_name' => 'Akun dihapus']);
            try { DB::table('sessions')->where('user_id', $user->id)->delete(); } catch (\Throwable) {}
            $user->forceFill([
                'name' => 'Akun dihapus',
                'email' => 'dihapus-' . $user->id . '@hapus.lapakpilot.invalid',
                'email_verified_at' => null, 'phone' => null, 'city' => null, 'address' => null,
                'avatar' => null, 'preferences' => null,
                'password' => \Illuminate\Support\Str::random(40),
                'two_factor_secret' => null, 'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
        });
        \Illuminate\Support\Facades\Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/')->with('sukses', 'Akunmu sudah dihapus. Data pribadi dianonimkan dan kamu sudah keluar.');
    }

    public function pengaturanBahasa() {
        return view('shop.pengaturan-bahasa', ['store' => null, 'pref' => $this->preferensi()]);
    }
    public function simpanBahasa(Request $request) {
        $data = $request->validate(['bahasa' => ['required', 'in:id,en']]);
        $this->simpanPreferensi(['bahasa' => $data['bahasa']]);
        return back()->with('sukses', $data['bahasa'] === 'en'
            ? 'Language saved. Main menus now use English.'
            : 'Bahasa tersimpan. Menu utama memakai Bahasa Indonesia.');
    }
    public function pengaturanNotifikasi() {
        return view('shop.pengaturan-notifikasi', ['store' => null, 'pref' => $this->preferensi()]);
    }
    public function pengaturanIzinAi() {
        $user = auth()->user();
        $tokoNara = $user?->penjual() ? $user->store()->with('guardrail')->first() : null;
        return view('shop.pengaturan-izin-ai', ['store' => null, 'user' => $user,
            'pref' => $this->preferensi(), 'kemampuan' => \App\Support\IzinAsisten::KEMAMPUAN,
            'batasanNara' => $tokoNara ? \App\Support\BatasanNara::dariToko($tokoNara) : null,
            'tokoNara' => $tokoNara]);
    }

    /** Satu halaman, satu simpan: batasan Bila dan 18 izin kemampuan pembeli. */
    public function simpanIzinAsistenAi(Request $request) {
        $user = auth()->user();
        abort_unless($user, 403);
        if ($user->penjual()) return $this->simpanBatasanNara($request);
        $aturanIzin = ['ai_mode_izin' => ['required', 'in:tertentu,selalu']];
        foreach (array_keys(\App\Support\IzinAsisten::KEMAMPUAN) as $kunciIzin) {
            $aturanIzin[$kunciIzin] = ['nullable', 'boolean'];
        }
        $data = $request->validate($aturanIzin + [
            'preset' => ['required', 'in:custom,aman,seimbang,cepat,mati'],
            'aktif' => ['nullable', 'boolean'],
            'kemampuan' => ['nullable', 'array'],
            'kemampuan.*' => ['nullable', 'boolean'],
            'mode_jam' => ['nullable', 'in:selalu,batas,toko'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
            'batas_nominal_persetujuan' => ['required', 'integer', 'min:0', 'max:500000'],
            'terapkan_preset' => ['nullable', 'boolean'],
            'paham_dampak' => [\Illuminate\Validation\Rule::requiredIf(fn () => ! ($request->boolean('terapkan_preset') && $request->input('preset') !== 'custom')), 'nullable', 'accepted'],
        ]);
        $setelan = $data['preset'] !== 'custom'
            ? \App\Support\BatasanNara::preset($data['preset'])
            : \App\Support\BatasanNara::normalisasi([
                'preset' => 'custom',
                'aktif' => $request->boolean('aktif'),
                'kemampuan' => collect(array_keys(\App\Support\BatasanNara::KEMAMPUAN))
                    ->mapWithKeys(fn ($k) => [$k => $request->boolean('kemampuan.' . $k)])->all(),
                'mode_jam' => $data['mode_jam'] ?? null,
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'batas_nominal_persetujuan' => $data['batas_nominal_persetujuan'],
            ]);
        $ubah = [
            'ai_mode_izin' => $data['ai_mode_izin'],
            'nara_aktif' => $setelan['aktif'],
            'nara_preset' => $setelan['preset'],
            'nara_mic' => $setelan['kemampuan']['mic'],
            'nara_bacakan' => $setelan['kemampuan']['bacakan'],
            'nara_notifikasi' => $setelan['kemampuan']['notifikasi'],
            'nara_mode_jam' => $setelan['mode_jam'] ?? 'selalu',
            'nara_jam_mulai' => $setelan['jam_mulai'],
            'nara_jam_selesai' => $setelan['jam_selesai'],
            'nara_batas_nominal' => $setelan['batas_nominal_persetujuan'],
        ];
        foreach (array_keys(\App\Support\IzinAsisten::KEMAMPUAN) as $kunciIzin) {
            $ubah[$kunciIzin] = $request->boolean($kunciIzin);
        }
        $this->simpanPreferensi($ubah);
        \App\Models\AktivitasKeamanan::catat($user,
            'Izin Asisten AI dan Asisten Bila disimpan, preset '
            . (\App\Support\BatasanNara::PRESET[$setelan['preset']]['label'] ?? 'Custom')
            . ', mode izin ' . $data['ai_mode_izin'],
            $request);
        return back()->with('sukses', 'Izin Asisten AI tersimpan. Asisten Bila sekarang '
            . ($setelan['aktif'] ? 'aktif' : 'mati') . ', preset '
            . (\App\Support\BatasanNara::PRESET[$setelan['preset']]['label'] ?? 'Custom') . '.');
    }
    public function pengaturanPrivasi(Request $request) {
        $user = auth()->user(); $sesi = collect(); $sesiTersedia = (string) config('session.driver', 'database') === 'database';
        if ($user && $sesiTersedia) {
            try { $sesi = DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->get(); }
            catch (\Throwable) { $sesiTersedia = false; }
            $sesi->each(fn ($x) => $x->label = $this->labelPerangkat($x->user_agent ?? null));
        }
        return view('shop.pengaturan-privasi', ['store' => null, 'user' => $user,
            'nama' => session('buyer_name') ?? $user?->name, 'pref' => $this->preferensi(),
            'sesi' => $sesi, 'sesiIni' => $request->session()->getId(), 'sesiTersedia' => $sesiTersedia]);
    }
    /** Hapus riwayat pencarian dan produk yang dilihat milik sendiri. */
    public function hapusRiwayatPencarian(Request $request) {
        $user = auth()->user();
        $jumlah = 0;
        try { $jumlah = \App\Models\DilihatProduk::where('user_id', $user->id)->delete(); } catch (\Throwable) {}
        \App\Models\AktivitasKeamanan::catat($user, 'Riwayat pencarian dan produk dilihat dihapus', $request);
        return back()->with('sukses', 'Riwayat pencarian dihapus. ' . $jumlah . ' catatan produk yang dilihat dibersihkan dari server.');
    }
    /** Satu pintu simpan saklar Pengaturan: notifikasi, privasi, safe mode, mode tampilan. */
    public function simpanSaklar(Request $request) {
        $kunci = array_merge(['safe_mode', 'notif_pesanan', 'notif_chat', 'notif_promo', 'notif_peringatan_harga', 'notif_keamanan', 'privasi_kota', 'privasi_personalisasi', 'privasi_lokasi', 'privasi_promo_personal'],
            array_keys(\App\Support\IzinAsisten::KEMAMPUAN));
        $ubah = [];
        foreach ($kunci as $k) {
            if ($request->has($k)) $ubah[$k] = $request->boolean($k);
        }
        if ($request->has('ai_mode_izin')) {
            $ubah['ai_mode_izin'] = $request->validate(['ai_mode_izin' => ['in:tertentu,selalu']])['ai_mode_izin'];
        }
        if ($request->has('mode_tampilan')) {
            $ubah['mode_tampilan'] = $request->validate(['mode_tampilan' => ['in:terang,gelap']])['mode_tampilan'];
        }
        if ($request->has('tema_sidebar')) {
            $ubah['tema_sidebar'] = $request->validate(['tema_sidebar' => ['in:navy,langit,putih,gelap']])['tema_sidebar'];
        }
        if ($request->has('retensi_chat_hari')) {
            $ubah['retensi_chat_hari'] = (int) $request->validate(['retensi_chat_hari' => ['in:0,30,90,365']])['retensi_chat_hari'];
        }
        $this->simpanPreferensi($ubah);
        if (($ubah['retensi_chat_hari'] ?? 0) > 0 && auth()->check()) {
            $batas = now()->subDays($ubah['retensi_chat_hari']);
            $idChat = \App\Models\Conversation::where('user_id', auth()->id())->pluck('id');
            $terhapus = \App\Models\Message::whereIn('conversation_id', $idChat)->where('created_at', '<', $batas)->delete();
            \App\Models\AktivitasKeamanan::catat(auth()->user(), 'Retensi chat diatur ' . $ubah['retensi_chat_hari'] . ' hari, ' . $terhapus . ' pesan lama dihapus', $request);
            return back()->with('sukses', 'Retensi chat tersimpan. ' . $terhapus . ' pesan lebih lama dari ' . $ubah['retensi_chat_hari'] . ' hari dihapus dari chat milikmu.');
        }
        if (auth()->check() && array_intersect(array_keys($ubah), ['privasi_kota','privasi_personalisasi','privasi_lokasi','privasi_promo_personal'])) {
            \App\Models\AktivitasKeamanan::catat(auth()->user(), 'Pengaturan privasi diubah', $request);
        }
        return back()->with('sukses', 'Pengaturan tersimpan.');
    }
    public function syarat() {
        return view('shop.syarat', ['store' => null]);
    }
    public function pemberitahuanPrivasi() {
        return view('shop.pemberitahuan-privasi', ['store' => null]);
    }
}
