<?php

namespace App\Http\Controllers;

use App\Models\Guardrail;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /** Pagar bawaan untuk toko yang baru mendaftar, sama seperti toko demo. */
    private const PAGAR_BAWAAN = [
        'max_discount_percent' => 20,
        'auto_order_limit' => 500000,
        'allow_orders' => true,
        'allow_restock_proposals' => true,
        'allow_refund_approval' => false,
        'platform_fee_percent' => 6,
        'min_margin_percent' => 15,
    ];

    public function showLogin()
    {
        if (auth()->check()) {
            return redirect(auth()->user()->store ? '/konsol' : '/');
        }
        return view('auth.masuk', ['store' => Store::firstOrFail()]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        $user = auth()->user();
        if ($user->store) {
            return redirect()->intended('/konsol')
                ->with('sukses', 'Selamat datang kembali. Kamu mengelola ' . $user->store->name . '.');
        }
        // Pembeli: namanya langsung dipakai untuk chat dan checkout.
        session(['buyer_name' => $user->name]);
        return redirect()->intended('/')
            ->with('sukses', 'Selamat datang kembali, ' . $user->name . '. Selamat belanja.');
    }

    public function showRegister(Request $request)
    {
        if (auth()->check()) {
            return redirect(auth()->user()->store ? '/konsol' : '/');
        }
        $peran = $request->query('peran') === 'pengusaha' ? 'pengusaha' : 'pembeli';
        return view('auth.daftar', ['store' => Store::firstOrFail(), 'peran' => $peran]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'role' => ['nullable', 'in:pembeli,pengusaha'],
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'store_name' => ['required_if:role,pengusaha', 'nullable', 'string', 'max:80'],
            'city' => ['required_if:role,pengusaha', 'nullable', 'string', 'max:60'],
        ]);
        // Tanpa pilihan peran (formulir lama), anggap pengusaha seperti perilaku awal.
        $role = $data['role'] ?? 'pengusaha';
        if ($role === 'pembeli') {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'pembeli',
            ]);
            Auth::login($user);
            $request->session()->regenerate();
            session(['buyer_name' => $user->name]);
            return redirect('/')
                ->with('sukses', 'Akun pembeli atas nama ' . $user->name . ' berhasil dibuat. Namamu sudah tersimpan untuk chat dan checkout, selamat belanja.');
        }
        $slug = Str::slug($data['store_name']);
        if ($slug === '' || Store::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }
        $user = DB::transaction(function () use ($data, $slug) {
            $store = Store::create([
                'name' => $data['store_name'],
                'slug' => $slug,
                'city' => $data['city'],
                'tone' => 'ramah',
                'agent_open_time' => '07:00',
                'agent_close_time' => '23:00',
                'is_active' => true,
                'shipping_local_fee' => 10000,
                'shipping_outside_fee' => 20000,
            ]);
            Guardrail::create(['store_id' => $store->id] + self::PAGAR_BAWAAN);
            return User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'store_id' => $store->id,
                'role' => 'pengusaha',
            ]);
        });
        Auth::login($user);
        $request->session()->regenerate();
        return redirect('/konsol')
            ->with('sukses', 'Toko ' . $user->store->name . ' berhasil dibuat. Tambahkan produk pertamamu di Katalog & Stok, agen siap melayani sesudahnya.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/')->with('sukses', 'Kamu sudah keluar. Konsol kembali menampilkan toko demo.');
    }
}
