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
        if (auth()->check() && auth()->user()->bisaKonsol()) {
            return redirect('/konsol');
        }
        return view('auth.penjual-masuk', ['store' => Store::firstOrFail()]);
    }

    /** Kunci sementara sesudah 5 percobaan masuk gagal beruntun per identitas dan IP. */
    private function kunciMasuk(string $identitas, Request $request): string
    {
        return 'masuk-gagal:' . hash('sha256', strtolower(trim($identitas)) . '|' . $request->ip());
    }
    private function terlaluBanyakGagal(string $identitas, Request $request): bool
    {
        return \Illuminate\Support\Facades\RateLimiter::tooManyAttempts($this->kunciMasuk($identitas, $request), 5);
    }
    /**
     * Cari akun dari email atau nomor. Nomor hanya dicocokkan bila
     * bentuknya valid: normalisasi identitas bukan nomor bisa kosong,
     * dan where('phone', null) berubah jadi whereNull yang menunjuk
     * akun tanpa nomor mana pun.
     */
    private function cariPenggunaMasuk(string $identitas): ?User
    {
        $nomor = \App\Support\NomorIndonesia::normalisasi($identitas);
        return User::where('email', strtolower(trim($identitas)))
            ->when(\App\Support\NomorIndonesia::valid($nomor),
                fn ($q) => $q->orWhere('phone', $nomor))
            ->first();
    }
    private function catatGagalMasuk(string $identitas, Request $request): void
    {
        \Illuminate\Support\Facades\RateLimiter::hit($this->kunciMasuk($identitas, $request), 900);
        $user = $this->cariPenggunaMasuk($identitas);
        if ($user) \App\Models\AktivitasKeamanan::catat($user, 'Percobaan masuk gagal', $request);
    }
    private function pesanTerkunci(string $identitas, Request $request): string
    {
        $detik = \Illuminate\Support\Facades\RateLimiter::availableIn($this->kunciMasuk($identitas, $request));
        return 'Terlalu banyak percobaan masuk gagal. Akun dikunci sementara, coba lagi sekitar '
            . max(1, (int) ceil($detik / 60)) . ' menit lagi.';
    }

    public function sellerLogin(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $data['email'] = strtolower(trim($data['email']));
        if ($this->terlaluBanyakGagal($data['email'], $request)) {
            return back()->withErrors(['email' => $this->pesanTerkunci($data['email'], $request)])->onlyInput('email');
        }
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            $this->catatGagalMasuk($data['email'], $request);
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }
        \Illuminate\Support\Facades\RateLimiter::clear($this->kunciMasuk($data['email'], $request));
        $request->session()->regenerate();
        if (auth()->user()->dibatasi()) {
            Auth::logout();
            return back()->withErrors(['email' => 'Akunmu sedang dibatasi admin platform. Hubungi bantuan LapakPilot bila ini keliru.'])->onlyInput('email');
        }
        if (! auth()->user()->bisaKonsol()) {
            $nama = auth()->user()->name;
            Auth::logout();
            return back()->withErrors(['email' => 'Akun ' . $nama . ' bukan akun pemilik atau staf toko. Pembeli masuk lewat halaman Masuk Pembeli.'])->onlyInput('email');
        }
        $tujuan = redirect()->intended('/konsol')->getTargetUrl();
        if ($tantangan = $this->tantanganDuaFaktor($request, auth()->user(), $tujuan, 'Selamat datang kembali.')) return $tantangan;
        \App\Models\AktivitasKeamanan::catat(auth()->user(), 'Masuk ke akun', $request);
        return redirect($tujuan)
            ->with('sukses', 'Selamat datang kembali. Kamu ' . (auth()->user()->penjual() ? 'mengelola ' : auth()->user()->peranKonsolLabel() . ' di ') . auth()->user()->store->name . '.');
    }

    public function demoSellerLogin(Request $request)
    {
        $demo = User::where('email', self::EMAIL_PENJUAL_DEMO)->first();
        if (! $demo) {
            return back()->withErrors(['email' => 'Akun demo penjual belum tersedia. Jalankan Atur Ulang Data Demo dulu.']);
        }
        if ($demo->two_factor_secret || $demo->role !== 'seller' || $demo->store_id === null || $demo->dibatasi()) {
            return back()->withErrors(['email' => 'Akun demo penjual tidak dalam keadaan demo yang aman, masuk demo dimatikan demi keamanan.']);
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
            return redirect(auth()->user()->bisaKonsol() ? '/konsol' : '/');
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
        if ($this->terlaluBanyakGagal($identitas, $request)) {
            return back()->withErrors(['identitas' => $this->pesanTerkunci($identitas, $request)])->onlyInput('identitas');
        }
        $user = $this->cariPenggunaMasuk($identitas);
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $this->catatGagalMasuk($identitas, $request);
            return back()->withErrors(['identitas' => 'Email, nomor WhatsApp, atau kata sandi salah.'])->onlyInput('identitas');
        }
        if ($user->dibatasi()) {
            return back()->withErrors(['identitas' => 'Akunmu sedang dibatasi admin platform. Hubungi bantuan LapakPilot bila ini keliru.'])->onlyInput('identitas');
        }
        if ($user->adminPlatform()) {
            return redirect('/admin/masuk')->with('gagal', 'Akun admin platform masuk lewat halaman khusus admin.');
        }
        \Illuminate\Support\Facades\RateLimiter::clear($this->kunciMasuk($identitas, $request));
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        // Tujuan semula (misalnya checkout) dipertahankan melewati 2FA,
        // kecuali tujuan konsol untuk akun yang bukan penjual.
        $tujuanAwal = redirect()->intended($user->bisaKonsol() ? '/konsol' : '/')->getTargetUrl();
        if (! $user->bisaKonsol() && str_starts_with((string) parse_url($tujuanAwal, PHP_URL_PATH), '/konsol')) {
            $tujuanAwal = '/';
        }
        if ($tantangan = $this->tantanganDuaFaktor($request, $user, $tujuanAwal, 'Selamat datang kembali, ' . $user->name . '.')) return $tantangan;
        \App\Models\AktivitasKeamanan::catat($user, 'Masuk ke akun', $request);
        if ($user->bisaKonsol()) {
            return redirect()->intended('/konsol')
                ->with('sukses', 'Selamat datang kembali. Kamu ' . ($user->penjual() ? 'mengelola ' : 'staf di ') . $user->store->name . '.');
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
        if ($demo->two_factor_secret || $demo->role !== 'buyer' || $demo->store_id !== null || $demo->dibatasi()) {
            return back()->withErrors(['identitas' => 'Akun demo pembeli tidak dalam keadaan demo yang aman, masuk demo dimatikan demi keamanan.']);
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
            return redirect(auth()->user()->bisaKonsol() ? '/konsol' : '/');
        }
        return view('shop.daftar', ['store' => null, 'peran' => request('peran') === 'penjual' ? 'penjual' : 'pembeli']);
    }

    public function buyerRegister(Request $request)
    {
        // Email wajib valid dan unik. Nomor opsional, tetapi bila diisi harus
        // format Indonesia dan belum dipakai akun lain karena bisa untuk masuk.
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => \App\Support\NomorIndonesia::normalisasi($request->input('phone')),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^08\d{8,12}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::min(10)->numbers()],
        ], [
            'email.required' => 'Email wajib diisi saat pendaftaran.',
            'email.unique' => 'Email itu sudah dipakai akun lain.',
            'phone.regex' => 'Nomor harus format Indonesia, misalnya 081234567890 atau +6281234567890.',
            'phone.unique' => 'Nomor itu sudah dipakai akun lain.',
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
        if (auth()->user()->adminPlatform()) abort(403, 'Akun admin platform tidak bisa membuka toko.');
        if (auth()->user()->store) {
            return redirect('/konsol');
        }
        return view('shop.buka-toko', ['store' => null]);
    }

    public function openStore(Request $request)
    {
        if (auth()->user()->adminPlatform()) abort(403, 'Akun admin platform tidak bisa membuka toko.');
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
        $cadangan = ['masuk','daftar','keranjang','checkout','pesanan','kupon','akun','notifikasi','wishlist','bandingkan','asisten','bantuan','pengaturan','produk','toko','chat','syarat','nego-lanjutan'];
        if (in_array($slug, $cadangan, true)) $slug .= '-toko';
        if ($slug === '' || Store::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }
        $user = auth()->user()->fresh();
        $avatarPenjual = 'preset:' . \App\Support\AvatarPreset::penjualAcakId();
        DB::transaction(function () use ($data, $slug, $user, $avatarPenjual) {
            $store = Store::create([
                'name' => $data['store_name'],
                'slug' => $slug,
                'city' => $data['city'],
                'category' => $data['category'] ?? null,
                'tone' => 'ramah',
                'agent_open_time' => '00:00',
                'agent_close_time' => '00:00',
                'is_active' => true,
                'shipping_local_fee' => $data['shipping_local_fee'] ?? 10000,
                'shipping_outside_fee' => $data['shipping_outside_fee'] ?? 20000,
                'avatar' => $avatarPenjual,
            ]);
            Guardrail::create(['store_id' => $store->id, 'nara_limits' => \App\Support\BatasanNara::bawaan($store)] + self::PAGAR_BAWAAN);
            $ubahanPengguna = ['store_id' => $store->id, 'role' => 'seller'];
            if (trim((string) $user->avatar) === '') {
                $ubahanPengguna['avatar'] = $avatarPenjual;
            }
            $user->update($ubahanPengguna);
        });
        return redirect('/konsol')
            ->with('sukses', 'Toko ' . $data['store_name'] . ' berhasil dibuka. Tambahkan produk pertamamu di Katalog & Stok, agen siap melayani sesudahnya.');
    }

    /** Bila 2FA aktif, tahan login dan minta kode authenticator atau pemulihan. */
    private function tantanganDuaFaktor(Request $request, User $user, string $tujuan, string $pesan)
    {
        if (! $user->two_factor_confirmed_at || ! $user->two_factor_secret) return null;
        Auth::logout();
        $request->session()->regenerate();
        session(['dua_faktor_user' => $user->id, 'dua_faktor_tujuan' => $tujuan, 'dua_faktor_pesan' => $pesan]);
        return redirect('/toko/masuk/verifikasi');
    }
    public function showDuaFaktor()
    {
        if (! session('dua_faktor_user')) return redirect('/toko/masuk');
        return view('auth.verifikasi-dua-faktor', ['store' => null]);
    }
    public function verifikasiDuaFaktor(Request $request)
    {
        $data = $request->validate(['kode' => ['required', 'string']]);
        $user = User::find(session('dua_faktor_user'));
        if (! $user) return redirect('/toko/masuk');
        if ($this->terlaluBanyakGagal('2fa:' . $user->id, $request)) {
            return back()->withErrors(['kode' => $this->pesanTerkunci('2fa:' . $user->id, $request)]);
        }
        $kode = trim($data['kode']);
        $hash = hash('sha256', strtoupper($kode));
        $pemulihan = $user->two_factor_recovery_codes ?? [];
        if (\App\Support\Totp::cocok((string) $user->two_factor_secret, $kode)) {
            // cocok
        } elseif (in_array($hash, $pemulihan, true)) {
            $user->forceFill(['two_factor_recovery_codes' => array_values(array_diff($pemulihan, [$hash]))])->save();
        } else {
            \Illuminate\Support\Facades\RateLimiter::hit($this->kunciMasuk('2fa:' . $user->id, $request), 900);
            \App\Models\AktivitasKeamanan::catat($user, 'Kode verifikasi dua langkah salah', $request);
            return back()->withErrors(['kode' => 'Kode tidak cocok. Coba kode authenticator terbaru atau kode pemulihan.']);
        }
        \Illuminate\Support\Facades\RateLimiter::clear($this->kunciMasuk('2fa:' . $user->id, $request));
        $tujuan = session('dua_faktor_tujuan', '/'); $pesan = session('dua_faktor_pesan', 'Selamat datang kembali.');
        session()->forget(['dua_faktor_user', 'dua_faktor_tujuan', 'dua_faktor_pesan']);
        Auth::login($user);
        $request->session()->regenerate();
        if (! $user->bisaKonsol()) session(['buyer_name' => $user->name]);
        \App\Models\AktivitasKeamanan::catat($user, 'Masuk dengan verifikasi dua langkah', $request);
        return redirect($tujuan)->with('sukses', $pesan);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/')->with('sukses', 'Kamu sudah keluar. Sampai jumpa lagi.');
    }
}
