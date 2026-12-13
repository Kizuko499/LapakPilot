<?php

namespace App\Http\Controllers;

use App\Models\Guardrail;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /** Pagar bawaan untuk toko yang baru dibuka, sama seperti toko demo. */
    public const PAGAR_BAWAAN = [
        'max_discount_percent' => 20,
        'auto_order_limit' => 500000,
        'allow_orders' => true,
        'allow_restock_proposals' => true,
        'allow_refund_approval' => false,
        'platform_fee_percent' => 6,
        'min_margin_percent' => 15,
    ];

    /** Email akun penjual demo hasil seeder, untuk tombol masuk 1 klik. */
    public const EMAIL_PENJUAL_DEMO = 'pemilik@berkahsneakers.id';

    /** Email akun pembeli demo hasil seeder, untuk tombol masuk 1 klik. */
    public const EMAIL_PEMBELI_DEMO = 'pembeli@contoh.id';

    // ---------- Pintu lama, diarahkan ke pintu baru ----------
    public function showLogin()
    {
        return redirect('/toko/masuk');
    }

    public function showRegister()
    {
        return redirect('/toko/daftar');
    }

    // ---------- Penjual ----------
    public function showSellerLogin()
    {
        if (auth()->check() && auth()->user()->penjual()) {
            return redirect('/konsol');
        }
        return view('auth.penjual-masuk', ['store' => Store::firstOrFail()]);
    }

    public function sellerLogin(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        if (! auth()->user()->penjual()) {
            $nama = auth()->user()->name;
            Auth::logout();
            return back()->withErrors(['email' => 'Akun ' . $nama . ' bukan akun penjual. Pembeli masuk lewat halaman Masuk Pembeli.'])->onlyInput('email');
        }
        return redirect()->intended('/konsol')
            ->with('sukses', 'Selamat datang kembali. Kamu mengelola ' . auth()->user()->store->name . '.');
    }

    public function demoSellerLogin(Request $request)
    {
        $demo = User::where('email', self::EMAIL_PENJUAL_DEMO)->first();
        if (! $demo) {
            return back()->withErrors(['email' => 'Akun demo penjual belum tersedia. Jalankan Atur Ulang Data Demo dulu.']);
        }
        Auth::login($demo);
        $request->session()->regenerate();
        return redirect('/konsol')
            ->with('sukses', 'Kamu masuk sebagai Demo Pemilik ' . $demo->store->name . '. Semua data di konsol ini data contoh.');
    }

    // ---------- Pembeli ----------
    public function showBuyerLogin()
    {
        if (auth()->check()) {
            return redirect(auth()->user()->penjual() ? '/konsol' : '/');
        }
        return view('shop.masuk', ['store' => null]);
    }

    public function buyerLogin(Request $request)
    {
        $data = $request->validate([
            'identitas' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ]);
        $identitas = trim($data['identitas']);
        $user = User::where('email', $identitas)->orWhere('phone', $identitas)->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['identitas' => 'Email, nomor WhatsApp, atau kata sandi salah.'])->onlyInput('identitas');
        }
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        if ($user->penjual()) {
            return redirect()->intended('/konsol')
                ->with('sukses', 'Selamat datang kembali. Kamu mengelola ' . $user->store->name . '.');
        }
        session(['buyer_name' => $user->name]);
        return redirect()->intended('/')
            ->with('sukses', 'Selamat datang kembali, ' . $user->name . '. Selamat belanja.');
    }

    public function demoBuyerLogin(Request $request)
    {
        $demo = User::where('email', self::EMAIL_PEMBELI_DEMO)->first();
        if (! $demo) {
            return back()->withErrors(['identitas' => 'Akun demo pembeli belum tersedia. Jalankan Atur Ulang Data Demo dulu.']);
        }
        Auth::login($demo);
        $request->session()->regenerate();
        session(['buyer_name' => $demo->name]);
        return redirect('/')
            ->with('sukses', 'Kamu masuk sebagai Demo Pembeli atas nama ' . $demo->name . '. Pesanan dan chat contohnya bisa dilihat di menu Akun.');
    }

    public function showBuyerRegister()
    {
        if (auth()->check()) {
            return redirect(auth()->user()->penjual() ? '/konsol' : '/');
        }
        return view('shop.daftar', ['store' => null, 'peran' => request('peran') === 'penjual' ? 'penjual' : 'pembeli']);
    }

    public function buyerRegister(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => 'buyer',
        ]);
        Auth::login($user);
        $request->session()->regenerate();
        session(['buyer_name' => $user->name]);
        if ($request->input('peran') === 'penjual') {
            return redirect('/buka-toko')
                ->with('sukses', 'Akun atas nama ' . $user->name . ' berhasil dibuat. Satu langkah lagi, beri nama tokomu.');
        }
        return redirect('/')
            ->with('sukses', 'Akun pembeli atas nama ' . $user->name . ' berhasil dibuat. Lengkapi kota dan alamatmu di menu Akun supaya ongkir terdeteksi otomatis saat checkout.');
    }

    // ---------- Buka Toko (pembeli naik kelas menjadi penjual) ----------
    public function showOpenStore()
    {
        if (auth()->user()->store) {
            return redirect('/konsol');
        }
        return view('shop.buka-toko', ['store' => null]);
    }

    public function openStore(Request $request)
    {
        if (auth()->user()->store) {
            return redirect('/konsol');
        }
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:60'],
            'category' => ['nullable', 'string', 'max:40'],
            'shipping_local_fee' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'shipping_outside_fee' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);
        $slug = Str::slug($data['store_name']);
        if ($slug === '' || Store::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }
        $user = auth()->user();
        DB::transaction(function () use ($data, $slug, $user) {
            $store = Store::create([
                'name' => $data['store_name'],
                'slug' => $slug,
                'city' => $data['city'],
                'category' => $data['category'] ?? null,
                'tone' => 'ramah',
                'agent_open_time' => '07:00',
                'agent_close_time' => '23:00',
                'is_active' => true,
                'shipping_local_fee' => $data['shipping_local_fee'] ?? 10000,
                'shipping_outside_fee' => $data['shipping_outside_fee'] ?? 20000,
            ]);
            Guardrail::create(['store_id' => $store->id] + self::PAGAR_BAWAAN);
            $user->update(['store_id' => $store->id, 'role' => 'seller']);
        });
        return redirect('/konsol')
            ->with('sukses', 'Toko ' . $data['store_name'] . ' berhasil dibuka. Tambahkan produk pertamamu di Katalog & Stok, agen siap melayani sesudahnya.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/')->with('sukses', 'Kamu sudah keluar. Sampai jumpa lagi.');
    }
}
