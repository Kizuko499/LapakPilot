<?php
namespace App\Http\Controllers;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Services\Agent\AgentService;
use Illuminate\Http\Request;
class ShopController extends Controller {
    /** Saring produk ala marketplace: pencarian nama + kategori ikon (nego, harga pas, stok menipis, terlaris). */
    private function saringProduk(Request $request, $query): array {
        $q = trim((string) $request->query('q', ''));
        $kat = (string) $request->query('kategori', 'semua');
        if ($q !== '') {
            $query->where('name', 'like', '%' . $q . '%');
        }
        if ($kat === 'nego') {
            $query->where('negotiable', true);
        } elseif ($kat === 'pas') {
            $query->where('negotiable', false);
        } elseif ($kat === 'menipis') {
            $query->where('stock', '>', 0)->where('stock', '<=', 3);
        } elseif ($kat !== 'laris') {
            $kat = 'semua';
        }
        // Umpan "Buat kamu" menaruh yang paling laris di depan, pola beranda marketplace.
        $query->orderByDesc('sold_count')->orderBy('name');
        return [$query->get(), $q, $kat];
    }

    public function index(Request $request) {
        // Halaman utama adalah marketplace: produk dari semua toko, tiap toko dilayani agennya sendiri.
        [$products, $q, $kat] = $this->saringProduk($request,
            Product::with('store')->where('is_active', true));
        return view('shop.index', ['store' => null, 'products' => $products, 'q' => $q, 'kategori' => $kat,
            'stores' => Store::where('is_active', true)->orderBy('name')->get()]);
    }

    public function storefront(Request $request, Store $store) {
        [$products, $q, $kat] = $this->saringProduk($request,
            $store->products()->where('is_active', true));
        return view('shop.store', ['store' => $store, 'products' => $products, 'q' => $q, 'kategori' => $kat]);
    }

    public function product(Product $product) {
        $lainnya = $product->store->products()->where('is_active', true)
            ->whereKeyNot($product->id)->orderByDesc('sold_count')->limit(6)->get();
        return view('shop.product', ['store' => $product->store, 'product' => $product, 'lainnya' => $lainnya]);
    }
    public function startChat(Request $request, AgentService $agent) {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:60'],
            'product_id' => ['nullable', 'integer'],
            'pesan_awal' => ['nullable', 'string', 'max:300'],
        ]);
        // Chat dilayani agen toko pemilik produk; tanpa produk, pakai toko pertama.
        $produkChat = !empty($data['product_id']) ? Product::find($data['product_id']) : null;
        $conv = Conversation::create(['store_id' => $produkChat->store_id ?? Store::firstOrFail()->id,
            'user_id' => auth()->id(),
            'buyer_name' => $data['buyer_name'], 'product_id' => $data['product_id'] ?? null, 'status' => 'agent']);
        session(['buyer_name' => $data['buyer_name']]);
        if (!empty($data['pesan_awal'])) $agent->handle($conv, $data['pesan_awal']);
        return redirect('/toko/chat/' . $conv->id);
    }
    public function chat(Conversation $conversation) {
        return view('shop.chat', ['store' => $conversation->store, 'conversation' => $conversation,
            'messages' => $conversation->messages()->orderBy('id')->get()]);
    }
    public function send(Request $request, Conversation $conversation, AgentService $agent) {
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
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
            if ($user) $q->where('user_id', $user->id)->orWhere('buyer_name', $user->name);
            if ($nama) $q->orWhere('buyer_name', $nama);
            if (! $user && ! $nama) $q->whereRaw('1 = 0');
        });
    }

    public function orders(Request $request) {
        $nama = $request->query('nama', session('buyer_name'));
        $status = $request->query('status');
        $orders = $this->milikPembeli(Order::with(['product', 'store']), auth()->check() ? null : $nama)
            ->when(in_array($status, ['created', 'paid', 'packed', 'shipped', 'done', 'cancelled'], true),
                fn ($q) => $q->where('status', $status))
            ->latest()->get();
        return view('shop.orders', ['store' => null, 'orders' => $orders, 'status' => $status,
            'nama' => auth()->user()?->name ?? $nama]);
    }

    /** Isi keranjang dari sesi: [product_id => qty] beserta produk dan subtotalnya. */
    private function isiKeranjang(): array {
        $cart = session('cart', []);
        $items = [];
        $subtotal = 0;
        foreach ($cart as $pid => $qty) {
            $p = Product::with('store')->find($pid);
            if (!$p || !$p->is_active) continue;
            $items[] = ['product' => $p, 'qty' => (int) $qty, 'total' => $p->price * (int) $qty];
            $subtotal += $p->price * (int) $qty;
        }
        return [$items, $subtotal];
    }

    public function cart() {
        [$items, $subtotal] = $this->isiKeranjang();
        return view('shop.cart', ['store' => null, 'items' => $items, 'subtotal' => $subtotal]);
    }

    public function addToCart(Product $product) {
        if (!$product->is_active) {
            return back()->with('gagal', $product->name . ' sedang tidak dijual.');
        }
        if ($product->stock < 1) {
            return back()->with('gagal', 'Stok ' . $product->name . ' sedang habis. Chat agen untuk kabar restock.');
        }
        $cart = session('cart', []);
        $cart[$product->id] = min(($cart[$product->id] ?? 0) + 1, max($product->stock, 1));
        session(['cart' => $cart]);
        return back()->with('sukses', $product->name . ' masuk keranjang.');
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
                $lokal = mb_strtolower(trim($kotaPembeli)) === mb_strtolower(trim($toko->city));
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

    public function checkoutForm() {
        [$items, $subtotal] = $this->isiKeranjang();
        if ($items === []) return redirect('/toko/keranjang')->with('gagal', 'Keranjang masih kosong. Tambahkan produk dulu sebelum checkout.');
        $storesToko = collect($items)->pluck('product.store')->filter()->unique('id')->values();
        $user = auth()->user();
        $ongkirAuto = ($user && $user->city) ? $this->ongkirPerToko($items, $user->city, null) : null;
        return view('shop.checkout', ['store' => null, 'items' => $items, 'subtotal' => $subtotal, 'storesToko' => $storesToko,
            'profil' => $user, 'ongkirAuto' => $ongkirAuto]);
    }

    public function checkout(Request $request) {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:60'],
            'alamat' => ['required', 'string', 'max:300'],
            'tujuan' => ['nullable', 'in:semarang,luar'],
            'metode' => ['required', 'in:cod,transfer'],
        ]);
        [$items] = $this->isiKeranjang();
        if ($items === []) return redirect('/');
        foreach ($items as $it) {
            if ($it['qty'] > $it['product']->stock) {
                return back()->with('gagal', 'Stok ' . $it['product']->name . ' tinggal ' . $it['product']->stock . ' pcs, kurangi jumlahnya dulu ya.');
            }
        }
        $user = auth()->user();
        $ongkir = $this->ongkirPerToko($items, $user?->city, $data['tujuan'] ?? null);
        $totalOngkir = array_sum(array_column($ongkir, 'fee'));
        $dibuat = [];
        foreach ($items as $it) {
            $order = Order::create([
                'store_id' => $it['product']->store_id, 'user_id' => $user?->id, 'conversation_id' => null,
                'product_id' => $it['product']->id, 'buyer_name' => $data['buyer_name'],
                'qty' => $it['qty'], 'final_price' => $it['total'], 'source' => 'human', 'status' => 'created',
            ]);
            $it['product']->decrement('stock', $it['qty']);
            $dibuat[] = $order->id;
        }
        // Alamat checkout pertama disimpan ke profil agar checkout berikutnya terisi sendiri.
        if ($user && ! $user->address) {
            $user->update(['address' => $data['alamat']]);
        }
        session()->forget('cart');
        session(['buyer_name' => $data['buyer_name']]);
        return redirect('/toko/pesanan?nama=' . urlencode($data['buyer_name']))
            ->with('sukses', 'Checkout berhasil. ' . count($dibuat) . ' pesanan dibuat (#' . implode(', #', $dibuat) . '). Total ongkir Rp' . number_format($totalOngkir, 0, ',', '.') . ($user?->city ? ' terdeteksi otomatis dari kota profilmu' : '') . ', dibayar ' . ($data['metode'] === 'cod' ? 'di tempat (COD)' : 'lewat transfer') . '.');
    }

    public function notifications() {
        $nama = session('buyer_name');
        $user = auth()->user();
        $pesanan = $this->milikPembeli(Order::with('product'), $user ? null : $nama)->latest()->limit(5)->get();
        $balasan = Message::where('sender', 'agent')
            ->whereHas('conversation', fn ($q) => $this->milikPembeli($q, $user ? null : $nama))
            ->latest()->limit(5)->get();
        return view('shop.notifications', ['store' => null, 'nama' => $user?->name ?? $nama, 'pesanan' => $pesanan, 'balasan' => $balasan]);
    }

    public function account() {
        $user = auth()->user();
        $nama = session('buyer_name') ?? $user?->name;
        $chatAktif = $this->milikPembeli(Conversation::with(['product', 'store']), $user ? null : $nama)
            ->latest()->limit(5)->get();
        $pesananSaya = $this->milikPembeli(Order::with('product'), $user ? null : $nama)->get();
        // Hemat dari nego: selisih harga katalog dan harga final yang benar-benar dibayar.
        $hematNego = $pesananSaya->sum(fn ($o) => $o->product
            ? max(0, $o->product->price * $o->qty - $o->final_price) : 0);
        return view('shop.account', ['store' => null, 'nama' => $nama, 'user' => $user, 'chatAktif' => $chatAktif,
            'hematNego' => $hematNego,
            'statusCounts' => $pesananSaya->countBy('status'),
            'jumlahPesanan' => $pesananSaya->count(),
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

    public function setAccount(Request $request) {
        $data = $request->validate(['buyer_name' => ['required', 'string', 'max:60']]);
        session(['buyer_name' => $data['buyer_name']]);
        return back()->with('sukses', 'Nama tersimpan. Pesanan dan notifikasi akan memakai nama ini.');
    }
}
