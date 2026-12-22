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
    /** Saring produk ala marketplace: pencarian nama + kategori ikon (nego, harga pas, stok menipis, terlaris). */
    private function saringProduk(Request $request, $query): array {
        $q = trim((string) $request->query('q', ''));
        $kat = (string) $request->query('kategori', 'semua');
        if ($q !== '') {
            // Token warna dan jenis dari cari foto dicocokkan ke nama,
            // deskripsi, dan kategori toko. Bukan pengenalan gambar AI.
            foreach (array_filter(preg_split('/\s+/', strtolower($q))) as $token) {
                $query->where(fn ($x) => $x->where('name', 'like', '%' . $token . '%')
                    ->orWhere('description', 'like', '%' . $token . '%')
                    ->orWhereHas('store', fn ($t) => $t->where('category', 'like', '%' . $token . '%')));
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
        } elseif ($kat !== 'laris') {
            $kat = 'semua';
        }
        // Safe mode dari Pengaturan: hanya produk yang masih berstok yang ditampilkan.
        if ($this->preferensi()['safe_mode']) {
            $query->where('stock', '>', 0);
        }
        // Umpan "Buat kamu" menaruh yang paling laris di depan, pola beranda marketplace.
        $query->orderByDesc('sold_count')->orderBy('name');
        return [$query->get(), $q, $kat];
    }

    public function index(Request $request) {
        // Halaman utama adalah marketplace: produk dari semua toko, tiap toko dilayani agennya sendiri.
        [$products, $q, $kat] = $this->saringProduk($request,
            Product::with('store')->where('is_active', true));
        $semuaProduk = Product::with(['store', 'reviews'])->where('is_active', true)->get();
        $hematProduk = Order::where('status', 'done')->get()->groupBy('product_id')
            ->map(fn ($o) => (int) $o->avg(fn ($x) => max(0, (($x->product->price ?? 0) * $x->qty) - $x->final_price)));
        $kaya = function ($daftar) use ($hematProduk) {
            return $daftar->each(function ($p) use ($hematProduk) {
                $p->rating_rata = $p->reviews->count() ? round($p->reviews->avg('rating'), 1) : null;
                $p->jumlah_ulasan = $p->reviews->count();
                $p->hemat_nego = $hematProduk[$p->id] ?? 0;
            });
        };
        $products = $kaya($products->load('reviews'));
        $urut = in_array($request->query('urut'), ['harga-rendah', 'rating'], true) ? $request->query('urut') : 'terlaris';
        if ($urut === 'harga-rendah') {
            $products = $products->sortBy('price')->values();
        } elseif ($urut === 'rating') {
            $products = $products->sortByDesc(fn ($x) => [$x->rating_rata ?? 0, $x->jumlah_ulasan])->values();
        }
        $stores = Store::where('is_active', true)->with(['products' => fn ($x) => $x->where('is_active', true)->with('reviews')])->get()
            ->each(function ($s) {
                $ulasan = $s->products->flatMap->reviews;
                $s->rating = $ulasan->count() ? round($ulasan->avg('rating'), 1) : null;
                $s->jumlah_produk = $s->products->count();
            })->sortByDesc(fn ($s) => $s->products->sum('sold_count'))->values();
        $user = auth()->user();
        $hematSaya = $user ? Order::with('product')->where('user_id', $user->id)->where('status', 'done')->get()
            ->sum(fn ($o) => max(0, (($o->product->price ?? 0) * $o->qty) - $o->final_price)) : 0;
        return view('shop.index', ['store' => null, 'products' => $products, 'q' => $q, 'kategori' => $kat,
            'stores' => $stores, 'hematSaya' => $hematSaya, 'urut' => $urut,
            'hitungBar' => ['semua' => $semuaProduk->count(), 'nego' => $semuaProduk->where('negotiable', true)->count(),
                'pas' => $semuaProduk->where('negotiable', false)->count(),
                'menipis' => $semuaProduk->whereBetween('stock', [1, 3])->count(),
                'laris' => $semuaProduk->where('sold_count', '>', 0)->count()],
            'grupNego' => $kaya($semuaProduk->where('negotiable', true)->sortByDesc('sold_count')->take(10)->values()),
            'grupLaris' => $kaya($semuaProduk->sortByDesc('sold_count')->take(10)->values()),
            'saranCari' => $semuaProduk->map(fn ($p) => ['label' => $p->name, 'jenis' => 'Produk', 'url' => '/toko/produk/' . $p->id])
                ->concat($stores->map(fn ($s) => ['label' => $s->name, 'jenis' => 'Toko · ' . $s->city, 'url' => '/toko/' . $s->slug]))->values(),
            'kataPopuler' => $semuaProduk->sortByDesc('sold_count')->take(5)->pluck('name')]);
    }

    public function semuaToko(Request $request) {
        $q = trim((string) $request->query('q', ''));
        $kategori = (string) $request->query('kategori', 'semua');
        $kota = (string) $request->query('kota', 'semua');
        $urut = (string) $request->query('urut', 'terlaris');
        $toko = Store::where('is_active', true)->with(['products' => fn ($x) => $x->where('is_active', true)->with('reviews')])->get()
            ->map(function ($s) {
                $s->jumlah_produk = $s->products->count();
                $s->total_terjual = $s->products->sum('sold_count');
                $ulasan = $s->products->flatMap->reviews;
                $s->rating = $ulasan->count() ? round($ulasan->avg('rating'), 1) : null;
                $s->jumlah_ulasan = $ulasan->count();
                $s->bisa_nego = $s->products->contains('negotiable', true);
                return $s;
            })
            ->when($q !== '', fn ($c) => $c->filter(fn ($s) => str_contains(strtolower($s->name . ' ' . $s->category . ' ' . $s->city), strtolower($q))))
            ->when($kategori !== 'semua', fn ($c) => $c->where('category', $kategori))
            ->when($kota !== 'semua', fn ($c) => $c->where('city', $kota));
        $toko = ($urut === 'rating'
            ? $toko->sortByDesc(fn ($s) => [$s->rating ?? 0, $s->jumlah_ulasan])
            : $toko->sortByDesc('total_terjual'))->values();
        return view('shop.semua-toko', ['toko' => $toko, 'q' => $q, 'kategori' => $kategori, 'kota' => $kota, 'urut' => $urut,
            'daftarKategori' => Store::where('is_active', true)->distinct()->orderBy('category')->pluck('category'),
            'daftarKota' => Store::where('is_active', true)->distinct()->orderBy('city')->pluck('city'),
            'diikuti' => auth()->check() ? \App\Models\TokoDiikuti::where('user_id', auth()->id())->pluck('store_id')->all() : []]);
    }

    public function storefront(Request $request, Store $store) {
        abort_unless($store->is_active, 404);
        [$products, $q, $kat] = $this->saringProduk($request,
            $store->products()->where('is_active', true));
        $daftarToko = Store::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']);
        $posisiToko = $daftarToko->search(fn ($t) => $t->id === $store->id);
        $jumlahToko = $daftarToko->count();
        return view('shop.store', ['store' => $store, 'products' => $products, 'q' => $q, 'kategori' => $kat,
            'tokoSebelum' => $jumlahToko > 1 ? $daftarToko[($posisiToko - 1 + $jumlahToko) % $jumlahToko] : null,
            'tokoSesudah' => $jumlahToko > 1 ? $daftarToko[($posisiToko + 1) % $jumlahToko] : null,
            'posisiToko' => $posisiToko === false ? 1 : $posisiToko + 1, 'jumlahToko' => $jumlahToko,
            'diikuti' => auth()->check() && \App\Models\TokoDiikuti::where('user_id', auth()->id())->where('store_id', $store->id)->exists(),
            'pengikut' => \App\Models\TokoDiikuti::where('store_id', $store->id)->count()]);
    }

    public function product(Product $product) {
        abort_unless($product->is_active && ! $product->archived_at && $product->store?->is_active, 404);
        \App\Models\ProductEvent::catat($product, 'view');
        $lainnya = $product->store->products()->where('is_active', true)
            ->whereKeyNot($product->id)->orderByDesc('sold_count')->limit(6)->get();
        $ulasan = $product->reviews()->withCount('helpfuls')->latest()->get();
        $ulasan->each(fn ($u) => $u->sayaMembantu = auth()->check() && \App\Models\ReviewHelpful::where('review_id', $u->id)->where('user_id', auth()->id())->exists());
        $diWishlist = false; $peringatanAktif = false;
        if (auth()->check()) {
            \App\Models\DilihatProduk::updateOrCreate(
                ['user_id' => auth()->id(), 'product_id' => $product->id], ['dilihat_pada' => now()]);
            $diWishlist = \App\Models\Wishlist::where('user_id', auth()->id())->where('product_id', $product->id)->exists();
            $peringatanAktif = \App\Models\PeringatanProduk::where('user_id', auth()->id())
                ->where('product_id', $product->id)->where('aktif', true)->exists();
        }
        $luarToko = Product::with('store')->where('is_active', true)->where('stock', '>', 0)
            ->where('store_id', '!=', $product->store_id)
            ->orderByDesc('sold_count')->limit(24)->get()
            ->sortByDesc(fn ($x) => $x->store->category === $product->store->category ? 1 : 0)
            ->take(12)->values();
        $bandingDetail = Product::with(['store', 'reviews'])->where('is_active', true)->whereKeyNot($product->id)
            ->where(fn ($q) => $q->where('store_id', $product->store_id)
                ->orWhereHas('store', fn ($x) => $x->where('category', $product->store->category)))
            ->orderByRaw('ABS(CAST(price AS SIGNED) - ?)', [$product->price])->orderByDesc('sold_count')->limit(3)->get()
            ->each(fn ($x) => $x->rating_rata = $x->reviews->count() ? round($x->reviews->avg('rating'), 1) : null);
        $product->load(['reviews', 'media']);
        $product->rating_rata = $product->reviews->count() ? round($product->reviews->avg('rating'), 1) : null;
        return view('shop.product', ['store' => $product->store, 'product' => $product, 'lainnya' => $lainnya, 'luarToko' => $luarToko,
            'bandingDetail' => $bandingDetail,
            'diikutiToko' => auth()->check() && \App\Models\TokoDiikuti::where('user_id', auth()->id())->where('store_id', $product->store_id)->exists(),
            'diWishlist' => $diWishlist, 'peringatanAktif' => $peringatanAktif,
            'ulasan' => $ulasan, 'rataUlasan' => $ulasan->isNotEmpty() ? round($ulasan->avg('rating'), 1) : null,
            'ringkasanUlasan' => RingkasanUlasan::ringkasan($ulasan), 'chipUlasan' => RingkasanUlasan::kataKunci($ulasan)]);
    }

    /** Kabari saya: peringatan harga turun atau stok kembali, dicek saat halaman notifikasi dibuka. */
    public function kabari(Product $product) {
        abort_unless($product->is_active, 404);
        $jenis = $product->stock < 1 ? 'stok' : 'harga';
        \App\Models\PeringatanProduk::updateOrCreate(
            ['user_id' => auth()->id(), 'product_id' => $product->id, 'jenis' => $jenis],
            ['harga_awal' => $product->price, 'stok_awal' => $product->stock, 'aktif' => true]);
        return back()->with('sukses', $jenis === 'stok'
            ? 'Siap, kamu akan dikabari di Notifikasi saat stok ' . $product->name . ' kembali.'
            : 'Siap, kamu akan dikabari di Notifikasi saat harga ' . $product->name . ' turun dari Rp' . number_format($product->price, 0, ',', '.') . '.');
    }
    public function wishlistToggle(Product $product) {
        $ada = \App\Models\Wishlist::where('user_id', auth()->id())->where('product_id', $product->id)->first();
        if ($ada) { $ada->delete(); return back()->with('sukses', $product->name . ' dihapus dari wishlist.'); }
        \App\Models\Wishlist::create(['user_id' => auth()->id(), 'product_id' => $product->id]);
        return back()->with('sukses', $product->name . ' masuk wishlist.');
    }
    public function wishlist() {
        $wishlist = \App\Models\Wishlist::with('product.store')->where('user_id', auth()->id())->latest()->get()
            ->pluck('product')->filter();
        $terakhir = \App\Models\DilihatProduk::with('product.store')->where('user_id', auth()->id())
            ->orderByDesc('dilihat_pada')->limit(12)->get()->pluck('product')->filter();
        return view('shop.wishlist', ['store' => null, 'wishlist' => $wishlist, 'terakhir' => $terakhir]);
    }
    /** Bandingkan dua produk pilihan dari katalog. */
    public function bandingkan(Request $request) {
        $ids = array_slice(array_map('intval', (array) $request->query('ids', [])), 0, 2);
        $produk = Product::with(['store', 'reviews'])->whereIn('id', $ids)->where('is_active', true)->get()
            ->sortBy(fn ($x) => array_search($x->id, $ids))->values();
        $kota = auth()->user()?->city;
        $baris = $produk->map(fn ($x) => ['produk' => $x,
            'rating' => $x->reviews->isNotEmpty() ? round($x->reviews->avg('rating'), 1) : null,
            'jumlahUlasan' => $x->reviews->count(),
            'ongkir' => $kota && strtolower(trim($kota)) === strtolower(trim($x->store->city))
                ? $x->store->shipping_local_fee : $x->store->shipping_outside_fee,
            'ongkirLabel' => $kota ? (strtolower(trim($kota)) === strtolower(trim($x->store->city)) ? 'dalam kota' : 'luar kota') : 'luar kota (isi kotamu untuk ongkir pasti)']);
        return view('shop.bandingkan', ['store' => null, 'baris' => $baris]);
    }
    /** Chat penjual langsung untuk komplain, terpisah dari chat agen nego. */
    public function chatPenjual(\App\Models\Order $order) {
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        $conv = Conversation::firstOrCreate(
            ['store_id' => $order->store_id, 'user_id' => auth()->id(), 'channel' => 'penjual', 'product_id' => $order->product_id],
            ['buyer_name' => auth()->user()->name, 'status' => 'owner']);
        if ($conv->status === 'agent') $conv->update(['status' => 'owner']);
        return redirect('/toko/chat/' . $conv->id);
    }
    public function simpanAlamat(Request $request) {
        $data = $request->validate(['label' => 'required|string|max:30', 'kota' => 'required|string|max:60',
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
            'alamat' => 'required|string|max:300']);
        $alamat->update($data);
        if ($alamat->utama) auth()->user()->update(['city' => $alamat->kota, 'address' => $alamat->alamat]);
        return back()->with('sukses', 'Alamat ' . $alamat->label . ' diperbarui.');
    }
    /** Halaman semua ulasan produk: filter bintang, kata kunci, foto, dan urutan. */
    public function ulasanProduk(Request $request, Product $product) {
        abort_unless($product->is_active && $product->store?->is_active, 404);
        $rating = $request->query('rating');
        $rating = in_array((string) $rating, ['1','2','3','4','5'], true) ? (int) $rating : null;
        $kata = RingkasanUlasan::labelValid($request->query('kata'));
        $denganFoto = $request->boolean('foto');
        $urut = in_array($request->query('urut'), ['terbaru', 'membantu', 'rating'], true) ? $request->query('urut') : 'terbaru';
        $semua = $product->reviews()->withCount('helpfuls')->latest()->get();
        $semua->each(fn ($u) => $u->sayaMembantu = auth()->check() && \App\Models\ReviewHelpful::where('review_id', $u->id)->where('user_id', auth()->id())->exists());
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
        $ada = \App\Models\ReviewHelpful::where('review_id', $review->id)->where('user_id', auth()->id())->first();
        if ($ada) { $ada->delete(); return back()->with('sukses', 'Tanda membantu dibatalkan.'); }
        \App\Models\ReviewHelpful::create(['review_id' => $review->id, 'user_id' => auth()->id()]);
        return back()->with('sukses', 'Terima kasih, ulasan ditandai membantu.');
    }
    public function startChat(Request $request, AgentService $agent) {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:60'],
            'product_id' => ['nullable', 'integer'],
            'pesan_awal' => ['nullable', 'string', 'max:300'],
        ]);
        // Chat dilayani agen toko pemilik produk; tanpa produk, pakai toko pertama.
        $produkChat = !empty($data['product_id']) ? Product::with('store')->find($data['product_id']) : null;
        if (!empty($data['product_id'])) {
            abort_unless($produkChat && $produkChat->is_active && $produkChat->store?->is_active, 404);
        }
        if ($produkChat) \App\Models\ProductEvent::catat($produkChat, 'chat');
        $conv = Conversation::create(['store_id' => $produkChat->store_id ?? Store::firstOrFail()->id,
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
            'messages' => $conversation->messages()->orderBy('id')->get(), 'deal' => $deal]);
    }
    /** Checkout khusus pesanan deal: harga deal terkunci, manusia menekan bayar. */
    public function dealCheckoutForm(\App\Models\Order $order) {
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        \App\Support\DealKedaluwarsa::cek(auth()->id());
        $order->refresh()->load(['product', 'store']);
        if ($order->status === 'waiting_approval') return redirect('/toko/chat/' . $order->conversation_id)
            ->with('gagal', 'Deal masih menunggu persetujuan toko. Bar Beli muncul sesudah toko menyetujui.');
        if ($order->status !== 'created' || $order->deal_checkout_at) return redirect('/toko/pesanan/' . $order->id)
            ->with('gagal', $order->status === 'cancelled'
                ? 'Harga deal sudah kedaluwarsa, harga kembali normal. Nego lagi untuk harga baru.'
                : 'Pesanan ini sudah checkout.');
        $user = auth()->user();
        $lokal = $user?->city && strtolower(trim($user->city)) === strtolower(trim($order->store->city));
        $ongkir = $lokal ? $order->store->shipping_local_fee : $order->store->shipping_outside_fee;
        return view('shop.deal-checkout', ['store' => null, 'o' => $order, 'profil' => $user, 'ongkir' => $ongkir,
            'alamats' => \App\Models\Alamat::where('user_id', $user->id)->orderByDesc('utama')->get()]);
    }
    public function dealCheckout(Request $request, \App\Models\Order $order) {
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        \App\Support\DealKedaluwarsa::cek(auth()->id());
        $order->refresh();
        abort_unless($order->status === 'created' && ! $order->deal_checkout_at, 403);
        $data = $request->validate(['buyer_name' => 'required|string|max:60', 'alamat' => 'required|string|max:300',
            'alamat_id' => 'nullable|integer',
            'metode' => 'required|in:cod,ewallet_gopay,ewallet_ovo,ewallet_dana,ewallet_shopeepay,ewallet_linkaja,va_bca,va_mandiri,va_bri,va_bni,va_bsi,va_permata']);
        $alamatPilih = (! empty($data['alamat_id']))
            ? \App\Models\Alamat::where('user_id', auth()->id())->find($data['alamat_id']) : null;
        $order->update(['buyer_name' => $data['buyer_name'], 'deal_checkout_at' => now(),
            'shipping_address' => $alamatPilih ? $alamatPilih->alamat . ', ' . $alamatPilih->kota : $data['alamat'],
            'status' => $data['metode'] === 'cod' ? 'created' : 'paid', 'payment_method' => $data['metode']]);
        return redirect('/toko/pesanan/' . $order->id)->with('sukses',
            'Checkout deal berhasil di harga Rp' . number_format($order->final_price, 0, ',', '.')
            . '. Pembayaran simulasi demo, petunjuk dikirim sesudah pesanan dibuat.');
    }
    public function send(Request $request, Conversation $conversation, AgentService $agent) {
        abort_unless($conversation->user_id !== null && $conversation->user_id === auth()->id(), 403);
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
            // Tamu: nama sesi hanya untuk record lama tanpa pemilik akun.
            if ($nama) $q->whereNull('user_id')->where('buyer_name', $nama);
            else $q->whereRaw('1 = 0');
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
        $order->load(['product', 'store', 'conversation.messages']);
        $ulasanSaya = \App\Models\Review::where('order_id', $order->id)->first()
            ?? \App\Models\Review::where('user_id', auth()->id())->where('product_id', $order->product_id)
                ->whereNull('order_id')->latest()->first();
        // Rekomendasi menyesuaikan barang yang dibeli: toko dan kategori sama
        // didahulukan, lalu harga terdekat, baru terlaris.
        $hargaAcuan = $order->product->price ?? 0;
        $rekomendasi = \App\Models\Product::with('store')->where('is_active', true)->where('stock', '>', 0)
            ->where('id', '!=', $order->product_id)->get()
            ->sortBy(fn ($x) => [
                $x->store_id === $order->store_id ? 0 : 1,
                ($x->store->category ?? '') === ($order->store->category ?? '') ? 0 : 1,
                abs($x->price - $hargaAcuan),
                -$x->sold_count,
            ])->take(4)->values();
        return view('shop.order-detail', ['store' => null, 'o' => $order, 'rekomendasi' => $rekomendasi, 'ulasanSaya' => $ulasanSaya,
            'lacak' => \App\Support\LacakPengiriman::buat($order, auth()->user()?->city)]);
    }

    public function orderInvoice(\App\Models\Order $order) {
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        $order->load(['product', 'store']);
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('shop.invoice', ['o' => $order])->download('invoice-pesanan-' . $order->id . '.pdf');
    }

    public function orderReview(Request $request, \App\Models\Order $order) {
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        abort_unless($order->status === 'done' && $order->product_id, 403);
        $sudah = \App\Models\Review::where('order_id', $order->id)->exists()
            || \App\Models\Review::where('user_id', auth()->id())->where('product_id', $order->product_id)->whereNull('order_id')->exists();
        if ($sudah) return back()->with('gagal', 'Ulasan untuk pesanan ini sudah terkirim dan hanya bisa dikirim satu kali.');
        $data = $request->validate(['rating' => 'required|integer|min:1|max:5', 'body' => 'required|string|max:500',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048']);
        $foto = $request->hasFile('foto') ? $request->file('foto')->store('ulasan', 'public') : null;
        \App\Models\Review::create(['product_id' => $order->product_id, 'user_id' => auth()->id(), 'order_id' => $order->id,
            'buyer_name' => auth()->user()->name, 'rating' => $data['rating'], 'body' => $data['body'], 'foto' => $foto]);
        return back()->with('sukses', 'Ulasanmu terkirim. Terima kasih.');
    }

    public function orderCancel(\App\Models\Order $order) {
        abort_unless($order->user_id !== null && $order->user_id === auth()->id(), 403);
        abort_unless($order->status === 'created', 403);
        // Kunci baris dan cek ulang di dalam transaksi: klik ganda atau
        // balapan dengan kedaluwarsa deal tidak mengembalikan stok dua kali.
        DB::transaction(function () use ($order) {
            $o = \App\Models\Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $o || $o->user_id !== auth()->id() || $o->status !== 'created') return;
            $o->update(['status' => 'cancelled']);
            $produk = $o->product_id ? Product::whereKey($o->product_id)->lockForUpdate()->first() : null;
            if ($produk) {
                $produk->increment('stock', $o->qty);
                $produk->decrement('sold_count', min($o->qty, max(0, $produk->sold_count)));
            }
        });
        return back()->with('sukses', 'Pesanan dibatalkan dan stok dikembalikan.');
    }

    /** Isi keranjang dari sesi: [product_id => qty] beserta produk dan subtotalnya. */
    private function isiKeranjang(bool $hanyaDipilih = false): array {
        $cart = session('cart', []);
        $pilih = session('cart_pilih');
        $items = [];
        $subtotal = 0;
        foreach ($cart as $pid => $qty) {
            $p = Product::with('store')->find($pid);
            if (!$p || !$p->is_active) continue;
            $dipilih = $pilih === null || in_array((int) $pid, array_map('intval', $pilih), true);
            if ($hanyaDipilih && ! $dipilih) continue;
            $items[] = ['product' => $p, 'qty' => (int) $qty, 'total' => $p->price * (int) $qty, 'dipilih' => $dipilih];
            if ($dipilih) $subtotal += $p->price * (int) $qty;
        }
        return [$items, $subtotal];
    }

    public function pilihKeranjang(Request $request) {
        $pilih = array_map('intval', (array) $request->input('pilih', []));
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
        if (!$product->is_active) {
            return back()->with('gagal', $product->name . ' sedang tidak dijual.');
        }
        if ($product->stock < 1) {
            return back()->with('gagal', 'Stok ' . $product->name . ' sedang habis. Chat agen untuk kabar restock.');
        }
        $cart = session('cart', []);
        $qty = $this->qtyValid($request, $product);
        $cart[$product->id] = min(($cart[$product->id] ?? 0) + $qty, max($product->stock, 1));
        session(['cart' => $cart]);
        \App\Models\ProductEvent::catat($product, 'cart', $qty);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'total' => array_sum($cart), 'pesan' => $product->name . ' ditambahkan ke keranjang']);
        }
        return back()->with('sukses', $product->name . ' masuk keranjang.');
    }

    // Beli langsung: masuk keranjang lalu lompat ke checkout.
    public function beliLangsung(\Illuminate\Http\Request $request, Product $product) {
        if (!$product->is_active) {
            return back()->with('gagal', $product->name . ' sedang tidak dijual.');
        }
        if ($product->stock < 1) {
            return back()->with('gagal', 'Stok ' . $product->name . ' sedang habis. Chat agen untuk kabar restock.');
        }
        $cart = session('cart', []);
        $qty = $this->qtyValid($request, $product);
        $cart[$product->id] = min(($cart[$product->id] ?? 0) + $qty, max($product->stock, 1));
        session(['cart' => $cart]);
        \App\Models\ProductEvent::catat($product, 'cart', $qty);
        return redirect('/toko/checkout');
    }

    public function updateCart(Request $request) {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'aksi' => ['required', 'in:tambah,kurang,hapus'],
        ]);
        $cart = session('cart', []);
        $pid = (int) $data['product_id'];
        if ($data['aksi'] === 'hapus') {
            unset($cart[$pid]);
        } elseif ($data['aksi'] === 'tambah') {
            $p = Product::find($pid);
            $cart[$pid] = min(($cart[$pid] ?? 0) + 1, max($p->stock ?? 1, 1));
        } else {
            $cart[$pid] = ($cart[$pid] ?? 1) - 1;
            if ($cart[$pid] <= 0) unset($cart[$pid]);
        }
        session(['cart' => $cart]);
        return back();
    }

    /** Ongkir per toko: otomatis dari kota profil pembeli bila ada, selain itu ikut pilihan tujuan manual. */
    private function ongkirPerToko(array $items, ?string $kotaPembeli, ?string $tujuan): array {
        $perToko = [];
        foreach ($items as $it) {
            $toko = $it['product']->store;
            if (! $toko || isset($perToko[$toko->id])) continue;
            if ($kotaPembeli) {
                $lokal = strtolower(trim($kotaPembeli)) === strtolower(trim($toko->city));
                $perToko[$toko->id] = ['toko' => $toko, 'fee' => $lokal ? $toko->shipping_local_fee : $toko->shipping_outside_fee,
                    'label' => $lokal ? 'dalam kota ' . $toko->city . ' (otomatis dari kotamu)' : 'luar kota (otomatis dari kotamu)'];
            } else {
                $lokal = $tujuan !== 'luar';
                $perToko[$toko->id] = ['toko' => $toko, 'fee' => $lokal ? $toko->shipping_local_fee : $toko->shipping_outside_fee,
                    'label' => $lokal ? 'dalam kota' : 'luar kota'];
            }
        }
        return $perToko;
    }


    /** Ongkir per toko untuk evaluasi kupon, selalu dari server. */
    private function ongkirUntukKupon(array $items, ?string $tujuan = null): array {
        $user = auth()->user();
        return $this->ongkirPerToko($items, $user?->city, $tujuan);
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
    private function evaluasiRedeemKupon(string $kode, array $items, ?int $kuponIdPilihan = null, ?string $tujuan = null): array {
        $kode = strtoupper(trim($kode));
        $semua = \App\Models\Kupon::with(['store', 'product'])->where('kode', $kode)->get();
        if ($semua->isEmpty()) return ['ok' => false, 'pesan' => 'Kode kupon ' . $kode . ' tidak ditemukan. Periksa lagi tulisannya ya.'];
        if ($kuponIdPilihan) {
            $khusus = $semua->firstWhere('id', $kuponIdPilihan);
            if ($khusus) $semua = collect([$khusus]);
        }
        $ongkir = $this->ongkirUntukKupon($items, $tujuan);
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
                'pesan' => 'Kupon ' . $k->kode . ' dari ' . $k->store->name . ' (' . $k->jenisLabel() . ') berhasil di-redeem dan sedang dipakai. Syarat: ' . $k->syaratTeks() . '.'];
        }
        $hasil = $semua->map(function ($k) use ($items, $ongkir) {
            $cek = \App\Support\KuponPromo::evaluasi($k, $items, auth()->id(), (int) ($ongkir[$k->store_id]['fee'] ?? 0));
            return ['kupon' => $k] + $cek;
        });
        $layak = $hasil->filter(fn ($h) => $h['ok'])->sortByDesc('diskon')->values();
        if ($layak->isNotEmpty()) {
            $pilih = $layak->first();
            return ['ok' => true, 'kupon' => $pilih['kupon'], 'diskon' => $pilih['diskon'], 'alokasi' => $pilih['alokasi'],
                'pesan' => 'Kupon ' . $pilih['kupon']->kode . ' dari ' . $pilih['kupon']->store->name . ' (' . $pilih['kupon']->jenisLabel() . ') berhasil di-redeem. Hemat Rp' . number_format($pilih['diskon'], 0, ',', '.') . ' untuk keranjang ini.'];
        }
        // Alasan paling relevan: kupon yang tokonya ada di keranjang dulu.
        $diKeranjang = $hasil->first(fn ($h) => collect($items)->contains(fn ($it) => (int) $it['product']->store_id === (int) $h['kupon']->store_id));
        return ['ok' => false, 'pesan' => ($diKeranjang ?? $hasil->first())['alasan']];
    }

    /** Daftar kupon aktif untuk checkout: kelayakan dan potongan dihitung server dari isi keranjang. */
    private function daftarKuponCheckout(array $items): array {
        $ongkir = $this->ongkirUntukKupon($items);
        $kupons = \App\Models\Kupon::with(['store', 'product'])->berlaku()->get();
        $this->catatKuponDilihat($kupons);
        return $kupons->map(function ($k) use ($items, $ongkir) {
                $cek = \App\Support\KuponPromo::evaluasi($k, $items, auth()->id(), (int) ($ongkir[$k->store_id]['fee'] ?? 0));
                return ['kupon' => $k, 'bisa' => $cek['ok'], 'diskon' => $cek['diskon'], 'alasan' => $cek['alasan']];
            })
            ->sortByDesc(fn ($d) => [$d['bisa'] ? 1 : 0, $d['diskon']])
            ->values()->all();
    }

    public function checkoutForm() {
        [$items, $subtotal] = $this->isiKeranjang(true);
        if ($items === []) return redirect('/toko/keranjang')->with('gagal', 'Belum ada barang yang dicentang untuk checkout.')->with('gagal', 'Keranjang masih kosong. Tambahkan produk dulu sebelum checkout.');
        $storesToko = collect($items)->pluck('product.store')->filter()->unique('id')->values();
        $user = auth()->user();
        $ongkirAuto = ($user && $user->city) ? $this->ongkirPerToko($items, $user->city, null) : null;
        $daftarKupon = $this->daftarKuponCheckout($items);
        $kodeTerpilih = strtoupper(trim((string) session('_old_input.kupon', session('kupon_pilihan', ''))));
        $idTerpilih = (int) session('kupon_pilihan_id', 0);
        $kuponTerpilih = collect($daftarKupon)->first(fn ($d) => $d['bisa'] && ($idTerpilih ? $d['kupon']->id === $idTerpilih : $d['kupon']->kode === $kodeTerpilih));
        return view('shop.checkout', ['store' => null, 'items' => $items, 'subtotal' => $subtotal, 'storesToko' => $storesToko,
            'profil' => $user, 'ongkirAuto' => $ongkirAuto,
            'daftarKupon' => $daftarKupon, 'kuponTerpilih' => $kuponTerpilih,
            'alamats' => $user ? \App\Models\Alamat::where('user_id', $user->id)->orderByDesc('utama')->get() : collect()]);
    }

    public function checkout(Request $request) {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:60'],
            'alamat' => ['required', 'string', 'max:300'],
            'tujuan' => ['nullable', 'in:semarang,luar'],
            'alamat_id' => ['nullable', 'integer'],
            'kupon' => ['nullable', 'string', 'max:30'],
            'metode' => ['required', 'in:cod,ewallet_gopay,ewallet_ovo,ewallet_dana,ewallet_shopeepay,ewallet_linkaja,va_bca,va_mandiri,va_bri,va_bni,va_bsi,va_permata'],
        ]);
        [$items] = $this->isiKeranjang(true);
        if ($items === []) return redirect('/toko/keranjang');
        $user = auth()->user();
        $alamatPilih = (! empty($data['alamat_id']) && $user)
            ? \App\Models\Alamat::where('user_id', $user->id)->find($data['alamat_id']) : null;
        if ($alamatPilih) $data['alamat'] = $alamatPilih->alamat . ', ' . $alamatPilih->kota;
        $kupon = null;
        if (! empty($data['kupon'])) {
            $idPilihan = (int) session('kupon_pilihan_id', 0);
            $evaluasi = $this->evaluasiRedeemKupon($data['kupon'], $items, $idPilihan ?: null, $data['tujuan'] ?? null);
            if (! $evaluasi['ok']) return back()->withInput()->with('gagal', $evaluasi['pesan']);
            $kupon = $evaluasi['kupon'];
        }
        $ongkir = $this->ongkirPerToko($items, $alamatPilih?->kota ?? $user?->city, $data['tujuan'] ?? null);
        $totalOngkir = array_sum(array_column($ongkir, 'fee'));
        // Transaksi + kunci baris produk: stok dicek ulang di dalam kunci,
        // jadi dua checkout bersamaan tidak bisa membuat stok minus.
        $hasil = DB::transaction(function () use ($items, $data, $user, $kupon, $ongkir) {
            $dibuat = [];
            // Kunci baris kupon dan produk: kuota, syarat, dan potongan
            // dihitung ulang dari data terkunci, jadi checkout bersamaan
            // tidak bisa melewati kuota atau memakai potongan basi.
            $kuponSegar = $kupon ? \App\Models\Kupon::with(['store', 'product'])->whereKey($kupon->id)->lockForUpdate()->first() : null;
            $produkTerkunci = [];
            foreach ($items as $it) {
                $produk = Product::with('store')->whereKey($it['product']->id)->lockForUpdate()->first();
                if (! $produk || ! $produk->is_active || $it['qty'] > $produk->stock) {
                    return ['gagal' => 'Stok ' . $it['product']->name . ' tinggal ' . ($produk->stock ?? 0) . ' pcs atau produk tidak tersedia, periksa keranjangmu dulu ya.'];
                }
                $produkTerkunci[] = ['product' => $produk, 'qty' => (int) $it['qty'],
                    'total' => (int) $produk->price * (int) $it['qty']];
            }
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
            foreach ($produkTerkunci as $it) {
                $produk = $it['product'];
                $subtotalItem = $it['total'];
                $diskon = min((int) ($alokasi[$produk->id] ?? 0), $subtotalItem);
                $order = Order::create([
                    'store_id' => $produk->store_id, 'user_id' => $user?->id, 'conversation_id' => null,
                    'product_id' => $produk->id, 'buyer_name' => $data['buyer_name'],
                    'qty' => $it['qty'], 'final_price' => $subtotalItem - $diskon, 'source' => 'human',
                    'status' => $data['metode'] === 'cod' ? 'created' : 'paid', 'deal_checkout_at' => now(), 'payment_method' => $data['metode'],
                    'shipping_address' => $data['alamat'],
                    'kupon_kode' => $diskon > 0 ? $kuponSegar->kode : null, 'diskon_kupon' => $diskon,
                    'kupon_id' => $diskon > 0 ? $kuponSegar->id : null,
                ]);
                if ($kuponSegar && (int) $produk->store_id === (int) $kuponSegar->store_id) {
                    $omzetTokoKupon += $subtotalItem - $diskon;
                }
                $produk->decrement('stock', $it['qty']);
                $produk->increment('sold_count', $it['qty']);
                $dibuat[] = $order->id;
            }
            if ($kuponSegar && $diskonTotal > 0) {
                \App\Models\KuponEvent::catat($kuponSegar, 'pakai', $user?->id, $diskonTotal, $omzetTokoKupon, $dibuat[0] ?? null);
            }
            return ['dibuat' => $dibuat];
        });
        if (isset($hasil['gagal'])) return back()->with('gagal', $hasil['gagal']);
        $dibuat = $hasil['dibuat'];
        // Alamat checkout pertama disimpan ke profil agar checkout berikutnya terisi sendiri.
        if ($user && ! $user->address) {
            $user->update(['address' => $data['alamat']]);
        }
        $labelMetode = [
            'cod' => 'di tempat (COD)',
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
        return redirect('/toko/pesanan?nama=' . urlencode($data['buyer_name']))
            ->with('sukses', 'Checkout berhasil. ' . count($dibuat) . ' pesanan dibuat (#' . implode(', #', $dibuat) . '). Total ongkir Rp' . number_format($totalOngkir, 0, ',', '.') . ($user?->city ? ' terdeteksi otomatis dari kota profilmu' : '') . ', dibayar ' . $labelMetode . '. Petunjuk pembayaran dikirim sesudah pesanan dibuat.');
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
            ? Message::where('sender', 'agent')
                ->whereHas('conversation', fn ($q) => $this->milikPembeli($q, $user ? null : $nama))
                ->latest()->limit(5)->get()
            : collect();
        $peringatan = collect();
        if ($user && $pref['notif_peringatan_harga']) {
            $peringatan = \App\Models\PeringatanProduk::with('product')->where('user_id', $user->id)->where('aktif', true)->get()
                ->filter(fn ($x) => $x->product && (($x->jenis === 'harga' && $x->product->price < $x->harga_awal)
                    || ($x->jenis === 'stok' && $x->product->stock > 0
                        && ($x->stok_awal === null || $x->stok_awal < 1))));
            // Sekali tampil lalu nonaktif, supaya tidak muncul berulang. Demo: dicek saat halaman dibuka.
            $peringatan->each(fn ($x) => $x->update(['aktif' => false]));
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
            $ikut = \App\Models\TokoDiikuti::where('user_id', $user->id)->get();
            foreach ($ikut as $ik) {
                $produkBaruToko = $produkBaruToko->concat(Product::with('store')->where('store_id', $ik->store_id)
                    ->where('is_active', true)->where('created_at', '>', $ik->created_at)->latest('id')->limit(3)->get());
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
        foreach ($peringatan as $x) $item->push(['kunci' => 'peringatan-' . $x->id . '-' . $x->updated_at->timestamp, 'jenis' => 'harga',
            'judul' => ($x->jenis === 'stok' ? 'Stok kembali: ' : 'Harga turun: ') . $x->product->name,
            'isi' => 'Sekarang Rp' . number_format($x->product->price, 0, ',', '.') . ', stok ' . $x->product->stock . ' pcs.',
            'waktu' => $x->updated_at, 'url' => '/toko/produk/' . $x->product_id, 'aksi' => 'Lihat produk', 'gambar' => $x->product->image]);
        foreach ($promo as $k) $item->push(['kunci' => 'promo-' . $k->id, 'jenis' => 'promo',
            'judul' => 'Promo ' . $k->store->name . ': kupon ' . $k->kode,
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
        $item = $item->reject(fn ($x) => in_array($x['kunci'], $diarsip, true))
            ->map(fn ($x) => $x + ['belum' => ! $terakhirDibaca || $x['waktu']->gt($terakhirDibaca)])
            ->sortByDesc('waktu')->values();
        $saring = (string) request()->query('jenis', 'semua');
        return view('shop.notifications', ['store' => null, 'nama' => $user?->name ?? $nama,
            'pesanan' => $pesanan, 'balasan' => $balasan, 'peringatan' => $peringatan,
            'promo' => $promo, 'keamanan' => $keamanan, 'pref' => $pref, 'item' => $item,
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
        if (preg_match('/^promo-(\d+)$/', $kunci, $m)) {
            $kupon = \App\Models\Kupon::find($m[1]);
            return $kupon && Order::where('user_id', $uid)->where('store_id', $kupon->store_id)->exists();
        }
        if (preg_match('/^toko-baru-(\d+)$/', $kunci, $m)) {
            $produk = Product::find($m[1]);
            return $produk && \App\Models\TokoDiikuti::where('user_id', $uid)->where('store_id', $produk->store_id)->exists();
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
        \App\Models\Order::where('conversation_id', $conversation->id)->update(['conversation_id' => null]);
        $conversation->messages()->delete();
        $conversation->delete();
        return back()->with('sukses', 'Chat nego dihapus dari daftarmu. Pesanan yang sudah jadi tidak ikut terhapus.');
    }

    public function kuponPembeli(\Illuminate\Http\Request $request) {
        $kupon = \App\Models\Kupon::with(['store', 'product'])->berlaku()->latest()->get();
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
            'kupon_id' => $kupon->id, 'toko' => $kupon->store->name, 'persen' => $kupon->persen,
            'diskon' => $hasil['diskon'], 'pesan' => $hasil['pesan']]);
        if (($data['asal'] ?? null) === 'kupon') return redirect('/toko/kupon')->with('sukses', $hasil['pesan']);
        if ($items !== []) return redirect('/toko/checkout')->with('sukses', $hasil['pesan']);
        return redirect('/toko/kupon')->with('sukses', $hasil['pesan']);
    }

    /** Pilih kupon dari daftar untuk checkout berikutnya; redeem manual lewat kuponRedeem. */
    public function kuponPakai(Request $request) {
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
        $ulasan = $user
            ? \App\Models\Review::where('user_id', $user->id)->count()
            : ($nama ? \App\Models\Review::whereNull('user_id')->where('buyer_name', $nama)->count() : 0);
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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:300'],
        ]);
        auth()->user()->update($data);
        session(['buyer_name' => $data['name']]);
        return back()->with('sukses', 'Profil tersimpan. Kota dan alamatmu sekarang dipakai otomatis saat checkout.');
    }

    /** Foto profil: karakter bawaan, album, atau kamera HP. */
    public function updateAvatar(Request $request) {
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
            $user->update(['avatar' => 'preset:' . \App\Support\AvatarPreset::idResmi($request->input('preset'))]);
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
        $bawaan = ['bahasa' => 'id', 'safe_mode' => false, 'mode_tampilan' => 'terang',
            'notif_pesanan' => true, 'notif_chat' => true, 'notif_promo' => false,
            'notif_peringatan_harga' => true, 'notif_keamanan' => true,
            'privasi_kota' => true, 'privasi_personalisasi' => true]
            + \App\Support\IzinAsisten::bawaan();
        $tersimpan = auth()->check() ? (auth()->user()->preferences ?? []) : session('preferensi', []);
        $hasil = array_merge($bawaan, is_array($tersimpan) ? $tersimpan : []);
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
    public function pengaturanProfil() {
        $statistik = $this->statistikPembeli();
        return view('shop.pengaturan-profil', ['store' => null, 'user' => auth()->user(),
            'statistik' => $statistik, 'level' => $statistik['level'],
            'alamats' => auth()->check() ? \App\Models\Alamat::where('user_id', auth()->id())->orderByDesc('utama')->latest()->get() : collect(),
            'nama' => session('buyer_name') ?? auth()->user()?->name]);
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
        $user->forceFill(['password' => $data['sandi_baru'], 'password_changed_at' => now()])->save();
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
        return view('shop.pengaturan-izin-ai', ['store' => null, 'user' => auth()->user(),
            'pref' => $this->preferensi(), 'kemampuan' => \App\Support\IzinAsisten::KEMAMPUAN]);
    }
    public function pengaturanPrivasi() {
        return view('shop.pengaturan-privasi', ['store' => null, 'user' => auth()->user(),
            'nama' => session('buyer_name') ?? auth()->user()?->name, 'pref' => $this->preferensi()]);
    }
    /** Satu pintu simpan saklar Pengaturan: notifikasi, privasi, safe mode, mode tampilan. */
    public function simpanSaklar(Request $request) {
        $kunci = array_merge(['safe_mode', 'notif_pesanan', 'notif_chat', 'notif_promo', 'notif_peringatan_harga', 'notif_keamanan', 'privasi_kota', 'privasi_personalisasi'],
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
        $this->simpanPreferensi($ubah);
        return back()->with('sukses', 'Pengaturan tersimpan.');
    }
    public function syarat() {
        return view('shop.syarat', ['store' => null]);
    }
    public function pemberitahuanPrivasi() {
        return view('shop.pemberitahuan-privasi', ['store' => null]);
    }
}
