<?php

namespace App\Http\Controllers;

use App\Models\AuditAdminPlatform;
use App\Models\LaporanModerasi;
use App\Models\PengajuanRefund;
use App\Models\PengumumanPlatform;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

/**
 * Admin platform: moderasi dan pantau saja.
 * Harga, stok, dan pesanan tetap milik penjual, tidak diubah dari sini.
 */
class AdminPlatformController extends Controller
{
    // ---------- Masuk khusus admin ----------
    public function masukForm()
    {
        if (auth()->check() && auth()->user()->adminPlatform()) {
            return redirect('/admin');
        }
        return view('admin.masuk');
    }

    public function masuk(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $email = strtolower(trim($data['email']));
        $kunci = 'admin-masuk-gagal:' . hash('sha256', $email . '|' . $request->ip());
        $kunciAkun = 'admin-masuk-gagal-akun:' . hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($kunci, 5) || RateLimiter::tooManyAttempts($kunciAkun, 10)) {
            return back()->withErrors(['email' => 'Terlalu banyak percobaan masuk gagal. Coba lagi sekitar '
                . max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60)) . ' menit lagi.'])->onlyInput('email');
        }
        $user = User::where('email', $email)->first();
        if (! $user || ! $user->adminPlatform() || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($kunci, 900);
            RateLimiter::hit($kunciAkun, 900);
            return back()->withErrors(['email' => 'Email atau kata sandi admin salah.'])->onlyInput('email');
        }
        RateLimiter::clear($kunci);
        RateLimiter::clear($kunciAkun);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(['admin_2fa_terverifikasi', 'admin_2fa_pada', 'admin_tab_awal_dipakai']);
        $request->session()->put('admin_masuk_pada', time());
        \App\Models\AktivitasKeamanan::catat($user, 'Masuk ke admin platform', $request);
        return redirect('/admin');
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/admin/masuk')->with('sukses', 'Kamu sudah keluar dari admin platform.');
    }

    // ---------- Verifikasi dua langkah ----------
    public function verifikasiForm()
    {
        return view('admin.verifikasi');
    }

    public function verifikasi(Request $request)
    {
        $data = $request->validate(['kode' => ['required', 'string']]);
        $user = $request->user();
        $kunci = 'admin-2fa-gagal:' . $user->id . ':' . $request->ip();
        $kunciAkun = 'admin-2fa-gagal-akun:' . $user->id;
        if (RateLimiter::tooManyAttempts($kunci, 5) || RateLimiter::tooManyAttempts($kunciAkun, 10)) {
            return back()->withErrors(['kode' => 'Terlalu banyak kode salah. Coba lagi sekitar '
                . max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60)) . ' menit lagi.']);
        }
        $kode = trim($data['kode']);
        $hash = hash('sha256', strtoupper($kode));
        $pemulihan = $user->two_factor_recovery_codes ?? [];
        $counter = \App\Support\Totp::counterCocok((string) $user->two_factor_secret, $kode);
        if ($counter !== null && ! $user->konsumsiCounterTotp($counter)) {
            RateLimiter::hit($kunci, 900);
            RateLimiter::hit($kunciAkun, 900);
            return back()->withErrors(['kode' => 'Kode itu sudah pernah dipakai. Tunggu kode authenticator berikutnya.']);
        }
        if ($counter !== null) {
            // Counter sudah dikonsumsi atomik di atas.
        } elseif (in_array($hash, $pemulihan, true)) {
            $user->forceFill(['two_factor_recovery_codes' => array_values(array_diff($pemulihan, [$hash]))])->save();
        } else {
            RateLimiter::hit($kunci, 900);
            RateLimiter::hit($kunciAkun, 900);
            \App\Models\AktivitasKeamanan::catat($user, 'Kode verifikasi admin salah', $request);
            return back()->withErrors(['kode' => 'Kode tidak cocok. Coba kode authenticator terbaru atau kode pemulihan.']);
        }
        RateLimiter::clear($kunci);
        RateLimiter::clear($kunciAkun);
        $request->session()->regenerate();
        if (! $request->session()->get('admin_masuk_pada')) $request->session()->put('admin_masuk_pada', time());
        $request->session()->put('admin_2fa_terverifikasi', true);
        $request->session()->put('admin_2fa_pada', time());
        \App\Models\AktivitasKeamanan::catat($user, 'Verifikasi dua langkah admin berhasil', $request);
        $tujuan = (string) $request->session()->pull('admin_tujuan_sesudah_verifikasi', '/admin');
        if (! str_starts_with($tujuan, '/admin')) $tujuan = '/admin';
        $aksi = $request->session()->pull('admin_aksi_sesudah_verifikasi');
        if (is_array($aksi) && ! in_array($aksi['method'] ?? 'GET', ['GET', 'HEAD'], true)) {
            $kembali = is_string($aksi['kembali'] ?? null) && str_starts_with($aksi['kembali'], '/admin')
                ? $aksi['kembali'] : '/admin';
            return redirect($kembali)
                ->withInput(is_array($aksi['input'] ?? null) ? $aksi['input'] : [])
                ->with('sukses', 'Verifikasi berhasil. Isian form ' . ($aksi['method'] ?? 'POST') . ' '
                    . ($aksi['path'] ?? '') . ' dipulihkan'
                    . (! empty($aksi['ada_berkas']) ? ', pilih ulang berkasnya' : '')
                    . ', lalu kirim lagi dalam 10 menit.');
        }
        return redirect($tujuan)->with('sukses', 'Selamat datang di admin platform, ' . $user->name . '.');
    }

    public function aturDuaFaktorForm(Request $request)
    {
        $user = $request->user();
        if ($user->two_factor_confirmed_at && $user->two_factor_secret) {
            return redirect('/admin/verifikasi');
        }
        $secret = $request->session()->get('admin_2fa_secret_baru');
        if (! $secret) {
            $secret = \App\Support\Totp::buatSecret();
            $request->session()->put('admin_2fa_secret_baru', $secret);
        }
        return view('admin.atur-2fa', [
            'secret' => $secret,
            'url' => \App\Support\Totp::url($user->email, $secret),
        ]);
    }

    public function aturDuaFaktor(Request $request)
    {
        $data = $request->validate(['kode' => ['required', 'string'], 'password' => ['required', 'string']]);
        $user = $request->user();
        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Kata sandi akun salah. Mengatur ulang verifikasi wajib membuktikan kata sandi.']);
        }
        $secret = (string) $request->session()->get('admin_2fa_secret_baru', '');
        if ($secret === '' || ! \App\Support\Totp::cocok($secret, trim($data['kode']))) {
            return back()->withErrors(['kode' => 'Kode tidak cocok. Periksa aplikasi authenticator lalu coba kode terbaru.']);
        }
        $pemulihanMentah = [];
        $pemulihanHash = [];
        for ($i = 0; $i < 8; $i++) {
            $kode = strtoupper(\Illuminate\Support\Str::random(5) . '-' . \Illuminate\Support\Str::random(5));
            $pemulihanMentah[] = $kode;
            $pemulihanHash[] = hash('sha256', $kode);
        }
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $pemulihanHash,
            'two_factor_confirmed_at' => now(),
        ])->save();
        $counterBaru = \App\Support\Totp::counterCocok($secret, trim($data['kode']));
        if ($counterBaru !== null) $user->konsumsiCounterTotp($counterBaru);
        $request->session()->regenerate();
        $request->session()->put('admin_masuk_pada', time());
        $request->session()->forget('admin_2fa_secret_baru');
        $request->session()->put('admin_2fa_terverifikasi', true);
        $request->session()->put('admin_2fa_pada', time());
        AuditAdminPlatform::catat($user, 'Mengatur verifikasi dua langkah admin', 'pengguna', $user->id);
        return redirect('/admin')
            ->with('sukses', 'Verifikasi dua langkah admin aktif. Simpan kode pemulihan ini di tempat aman, hanya tampil sekali.')
            ->with('kode_pemulihan', $pemulihanMentah);
    }

    // ---------- Dashboard dan daftar ----------
    private function statistik(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('admin-statistik', 45, fn () => $this->hitungStatistik());
    }

    private function hitungStatistik(): array
    {
        return [
            'toko_aktif' => Store::where('is_active', true)->whereNull('dibekukan_pada')->count(),
            'toko_beku' => Store::whereNotNull('dibekukan_pada')->count(),
            'produk_tayang' => Product::publik()->count(),
            'produk_sembunyi' => Product::whereNotNull('disembunyikan_admin_pada')->count(),
            'pengguna' => User::count(),
            'pengguna_dibatasi' => User::whereNotNull('dibatasi_pada')->count(),
            'laporan_menunggu' => LaporanModerasi::siap()
                ? LaporanModerasi::where('status', 'menunggu')->count() : 0,
            'toko_terverifikasi' => Store::whereNotNull('terverifikasi_pada')->count(),
            'sengketa' => Schema::hasTable('refund_requests')
                ? PengajuanRefund::whereNotNull('sengketa_pada')->whereNull('diputuskan_admin_pada')->count() : 0,
            'refund_menunggu' => Schema::hasTable('refund_requests')
                ? PengajuanRefund::where('status', 'diajukan')->count() : 0,
        ];
    }

    public function ringkasan(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        // Tab pintasan awal dari Profil Keamanan dibaca saat masuk admin,
        // sekali per sesi atau sesudah disimpan ulang, agar menu Ringkasan
        // tetap bisa dibuka sesudahnya.
        $tabAwal = (string) $request->session()->get('admin_tab_awal', '');
        if ($q === '' && $tabAwal !== '' && $tabAwal !== 'ringkasan'
            && isset(User::TAB_ADMIN[$tabAwal])
            && ! $request->session()->get('admin_tab_awal_dipakai')
            && $request->user()->bolehTabAdmin($tabAwal)) {
            $request->session()->put('admin_tab_awal_dipakai', true);
            $request->session()->reflash();
            return redirect('/admin/' . $tabAwal);
        }
        $hasilCari = null;
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $adminCari = $request->user();
            $hasilCari = [
                'toko' => $adminCari->bolehTabAdmin('toko')
                    ? Store::where('name', 'like', $like)->orWhere('city', 'like', $like)->limit(8)->get() : collect(),
                'produk' => $adminCari->bolehTabAdmin('produk')
                    ? Product::with('store:id,name')->where('name', 'like', $like)->limit(8)->get() : collect(),
                'pengguna' => $adminCari->bolehTabAdmin('pengguna')
                    ? User::where('name', 'like', $like)->orWhere('email', 'like', $like)->limit(8)->get() : collect(),
            ];
            $this->samarkanEmailDemo($hasilCari['pengguna'], $request);
        }
        $adminRingkasan = $request->user();
        $statistik = $this->statistik();
        if (! $adminRingkasan->pengelolaUtama()) {
            $petaStatistik = ['toko_aktif' => 'toko', 'toko_beku' => 'toko', 'toko_terverifikasi' => 'toko',
                'produk_tayang' => 'produk', 'produk_sembunyi' => 'produk',
                'pengguna' => 'pengguna', 'pengguna_dibatasi' => 'pengguna',
                'laporan_menunggu' => 'laporan', 'sengketa' => 'sengketa', 'refund_menunggu' => 'sengketa'];
            foreach ($petaStatistik as $kunciStat => $tabStat) {
                if (! $adminRingkasan->bolehTabAdmin($tabStat)) $statistik[$kunciStat] = 0;
            }
        }
        return view('admin.ringkasan', [
            'statistik' => $statistik,
            'antrean' => LaporanModerasi::siap() && ($adminRingkasan->bolehTabAdmin('moderasi') || $adminRingkasan->bolehTabAdmin('laporan'))
                ? LaporanModerasi::with('pelapor:id,name')->where('status', 'menunggu')->oldest()->limit(5)->get()
                : collect(),
            'tokoTerbaru' => $adminRingkasan->bolehTabAdmin('toko') ? Store::latest()->limit(20)->get() : collect(),
            'auditTerakhir' => AuditAdminPlatform::siap() && $adminRingkasan->bolehTabAdmin('audit')
                ? AuditAdminPlatform::with('admin:id,name')->latest('id')->limit(6)->get()
                : collect(),
            'q' => $q,
            'hasilCari' => $hasilCari,
        ]);
    }


    private function laporanAdaPetugas(): bool
    {
        static $ada = null;
        return $ada ??= Schema::hasColumn('laporan_moderasi', 'ditugaskan_ke');
    }

    /**
     * Ekspresi SQL skor risiko, cerminan LaporanModerasi::skorRisiko().
     * Diurutkan dan dipaginasi di query supaya laporan ke-201 dan
     * seterusnya tetap muncul, bukan jendela 200 terlama di PHP.
     * @return array{0:string,1:array}
     */
    private function ekspresiSkorRisiko(): array
    {
        $mysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
        $gabung = fn (array $bagian) => $mysql
            ? 'CONCAT(' . implode(', ', $bagian) . ')'
            : '(' . implode(' || ', $bagian) . ')';
        $kecil = fn (string $expr) => $mysql ? "LOWER($expr)" : "LOWER($expr)";
        $min = fn ($a, $b) => $mysql ? "LEAST($a, $b)" : "MIN($a, $b)";
        $maks = fn ($a, $b) => $mysql ? "GREATEST($a, $b)" : "MAX($a, $b)";
        $bindings = [];
        $like = function (string $teksExpr, array $kata) use (&$bindings) {
            $syarat = [];
            foreach ($kata as $k) {
                $syarat[] = "$teksExpr LIKE ?";
                $bindings[] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $k) . '%';
            }
            return $syarat ? '(' . implode(' OR ', $syarat) . ')' : '0';
        };
        $targetSama = "(SELECT COUNT(*) FROM laporan_moderasi lm2"
            . " WHERE lm2.jenis = laporan_moderasi.jenis"
            . " AND lm2.target_id = laporan_moderasi.target_id"
            . " AND lm2.status = 'menunggu')";
        // Waktu aplikasi sebagai binding, bukan NOW() server, supaya
        // umur hari sama dengan hitungan PHP walau zona server beda.
        $bindings[] = now()->toDateTimeString();
        $umurHari = $mysql
            ? $maks('0', 'DATEDIFF(?, laporan_moderasi.created_at)')
            : $maks('0', "CAST(julianday(?) - julianday(laporan_moderasi.created_at) AS INTEGER)");
        $teksAlasan = $kecil($gabung(["COALESCE(laporan_moderasi.alasan, '')", "' '", "COALESCE(laporan_moderasi.keterangan, '')"]));
        $namaTarget = "(CASE laporan_moderasi.jenis"
            . " WHEN 'produk' THEN COALESCE((SELECT name FROM products WHERE products.id = laporan_moderasi.target_id), 'Produk sudah tidak ada')"
            . " WHEN 'toko' THEN COALESCE((SELECT name FROM stores WHERE stores.id = laporan_moderasi.target_id), 'Toko sudah tidak ada')"
            . " WHEN 'pengguna' THEN COALESCE((SELECT name FROM users WHERE users.id = laporan_moderasi.target_id), 'Pengguna sudah tidak ada')"
            . " ELSE laporan_moderasi.jenis END)";
        $teksPenuh = $kecil($gabung(["COALESCE(laporan_moderasi.alasan, '')", "' '", "COALESCE(laporan_moderasi.keterangan, '')", "' '", $namaTarget]));
        $kataBahaya = $like($teksAlasan, ['penipuan', 'tipu', 'palsu', 'ilegal', 'berbahaya', 'ancaman', 'anak']);
        $kataTerlarang = \App\Models\PengaturanPlatform::kataTerlarang();
        $terlarang = $kataTerlarang ? $like($teksPenuh, $kataTerlarang) : '0';
        $skor = "(CASE laporan_moderasi.jenis WHEN 'pengguna' THEN 25 WHEN 'toko' THEN 20 WHEN 'produk' THEN 15 ELSE 10 END)"
            . ' + ' . $min('35', $maks('0', "($targetSama - 1) * 12"))
            . ' + ' . $min('20', "($umurHari) * 4")
            . " + (CASE WHEN $kataBahaya THEN 15 ELSE 0 END)"
            . " + (CASE WHEN $terlarang THEN 10 ELSE 0 END)";
        return [$min('100', "($skor)"), $bindings];
    }

    /**
     * Siapkan kartu laporan satu halaman dengan query batch: petugas,
     * pelapor, peninjau, nama target, dan sinyal spam. Tanpa ini tiap
     * kartu memicu query sendiri-sendiri (N+1).
     */
    private function siapkanKartuLaporan($daftar): void
    {
        $items = new \Illuminate\Database\Eloquent\Collection(
            $daftar instanceof \Illuminate\Pagination\AbstractPaginator ? $daftar->items() : collect($daftar)->all()
        );
        if ($items->isEmpty()) return;
        $relasi = ['pelapor:id,name', 'peninjau:id,name'];
        if ($this->laporanAdaPetugas()) $relasi[] = 'petugas:id,name';
        $items->load($relasi);
        // Nama target per jenis, satu query per jenis.
        $namaPerJenis = [];
        foreach (['produk' => Product::class, 'toko' => Store::class, 'pengguna' => User::class] as $jenis => $model) {
            $ids = $items->where('jenis', $jenis)->pluck('target_id')->unique()->values();
            $namaPerJenis[$jenis] = $ids->isEmpty() ? collect() : $model::whereIn('id', $ids)->pluck('name', 'id');
        }
        $kosongTarget = ['produk' => 'Produk sudah tidak ada', 'toko' => 'Toko sudah tidak ada', 'pengguna' => 'Pengguna sudah tidak ada'];
        foreach ($items as $l) {
            $l->namaTargetSiap = $namaPerJenis[$l->jenis][$l->target_id]
                ?? ($kosongTarget[$l->jenis] ?? ucfirst((string) $l->jenis));
        }
        // Sinyal spam batch.
        $pelaporIds = $items->pluck('pelapor_id')->filter()->unique()->values();
        $dariPelapor = $pelaporIds->isEmpty() ? collect() : LaporanModerasi::whereIn('pelapor_id', $pelaporIds)
            ->where('created_at', '>=', now()->subDay())
            ->selectRaw('pelapor_id, COUNT(*) as jumlah')->groupBy('pelapor_id')->pluck('jumlah', 'pelapor_id');
        $teksSama = LaporanModerasi::where('status', 'menunggu')
            ->whereIn('alasan', $items->pluck('alasan')->unique()->values())
            ->selectRaw('alasan, keterangan, COUNT(*) as jumlah')->groupBy('alasan', 'keterangan')->get()
            ->mapWithKeys(fn ($r) => [$r->alasan . "\0" . ($r->keterangan === null ? "\0NULL" : $r->keterangan) => (int) $r->jumlah]);
        $targetSama = LaporanModerasi::where('status', 'menunggu')
            ->where(function ($q) use ($items) {
                foreach ($items->groupBy('jenis') as $jenis => $grup) {
                    $q->orWhere(fn ($w) => $w->where('jenis', $jenis)
                        ->whereIn('target_id', $grup->pluck('target_id')->unique()->values()));
                }
            })
            ->selectRaw('jenis, target_id, COUNT(*) as jumlah')->groupBy('jenis', 'target_id')->get()
            ->mapWithKeys(fn ($r) => [$r->jenis . ':' . $r->target_id => (int) $r->jumlah]);
        $kataTerlarang = \App\Models\PengaturanPlatform::kataTerlarang();
        foreach ($items as $l) {
            $sinyal = [];
            $jumlahPelapor = (int) ($dariPelapor[$l->pelapor_id] ?? 0);
            if ($l->pelapor_id && $jumlahPelapor >= 5) {
                $sinyal[] = 'Pelapor mengirim ' . $jumlahPelapor . ' laporan dalam 24 jam';
            }
            $kunciTeks = $l->alasan . "\0" . ($l->keterangan === null ? "\0NULL" : $l->keterangan);
            $jumlahTeks = (int) ($teksSama[$kunciTeks] ?? 0) - ($l->status === 'menunggu' ? 1 : 0);
            if ($jumlahTeks >= 2) $sinyal[] = 'Teks laporan sama dengan ' . $jumlahTeks . ' laporan menunggu lain';
            $jumlahTarget = (int) ($targetSama[$l->jenis . ':' . $l->target_id] ?? 0);
            if ($jumlahTarget >= 3) $sinyal[] = 'Target dilaporkan ' . $jumlahTarget . ' kali dan masih menunggu';
            $teksRendah = mb_strtolower((string) $l->alasan . ' ' . (string) $l->keterangan . ' ' . $l->namaTargetSiap);
            $terlarang = array_values(array_filter($kataTerlarang, fn ($k) => $k !== '' && str_contains($teksRendah, $k)));
            if ($terlarang) $sinyal[] = 'Mengandung kata terlarang: ' . implode(', ', $terlarang);
            $l->sinyalSpamSiap = $sinyal;
        }
    }

    public function moderasi(Request $request)
    {
        $urut = (string) $request->query('urut', 'prioritas');
        $jenis = (string) $request->query('jenis', 'semua');
        $petugas = (string) $request->query('petugas', 'semua');
        $q = trim((string) $request->query('q', ''));
        $antrean = collect();
        if (LaporanModerasi::siap()) {
            [$skorSql, $skorBindings] = $this->ekspresiSkorRisiko();
            $kueri = LaporanModerasi::query()
                ->select('laporan_moderasi.*')
                ->selectRaw("($skorSql) as skor_risiko_sql", $skorBindings)
                ->where('status', 'menunggu');
            if (in_array($jenis, ['produk', 'toko', 'pengguna', 'ulasan'], true)) {
                $kueri->where('jenis', $jenis);
            }
            if ($petugas === 'saya' && $this->laporanAdaPetugas()) {
                $kueri->where('ditugaskan_ke', $request->user()->id);
            } elseif ($petugas === 'belum' && $this->laporanAdaPetugas()) {
                $kueri->whereNull('ditugaskan_ke');
            }
            if ($q !== '') {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                $kueri->where(fn ($w) => $w->where('alasan', 'like', $like)->orWhere('keterangan', 'like', $like));
            }
            if ($urut === 'lama') {
                $kueri->oldest()->oldest('id');
            } else {
                $kueri->orderByRaw('skor_risiko_sql DESC')->oldest()->oldest('id');
            }
            $antrean = $kueri->paginate(20)->withQueryString();
            $this->siapkanKartuLaporan($antrean);
        }
        return view('admin.moderasi', [
            'statistik' => $this->statistik(),
            'antrean' => $antrean,
            'daftarPetugas' => User::where('role', 'admin_platform')->orderBy('name')->get(['id', 'name']),
            'urut' => $urut, 'jenis' => $jenis, 'petugas' => $petugas, 'q' => $q,
        ]);
    }

    public function laporan(Request $request)
    {
        $status = (string) $request->query('status', 'semua');
        $daftar = collect();
        if (LaporanModerasi::siap()) {
            [$skorSql, $skorBindings] = $this->ekspresiSkorRisiko();
            $kueri = LaporanModerasi::query()
                ->select('laporan_moderasi.*')
                ->selectRaw("($skorSql) as skor_risiko_sql", $skorBindings)
                ->latest();
            if (in_array($status, ['menunggu', 'selesai', 'diabaikan'], true)) {
                $kueri->where('status', $status);
            }
            $daftar = $kueri->paginate(20)->withQueryString();
            $this->siapkanKartuLaporan($daftar);
        }
        return view('admin.laporan', [
            'statistik' => $this->statistik(),
            'daftar' => $daftar,
            'daftarPetugas' => User::where('role', 'admin_platform')->orderBy('name')->get(['id', 'name']),
            'status' => $status,
        ]);
    }

    private function likeAman(string $q): string
    {
        return '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    }

    public function toko(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $saring = (string) $request->query('saring', 'semua');
        $urut = (string) $request->query('urut', 'baru');
        $daftar = Store::withCount(['products as produk_tayang' => fn ($p) => $p->publik()])
            ->when($q !== '', fn ($s) => $s->where(fn ($w) => $w->where('name', 'like', $this->likeAman($q))->orWhere('city', 'like', $this->likeAman($q))))
            ->when($saring === 'beku', fn ($s) => $s->whereNotNull('dibekukan_pada'))
            ->when($saring === 'aktif', fn ($s) => $s->where('is_active', true)->whereNull('dibekukan_pada'))
            ->when($saring === 'terverifikasi', fn ($s) => $s->whereNotNull('terverifikasi_pada'))
            ->when($saring === 'belum-verifikasi', fn ($s) => $s->whereNull('terverifikasi_pada'))
            ->when($urut === 'nama', fn ($s) => $s->orderBy('name'), fn ($s) => $s->latest())
            ->paginate(20)->withQueryString();
        return view('admin.toko', ['statistik' => $this->statistik(), 'daftar' => $daftar, 'q' => $q, 'saring' => $saring, 'urut' => $urut]);
    }

    public function produk(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $saring = (string) $request->query('saring', 'semua');
        $urut = (string) $request->query('urut', 'baru');
        $daftar = Product::with('store:id,name')
            ->when($q !== '', fn ($p) => $p->where('name', 'like', $this->likeAman($q)))
            ->when($saring === 'sembunyi', fn ($p) => $p->whereNotNull('disembunyikan_admin_pada'))
            ->when($saring === 'tayang', fn ($p) => $p->publik())
            ->when($saring === 'nonaktif', fn ($p) => $p->where('is_active', false)->whereNull('disembunyikan_admin_pada'))
            ->when($urut === 'nama', fn ($p) => $p->orderBy('name'), fn ($p) => $p->latest())
            ->paginate(20)->withQueryString();
        return view('admin.produk', ['statistik' => $this->statistik(), 'daftar' => $daftar, 'q' => $q, 'saring' => $saring, 'urut' => $urut]);
    }

    private function samarkanEmailDemo($daftar, Request $request): void
    {
        if (! $request->user()?->adminDemoBaca()) return;
        foreach ($daftar as $pengguna) {
            $bagian = explode('@', (string) $pengguna->email);
            $pengguna->email = mb_substr($bagian[0] ?? '', 0, 1) . '***@' . ($bagian[1] ?? 'disamarkan');
            $pengguna->phone = null;
            $pengguna->address = null;
        }
    }

    public function pengguna(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $saring = (string) $request->query('saring', 'semua');
        $urut = (string) $request->query('urut', 'baru');
        $daftar = User::with('store:id,name')
            ->when($q !== '', fn ($u) => $u->where(fn ($w) => $w->where('name', 'like', $this->likeAman($q))->orWhere('email', 'like', $this->likeAman($q))))
            ->when($saring === 'dibatasi', fn ($u) => $u->whereNotNull('dibatasi_pada'))
            ->when(in_array($saring, ['buyer', 'seller', 'staff', 'admin_platform'], true), fn ($u) => $u->where('role', $saring))
            ->when($urut === 'nama', fn ($u) => $u->orderBy('name'), fn ($u) => $u->latest())
            ->paginate(20)->withQueryString();
        $this->samarkanEmailDemo($daftar, $request);
        return view('admin.pengguna', ['statistik' => $this->statistik(), 'daftar' => $daftar, 'q' => $q, 'saring' => $saring, 'urut' => $urut]);
    }

    /** Saringan audit dari query, dipakai halaman, realtime, dan ekspor. */
    private function saringAudit(Request $request): array
    {
        $tanggal = function (string $nilai): string {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)
                && checkdate((int) substr($nilai, 5, 2), (int) substr($nilai, 8, 2), (int) substr($nilai, 0, 4))
                ? $nilai : '';
        };
        return [
            'admin_id' => (string) $request->query('admin_id', ''),
            'aksi' => trim((string) $request->query('aksi', '')),
            'target' => (string) $request->query('target', ''),
            'dari' => $tanggal((string) $request->query('dari', '')),
            'sampai' => $tanggal((string) $request->query('sampai', '')),
        ];
    }

    private function terapkanSaringAudit($kueri, array $saring)
    {
        if ($saring['admin_id'] !== '') $kueri->where('admin_id', (int) $saring['admin_id']);
        if ($saring['aksi'] !== '') $kueri->where('aksi', 'like', $this->likeAman($saring['aksi']));
        if ($saring['target'] !== '') $kueri->where('target_jenis', $saring['target']);
        if ($saring['dari'] !== '') $kueri->whereDate('created_at', '>=', $saring['dari']);
        if ($saring['sampai'] !== '') $kueri->whereDate('created_at', '<=', $saring['sampai']);
        return $kueri;
    }

    public function audit(Request $request)
    {
        $saring = $this->saringAudit($request);
        $daftar = collect();
        $terakhirId = 0;
        if (AuditAdminPlatform::siap()) {
            $kueri = $this->terapkanSaringAudit(AuditAdminPlatform::with('admin:id,name')->latest('id'), $saring);
            $daftar = $kueri->paginate(30)->withQueryString();
            // Titik awal realtime: id audit terbesar saat halaman dimuat,
            // supaya baris lama yang cocok saringan tidak membanjiri panel.
            $terakhirId = (int) AuditAdminPlatform::max('id');
        }
        return view('admin.audit', [
            'statistik' => $this->statistik(),
            'daftar' => $daftar,
            'saring' => $saring,
            'auditTerakhirId' => $terakhirId,
            'auditHalaman' => max(1, (int) $request->query('page', 1)),
            'daftarAdmin' => User::where('role', 'admin_platform')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    // ---------- Aksi moderasi, wajib konfirmasi dan alasan ----------
    private function alasanKonfirmasi(Request $request): string
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:300'],
            'konfirmasi' => ['accepted'],
        ], [
            'alasan.required' => 'Alasan wajib diisi supaya tercatat di audit.',
            'alasan.min' => 'Alasan minimal 5 karakter.',
            'konfirmasi.accepted' => 'Centang konfirmasi dulu sebelum tindakan dijalankan.',
        ]);
        return trim($data['alasan']);
    }

    /** Laporan menunggu untuk target yang sama ikut selesai sesudah tindakan. */
    private function selesaikanLaporan(string $jenis, int $targetId, User $admin, string $hasil): void
    {
        if (! LaporanModerasi::siap()) return;
        LaporanModerasi::where('jenis', $jenis)->where('target_id', $targetId)
            ->where('status', 'menunggu')
            ->update([
                'status' => 'selesai',
                'ditinjau_oleh' => $admin->id,
                'ditinjau_pada' => now(),
                'hasil' => mb_substr($hasil, 0, 300),
            ]);
    }

    public function sembunyikanProduk(Request $request, Product $product)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $admin = $request->user();
        DB::transaction(function () use ($product, $admin, $alasan) {
            $product->update([
                'is_active' => false,
                'disembunyikan_admin_pada' => now(),
                'alasan_sembunyi_admin' => $alasan,
            ]);
            $this->selesaikanLaporan('produk', $product->id, $admin, 'Produk disembunyikan admin: ' . $alasan);
        });
        AuditAdminPlatform::catat($admin, 'Menyembunyikan produk ' . $product->name, 'produk', $product->id, $alasan);
        return back()->with('sukses', 'Produk ' . $product->name . ' disembunyikan dari pembeli. Penjual tidak bisa mengaktifkannya lagi sebelum admin memulihkan.');
    }

    public function pulihkanProduk(Request $request, Product $product)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $admin = $request->user();
        $product->update([
            'is_active' => $product->archived_at ? false : true,
            'disembunyikan_admin_pada' => null,
            'alasan_sembunyi_admin' => null,
        ]);
        AuditAdminPlatform::catat($admin, 'Memulihkan produk ' . $product->name, 'produk', $product->id, $alasan);
        return back()->with('sukses', 'Produk ' . $product->name . ' dipulihkan admin.');
    }

    /** Persetujuan dua admin untuk tindakan sensitif bila diaktifkan Pengelola Utama. */
    private function mintaDuaAdmin(Request $request, string $aksi, string $label, ?int $targetId, string $alasan)
    {
        if (! \App\Models\PengaturanPlatform::duaAdmin() || ! \App\Models\PersetujuanDuaAdmin::siap()) return null;
        if (User::where('role', 'admin_platform')->where('id', '!=', $request->user()->id)->doesntExist()) return null;
        $minta = \App\Models\PersetujuanDuaAdmin::create([
            'aksi' => $aksi, 'label' => $label, 'target_id' => $targetId, 'alasan' => $alasan,
            'status' => 'menunggu', 'diminta_oleh' => $request->user()->id,
        ]);
        AuditAdminPlatform::catat($request->user(), 'Meminta persetujuan dua admin: ' . $label, null, $minta->id, $alasan);
        return back()->with('sukses', 'Tindakan sensitif menunggu persetujuan admin kedua di Operasional Platform. Belum dieksekusi.');
    }

    public function bekukanToko(Request $request, Store $store)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $admin = $request->user();
        if ($tunggu = $this->mintaDuaAdmin($request, 'bekukan_toko', 'Membekukan toko ' . $store->name, $store->id, $alasan)) return $tunggu;
        DB::transaction(function () use ($store, $admin, $alasan) {
            $store->update([
                'is_active' => false,
                'dibekukan_pada' => now(),
                'alasan_beku' => $alasan,
            ]);
            $this->selesaikanLaporan('toko', $store->id, $admin, 'Toko dibekukan admin: ' . $alasan);
        });
        AuditAdminPlatform::catat($admin, 'Membekukan toko ' . $store->name, 'toko', $store->id, $alasan);
        return back()->with('sukses', 'Toko ' . $store->name . ' dibekukan. Produknya tidak tampil ke pembeli.');
    }

    public function cairkanToko(Request $request, Store $store)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $admin = $request->user();
        $store->update(['is_active' => true, 'dibekukan_pada' => null, 'alasan_beku' => null]);
        AuditAdminPlatform::catat($admin, 'Mencairkan toko ' . $store->name, 'toko', $store->id, $alasan);
        return back()->with('sukses', 'Toko ' . $store->name . ' dicairkan dan aktif lagi.');
    }

    public function batasiPengguna(Request $request, User $pengguna)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $admin = $request->user();
        if ($pengguna->id === $admin->id || $pengguna->adminPlatform()) {
            return back()->with('gagal', 'Akun admin platform tidak bisa dibatasi dari sini.');
        }
        if ($tunggu = $this->mintaDuaAdmin($request, 'batasi_pengguna', 'Membatasi akun ' . $pengguna->name, $pengguna->id, $alasan)) return $tunggu;
        DB::transaction(function () use ($pengguna, $admin, $alasan) {
            $pengguna->forceFill(['dibatasi_pada' => now(), 'alasan_dibatasi' => $alasan])->save();
            $this->selesaikanLaporan('pengguna', $pengguna->id, $admin, 'Akun dibatasi admin: ' . $alasan);
        });
        AuditAdminPlatform::catat($admin, 'Membatasi akun ' . $pengguna->name, 'pengguna', $pengguna->id, $alasan);
        return back()->with('sukses', 'Akun ' . $pengguna->name . ' dibatasi dan tidak bisa masuk.');
    }

    public function bukaPengguna(Request $request, User $pengguna)
    {
        $alasan = $this->alasanKonfirmasi($request);
        if ($pengguna->id === $request->user()->id || $pengguna->adminPlatform()) {
            return back()->with('gagal', 'Akun admin platform tidak bisa diubah dari menu Pengguna.');
        }
        $admin = $request->user();
        $pengguna->forceFill(['dibatasi_pada' => null, 'alasan_dibatasi' => null])->save();
        AuditAdminPlatform::catat($admin, 'Membuka batasan akun ' . $pengguna->name, 'pengguna', $pengguna->id, $alasan);
        return back()->with('sukses', 'Batasan akun ' . $pengguna->name . ' dibuka.');
    }

    public function abaikanLaporan(Request $request, LaporanModerasi $laporan)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $admin = $request->user();
        $laporan->update([
            'status' => 'diabaikan',
            'ditinjau_oleh' => $admin->id,
            'ditinjau_pada' => now(),
            'hasil' => $alasan,
        ]);
        AuditAdminPlatform::catat($admin, 'Mengabaikan laporan ' . $laporan->jenisLabel() . ' ' . $laporan->namaTarget(), $laporan->jenis, $laporan->target_id, $alasan);
        return back()->with('sukses', 'Laporan diabaikan dan tercatat di audit.');
    }

    public function selesaikanLaporanManual(Request $request, LaporanModerasi $laporan)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $admin = $request->user();
        $laporan->update([
            'status' => 'selesai',
            'ditinjau_oleh' => $admin->id,
            'ditinjau_pada' => now(),
            'hasil' => $alasan,
        ]);
        AuditAdminPlatform::catat($admin, 'Menyelesaikan laporan ' . $laporan->jenisLabel() . ' ' . $laporan->namaTarget(), $laporan->jenis, $laporan->target_id, $alasan);
        return back()->with('sukses', 'Laporan ditandai selesai ditinjau.');
    }

    // ---------- Verifikasi toko ----------
    public function verifikasiToko(Request $request, Store $store)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $store->update(['terverifikasi_pada' => now(), 'catatan_verifikasi' => $alasan]);
        AuditAdminPlatform::catat($request->user(), 'Memverifikasi toko ' . $store->name, 'toko', $store->id, $alasan);
        return back()->with('sukses', 'Toko ' . $store->name . ' terverifikasi admin platform.');
    }

    public function cabutVerifikasiToko(Request $request, Store $store)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $store->update(['terverifikasi_pada' => null, 'catatan_verifikasi' => $alasan]);
        AuditAdminPlatform::catat($request->user(), 'Mencabut verifikasi toko ' . $store->name, 'toko', $store->id, $alasan);
        return back()->with('sukses', 'Verifikasi toko ' . $store->name . ' dicabut.');
    }

    // ---------- Sengketa refund ----------
    public function sengketa(Request $request)
    {
        $saring = (string) $request->query('saring', 'sengketa');
        $kueri = PengajuanRefund::with(['store:id,name', 'user:id,name', 'order:id,final_price,status'])
            ->latest();
        if ($saring === 'sengketa') {
            $kueri->whereNotNull('sengketa_pada')->whereNull('diputuskan_admin_pada');
        } elseif ($saring === 'menunggu') {
            $kueri->where('status', 'diajukan');
        }
        $menua = ['lebih_3_hari' => 0, 'lebih_7_hari' => 0, 'tertua_hari' => 0];
        if (Schema::hasTable('refund_requests')) {
            $terbuka = PengajuanRefund::whereNotNull('sengketa_pada')->whereNull('diputuskan_admin_pada');
            $menua['lebih_3_hari'] = (clone $terbuka)->where('sengketa_pada', '<', now()->subDays(3))->count();
            $menua['lebih_7_hari'] = (clone $terbuka)->where('sengketa_pada', '<', now()->subDays(7))->count();
            $tertua = (clone $terbuka)->min('sengketa_pada');
            $menua['tertua_hari'] = $tertua ? (int) \Illuminate\Support\Carbon::parse($tertua)->diffInDays(now()) : 0;
        }
        return view('admin.sengketa', [
            'statistik' => $this->statistik(),
            'daftar' => Schema::hasTable('refund_requests') ? $kueri->paginate(20)->withQueryString() : collect(),
            'saring' => $saring,
            'menua' => $menua,
        ]);
    }

    /** Pembeli atau admin menandai refund sebagai sengketa untuk ditinjau admin. */
    public function tandaiSengketa(Request $request, PengajuanRefund $pengajuan)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $pengajuan->update([
            'sengketa_pada' => $pengajuan->sengketa_pada ?: now(),
            'catatan_sengketa' => $alasan,
        ]);
        AuditAdminPlatform::catat($request->user(), 'Menandai sengketa refund pesanan #' . $pengajuan->order_id, 'pengguna', $pengajuan->user_id, $alasan);
        return back()->with('sukses', 'Refund pesanan #' . $pengajuan->order_id . ' ditandai sengketa.');
    }

    /**
     * Keputusan sengketa oleh admin manusia. Nominal tetap dari server,
     * dana tetap dikembalikan manual oleh toko, admin tidak memegang uang.
     */
    public function putuskanSengketa(Request $request, PengajuanRefund $pengajuan)
    {
        $data = $request->validate(['keputusan' => ['required', 'in:pembeli,toko']]);
        $alasan = $this->alasanKonfirmasi($request);
        $admin = $request->user();
        $terklaim = DB::transaction(function () use ($pengajuan, $data, $alasan) {
            // Klaim bersyarat atomik: tab basi tidak memutuskan ulang
            // sengketa yang sudah diputuskan admin lain.
            return PengajuanRefund::whereKey($pengajuan->id)
                ->whereNull('diputuskan_admin_pada')
                ->where('status', '!=', 'selesai_manual')
                ->update([
                    'status' => $data['keputusan'] === 'pembeli' ? 'disetujui' : 'ditolak',
                    'sengketa_pada' => $pengajuan->sengketa_pada ?: now(),
                    'keputusan_admin' => ($data['keputusan'] === 'pembeli' ? 'Memihak pembeli: ' : 'Memihak toko: ') . $alasan,
                    'diputuskan_admin_pada' => now(),
                    'diputuskan_pada' => now(),
                ]);
        });
        if ($terklaim !== 1) {
            return back()->with('gagal', 'Sengketa refund pesanan #' . $pengajuan->order_id . ' sudah diputuskan sebelumnya, keputusan lama tidak diubah.');
        }
        AuditAdminPlatform::catat($admin, 'Memutuskan sengketa refund pesanan #' . $pengajuan->order_id
            . ($data['keputusan'] === 'pembeli' ? ' memihak pembeli' : ' memihak toko'), 'pengguna', $pengajuan->user_id, $alasan);
        return back()->with('sukses', 'Sengketa refund pesanan #' . $pengajuan->order_id . ' diputuskan admin. '
            . ($data['keputusan'] === 'pembeli'
                ? 'Toko wajib mengembalikan dana manual sesuai nominal server.'
                : 'Pengajuan ditolak, toko tidak wajib mengembalikan dana.'));
    }

    // ---------- Pantau sambungan dan error ----------
    public function pantau()
    {
        $sambunganAdmin = \App\Models\PengaturanPlatform::ambil('sambungan_admin_' . auth()->id(), [
            'kanal' => [], 'jenis' => ['sengketa', 'moderasi', 'antrean', 'briefing'],
            'perintah' => 'baca_usul', 'jam_tenang_mulai' => '22:00', 'jam_tenang_selesai' => '06:00',
            'kredensial_tersimpan' => [],
        ]);
        $perChannel = collect();
        $bermasalah = collect();
        $jurnalGagal = collect();
        if (Schema::hasTable('sambungan_toko')) {
            $perChannel = \App\Models\SambunganToko::query()
                ->selectRaw('channel, status, COUNT(*) as jumlah')
                ->groupBy('channel', 'status')->orderBy('channel')->get();
            $bermasalah = \App\Models\SambunganToko::with('store:id,name')
                ->whereNotIn('status', ['terhubung', 'aktif'])
                ->latest('updated_at')->limit(20)->get();
        }
        if (Schema::hasTable('jurnal_sambungan')) {
            $jurnalGagal = \App\Models\JurnalSambungan::with('store:id,name')
                ->whereIn('status', ['gagal', 'diblokir', 'error'])
                ->latest()->limit(20)->get();
        }
        $antreanGagal = ['jumlah' => 0, 'daftar' => collect()];
        if (Schema::hasTable('failed_jobs')) {
            try {
                $antreanGagal = [
                    'jumlah' => DB::table('failed_jobs')->count(),
                    'daftar' => DB::table('failed_jobs')->orderByDesc('failed_at')->limit(10)
                        ->get(['id', 'queue', 'failed_at', 'exception']),
                ];
            } catch (\Throwable) {}
        }
        $errorAgen = collect();
        if (Schema::hasTable('agent_logs')) {
            $errorAgen = \App\Models\AgentLog::query()
                ->where(fn ($q) => $q->where('result', 'like', '%gagal%')->orWhere('result', 'like', '%error%'))
                ->latest()->limit(10)->get();
        }
        return view('admin.pantau', [
            'statistik' => $this->statistik(),
            'perChannel' => $perChannel,
            'bermasalah' => $bermasalah,
            'jurnalGagal' => $jurnalGagal,
            'antreanGagal' => $antreanGagal,
            'errorAgen' => $errorAgen,
            'sambunganAdmin' => $sambunganAdmin,
        ]);
    }

    // ---------- Pengumuman ----------
    /**
     * Sambungan admin per admin: perizinan kanal, jenis, jam tenang.
     * Pengiriman nyata belum terhubung, jadi kredensial tidak
     * dikumpulkan sama sekali. Bila ada yang menempel token lewat
     * permintaan buatan, tolak sebelum validasi dan jangan pernah
     * mem-flash token itu ke sesi (old input).
     */
    public function simpanSambunganAdmin(Request $request)
    {
        abort_if($request->user()->adminDemoBaca(), 403, 'Demo hanya bisa melihat status sambungan.');
        abort_unless($request->user()->bolehTabAdmin('pantau'), 403);
        if ($request->filled('kredensial')) {
            return back()
                ->withInput($request->except('kredensial'))
                ->with('gagal', 'Kredensial sambungan admin tidak diterima karena pengiriman nyata belum terhubung. Token yang kamu tempel tidak disimpan dan tidak diteruskan ke mana pun. Hapus token itu dari sumbernya bila sempat terkirim ke tempat lain.');
        }
        $data = $request->validate([
            'kanal' => ['nullable', 'array'],
            'kanal.*' => ['in:telegram,discord,email,whatsapp,webpush,webhook,api'],
            'jenis' => ['nullable', 'array'],
            'jenis.*' => ['in:sengketa,moderasi,antrean,briefing'],
            'jam_tenang_mulai' => ['nullable', 'date_format:H:i'],
            'jam_tenang_selesai' => ['nullable', 'date_format:H:i'],
            'konfirmasi' => ['accepted'],
        ]);
        $lama = \App\Models\PengaturanPlatform::ambil('sambungan_admin_' . $request->user()->id, ['kredensial_tersimpan' => []]);
        $tersimpan = $lama['kredensial_tersimpan'] ?? [];
        \App\Models\PengaturanPlatform::simpan('sambungan_admin_' . $request->user()->id, [
            'kanal' => $data['kanal'] ?? [],
            'jenis' => $data['jenis'] ?? [],
            'perintah' => 'baca_usul',
            'jam_tenang_mulai' => $data['jam_tenang_mulai'] ?? '22:00',
            'jam_tenang_selesai' => $data['jam_tenang_selesai'] ?? '06:00',
            'kredensial_tersimpan' => $tersimpan,
        ]);
        AuditAdminPlatform::catat($request->user(), 'Mengatur perizinan sambungan admin', null, null,
            'Kanal ' . implode(',', $data['kanal'] ?? []) . ', perintah baca dan usul saja');
        return back()->with('sukses', 'Perizinan sambungan admin disimpan. Pengiriman nyata belum terhubung, jadi belum ada notifikasi terkirim. Perintah tetap hanya baca dan usul, eksekusi konfirmasi manusia.');
    }

    public function pengumuman()
    {
        return view('admin.pengumuman', [
            'statistik' => $this->statistik(),
            'daftar' => PengumumanPlatform::siap()
                ? PengumumanPlatform::with('pembuat:id,name')->latest()->paginate(20)
                : collect(),
        ]);
    }

    public function simpanPengumuman(Request $request)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:140'],
            'isi' => ['required', 'string', 'max:2000'],
            'sasaran' => ['required', 'in:semua,pembeli,penjual'],
            'jenis' => ['nullable', 'in:info,pemeliharaan,penting'],
            'tautan' => ['nullable', 'string', 'max:255', 'regex:#^/(?!/)#'],
            'label_tombol' => ['nullable', 'string', 'max:60'],
            'media' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,mp4,webm', 'max:10240'],
            'mulai_pada' => ['nullable', 'date'],
            // Selesai tayang wajib masa depan, juga bila mulai kosong.
            // Tanpa ini pengumuman yang sudah lewat masa diterima diam diam
            // dan tidak pernah tayang.
            'selesai_pada' => ['nullable', 'date', 'after:now', 'after_or_equal:mulai_pada'],
            'konfirmasi' => ['accepted'],
        ], [
            'konfirmasi.accepted' => 'Centang konfirmasi dulu sebelum pengumuman diterbitkan.',
            'selesai_pada.after' => 'Selesai tayang harus di masa depan. Pengumuman yang selesai di masa lalu tidak akan pernah tayang.',
            'selesai_pada.after_or_equal' => 'Selesai tayang tidak boleh sebelum mulai tayang.',
        ]);
        $mediaPath = null; $mediaJenis = null;
        if ($request->hasFile('media')) {
            $berkas = $request->file('media');
            $mime = (string) $berkas->getMimeType();
            $mediaJenis = str_starts_with($mime, 'video/') ? 'video' : ($mime === 'image/gif' ? 'gif' : 'gambar');
            if ($mediaJenis === 'gif' && $berkas->getSize() > 3 * 1024 * 1024) {
                return back()->withInput()->withErrors(['media' => 'GIF maksimal 3 MB agar halaman tetap ringan.']);
            }
            if ($mediaJenis === 'gambar' && $berkas->getSize() > 5 * 1024 * 1024) {
                return back()->withInput()->withErrors(['media' => 'Gambar maksimal 5 MB, nanti dikompres otomatis.']);
            }
            $mediaPath = $berkas->store('pengumuman', 'public');
            if ($mediaJenis === 'gambar') {
                $mediaPath = $this->kompresGambarPengumuman($mediaPath) ?? $mediaPath;
            }
        }
        $pengumuman = PengumumanPlatform::create([
            'judul' => trim($data['judul']),
            'isi' => trim($data['isi']),
            'sasaran' => $data['sasaran'],
            'jenis' => $data['jenis'] ?? 'info',
            'tautan' => $data['tautan'] ?? null,
            'label_tombol' => $data['label_tombol'] ?? null,
            'media_path' => $mediaPath,
            'media_jenis' => $mediaJenis,
            'aktif' => true,
            'mulai_pada' => $data['mulai_pada'] ?? null,
            'selesai_pada' => $data['selesai_pada'] ?? null,
            'dibuat_oleh' => $request->user()->id,
        ]);
        AuditAdminPlatform::catat($request->user(), 'Menerbitkan pengumuman ' . $pengumuman->judul, null, $pengumuman->id, 'Sasaran ' . $pengumuman->sasaranLabel());
        return back()->with('sukses', 'Pengumuman diterbitkan untuk ' . strtolower($pengumuman->sasaranLabel()) . '.');
    }

    /** Resize maks lebar 1200 dan kompres WebP bila GD mendukung, agar ringan. */
    private function kompresGambarPengumuman(string $path): ?string {
        try {
            if (! function_exists('imagecreatefromstring')) return null;
            $disk = \Illuminate\Support\Facades\Storage::disk('public');
            $isi = $disk->get($path);
            $img = @imagecreatefromstring($isi);
            if (! $img) return null;
            $lebar = imagesx($img); $tinggi = imagesy($img);
            if ($lebar > 1200) {
                $baru = imagescale($img, 1200, (int) round($tinggi * 1200 / $lebar));
                if ($baru) { imagedestroy($img); $img = $baru; }
            }
            ob_start();
            $webp = function_exists('imagewebp') && imagewebp($img, null, 78);
            if (! $webp) { ob_end_clean(); ob_start(); imagejpeg($img, null, 80); }
            $hasil = ob_get_clean();
            if (! $hasil || strlen($hasil) >= strlen($isi)) return null;
            $baruPath = preg_replace('/\.[^.]+$/', $webp ? '.webp' : '.jpg', $path);
            $disk->put($baruPath, $hasil);
            // Varian responsif agar HP tidak mengunduh gambar besar.
            foreach ([480, 800] as $targetLebar) {
                if (imagesx($img) <= $targetLebar) continue;
                $kecil = imagescale($img, $targetLebar, (int) round(imagesy($img) * $targetLebar / imagesx($img)));
                if (! $kecil) continue;
                ob_start();
                if ($webp) imagewebp($kecil, null, 76); else imagejpeg($kecil, null, 78);
                $isiKecil = ob_get_clean();
                imagedestroy($kecil);
                if ($isiKecil) {
                    $disk->put(preg_replace('/(\.[^.]+)$/', '-' . $targetLebar . '$1', $baruPath), $isiKecil);
                }
            }
            imagedestroy($img);
            if ($baruPath !== $path) $disk->delete($path);
            return $baruPath;
        } catch (\Throwable) { return null; }
    }

    /** Media pengumuman dengan cache panjang, hanya yang sedang tayang. */
    public function mediaPengumuman(PengumumanPlatform $pengumuman)
    {
        abort_unless($pengumuman->media_path, 404);
        // Publik hanya media yang sedang tayang sesuai sasaran. Admin
        // platform boleh pratinjau draft dari panelnya.
        $pengguna = request()->user();
        if (! $pengguna?->adminPlatform()) {
            $tayang = $pengumuman->aktif
                && (! $pengumuman->mulai_pada || $pengumuman->mulai_pada->lte(now()))
                && (! $pengumuman->selesai_pada || $pengumuman->selesai_pada->gte(now()));
            abort_unless($tayang, 404);
            if ($pengumuman->sasaran === 'penjual') {
                abort_unless($pengguna && $pengguna->akunPenjual(), 404);
            }
        }
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $path = $pengumuman->media_path;
        $lebar = (int) request()->query('w', 0);
        if (in_array($lebar, [480, 800], true)) {
            $varian = preg_replace('/(\.[^.]+)$/', '-' . $lebar . '$1', $path);
            if ($disk->exists($varian)) $path = $varian;
        }
        abort_unless($disk->exists($path), 404);
        $etag = '"' . md5($path . $pengumuman->updated_at) . '"';
        if (request()->header('If-None-Match') === $etag) {
            return response('', 304)->header('ETag', $etag)
                ->header('Cache-Control', 'public, max-age=604800, immutable');
        }
        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=604800, immutable',
            'ETag' => $etag,
        ]);
    }

    public function saklarPengumuman(Request $request, PengumumanPlatform $pengumuman)
    {
        $alasan = $this->alasanKonfirmasi($request);
        $pengumuman->update(['aktif' => ! $pengumuman->aktif]);
        AuditAdminPlatform::catat($request->user(), ($pengumuman->aktif ? 'Mengaktifkan' : 'Menonaktifkan')
            . ' pengumuman ' . $pengumuman->judul, null, $pengumuman->id, $alasan);
        return back()->with('sukses', 'Pengumuman ' . ($pengumuman->aktif ? 'aktif lagi.' : 'dinonaktifkan.'));
    }

    // ---------- Kelola admin ----------
    /** Hanya Pengelola Utama. Admin biasa tidak pernah mengubah akses siapa pun. */
    private function wajibPengelolaUtama(Request $request): void
    {
        if (! $request->user() || ! $request->user()->pengelolaUtama()) {
            abort(403, 'Kelola admin hanya untuk Pengelola Utama. Admin biasa tidak bisa mengubah akses Head Admin maupun aksesnya sendiri.');
        }
    }

    public function kelolaAdmin(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        return view('admin.kelola-admin', [
            'statistik' => $this->statistik(),
            'daftar' => User::where('role', 'admin_platform')->orderBy('name')->get(),
            'statusUndangan' => (string) $request->query('status_undangan', 'semua'),
            'riwayatIzin' => Schema::hasTable('audit_admin_platform')
                ? DB::table('audit_admin_platform')->where('aksi', 'like', '%admin%')
                    ->where(fn ($q) => $q->where('aksi', 'like', '%izin%')->orWhere('aksi', 'like', '%akses%')->orWhere('aksi', 'like', '%undangan%'))
                    ->orderByDesc('id')->limit(15)->get(['aksi', 'alasan', 'created_at']) : collect(),
            'undangan' => \App\Models\UndanganAdmin::siap()
                ? \App\Models\UndanganAdmin::with('pembuat:id,name')
                    ->when($request->query('status_undangan') === 'menunggu', fn ($q) => $q->whereNull('dipakai_pada')->whereNull('dicabut_pada')->where('berlaku_sampai', '>', now()))
                    ->when($request->query('status_undangan') === 'dipakai', fn ($q) => $q->whereNotNull('dipakai_pada'))
                    ->when($request->query('status_undangan') === 'dicabut', fn ($q) => $q->whereNotNull('dicabut_pada'))
                    ->when($request->query('status_undangan') === 'kedaluwarsa', fn ($q) => $q->whereNull('dipakai_pada')->whereNull('dicabut_pada')->where('berlaku_sampai', '<=', now()))
                    ->latest()->paginate(10, ['*'], 'undangan_page')->withQueryString() : collect(),
            'cariAkun' => trim((string) $request->query('cari_akun', '')),
            'akunTerdaftar' => User::whereNotIn('role', ['admin_platform', 'seller', 'staff'])
                ->whereNotIn('email', [AuthController::EMAIL_PENJUAL_DEMO, AuthController::EMAIL_PEMBELI_DEMO])
                ->whereNull('store_id')
                ->when(trim((string) $request->query('cari_akun', '')) !== '',
                    fn ($u) => $u->where(fn ($w) => $w->where('name', 'like', $this->likeAman(trim((string) $request->query('cari_akun'))))
                        ->orWhere('email', 'like', $this->likeAman(trim((string) $request->query('cari_akun'))))))
                ->orderBy('name')->paginate(20, ['id', 'name', 'email'], 'akun_page')->withQueryString(),
        ]);
    }

    public function tambahAdmin(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'tingkat' => ['nullable', 'in:head,admin'],
            'preset' => ['nullable', 'in:' . implode(',', array_keys(User::PRESET_ADMIN))],
            'masa_hari' => ['nullable', 'integer', 'min:1', 'max:365'],
            'izin' => ['nullable', 'array'],
            'izin.*' => ['string', 'in:' . implode(',', array_keys(User::TAB_ADMIN))],
            'konfirmasi' => ['accepted'],
        ], [
            'email.unique' => 'Email itu sudah dipakai akun lain. Admin wajib email terpisah.',
            'password.min' => 'Kata sandi admin minimal 12 karakter.',
            'konfirmasi.accepted' => 'Centang konfirmasi dulu sebelum admin dibuat.',
        ]);
        if (User::emailDemo($data['email'])) return back()->with('gagal', 'Email demo tidak bisa menjadi admin platform.');
        $adminBaru = new User();
        $adminBaru->name = trim($data['name']);
        $adminBaru->email = strtolower(trim($data['email']));
        $adminBaru->role = 'admin_platform';
        $adminBaru->admin_tingkat = ($data['tingkat'] ?? 'admin') === 'head' ? 'head' : 'admin';
        $adminBaru->admin_izin = $adminBaru->admin_tingkat === 'head' ? null
            : User::izinDariPreset($data['preset'] ?? null, $data['izin'] ?? []);
        $adminBaru->admin_akses_sampai = $adminBaru->admin_tingkat === 'head' || empty($data['masa_hari'])
            ? null : now()->addDays((int) $data['masa_hari']);
        $adminBaru->store_id = null;
        $adminBaru->password = Hash::make($data['password']);
        $adminBaru->save();
        AuditAdminPlatform::catat($request->user(), 'Menambah ' . $adminBaru->tingkatAdminLabel() . ' ' . $adminBaru->name, 'pengguna', $adminBaru->id, 'Izin tab: ' . implode(', ', $adminBaru->izinAdmin()));
        return back()->with('sukses', $adminBaru->tingkatAdminLabel() . ' ' . $adminBaru->name . ' dibuat. Ia wajib mengatur verifikasi dua langkah saat pertama masuk.');
    }

    /** Pengelola Utama mengatur tingkat dan izin tab per admin. */
    public function aturAksesAdmin(Request $request, User $pengguna)
    {
        $this->wajibPengelolaUtama($request);
        $data = $request->validate([
            'tingkat' => ['required', 'in:head,admin'],
            'izin' => ['nullable', 'array'],
            'izin.*' => ['string', 'in:' . implode(',', array_keys(User::TAB_ADMIN))],
            'preset' => ['nullable', 'in:' . implode(',', array_keys(User::PRESET_ADMIN))],
            'masa_hari' => ['nullable', 'integer', 'min:0', 'max:365'],
            'konfirmasi' => ['accepted'],
        ], ['konfirmasi.accepted' => 'Centang konfirmasi dulu sebelum akses admin diubah.']);
        if (! $pengguna->adminPlatform()) {
            return back()->with('gagal', 'Akun itu bukan admin platform.');
        }
        if ($pengguna->id === $request->user()->id) {
            return back()->with('gagal', 'Aksesmu sendiri terkunci. Head Admin tidak bisa mengubah tingkat, izin tab, atau masa aksesnya sendiri dari sini.');
        }
        if ($pengguna->pengelolaUtama() && $data['tingkat'] === 'admin'
            && User::where('role', 'admin_platform')->get()->filter(fn ($u) => $u->pengelolaUtama())->count() <= 1) {
            return back()->with('gagal', 'Pengelola Utama terakhir tidak bisa diturunkan. Angkat Pengelola Utama lain dulu.');
        }
        $tingkatLama = $pengguna->admin_tingkat;
        // Masa kosong saat edit mempertahankan masa lama, bukan permanen.
        // Nilai 0 eksplisit berarti permanen, di atas 0 berarti dari sekarang.
        $masaHari = $data['masa_hari'] ?? null;
        $aksesSampai = $data['tingkat'] === 'head' ? null
            : ($masaHari === null ? $pengguna->admin_akses_sampai
                : ((int) $masaHari === 0 ? null : now()->addDays((int) $masaHari)));
        $pengguna->forceFill([
            'admin_tingkat' => $data['tingkat'],
            'admin_izin' => $data['tingkat'] === 'head' ? null
                : User::izinDariPreset($data['preset'] ?? 'kustom', $data['izin'] ?? []),
            'admin_akses_sampai' => $aksesSampai,
            // Status demo hanya baca dipertahankan, kecuali naik jadi Head.
            'admin_demo_baca' => $data['tingkat'] === 'head' ? false : (bool) $pengguna->admin_demo_baca,
        ])->save();
        if ($tingkatLama !== $data['tingkat']) $pengguna->cabutSesiDanToken();
        AuditAdminPlatform::catat($request->user(), 'Mengatur akses ' . $pengguna->name . ' menjadi ' . $pengguna->tingkatAdminLabel(),
            'pengguna', $pengguna->id, 'Izin tab: ' . implode(', ', $pengguna->izinAdmin()));
        return back()->with('sukses', 'Akses ' . $pengguna->name . ' disimpan sebagai ' . $pengguna->tingkatAdminLabel() . '.');
    }


    // ---------- Tambah admin tiga cara ----------
    private function dataAksesUndangan(Request $request): array
    {
        $data = $request->validate([
            'tingkat' => ['nullable', 'in:head,admin'],
            'preset' => ['nullable', 'in:' . implode(',', array_keys(User::PRESET_ADMIN))],
            'izin' => ['nullable', 'array'],
            'izin.*' => ['string', 'in:' . implode(',', array_keys(User::TAB_ADMIN))],
            'masa_hari' => ['nullable', 'integer', 'min:1', 'max:365'],
            'berlaku_jam' => ['nullable', 'integer', 'min:1', 'max:168'],
            'konfirmasi' => ['accepted'],
        ], ['konfirmasi.accepted' => 'Centang konfirmasi dulu.']);
        $tingkat = ($data['tingkat'] ?? 'admin') === 'head' ? 'head' : 'admin';
        return [
            'tingkat' => $tingkat,
            'preset' => $data['preset'] ?? 'kustom',
            'izin' => $tingkat === 'head' ? null : User::izinDariPreset($data['preset'] ?? null, $data['izin'] ?? null),
            'akses_sampai' => $tingkat === 'head' || empty($data['masa_hari']) ? null : now()->addDays((int) $data['masa_hari']),
            'berlaku_sampai' => now()->addHours((int) ($data['berlaku_jam'] ?? 48)),
        ];
    }

    /** Cara 1: undangan email tautan sekali pakai. */
    public function undanganTautan(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $data = $request->validate(['email' => ['required', 'email', 'max:120']]);
        $akses = $this->dataAksesUndangan($request);
        $email = strtolower(trim($data['email']));
        if (User::emailDemo($email)) return back()->with('gagal', 'Email demo tidak bisa menjadi admin platform.');
        $ada = User::where('email', $email)->first();
        if ($ada && ($ada->adminPlatform() || $ada->store_id !== null)) {
            return back()->with('gagal', 'Email itu sudah admin atau milik akun toko. Pakai email terpisah.');
        }
        $token = \Illuminate\Support\Str::random(48);
        $undangan = \App\Models\UndanganAdmin::create($akses + [
            'cara' => 'tautan', 'email' => $email, 'user_id' => $ada?->id,
            'kode_hash' => hash('sha256', $token), 'dibuat_oleh' => $request->user()->id,
        ]);
        $tautan = url('/admin/undangan/' . $token);
        $emailTerkirim = false;
        try {
            \Illuminate\Support\Facades\Mail::raw(
                "Kamu diundang menjadi admin platform LapakPilot.\n\nBuka tautan sekali pakai ini sebelum kedaluwarsa:\n"
                . $tautan . "\n\nSesudah menerima, kamu wajib mengatur verifikasi dua langkah saat pertama masuk. "
                . "Abaikan email ini bila kamu tidak mengenal pengirimnya.",
                function ($m) use ($email) { $m->to($email)->subject('Undangan admin platform LapakPilot'); }
            );
            $emailTerkirim = config('mail.default') !== 'log';
        } catch (\Throwable) {}
        AuditAdminPlatform::catat($request->user(), 'Membuat undangan admin tautan untuk ' . $email, 'pengguna', $undangan->id,
            'Tingkat ' . $akses['tingkat'] . ', preset ' . $akses['preset']);
        return back()->with('sukses', 'Undangan tautan sekali pakai dibuat untuk ' . $email . '. '
            . ($emailTerkirim ? 'Email undangan dikirim. ' : 'Email server belum terbukti terkirim, sampaikan tautan ini lewat jalur aman: ')
            . ($emailTerkirim ? '' : $tautan));
    }

    /** Cara 3: kode manual sekali pakai. */
    public function undanganKode(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $akses = $this->dataAksesUndangan($request);
        $kode = strtoupper(\Illuminate\Support\Str::random(4) . '-' . \Illuminate\Support\Str::random(4) . '-' . \Illuminate\Support\Str::random(4));
        $undangan = \App\Models\UndanganAdmin::create($akses + [
            'cara' => 'kode', 'kode_hash' => hash('sha256', $kode), 'dibuat_oleh' => $request->user()->id,
        ]);
        AuditAdminPlatform::catat($request->user(), 'Membuat kode manual admin', 'pengguna', $undangan->id,
            'Tingkat ' . $akses['tingkat'] . ', preset ' . $akses['preset']);
        return back()->with('sukses', 'Kode manual sekali pakai dibuat. Sampaikan lewat jalur aman, hanya tampil sekali: ' . $kode
            . ' . Penerima menukarnya di ' . url('/admin/kode-undangan'));
    }

    /** Cara 2: pilih akun terdaftar menjadi admin. */
    public function pilihAkunAdmin(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $akses = $this->dataAksesUndangan($request);
        $pengguna = User::whereKey($data['user_id'])->firstOrFail();
        if (User::emailDemo($pengguna->email)) return back()->with('gagal', 'Akun demo tidak bisa menjadi admin platform.');
        if ($pengguna->adminPlatform() || $pengguna->store_id !== null || in_array($pengguna->role, ['seller', 'staff'], true)) {
            return back()->with('gagal', 'Akun itu sudah admin atau akun toko. Admin wajib akun terpisah.');
        }
        $pengguna->forceFill([
            'role' => 'admin_platform', 'admin_tingkat' => $akses['tingkat'],
            'admin_izin' => $akses['izin'], 'admin_akses_sampai' => $akses['akses_sampai'],
            'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
        ])->save();
        $pengguna->cabutSesiDanToken();
        AuditAdminPlatform::catat($request->user(), 'Mengangkat akun terdaftar ' . $pengguna->name . ' menjadi ' . $pengguna->tingkatAdminLabel(),
            'pengguna', $pengguna->id, 'Preset ' . $akses['preset']);
        return back()->with('sukses', $pengguna->name . ' sekarang ' . $pengguna->tingkatAdminLabel()
            . '. Ia masuk di /admin/masuk dengan kata sandi akunnya, lalu wajib mengatur verifikasi dua langkah.');
    }

    public function cabutUndangan(Request $request, \App\Models\UndanganAdmin $undangan)
    {
        $this->wajibPengelolaUtama($request);
        $alasan = $this->alasanKonfirmasi($request);
        $undangan->update(['dicabut_pada' => now()]);
        AuditAdminPlatform::catat($request->user(), 'Mencabut undangan admin ' . $undangan->caraLabel(), 'pengguna', $undangan->id, $alasan);
        return back()->with('sukses', 'Undangan admin dicabut dan tidak bisa dipakai lagi.');
    }

    public function terimaUndanganForm(string $token)
    {
        $undangan = \App\Models\UndanganAdmin::where('kode_hash', hash('sha256', $token))->first();
        if (! $undangan || ! $undangan->masihBerlaku()) {
            return view('admin.terima-undangan', ['undangan' => null, 'token' => $token, 'cara' => 'tautan']);
        }
        return view('admin.terima-undangan', ['undangan' => $undangan, 'token' => $token, 'cara' => 'tautan']);
    }

    public function tukarKodeForm()
    {
        return view('admin.terima-undangan', ['undangan' => 'kode', 'token' => '', 'cara' => 'kode']);
    }

    public function terimaUndangan(Request $request)
    {
        $data = $request->validate([
            'token' => ['nullable', 'string', 'max:80'],
            'kode' => ['nullable', 'string', 'max:30'],
            'name' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'password' => ['required', 'string'],
            'password_confirmation' => ['nullable', 'string'],
        ]);
        $rahasia = trim((string) ($data['kode'] ?? '')) !== '' ? strtoupper(trim($data['kode'])) : trim((string) ($data['token'] ?? ''));
        $undangan = \App\Models\UndanganAdmin::where('kode_hash', hash('sha256', $rahasia))->first();
        if (! $undangan || ! $undangan->masihBerlaku()) {
            return back()->withErrors(['kode' => 'Undangan tidak ditemukan, sudah dipakai, dicabut, atau kedaluwarsa.']);
        }
        $email = strtolower(trim($data['email']));
        if (User::emailDemo($email)) return back()->withErrors(['email' => 'Email demo tidak bisa menjadi admin platform.']);
        if ($undangan->email && $undangan->email !== $email) {
            return back()->withErrors(['email' => 'Undangan ini untuk email lain.']);
        }
        $pengguna = User::where('email', $email)->first();
        if ($pengguna) {
            if ($pengguna->adminPlatform() || $pengguna->store_id !== null || ! Hash::check($data['password'], $pengguna->password)) {
                return back()->withErrors(['password' => 'Akun sudah ada, masukkan kata sandi akun itu yang benar. Akun toko tidak bisa jadi admin.']);
            }
        } else {
            if (empty($data['name']) || mb_strlen($data['password']) < 12 || ($data['password_confirmation'] ?? '') !== $data['password']) {
                return back()->withErrors(['password' => 'Akun baru wajib nama dan ulangi kata sandi yang sama, minimal 12 karakter.']);
            }
            $pengguna = new User();
            $pengguna->name = trim($data['name']);
            $pengguna->email = $email;
            $pengguna->password = Hash::make($data['password']);
        }
        DB::transaction(function () use ($undangan, $pengguna) {
            $terkunci = \App\Models\UndanganAdmin::whereKey($undangan->id)->lockForUpdate()->first();
            if (! $terkunci->masihBerlaku()) abort(422, 'Undangan sudah dipakai.');
            $demoBaca = (bool) ($terkunci->demo_baca ?? false);
            $pengguna->forceFill([
                'role' => 'admin_platform', 'store_id' => null,
                'admin_tingkat' => $demoBaca ? 'admin' : $terkunci->tingkat,
                'admin_izin' => $demoBaca ? array_keys(User::TAB_ADMIN) : $terkunci->izin,
                'admin_demo_baca' => $demoBaca,
                'admin_akses_sampai' => $terkunci->akses_sampai,
                'dibatasi_pada' => null, 'alasan_dibatasi' => null,
                'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
            ])->save();
            $terkunci->update(['dipakai_pada' => now(), 'user_id' => $pengguna->id]);
        });
        AuditAdminPlatform::catat($pengguna, 'Menerima undangan admin ' . $undangan->caraLabel(), 'pengguna', $pengguna->id,
            'Tingkat ' . $undangan->tingkat . ', preset ' . $undangan->preset);
        return redirect('/admin/masuk')->with('sukses', 'Undangan diterima. Masuk sekarang, lalu atur verifikasi dua langkah.');
    }

    public function nonaktifkanAdmin(Request $request, User $pengguna)
    {
        $this->wajibPengelolaUtama($request);
        $alasan = $this->alasanKonfirmasi($request);
        if (! $pengguna->adminPlatform()) {
            return back()->with('gagal', 'Akun itu bukan admin platform.');
        }
        if ($pengguna->id === $request->user()->id) {
            return back()->with('gagal', 'Kamu tidak bisa menonaktifkan akun adminmu sendiri.');
        }
        if (User::where('role', 'admin_platform')->count() <= 1) {
            return back()->with('gagal', 'Admin terakhir tidak bisa dinonaktifkan.');
        }
        if ($pengguna->pengelolaUtama()
            && User::where('role', 'admin_platform')->get()->filter(fn ($u) => $u->pengelolaUtama())->count() <= 1) {
            return back()->with('gagal', 'Pengelola Utama terakhir tidak bisa dinonaktifkan.');
        }
        $pengguna->forceFill([
            'role' => 'buyer',
            'admin_tingkat' => null,
            'admin_izin' => null,
            'admin_demo_baca' => false,
            'admin_akses_sampai' => null,
            'dibatasi_pada' => now(),
            'alasan_dibatasi' => 'Dinonaktifkan dari admin platform: ' . $alasan,
        ])->save();
        $pengguna->cabutSesiDanToken();
        AuditAdminPlatform::catat($request->user(), 'Menonaktifkan admin platform ' . $pengguna->name, 'pengguna', $pengguna->id, $alasan);
        return back()->with('sukses', 'Admin ' . $pengguna->name . ' dinonaktifkan.');
    }

    public function resetDuaFaktorAdmin(Request $request, User $pengguna)
    {
        $this->wajibPengelolaUtama($request);
        if (! $pengguna->adminPlatform()) {
            return back()->with('gagal', 'Akun itu bukan admin platform.');
        }
        if ($pengguna->id === $request->user()->id) {
            return back()->with('gagal', 'Verifikasi dua langkahmu sendiri tidak bisa diatur ulang dari sini. Pakai Profil Keamanan.');
        }
        if ($pengguna->adminDemoBaca()) {
            return back()->with('gagal', 'Akun demo hanya baca memang tanpa 2FA dan tidak bisa diubah dari sini.');
        }
        $alasan = $this->alasanKonfirmasi($request);
        $data = $request->validate([
            'password' => ['required', 'string'],
            'kode_2fa' => ['required', 'string'],
            'paham_risiko' => ['accepted'],
        ], ['paham_risiko.accepted' => 'Centang paham risiko mematikan 2FA dulu.']);
        // Kata sandi dicek sebelum kode dikonsumsi, supaya kode yang benar
        // tidak hangus hanya karena sandi salah ketik.
        if (! Hash::check($data['password'], $request->user()->password)) {
            return back()->withErrors(['password' => 'Kata sandi Pengelola Utama salah. 2FA target tidak diubah.']);
        }
        $counter = \App\Support\Totp::counterCocok((string) $request->user()->two_factor_secret, trim($data['kode_2fa']));
        if ($counter === null || ! $request->user()->konsumsiCounterTotp($counter)) {
            return back()->withErrors(['kode_2fa' => 'Kode 2FA Pengelola Utama tidak cocok atau sudah pernah dipakai. 2FA target tidak diubah.']);
        }
        $pengguna->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $pengguna->cabutSesiDanToken();
        AuditAdminPlatform::catat($request->user(), 'Mematikan verifikasi dua langkah admin ' . $pengguna->name, 'pengguna', $pengguna->id, $alasan);
        return back()->with('sukses', '2FA ' . $pengguna->name . ' dimatikan, sesi dan tokennya dicabut. Ia wajib mengatur ulang saat masuk berikutnya, dashboard tidak terbuka sebelum 2FA baru aktif.');
    }

    // ---------- Ekspor audit ----------
    public function eksporAudit(Request $request)
    {
        // Ekspor menghormati semua saringan halaman audit, bukan tanggal
        // saja. Batas 1.000 baris terbaru diberitahukan di halaman,
        // header respons, dan catatan audit bila hasil terpotong.
        $saring = $this->saringAudit($request);
        $batas = 1000;
        $baris = collect();
        $totalCocok = 0;
        if (AuditAdminPlatform::siap()) {
            $kueri = $this->terapkanSaringAudit(AuditAdminPlatform::with('admin:id,name,email')->latest('id'), $saring);
            $totalCocok = (clone $kueri)->count();
            $baris = $kueri->limit($batas)->get();
        }
        $terpotong = $totalCocok > $baris->count();
        $samarkan = ! $request->user()->pengelolaUtama();
        AuditAdminPlatform::catat(auth()->user(), 'Mengekspor audit log admin ke CSV', null, null,
            $baris->count() . ' dari ' . $totalCocok . ' baris cocok saringan'
            . ($terpotong ? ', terpotong batas ' . $batas . ' baris terbaru' : ''));
        $csv = [['Tanggal', 'Jam', 'Admin', 'Email Admin', 'Tindakan', 'Jenis Target', 'ID Target', 'Alasan']];
        foreach ($baris as $b) {
            $emailAdmin = $b->admin?->email;
            if ($samarkan && $emailAdmin) {
                $bagian = explode('@', $emailAdmin);
                $emailAdmin = mb_substr($bagian[0], 0, 1) . '***@' . ($bagian[1] ?? '');
            }
            $csv[] = [$b->created_at?->format('d/m/Y'), $b->created_at?->format('H:i:s'),
                $b->admin?->name, $emailAdmin, $b->aksi, $b->target_jenis, $b->target_id, $b->alasan];
        }
        return response()->streamDownload(function () use ($csv) {
            echo \App\Support\EksporSpreadsheet::buatCsvBaris($csv);
        }, 'audit-admin-lapakpilot-' . now()->format('Ymd-His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Ekspor-Batas' => (string) $batas,
            'X-Ekspor-Total-Cocok' => (string) $totalCocok,
            'X-Ekspor-Terpotong' => $terpotong ? '1' : '0',
        ]);
    }

    // ---------- AI admin: ringkas dan usul saja ----------
    public function ai()
    {
        $agregat = \App\Support\AiAdminPlatform::agregat(request()->user());
        return view('admin.ai', [
            'statistik' => $this->statistik(),
            'agregat' => $agregat,
            'anomali' => \App\Support\AiAdminPlatform::anomali($agregat),
            'usul' => \App\Support\AiAdminPlatform::usul($agregat, request()->user()),
            'peringatanRaka' => \App\Support\AiAdminPlatform::peringatan($agregat, request()->user()),
            'ambangRaka' => \App\Support\AiAdminPlatform::ambang(request()->user()),
            'ringkasan' => session('ringkasan_ai'),
            'mesin' => session('mesin_ai'),
            'pengaturanRaka' => \App\Models\PengaturanPlatform::raka(),
        ]);
    }

    public function ringkasAi(Request $request)
    {
        $agregat = \App\Support\AiAdminPlatform::agregat($request->user());
        $hasil = \App\Support\AiAdminPlatform::ringkas($agregat);
        AuditAdminPlatform::catat($request->user(), 'Meminta ringkasan AI admin dari agregat anonim', null, null,
            'Mesin ' . $hasil['mesin'] . ', tanpa nama, email, nomor, atau alamat');
        return redirect('/admin/ai')
            ->with('ringkasan_ai', $hasil['teks'])
            ->with('mesin_ai', $hasil['mesin']);
    }

    // ---------- Pengaturan Raka ----------
    public function simpanPengaturanRaka(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $data = $request->validate([
            'gaya' => ['required', 'in:singkat,detail'],
            'konfirmasi' => ['accepted'],
        ], ['konfirmasi.accepted' => 'Centang konfirmasi dulu sebelum pengaturan Raka disimpan.']);
        $nilai = [
            'aktif' => $request->boolean('aktif'),
            'sertakan_laporan' => $request->boolean('sertakan_laporan'),
            'sertakan_sengketa' => $request->boolean('sertakan_sengketa'),
            'sertakan_pantau' => $request->boolean('sertakan_pantau'),
            'gaya' => $data['gaya'],
        ];
        \App\Models\PengaturanPlatform::simpan('raka', $nilai);
        AuditAdminPlatform::catat($request->user(), 'Mengubah pengaturan Raka', null, null,
            'Aktif ' . ($nilai['aktif'] ? 'ya' : 'tidak') . ', gaya ' . $nilai['gaya']);
        return back()->with('sukses', 'Pengaturan Raka disimpan dan langsung berlaku.');
    }

    // ---------- Chat Raka ----------
    public function chatRaka(Request $request)
    {
        $admin = $request->user();
        // Briefing pagi otomatis juga dipastikan saat admin membuka chat
        // sesudah jam 07.00, bila scheduler hosting terlewat. Demo hanya
        // baca tidak pernah dibuatkan chat baru.
        if (! $admin->adminDemoBaca() && now()->format('H:i') >= '07:00'
            && (\App\Models\PengaturanPlatform::raka()['aktif'] ?? true)
            && (\App\Support\AiAdminPlatform::ambang($admin)['briefing_aktif'] ?? true)) {
            $judulBriefing = 'Briefing pagi ' . now()->format('d/m/Y');
            if (! \App\Models\RakaChat::where('admin_id', $admin->id)->where('judul', $judulBriefing)->exists()) {
                $briefing = \App\Support\AiAdminPlatform::briefingPagi($admin);
                $chatBriefing = \App\Models\RakaChat::create(['admin_id' => $admin->id, 'judul' => $judulBriefing]);
                \App\Models\RakaChatPesan::create([
                    'raka_chat_id' => $chatBriefing->id, 'peran' => 'raka', 'isi' => $briefing['teks'],
                    'meta' => ['mesin' => $briefing['mesin'], 'usul' => $briefing['usul'],
                        'peringatan' => $briefing['peringatan'], 'briefing_tanggal' => now()->toDateString()],
                ]);
            }
        }
        $riwayat = \App\Models\RakaChat::where('admin_id', $admin->id)
            ->latest('updated_at')->limit(30)->get();
        $chat = null;
        if ($request->query('chat') === 'kosong') {
            // Sengaja tanpa chat aktif, misalnya sesudah hapus riwayat.
            // Chat pin yang dipertahankan tidak dibuka otomatis.
            $chat = null;
        } elseif ($request->query('chat')) {
            $chat = \App\Models\RakaChat::where('admin_id', $admin->id)
                ->whereKey((int) $request->query('chat'))->with('pesan')->first();
        }
        if (! $chat && $request->query('chat') !== 'kosong') {
            $chat = $riwayat->first()?->load('pesan');
        }
        $agregat = \App\Support\AiAdminPlatform::agregat($admin);
        $briefing = \App\Support\AiAdminPlatform::briefingPagi($admin);
        $pin = \App\Models\RakaChatPesan::whereHas('chat', fn ($q) => $q->where('admin_id', $admin->id))
            ->where('peran', 'raka')->latest('id')->limit(100)->get()
            ->filter(fn ($pesan) => (bool) ($pesan->meta['pin'] ?? false))->values();
        if ($request->expectsJson()) {
            return response()->json([
                'chat_id' => $chat?->id,
                'judul' => $chat?->judul,
                'pesan' => $chat ? $chat->pesan->map(fn ($m) => $this->pesanRakaJson($m))->values() : [],
            ]);
        }
        return view('admin.raka-chat', [
            'statistik' => $this->statistik(),
            'riwayat' => $riwayat,
            'chat' => $chat,
            'agregat' => $agregat,
            'pengaturanRaka' => \App\Models\PengaturanPlatform::raka(),
            'briefingRaka' => $briefing,
            'peringatanRaka' => $briefing['peringatan'],
            'ambangRaka' => \App\Support\AiAdminPlatform::ambang($admin),
            'pesanPin' => $pin,
            'demoBaca' => $admin->adminDemoBaca(),
        ]);
    }

    private function pesanRakaJson($m): array
    {
        return [
            'id' => $m->id, 'peran' => $m->peran, 'isi' => $m->isi,
            'kutipan' => $m->kutipan, 'lampiran_nama' => $m->lampiran_nama,
            'usul' => array_values((array) ($m->meta['usul'] ?? [])),
            'peringatan' => array_values((array) ($m->meta['peringatan'] ?? [])),
            'grafik' => array_values((array) ($m->meta['grafik'] ?? [])),
            'pin' => (bool) ($m->meta['pin'] ?? false),
        ];
    }

    public function chatRakaBaru(Request $request)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        if (! (\App\Models\PengaturanPlatform::raka()['aktif'] ?? true)) {
            return $request->expectsJson() ? response()->json(['pesan' => 'Raka sedang dimatikan.'], 403) : back()->with('gagal', 'Raka sedang dimatikan di Pengaturan Raka.');
        }
        $chat = \App\Models\RakaChat::create([
            'admin_id' => $request->user()->id,
            'judul' => 'Chat baru',
        ]);
        if ($request->expectsJson()) {
            return response()->json(['chat_id' => $chat->id, 'judul' => $chat->judul]);
        }
        return redirect('/admin/ai/chat?chat=' . $chat->id);
    }

    public function chatRakaKirim(Request $request)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        if (! (\App\Models\PengaturanPlatform::raka()['aktif'] ?? true)) {
            return $request->expectsJson() ? response()->json(['pesan' => 'Raka sedang dimatikan.'], 403) : back()->with('gagal', 'Raka sedang dimatikan di Pengaturan Raka.');
        }
        $data = $request->validate([
            'pesan' => ['required', 'string', 'max:4000'],
            'chat_id' => ['nullable', 'integer'],
            'balas_id' => ['nullable', 'integer'],
            'lampiran' => ['nullable', 'file', 'max:5120', 'mimes:txt,md,csv,json,jpg,jpeg,png,webp,pdf'],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d', 'required_with:tanggal_sampai'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'required_with:tanggal_dari', 'after_or_equal:tanggal_dari'],
            'konteks_tab' => ['nullable', 'string', 'max:60'],
        ], [
            'lampiran.max' => 'Lampiran maksimal 5 MB.',
            'lampiran.mimes' => 'Lampiran hanya teks, CSV, JSON, gambar, atau PDF.',
        ]);
        $admin = $request->user();
        $chat = ! empty($data['chat_id'])
            ? \App\Models\RakaChat::where('admin_id', $admin->id)->whereKey($data['chat_id'])->first()
            : null;
        if (! $chat) {
            $chat = \App\Models\RakaChat::create([
                'admin_id' => $admin->id,
                'judul' => mb_substr(trim($data['pesan']), 0, 60),
            ]);
        }
        $kutipan = null;
        if (! empty($data['balas_id'])) {
            $dibalas = \App\Models\RakaChatPesan::where('raka_chat_id', $chat->id)
                ->whereKey($data['balas_id'])->first();
            $kutipan = $dibalas ? mb_substr($dibalas->isi, 0, 300) : null;
        }
        $konteks = [];
        if (! empty($data['konteks_tab'])) {
            $tabBersih = mb_substr(preg_replace('/[^A-Za-z0-9 _\-]/', '', $data['konteks_tab']), 0, 60);
            if ($tabBersih !== '') $konteks[] = ['peran' => 'admin', 'isi' => 'Tab aktif: ' . $tabBersih];
        }
        $konteks = array_merge($konteks, \App\Models\RakaChatPesan::where('raka_chat_id', $chat->id)
            ->latest('id')->limit(12)->get()->reverse()->values()
            ->map(fn ($m) => ['peran' => $m->peran, 'isi' => $m->isi])->all());
        $lampiranPath = null;
        $lampiranNama = null;
        $lampiranTeks = '';
        if ($request->hasFile('lampiran')) {
            $berkas = $request->file('lampiran');
            $lampiranNama = $berkas->getClientOriginalName();
            $lampiranPath = $berkas->store('raka/' . $admin->id, 'local');
            if (in_array(strtolower($berkas->getClientOriginalExtension()), ['txt', 'md', 'csv', 'json'], true)) {
                $lampiranTeks = mb_substr((string) file_get_contents($berkas->getRealPath()), 0, 8000);
            }
        }
        $pesanAdmin = \App\Models\RakaChatPesan::create([
            'raka_chat_id' => $chat->id,
            'peran' => 'admin',
            'isi' => trim($data['pesan']),
            'balas_id' => isset($dibalas) && $dibalas ? $dibalas->id : null,
            'kutipan' => $kutipan,
            'lampiran_path' => $lampiranPath,
            'lampiran_nama' => $lampiranNama,
        ]);
        if ($lampiranNama && $lampiranTeks === '') $lampiranTeks = '[Lampiran ' . $lampiranNama . ' tersimpan privat, isinya tidak dibaca Raka karena bukan teks. Beri tahu admin dengan jujur.]';
        $hasil = \App\Support\AiAdminPlatform::jawab(trim($data['pesan']), $lampiranTeks, $admin, [
            'konteks' => $konteks,
            'tanggal_dari' => $data['tanggal_dari'] ?? null,
            'tanggal_sampai' => $data['tanggal_sampai'] ?? null,
        ]);
        $pesanRaka = \App\Models\RakaChatPesan::create([
            'raka_chat_id' => $chat->id,
            'peran' => 'raka',
            'isi' => $hasil['teks'],
            'balas_id' => isset($dibalas) && $dibalas ? $dibalas->id : null,
            'kutipan' => $kutipan,
            'meta' => ['mesin' => $hasil['mesin'], 'usul' => $hasil['usul'] ?? [],
                'peringatan' => $hasil['peringatan'] ?? [], 'grafik' => $hasil['grafik'] ?? []],
        ]);
        if ($chat->judul === 'Chat baru') {
            $chat->update(['judul' => mb_substr(trim($data['pesan']), 0, 60)]);
        } else {
            $chat->touch();
        }
        AuditAdminPlatform::catat($admin, 'Chat dengan Raka', null, $chat->id, 'Mesin ' . $hasil['mesin'] . ', agregat anonim');
        if ($request->expectsJson()) {
            return response()->json([
                'chat_id' => $chat->id,
                'judul' => $chat->fresh()->judul,
                'pesan_admin' => $this->pesanRakaJson($pesanAdmin),
                'pesan_raka' => $this->pesanRakaJson($pesanRaka),
            ]);
        }
        return redirect('/admin/ai/chat?chat=' . $chat->id);
    }

    /** Data panel kanan full AI Raka untuk semua tab admin desktop. */
    public function panelRaka(Request $request)
    {
        $admin = $request->user();
        $agregat = \App\Support\AiAdminPlatform::agregat($admin);
        $briefing = \App\Support\AiAdminPlatform::briefingPagi($admin);
        $pin = \App\Models\RakaChatPesan::whereHas('chat', fn ($q) => $q->where('admin_id', $admin->id))
            ->where('peran', 'raka')->latest('id')->limit(100)->get()
            ->filter(fn ($pesan) => (bool) ($pesan->meta['pin'] ?? false))->take(5)->values();
        $nilai = fn ($disertakan, $angka) => $disertakan ? $angka : 'Mati';
        return response()->json([
            'aktif' => (bool) (\App\Models\PengaturanPlatform::raka()['aktif'] ?? true),
            'demo_baca' => $admin->adminDemoBaca(),
            'briefing' => $briefing['teks'],
            'peringatan' => $briefing['peringatan'],
            'usul' => $briefing['usul'],
            'statistik' => [
                ['label' => 'Sengketa terbuka', 'nilai' => $nilai($agregat['disertakan']['sengketa'], $agregat['sengketa']['terbuka'])],
                ['label' => 'Moderasi menunggu', 'nilai' => $nilai($agregat['disertakan']['laporan'], $agregat['laporan']['menunggu'])],
                ['label' => 'Toko berisiko', 'nilai' => $nilai($agregat['disertakan']['toko_berisiko'] ?? false, $agregat['laporan']['toko_berisiko'] ?? 0)],
                ['label' => 'Sambungan bermasalah', 'nilai' => $nilai($agregat['disertakan']['pantau'], $agregat['pantau']['sambungan_bermasalah'])],
            ],
            'pin' => $pin->map(fn ($m) => ['chat_id' => $m->raka_chat_id, 'isi' => mb_substr($m->isi, 0, 160)])->values(),
            'ambang' => \App\Support\AiAdminPlatform::ambang($admin),
            'chats' => \App\Models\RakaChat::where('admin_id', $admin->id)->latest('updated_at')->limit(60)->get()
                ->map(fn ($c) => ['id' => $c->id, 'judul' => $c->judul, 'waktu' => $c->updated_at?->diffForHumans(),
                    'kelompok' => $c->updated_at?->isToday() ? 'Hari ini' : ($c->updated_at?->isYesterday() ? 'Kemarin' : ($c->updated_at?->gt(now()->subDays(7)) ? '7 hari terakhir' : 'Lebih lama')),
                    'pin' => (bool) ($c->meta['pin'] ?? false), 'arsip' => (bool) ($c->meta['arsip'] ?? false)])->values(),
        ]);
    }

    public function hapusRiwayatRaka(Request $request)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        $chats = \App\Models\RakaChat::with('pesan')
            ->where('admin_id', $request->user()->id)->get();
        $terhapus = 0;
        $tersisaPin = 0;
        foreach ($chats as $chat) {
            if ($chat->pesan->contains(fn ($pesan) => (bool) ($pesan->meta['pin'] ?? false))) { $tersisaPin++; continue; }
            foreach ($chat->pesan as $pesan) {
                if ($pesan->lampiran_path) {
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($pesan->lampiran_path);
                }
            }
            $chat->delete();
            $terhapus++;
        }
        AuditAdminPlatform::catat($request->user(), 'Menghapus riwayat chat Raka sendiri', null, null,
            $terhapus . ' chat, ' . $tersisaPin . ' chat pin dipertahankan');
        if ($request->expectsJson()) return response()->json(['terhapus' => $terhapus, 'tersisa_pin' => $tersisaPin]);
        return redirect('/admin/ai/chat?chat=kosong')->with('sukses',
            'Riwayat chat Raka kamu terhapus.' . ($tersisaPin ? ' ' . $tersisaPin . ' chat berisi jawaban dipin dipertahankan dan tidak dibuka otomatis.' : ''));
    }

    /** Kelola riwayat chat sendiri: hapus, ganti nama, pin chat, arsip. */
    public function kelolaChatRaka(Request $request, int $chat)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        $data = $request->validate([
            'aksi' => ['required', 'in:hapus,ganti_nama,pin,arsip'],
            'judul' => ['nullable', 'string', 'max:120'],
        ]);
        $milik = \App\Models\RakaChat::with('pesan')->where('admin_id', $request->user()->id)->whereKey($chat)->first();
        if (! $milik) abort(404);
        if ($data['aksi'] === 'hapus') {
            if ($milik->pesan->contains(fn ($pesan) => (bool) ($pesan->meta['pin'] ?? false))) {
                return response()->json(['pesan' => 'Chat berisi jawaban dipin, terlindungi dari hapus. Lepas pin dulu.'], 422);
            }
            foreach ($milik->pesan as $pesan) {
                if ($pesan->lampiran_path) \Illuminate\Support\Facades\Storage::disk('local')->delete($pesan->lampiran_path);
            }
            $milik->delete();
            return response()->json(['terhapus' => 1]);
        }
        $meta = is_array($milik->meta) ? $milik->meta : [];
        if ($data['aksi'] === 'ganti_nama') $milik->judul = trim((string) ($data['judul'] ?? $milik->judul)) ?: $milik->judul;
        if ($data['aksi'] === 'pin') $meta['pin'] = ! ($meta['pin'] ?? false);
        if ($data['aksi'] === 'arsip') $meta['arsip'] = ! ($meta['arsip'] ?? false);
        $milik->meta = $meta;
        $milik->save();
        return response()->json(['id' => $milik->id, 'judul' => $milik->judul, 'meta' => $meta]);
    }

    public function pinRaka(Request $request, \App\Models\RakaChatPesan $pesan)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        $chat = \App\Models\RakaChat::where('admin_id', $request->user()->id)
            ->whereKey($pesan->raka_chat_id)->first();
        if (! $chat || $pesan->peran !== 'raka') abort(404);
        $meta = (array) ($pesan->meta ?? []);
        $meta['pin'] = ! (bool) ($meta['pin'] ?? false);
        $pesan->update(['meta' => $meta]);
        AuditAdminPlatform::catat($request->user(), ($meta['pin'] ? 'Memin' : 'Melepas pin') . ' jawaban Raka', null, $pesan->id, 'Agregat anonim');
        if ($request->expectsJson()) return response()->json(['pin' => $meta['pin']]);
        return back()->with('sukses', $meta['pin'] ? 'Jawaban Raka dipin.' : 'Pin jawaban Raka dilepas.');
    }

    public function simpanAmbangRaka(Request $request)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        $data = $request->validate([
            'ambang_sengketa' => ['required', 'integer', 'min:1', 'max:10000'],
            'ambang_moderasi' => ['required', 'integer', 'min:1', 'max:10000'],
            'briefing_aktif' => ['nullable', 'boolean'],
        ]);
        $ambang = \App\Support\AiAdminPlatform::simpanAmbang($request->user(), [
            'ambang_sengketa' => $data['ambang_sengketa'],
            'ambang_moderasi' => $data['ambang_moderasi'],
            'briefing_aktif' => $request->boolean('briefing_aktif'),
        ]);
        AuditAdminPlatform::catat($request->user(), 'Mengubah ambang peringatan Raka sendiri', null, null,
            'Sengketa ' . $ambang['ambang_sengketa'] . ', moderasi ' . $ambang['ambang_moderasi']);
        if ($request->expectsJson()) return response()->json(['ambang' => $ambang]);
        return back()->with('sukses', 'Ambang peringatan Raka disimpan. Raka hanya menandai, tidak mengeksekusi.');
    }

    public function eksporRaka(Request $request)
    {
        $data = $request->validate([
            'format' => ['required', 'in:csv,pdf,xlsx'],
            'chat' => ['nullable', 'integer'],
        ]);
        $admin = $request->user();
        // Ekspor adalah transkrip chat aktif milik admin ini. Tanpa
        // parameter chat (tautan panel), pakai chat terakhirnya.
        $chat = ! empty($data['chat'])
            ? \App\Models\RakaChat::where('admin_id', $admin->id)->whereKey((int) $data['chat'])->first()
            : \App\Models\RakaChat::where('admin_id', $admin->id)->latest('updated_at')->first();
        if (! empty($data['chat']) && ! $chat) abort(404, 'Chat Raka itu tidak ditemukan di akunmu.');
        $bersihkan = function (string $teks): string {
            $teks = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email disamarkan]', $teks);
            $teks = preg_replace('/(?<!\d)(?:\+?62|0)8\d{7,13}(?!\d)/', '[nomor disamarkan]', $teks);
            return trim((string) $teks);
        };
        $batasPesan = 2000;
        $totalPesan = $chat ? $chat->pesan()->count() : 0;
        $pesan = $chat
            ? $chat->pesan()->reorder('id', 'desc')->limit($batasPesan)->get()->reverse()->values()
            : collect();
        $baris = [
            ['Transkrip chat Raka', 'Dibuat ' . now()->format('d/m/Y H:i') . ' WIB, agregat anonim, usul saja'],
            ['Judul chat', $chat ? $bersihkan((string) $chat->judul) : 'Belum ada chat'],
            ['Waktu', 'Pengirim', 'Isi', 'Lampiran', 'Dipin'],
        ];
        if ($totalPesan > $pesan->count()) {
            $baris[] = ['', 'Sistem', 'Transkrip terpotong: hanya ' . $pesan->count() . ' pesan terakhir dari ' . $totalPesan . ' pesan yang diekspor.', '', ''];
        }
        foreach ($pesan as $m) {
            $baris[] = [
                $m->created_at?->format('d/m/Y H:i'),
                $m->peran === 'admin' ? 'Admin' : 'Raka',
                $bersihkan((string) $m->isi),
                $m->lampiran_nama ? $bersihkan((string) $m->lampiran_nama) : '',
                ($m->meta['pin'] ?? false) ? 'Ya' : '',
            ];
        }
        if ($pesan->isEmpty()) {
            $baris[] = ['', 'Sistem', 'Chat ini belum berisi pesan.', '', ''];
        }
        AuditAdminPlatform::catat($admin, 'Mengekspor transkrip chat Raka ' . strtoupper($data['format']), null, $chat?->id,
            $pesan->count() . ' pesan, tanpa data pribadi');
        $namaBerkas = 'transkrip-raka-' . now()->format('Ymd-His');
        if ($data['format'] === 'xlsx') {
            $xlsx = \App\Support\EksporSpreadsheet::buatXlsx('Transkrip Raka',
                [['label' => 'Waktu', 'jenis' => 'teks'], ['label' => 'Pengirim', 'jenis' => 'teks'],
                 ['label' => 'Isi', 'jenis' => 'teks'], ['label' => 'Lampiran', 'jenis' => 'teks'],
                 ['label' => 'Dipin', 'jenis' => 'teks']],
                array_slice($baris, 3));
            return response($xlsx, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $namaBerkas . '.xlsx"',
            ]);
        }
        if ($data['format'] === 'csv') {
            return response(\App\Support\EksporSpreadsheet::buatCsvBaris($baris), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $namaBerkas . '.csv"',
            ]);
        }
        $html = '<!doctype html><html lang="id"><head><meta charset="utf-8"><style>'
            . 'body{font-family:DejaVu Sans,sans-serif;color:#172554;font-size:12px;line-height:1.6}'
            . 'h1{font-size:20px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #dcebf7;padding:8px;vertical-align:top}'
            . 'th{background:#172554;color:#fff;text-align:left}td{word-wrap:break-word;overflow-wrap:anywhere}.kepala{background:#172554;color:#fff;padding:16px;border-radius:12px}footer{margin-top:14px;color:#52627a;font-size:11px}'
            . '</style></head><body><div class="kepala"><h1>Transkrip chat Raka</h1><p>' . e($baris[1][1]) . '</p></div>'
            . '<p>Dibuat ' . now()->format('d/m/Y H:i') . ' WIB. Tanpa nama, email, nomor, alamat, harga lantai, atau modal.</p><table>'
            . '<thead><tr><th>Waktu</th><th>Pengirim</th><th>Isi</th><th>Lampiran</th><th>Dipin</th></tr></thead><tbody>';
        foreach (array_slice($baris, 3) as $b) {
            $html .= '<tr><td>' . e((string) $b[0]) . '</td><td><strong>' . e((string) $b[1]) . '</strong></td><td>'
                . nl2br(e((string) $b[2])) . '</td><td>' . e((string) $b[3]) . '</td><td>' . e((string) $b[4]) . '</td></tr>';
        }
        $html .= '</tbody></table><footer>LapakPilot, transkrip chat Raka, dibuat ' . now()->format('d/m/Y H:i') . ' WIB. Agregat anonim, usul saja.</footer></body></html>';
        return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4')
            ->download($namaBerkas . '.pdf');
    }

    public function lampiranRaka(Request $request, int $pesan)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        $pesan = \App\Models\RakaChatPesan::findOrFail($pesan);
        $chat = \App\Models\RakaChat::where('admin_id', $request->user()->id)
            ->whereKey($pesan->raka_chat_id)->first();
        if (! $chat || ! $pesan->lampiran_path) {
            abort(404);
        }
        return \Illuminate\Support\Facades\Storage::disk('local')
            ->download($pesan->lampiran_path, $pesan->lampiran_nama ?: 'lampiran-raka');
    }


    // ---------- Operasional platform ----------
    public function operasional(Request $request)
    {
        $hari = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $hitung = function ($model) use ($hari) {
            if (! Schema::hasTable((new $model)->getTable())) return $hari->map(fn () => 0);
            $per = $model::where('created_at', '>=', now()->subDays(13)->startOfDay())
                ->selectRaw('DATE(created_at) as tgl, COUNT(*) as jumlah')->groupBy('tgl')->pluck('jumlah', 'tgl');
            return $hari->map(fn ($tgl) => (int) ($per[$tgl] ?? 0));
        };
        return view('admin.operasional', [
            'statistik' => $this->statistik(),
            'banding' => \App\Models\BandingModerasi::siap()
                ? \App\Models\BandingModerasi::with('pengguna:id,name')
                    ->when(in_array($request->query('status_banding'), ['menunggu', 'diterima', 'ditolak'], true),
                        fn ($b) => $b->where('status', $request->query('status_banding')))
                    ->latest()->paginate(10, ['*'], 'banding_page')->withQueryString() : collect(),
            'statusBanding' => (string) $request->query('status_banding', 'semua'),
            // Statistik dari query total, bukan halaman pagination ini.
            'bandingMenunggu' => \App\Models\BandingModerasi::siap()
                ? \App\Models\BandingModerasi::where('status', 'menunggu')->count() : 0,
            'persetujuanMenunggu' => \App\Models\PersetujuanDuaAdmin::siap()
                ? \App\Models\PersetujuanDuaAdmin::where('status', 'menunggu')->count() : 0,
            'kategori' => Product::whereNotNull('category')->where('category', '!=', '')
                ->selectRaw('category, COUNT(*) as jumlah')->groupBy('category')->orderByDesc('jumlah')->get(),
            'kuponPlatform' => Schema::hasTable('kupons')
                ? \App\Models\Kupon::whereNull('store_id')->latest()->limit(20)->get() : collect(),
            'persetujuan' => \App\Models\PersetujuanDuaAdmin::siap()
                ? \App\Models\PersetujuanDuaAdmin::with('peminta:id,name')->latest()
                    ->paginate(10, ['*'], 'persetujuan_page')->withQueryString() : collect(),
            'duaAdmin' => \App\Models\PengaturanPlatform::duaAdmin(),
            'template' => \App\Models\PengaturanPlatform::templateModerasi(),
            'pantau' => \App\Models\PantauAdmin::siap() ? \App\Models\PantauAdmin::latest()->limit(30)->get() : collect(),
            'catatan' => \App\Models\CatatanInternalAdmin::siap()
                ? \App\Models\CatatanInternalAdmin::with('admin:id,name')->latest()
                    ->paginate(10, ['*'], 'catatan_page')->withQueryString() : collect(),
            'logKeamanan' => Schema::hasTable('aktivitas_keamanan')
                ? \App\Models\AktivitasKeamanan::with('user:id,name')->latest()
                    ->paginate(10, ['*'], 'log_page')->withQueryString() : collect(),
            'analitik' => [
                'hari' => $hari, 'laporan' => $hitung(LaporanModerasi::class),
                'pengguna' => $hitung(User::class), 'toko' => $hitung(Store::class),
                'produk' => $hitung(Product::class),
            ],
            'sla' => [
                'lewat' => LaporanModerasi::siap() ? LaporanModerasi::where('status', 'menunggu')->oldest()->limit(200)->get()->filter(fn ($l) => $l->lewatSla())->count() : 0,
                'ditugaskan_saya' => LaporanModerasi::siap() && $this->laporanAdaPetugas()
                    ? LaporanModerasi::where('status', 'menunggu')->where('ditugaskan_ke', auth()->id())->count() : 0,
                'belum_ditugaskan' => LaporanModerasi::siap() && $this->laporanAdaPetugas()
                    ? LaporanModerasi::where('status', 'menunggu')->whereNull('ditugaskan_ke')->count() : 0,
            ],
            'webhook' => $request->user()->adminDemoBaca() ? ['url' => ''] : \App\Models\PengaturanPlatform::ambil('webhook_admin', ['url' => '']),
            'eksporTerjadwal' => $request->user()->adminDemoBaca() ? ['aktif' => false, 'hari' => 1, 'jam' => '07:00', 'email' => ''] : \App\Models\PengaturanPlatform::ambil('ekspor_terjadwal', ['aktif' => false, 'hari' => 1, 'jam' => '07:00', 'email' => '']),
            'adminLain' => User::where('role', 'admin_platform')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function putuskanBanding(Request $request, \App\Models\BandingModerasi $banding)
    {
        $tabBanding = ['toko' => 'toko', 'produk' => 'produk', 'pengguna' => 'pengguna'][$banding->jenis] ?? 'moderasi';
        if (! $request->user()->bolehTabAdmin($tabBanding)) abort(403, 'Tab ' . $tabBanding . ' belum diizinkan untuk aksi banding ini.');
        $data = $request->validate(['keputusan' => ['required', 'in:terima,tolak']]);
        $alasan = $this->alasanKonfirmasi($request);
        $terklaim = DB::transaction(function () use ($banding, $data, $alasan, $request) {
            // Klaim bersyarat atomik dulu: tab basi tidak memutuskan ulang
            // dan tidak memulihkan target untuk kedua kalinya.
            $menang = \App\Models\BandingModerasi::whereKey($banding->id)
                ->where('status', 'menunggu')
                ->update(['status' => $data['keputusan'] === 'terima' ? 'diterima' : 'ditolak',
                    'keputusan' => $alasan, 'ditinjau_oleh' => $request->user()->id, 'ditinjau_pada' => now()]);
            if ($menang !== 1) return false;
            if ($data['keputusan'] === 'terima') {
                if ($banding->jenis === 'toko') Store::whereKey($banding->target_id)->update(['is_active' => true, 'dibekukan_pada' => null, 'alasan_beku' => null]);
                if ($banding->jenis === 'produk') Product::whereKey($banding->target_id)->update(['is_active' => true, 'disembunyikan_admin_pada' => null, 'alasan_sembunyi_admin' => null]);
                if ($banding->jenis === 'pengguna') User::whereKey($banding->target_id)->update(['dibatasi_pada' => null, 'alasan_dibatasi' => null]);
            }
            return true;
        });
        if (! $terklaim) return back()->with('gagal', 'Banding ini sudah diputuskan sebelumnya, keputusan lama tidak diubah.');
        AuditAdminPlatform::catat($request->user(), 'Memutuskan banding ' . $banding->jenis . ' ' . $banding->namaTarget()
            . ' ' . ($data['keputusan'] === 'terima' ? 'diterima' : 'ditolak'), $banding->jenis, $banding->target_id, $alasan);
        return back()->with('sukses', 'Banding ' . ($data['keputusan'] === 'terima' ? 'diterima, tindakan moderasi dipulihkan.' : 'ditolak, tindakan moderasi tetap.'));
    }

    public function gantiKategori(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $data = $request->validate(['dari' => ['required', 'string', 'max:80'], 'ke' => ['required', 'string', 'max:80'], 'konfirmasi' => ['accepted']]);
        $jumlah = Product::where('category', $data['dari'])->update(['category' => trim($data['ke'])]);
        AuditAdminPlatform::catat($request->user(), 'Mengganti kategori produk ' . $data['dari'] . ' menjadi ' . $data['ke'], null, null, $jumlah . ' produk');
        return back()->with('sukses', 'Kategori diganti untuk ' . $jumlah . ' produk.');
    }

    public function buatKuponPlatform(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/'],
            'jenis' => ['required', 'in:persen,nominal'],
            'nilai' => ['required', 'integer', 'min:1'],
            'min_belanja' => ['nullable', 'integer', 'min:0'],
            'kuota_total' => ['nullable', 'integer', 'min:1'],
            'berlaku_sampai' => ['nullable', 'date', 'after:now'],
            'konfirmasi' => ['accepted'],
        ]);
        $kode = strtoupper(trim($data['kode']));
        if (\App\Models\Kupon::where('kode', $kode)->exists()) return back()->with('gagal', 'Kode kupon itu sudah dipakai. Pilih kode lain.');
        $kupon = \App\Models\Kupon::create([
            'store_id' => null, 'kode' => $kode, 'jenis' => $data['jenis'],
            'persen' => $data['jenis'] === 'persen' ? min(90, $data['nilai']) : 0,
            'nominal' => $data['jenis'] === 'nominal' ? $data['nilai'] : 0,
            'aktif' => true, 'status' => 'aktif', 'target' => 'semua', 'sumber' => 'platform',
            'min_belanja' => $data['min_belanja'] ?? 0, 'kuota_total' => $data['kuota_total'] ?? null,
            'berlaku_sampai' => $data['berlaku_sampai'] ?? null, 'terpakai_count' => 0,
        ]);
        AuditAdminPlatform::catat($request->user(), 'Membuat kupon platform ' . $kode, null, $kupon->id, $kupon->jenisLabel());
        return back()->with('sukses', 'Kupon platform ' . $kode . ' aktif untuk semua toko. Pembeli memakainya di checkout.');
    }

    public function saklarKuponPlatform(Request $request, \App\Models\Kupon $kupon)
    {
        $this->wajibPengelolaUtama($request);
        $alasan = $this->alasanKonfirmasi($request);
        if ($kupon->store_id !== null) return back()->with('gagal', 'Itu kupon toko, bukan kupon platform.');
        $kupon->update(['aktif' => ! $kupon->aktif, 'status' => ! $kupon->aktif ? 'aktif' : 'nonaktif']);
        AuditAdminPlatform::catat($request->user(), ($kupon->aktif ? 'Mengaktifkan' : 'Menonaktifkan') . ' kupon platform ' . $kupon->kode, null, $kupon->id, $alasan);
        return back()->with('sukses', 'Kupon platform ' . $kupon->kode . ' ' . ($kupon->aktif ? 'aktif lagi.' : 'dinonaktifkan.'));
    }

    public function simpanDuaAdmin(Request $request)
    {
        $request->validate(['konfirmasi' => ['accepted']]);
        if (! $request->user()->pengelolaUtama()) abort(403, 'Hanya Pengelola Utama.');
        \App\Models\PengaturanPlatform::simpan('dua_admin', ['aktif' => $request->boolean('aktif')]);
        AuditAdminPlatform::catat($request->user(), ($request->boolean('aktif') ? 'Menyalakan' : 'Mematikan') . ' persetujuan dua admin', null, null);
        return back()->with('sukses', 'Persetujuan dua admin ' . ($request->boolean('aktif') ? 'menyala untuk bekukan toko dan batasi akun.' : 'dimatikan.'));
    }

    public function putuskanDuaAdmin(Request $request, \App\Models\PersetujuanDuaAdmin $persetujuan)
    {
        $tabDua = ['bekukan_toko' => 'toko', 'batasi_pengguna' => 'pengguna'][$persetujuan->aksi] ?? 'moderasi';
        if (! $request->user()->bolehTabAdmin($tabDua)) abort(403, 'Tab ' . $tabDua . ' belum diizinkan untuk persetujuan ini.');
        $data = $request->validate(['keputusan' => ['required', 'in:setujui,tolak']]);
        $alasan = $this->alasanKonfirmasi($request);
        if ($persetujuan->status !== 'menunggu') return back()->with('gagal', 'Permintaan ini sudah diputuskan.');
        if ($persetujuan->diminta_oleh === $request->user()->id) return back()->with('gagal', 'Admin kedua harus orang lain, bukan peminta sendiri.');
        DB::transaction(function () use ($persetujuan, $data, $request) {
            if ($data['keputusan'] === 'setujui') {
                if ($persetujuan->aksi === 'bekukan_toko') {
                    Store::whereKey($persetujuan->target_id)->update(['is_active' => false, 'dibekukan_pada' => now(), 'alasan_beku' => $persetujuan->alasan]);
                    $this->selesaikanLaporan('toko', $persetujuan->target_id, $request->user(), 'Toko dibekukan dua admin: ' . $persetujuan->alasan);
                }
                if ($persetujuan->aksi === 'batasi_pengguna') {
                    User::whereKey($persetujuan->target_id)->update(['dibatasi_pada' => now(), 'alasan_dibatasi' => $persetujuan->alasan]);
                    $this->selesaikanLaporan('pengguna', $persetujuan->target_id, $request->user(), 'Akun dibatasi dua admin: ' . $persetujuan->alasan);
                }
            }
            $persetujuan->update(['status' => $data['keputusan'] === 'setujui' ? 'disetujui' : 'ditolak',
                'diputuskan_oleh' => $request->user()->id, 'diputuskan_pada' => now()]);
        });
        AuditAdminPlatform::catat($request->user(), ($data['keputusan'] === 'setujui' ? 'Menyetujui' : 'Menolak') . ' persetujuan dua admin: ' . $persetujuan->label, null, $persetujuan->id, $alasan);
        return back()->with('sukses', 'Persetujuan dua admin ' . ($data['keputusan'] === 'setujui' ? 'disetujui dan dieksekusi.' : 'ditolak, tidak dieksekusi.'));
    }

    public function simpanTemplateModerasi(Request $request)
    {
        $data = $request->validate(['daftar' => ['nullable', 'string', 'max:4000'], 'konfirmasi' => ['accepted']]);
        $daftar = collect(preg_split('/\r?\n/', (string) ($data['daftar'] ?? '')))->map(fn ($t) => trim($t))->filter()->take(30)->values()->all();
        \App\Models\PengaturanPlatform::simpan('template_moderasi', ['daftar' => $daftar]);
        AuditAdminPlatform::catat($request->user(), 'Mengubah template moderasi', null, null, count($daftar) . ' template');
        return back()->with('sukses', 'Template moderasi disimpan dan tampil sebagai pilihan alasan di kartu laporan.');
    }

    public function tambahPantau(Request $request)
    {
        $data = $request->validate(['jenis' => ['required', 'in:toko,produk,pengguna'], 'target_id' => ['required', 'integer'],
            'catatan' => ['required', 'string', 'min:3', 'max:300'], 'konfirmasi' => ['accepted']]);
        \App\Models\PantauAdmin::updateOrCreate(['jenis' => $data['jenis'], 'target_id' => $data['target_id']],
            ['catatan' => $data['catatan'], 'dibuat_oleh' => $request->user()->id]);
        AuditAdminPlatform::catat($request->user(), 'Menambah daftar pantau ' . $data['jenis'] . ' #' . $data['target_id'], $data['jenis'], $data['target_id'], $data['catatan']);
        return back()->with('sukses', 'Ditambah ke daftar pantau admin.');
    }

    public function hapusPantau(Request $request, \App\Models\PantauAdmin $pantau)
    {
        $alasan = $this->alasanKonfirmasi($request);
        AuditAdminPlatform::catat($request->user(), 'Menghapus daftar pantau ' . $pantau->jenis . ' #' . $pantau->target_id, $pantau->jenis, $pantau->target_id, $alasan);
        $pantau->delete();
        return back()->with('sukses', 'Dihapus dari daftar pantau.');
    }

    public function tambahCatatanInternal(Request $request)
    {
        $data = $request->validate(['jenis' => ['required', 'in:toko,produk,pengguna,laporan'], 'target_id' => ['required', 'integer'],
            'isi' => ['required', 'string', 'min:3', 'max:1000']]);
        \App\Models\CatatanInternalAdmin::create($data + ['admin_id' => $request->user()->id]);
        AuditAdminPlatform::catat($request->user(), 'Menambah catatan internal ' . $data['jenis'] . ' #' . $data['target_id'], $data['jenis'], $data['target_id']);
        return back()->with('sukses', 'Catatan internal disimpan, hanya terlihat admin.');
    }

    public function tugaskanLaporan(Request $request, LaporanModerasi $laporan)
    {
        $data = $request->validate(['ditugaskan_ke' => ['nullable', 'integer', 'exists:users,id']]);
        $petugas = ! empty($data['ditugaskan_ke']) ? User::whereKey($data['ditugaskan_ke'])->where('role', 'admin_platform')->first() : null;
        if (! empty($data['ditugaskan_ke']) && ! $petugas) return back()->with('gagal', 'Petugas harus admin platform.');
        if (! $this->laporanAdaPetugas()) {
            return back()->with('gagal', 'Kolom petugas laporan belum tersedia di database. Jalankan migrasi terbaru dulu.');
        }
        $laporan->update(['ditugaskan_ke' => $petugas?->id]);
        AuditAdminPlatform::catat($request->user(), 'Menugaskan laporan ' . $laporan->namaTarget() . ' ke ' . ($petugas?->name ?? 'belum ditugaskan'), $laporan->jenis, $laporan->target_id);
        return back()->with('sukses', 'Penugasan kasus disimpan.');
    }

    public function simpanWebhookAdmin(Request $request)
    {
        if (! $request->user()->pengelolaUtama()) abort(403, 'Hanya Pengelola Utama.');
        $data = $request->validate(['url' => ['nullable', 'url', 'max:300'], 'konfirmasi' => ['accepted']]);
        $url = trim((string) ($data['url'] ?? ''));
        if ($url !== '') {
            $host = parse_url($url, PHP_URL_HOST);
            if (! str_starts_with($url, 'https://') || ! $host || filter_var($host, FILTER_VALIDATE_IP)
                || in_array(strtolower($host), ['localhost'], true) || str_ends_with(strtolower($host), '.local')) {
                return back()->with('gagal', 'Webhook wajib HTTPS publik, bukan IP, localhost, atau domain lokal.');
            }
        }
        $secret = \Illuminate\Support\Str::random(32);
        \App\Models\PengaturanPlatform::simpan('webhook_admin', ['url' => $url, 'secret' => $url === '' ? '' : $secret]);
        AuditAdminPlatform::catat($request->user(), $url === '' ? 'Mematikan webhook admin' : 'Mengatur webhook admin aman', null, null, $url === '' ? null : 'Host ' . parse_url($url, PHP_URL_HOST));
        return back()->with('sukses', $url === '' ? 'Webhook admin dimatikan.'
            : 'Webhook admin aktif. Rahasia tanda tangan HMAC, hanya tampil sekali: ' . $secret);
    }

    public function simpanEksporTerjadwal(Request $request)
    {
        if (! $request->user()->pengelolaUtama()) abort(403, 'Hanya Pengelola Utama.');
        $data = $request->validate(['hari' => ['required', 'integer', 'min:0', 'max:6'],
            'jam' => ['required', 'date_format:H:i'], 'email' => ['nullable', 'email'], 'konfirmasi' => ['accepted']]);
        \App\Models\PengaturanPlatform::simpan('ekspor_terjadwal', [
            'aktif' => $request->boolean('aktif'), 'hari' => (int) $data['hari'],
            'jam' => $data['jam'], 'email' => $data['email'] ?? '',
        ]);
        AuditAdminPlatform::catat($request->user(), 'Mengatur ekspor audit terjadwal', null, null,
            ($request->boolean('aktif') ? 'Aktif' : 'Mati') . ' hari ' . $data['hari'] . ' jam ' . $data['jam']);
        return back()->with('sukses', 'Ekspor audit terjadwal disimpan. Berkas CSV privat dibuat scheduler dan ringkasan dikirim ke email bila diisi.');
    }


    /** Personalisasi tampilan sendiri, whitelist ketat, tidak menyentuh izin. */
    public function personalisasi(Request $request)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        $data = $request->validate([
            'tema' => ['required', 'in:terang,gelap'],
            'bahasa' => ['required', 'in:id,en'],
            'kepadatan' => ['required', 'in:rapat,normal,lega'],
            'tab_awal' => ['required', 'in:' . implode(',', array_keys(\App\Models\User::TAB_ADMIN))],
        ]);
        // Tab awal hanya boleh tab yang memang diizinkan server untuk admin ini.
        if (! $request->user()->bolehTabAdmin($data['tab_awal'])) {
            return back()->with('gagal', 'Tab pintasan itu tidak termasuk izin akunmu.');
        }
        session(['admin_bahasa' => $data['bahasa'], 'admin_tema' => $data['tema'],
            'admin_kepadatan' => $data['kepadatan'], 'admin_tab_awal' => $data['tab_awal']]);
        session()->forget('admin_tab_awal_dipakai');
        return back()->with('sukses', 'Personalisasi tampilan tersimpan untuk akunmu.');
    }

    public function bahasa(string $bahasa)
    {
        session(['admin_bahasa' => in_array($bahasa, ['id', 'en'], true) ? $bahasa : 'id']);
        return back()->with('sukses', $bahasa === 'en' ? 'Admin language set to English.' : 'Bahasa admin diatur ke Indonesia.');
    }

    public function auditTerbaru(Request $request)
    {
        // Realtime hanya untuk halaman pertama dan menghormati saringan
        // yang sama dengan halaman audit.
        if (max(1, (int) $request->query('page', 1)) > 1 || ! AuditAdminPlatform::siap()) {
            return response()->json(['baris' => []]);
        }
        $sesudah = (int) $request->query('sesudah', 0);
        $kueri = $this->terapkanSaringAudit(
            AuditAdminPlatform::with('admin:id,name')->where('id', '>', $sesudah)->orderBy('id'),
            $this->saringAudit($request)
        );
        $baris = $kueri->limit(30)->get();
        return response()->json(['baris' => $baris->map(fn ($b) => [
            'id' => $b->id, 'aksi' => $b->aksi, 'admin' => $b->admin?->name ?? 'Sistem',
            'waktu' => $b->created_at?->format('d M Y H:i'), 'alasan' => $b->alasan,
            'target_jenis' => $b->target_jenis, 'target_id' => $b->target_id,
        ])->values()]);
    }

    /** Simulasi dampak moderasi, tidak mengubah data. */
    public function simulasiDampak(Request $request)
    {
        $data = $request->validate([
            'aksi' => ['required', 'in:bekukan_toko,sembunyikan_produk,batasi_pengguna'],
            'target_id' => ['required', 'integer'],
        ]);
        $hasil = $this->hitungSimulasi($data['aksi'], (int) $data['target_id']);
        if ($request->expectsJson()) return response()->json($hasil);
        return back()->with('simulasi', $hasil['teks']);
    }

    public function hitungSimulasi(string $aksi, int $targetId): array
    {
        if ($aksi === 'bekukan_toko') {
            $toko = Store::find($targetId);
            if (! $toko) return ['ok' => false, 'teks' => 'Toko tidak ditemukan.'];
            $produk = Product::where('store_id', $toko->id)->where('is_active', true)->count();
            $pesanan = Schema::hasTable('orders') ? \App\Models\Order::where('store_id', $toko->id)
                ->whereIn('status', ['created', 'paid', 'packed', 'shipped'])->count() : 0;
            return ['ok' => true, 'aksi' => $aksi, 'target' => $toko->name,
                'produk_tayang' => $produk, 'pesanan_berjalan' => $pesanan,
                'teks' => 'Simulasi bekukan ' . $toko->name . ': ' . $produk . ' produk tayang hilang dari pembeli, '
                    . $pesanan . ' pesanan berjalan tetap harus diselesaikan toko, data tidak dihapus. Belum dieksekusi.'];
        }
        if ($aksi === 'sembunyikan_produk') {
            $produk = Product::with('store:id,name')->find($targetId);
            if (! $produk) return ['ok' => false, 'teks' => 'Produk tidak ditemukan.'];
            return ['ok' => true, 'aksi' => $aksi, 'target' => $produk->name,
                'teks' => 'Simulasi sembunyikan ' . $produk->name . ' dari ' . ($produk->store?->name ?? 'toko')
                    . ': produk hilang dari etalase dan pencarian, stok ' . $produk->stock . ' tetap, pesanan lama tidak berubah. Belum dieksekusi.'];
        }
        $pengguna = User::find($targetId);
        if (! $pengguna) return ['ok' => false, 'teks' => 'Pengguna tidak ditemukan.'];
        $pesanan = Schema::hasTable('orders') ? \App\Models\Order::where('user_id', $pengguna->id)
            ->whereIn('status', ['created', 'paid', 'packed', 'shipped'])->count() : 0;
        return ['ok' => true, 'aksi' => $aksi, 'target' => $pengguna->name, 'pesanan_berjalan' => $pesanan,
            'teks' => 'Simulasi batasi ' . $pengguna->name . ': akun tidak bisa masuk, ' . $pesanan
                . ' pesanan berjalan tetap tercatat, banding tetap bisa diajukan sesudah batas dibuka sementara oleh admin. Belum dieksekusi.'];
    }

    public function buatTokenApi(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $data = $request->validate(['konfirmasi' => ['accepted'],
            'masa_hari' => ['nullable', 'integer', 'min:1', 'max:365']]);
        $masa = (int) ($data['masa_hari'] ?? 90);
        $token = 'lp_admin_' . \Illuminate\Support\Str::random(40);
        $isi = ['admin_api_token_hash' => hash('sha256', $token)];
        if (Schema::hasColumn('users', 'admin_api_token_dibuat_pada')) {
            $isi['admin_api_token_dibuat_pada'] = now();
            $isi['admin_api_token_kedaluwarsa_pada'] = now()->addDays($masa);
            $isi['admin_api_token_terakhir_dipakai_pada'] = null;
        }
        $request->user()->forceFill($isi)->save();
        AuditAdminPlatform::catat($request->user(), 'Membuat ulang token API admin', 'pengguna', $request->user()->id,
            'Berlaku ' . $masa . ' hari');
        return back()->with('sukses', 'Token API admin baru berlaku ' . $masa . ' hari, hanya tampil sekali: ' . $token);
    }

    public function cabutTokenApi(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $request->validate(['konfirmasi' => ['accepted']]);
        $isi = ['admin_api_token_hash' => null];
        if (Schema::hasColumn('users', 'admin_api_token_kedaluwarsa_pada')) {
            $isi['admin_api_token_kedaluwarsa_pada'] = null;
        }
        $request->user()->forceFill($isi)->save();
        AuditAdminPlatform::catat($request->user(), 'Mencabut token API admin', 'pengguna', $request->user()->id);
        return back()->with('sukses', 'Token API admin dicabut. Token lama tidak bisa dipakai lagi.');
    }

    // ---------- Kesehatan sistem, antrean gagal, backup, pemeliharaan ----------
    public function sistem(Request $request)
    {
        $utama = $request->user()->pengelolaUtama();
        $dbOk = false; $dbMs = null;
        try { $t = microtime(true); DB::select('select 1'); $dbOk = true; $dbMs = (int) round((microtime(true) - $t) * 1000); } catch (\Throwable) {}
        $dirBackup = storage_path('app/private/db-backups');
        $backup = ! $utama ? collect() : collect(is_dir($dirBackup) ? glob($dirBackup . '/*') : [])
            ->filter(fn ($f) => is_file($f))->sortByDesc(fn ($f) => filemtime($f))->take(10)
            ->map(fn ($f) => ['nama' => basename($f), 'ukuran' => filesize($f), 'waktu' => date('d M Y H:i', filemtime($f))])->values();
        $gagal = collect(); $gagalTotal = 0; $jobs = 0;
        if (Schema::hasTable('failed_jobs')) {
            try {
                $kolomGagal = ['id', 'queue', 'failed_at'];
                if (Schema::hasColumn('failed_jobs', 'uuid')) $kolomGagal[] = 'uuid';
                if (Schema::hasColumn('failed_jobs', 'connection')) $kolomGagal[] = 'connection';
                $gagalTotal = DB::table('failed_jobs')->count();
                $gagal = DB::table('failed_jobs')->orderByDesc('failed_at')->limit(20)->get($kolomGagal);
            } catch (\Throwable) {}
        }
        // Hosting bersama bisa melaporkan disk bebas absurd (ribuan TB).
        // Angka seperti itu tidak ditampilkan apa adanya.
        $diskBebas = @disk_free_space(base_path());
        $diskTotal = @disk_total_space(base_path());
        $diskMasukAkal = $diskBebas !== false && $diskTotal !== false
            && $diskBebas > 0 && $diskTotal > 0 && $diskBebas <= $diskTotal
            && $diskTotal <= 200 * 1024 * 1024 * 1024 * 1024;
        $formatDisk = function ($byte) {
            if ($byte >= 1024 ** 4) return number_format($byte / (1024 ** 4), 1, ',', '.') . ' TB';
            if ($byte >= 1024 ** 3) return number_format($byte / (1024 ** 3), 1, ',', '.') . ' GB';
            return number_format($byte / (1024 ** 2), 0, ',', '.') . ' MB';
        };
        if (Schema::hasTable('jobs')) { try { $jobs = DB::table('jobs')->count(); } catch (\Throwable) {} }
        return view('admin.sistem', [
            'statistik' => $this->statistik(),
            'kesehatan' => [
                'db_ok' => $dbOk, 'db_ms' => $dbMs,
                'php' => $utama ? PHP_VERSION : null, 'laravel' => $utama ? app()->version() : null,
                'storage_tulis' => is_writable(storage_path()),
                'disk_bebas_mb' => $diskMasukAkal ? (int) round($diskBebas / 1048576) : null,
                'disk_bebas_label' => $diskMasukAkal ? $formatDisk($diskBebas) : 'Tidak terukur',
                'disk_total_label' => $diskMasukAkal ? $formatDisk($diskTotal) : null,
                'disk_persen_bebas' => $diskMasukAkal ? (int) round($diskBebas / $diskTotal * 100) : null,
                'antrean_menunggu' => $jobs, 'antrean_gagal' => $gagalTotal,
                'pemeliharaan' => app()->isDownForMaintenance(),
            ],
            'gagal' => $gagal,
            'backup' => $backup,
            'grafikAntrean' => $this->grafikAntrean7Hari(),
            'jadwalBackup' => \App\Models\PengaturanPlatform::ambil('jadwal_backup', ['aktif' => true, 'jam' => '02:30', 'retensi' => 7]),
            'jadwalPemeliharaan' => \App\Models\PengaturanPlatform::ambil('jadwal_pemeliharaan', ['mulai' => null, 'selesai' => null]),
            'ambangAntrean' => 5,
            'kataTerlarang' => $utama ? \App\Models\PengaturanPlatform::kataTerlarang() : [],
            'utama' => $utama,
        ]);
    }

    private function grafikAntrean7Hari(): array {
        $hasil = [];
        for ($i = 6; $i >= 0; $i--) {
            $hari = now()->subDays($i);
            $jumlah = 0;
            if (Schema::hasTable('failed_jobs')) {
                try { $jumlah = DB::table('failed_jobs')->whereDate('failed_at', $hari->toDateString())->count(); } catch (\Throwable) {}
            }
            $hasil[] = ['label' => $hari->translatedFormat('D d'), 'jumlah' => $jumlah];
        }
        return $hasil;
    }

    public function simpanJadwalSistem(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        // Dua form berbeda memakai endpoint yang sama. Bagian menentukan
        // pesan sukses dan tindakan, supaya simpan retensi tidak
        // mengaku menerbitkan pengumuman pemeliharaan.
        $bagian = (string) $request->input('bagian', '');
        if (! in_array($bagian, ['retensi', 'pemeliharaan'], true)) {
            $bagian = $request->filled('pemeliharaan_mulai') || $request->filled('pemeliharaan_selesai')
                || $request->boolean('kosongkan_jadwal') ? 'pemeliharaan' : 'retensi';
        }
        $data = $request->validate([
            'retensi' => [$bagian === 'retensi' ? 'required' : 'nullable', 'integer', 'min:1', 'max:30'],
            'pemeliharaan_mulai' => ['nullable', 'date', 'required_with:pemeliharaan_selesai'],
            'pemeliharaan_selesai' => ['nullable', 'date', 'after_or_equal:pemeliharaan_mulai'],
            'kosongkan_jadwal' => ['nullable', 'boolean'],
            'konfirmasi' => ['accepted'],
        ], [
            'pemeliharaan_mulai.required_with' => 'Mulai pemeliharaan wajib diisi bila selesai pemeliharaan diisi.',
            'pemeliharaan_selesai.after_or_equal' => 'Selesai pemeliharaan tidak boleh sebelum mulai.',
        ]);
        if ($bagian === 'retensi') {
            \App\Models\PengaturanPlatform::simpan('jadwal_backup', ['aktif' => true, 'jam' => '02:30', 'retensi' => (int) $data['retensi']]);
            $dir = storage_path('app/private/db-backups');
            $berkas = collect(is_dir($dir) ? glob($dir . '/*') : [])->filter(fn ($f) => is_file($f))
                ->sortByDesc(fn ($f) => filemtime($f))->values();
            $dihapus = $berkas->slice((int) $data['retensi']);
            $dihapus->each(fn ($f) => @unlink($f));
            AuditAdminPlatform::catat($request->user(), 'Mengatur retensi backup sistem', null, null,
                'Retensi ' . (int) $data['retensi'] . ' berkas, ' . $dihapus->count() . ' backup lama dihapus');
            return back()->with('sukses', 'Retensi backup disimpan: ' . (int) $data['retensi']
                . ' backup terakhir dipertahankan' . ($dihapus->count() ? ', ' . $dihapus->count() . ' backup lebih lama dihapus.' : '.'));
        }
        // Bagian pemeliharaan: kosong atau centang kosongkan berarti
        // jadwal dihapus dan pengumuman otomatisnya dinonaktifkan.
        if ($request->boolean('kosongkan_jadwal') || empty($data['pemeliharaan_mulai'])) {
            \App\Models\PengaturanPlatform::simpan('jadwal_pemeliharaan', ['mulai' => null, 'selesai' => null]);
            if (PengumumanPlatform::siap()) {
                PengumumanPlatform::where('judul', 'Pemeliharaan terjadwal')
                    ->where('jenis', 'pemeliharaan')->update(['aktif' => false]);
            }
            AuditAdminPlatform::catat($request->user(), 'Mengosongkan jadwal pemeliharaan sistem', null, null);
            return back()->with('sukses', 'Jadwal pemeliharaan dikosongkan. Pengumuman pemeliharaan otomatis dinonaktifkan.');
        }
        \App\Models\PengaturanPlatform::simpan('jadwal_pemeliharaan', [
            'mulai' => $data['pemeliharaan_mulai'], 'selesai' => $data['pemeliharaan_selesai'] ?? null,
        ]);
        PengumumanPlatform::updateOrCreate(
            ['judul' => 'Pemeliharaan terjadwal'],
            ['isi' => 'LapakPilot akan pemeliharaan mulai ' . date('d M Y H:i', strtotime($data['pemeliharaan_mulai']))
                . (! empty($data['pemeliharaan_selesai']) ? ' sampai ' . date('d M Y H:i', strtotime($data['pemeliharaan_selesai'])) : '')
                . ' WIB. Terima kasih sudah menunggu.',
             'sasaran' => 'semua', 'jenis' => 'pemeliharaan', 'aktif' => true,
             'mulai_pada' => now(), 'selesai_pada' => $data['pemeliharaan_selesai'] ?? now()->addDays(7),
             'dibuat_oleh' => $request->user()->id]
        );
        AuditAdminPlatform::catat($request->user(), 'Mengatur jadwal pemeliharaan sistem', null, null,
            'Mulai ' . $data['pemeliharaan_mulai']);
        return back()->with('sukses', 'Jadwal pemeliharaan disimpan. Pengumuman pemeliharaan diterbitkan otomatis.');
    }

    public function antreanGagalUlang(Request $request, int $id)
    {
        $this->wajibPengelolaUtama($request);
        $this->alasanKonfirmasi($request);
        try { \Illuminate\Support\Facades\Artisan::call('queue:retry', ['id' => [(string) $id]]); }
        catch (\Throwable $e) { return back()->with('gagal', 'Antrean gagal diulang: ' . $e->getMessage()); }
        AuditAdminPlatform::catat($request->user(), 'Mengulang antrean gagal #' . $id, null, $id);
        return back()->with('sukses', 'Antrean gagal #' . $id . ' dimasukkan ulang ke antrean.');
    }

    public function antreanGagalHapus(Request $request, int $id)
    {
        $this->wajibPengelolaUtama($request);
        $this->alasanKonfirmasi($request);
        if (Schema::hasTable('failed_jobs')) DB::table('failed_jobs')->where('id', $id)->delete();
        AuditAdminPlatform::catat($request->user(), 'Menghapus antrean gagal #' . $id, null, $id);
        return back()->with('sukses', 'Antrean gagal #' . $id . ' dihapus.');
    }

    public function buatBackup(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $this->alasanKonfirmasi($request);
        try { \Illuminate\Support\Facades\Artisan::call('lapakpilot:db-audit', ['--backup' => true]); }
        catch (\Throwable $e) { return back()->with('gagal', 'Backup gagal: ' . $e->getMessage()); }
        AuditAdminPlatform::catat($request->user(), 'Membuat backup database dari admin platform', null, null, 'Backup privat di server');
        return back()->with('sukses', 'Backup database dibuat dan tersimpan privat di server.');
    }

    public function unduhBackup(Request $request, string $nama)
    {
        $this->wajibPengelolaUtama($request);
        $nama = basename($nama);
        $path = storage_path('app/private/db-backups/' . $nama);
        if (! is_file($path)) abort(404);
        AuditAdminPlatform::catat($request->user(), 'Mengunduh backup database ' . $nama, null, null);
        return response()->download($path, $nama);
    }

    public function modePemeliharaan(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $data = $request->validate(['aksi' => ['required', 'in:nyalakan,matikan']]);
        $this->alasanKonfirmasi($request);
        if ($data['aksi'] === 'nyalakan') {
            $rahasia = \Illuminate\Support\Str::random(24);
            \Illuminate\Support\Facades\Artisan::call('down', ['--secret' => $rahasia, '--render' => 'errors::503']);
            AuditAdminPlatform::catat($request->user(), 'Menyalakan mode pemeliharaan', null, null, 'Tautan rahasia admin dibuat, tidak dicatat');
            return back()->with('sukses', 'Mode pemeliharaan menyala. Pengunjung melihat halaman pemeliharaan. '
                . 'Buka tautan rahasia ini sekali di browsermu agar tetap bisa masuk: ' . url('/' . $rahasia));
        }
        \Illuminate\Support\Facades\Artisan::call('up');
        AuditAdminPlatform::catat($request->user(), 'Mematikan mode pemeliharaan', null, null);
        return back()->with('sukses', 'Mode pemeliharaan dimatikan. Web kembali normal untuk semua pengunjung.');
    }

    public function simpanKataTerlarang(Request $request)
    {
        $this->wajibPengelolaUtama($request);
        $data = $request->validate(['daftar' => ['nullable', 'string', 'max:4000'], 'konfirmasi' => ['accepted']],
            ['konfirmasi.accepted' => 'Centang konfirmasi dulu sebelum daftar kata terlarang disimpan.']);
        $daftar = collect(preg_split('/[\r\n,]+/', (string) ($data['daftar'] ?? '')))
            ->map(fn ($k) => mb_strtolower(trim($k)))->filter(fn ($k) => mb_strlen($k) >= 2)->unique()->take(200)->values()->all();
        \App\Models\PengaturanPlatform::simpan('kata_terlarang', ['daftar' => $daftar]);
        AuditAdminPlatform::catat($request->user(), 'Mengubah daftar kata terlarang', null, null, count($daftar) . ' kata');
        return back()->with('sukses', 'Daftar kata terlarang disimpan, ' . count($daftar) . ' kata. Laporan dan produk yang mengandungnya ditandai di antrean.');
    }

    // ---------- Profil keamanan admin sendiri ----------
    /**
     * Jalan aman rotasi kredensial sendiri tanpa membuka kunci akses:
     * ganti kata sandi, rotasi authenticator dengan kode lama, buat ulang
     * kode pemulihan, dan cabut sesi lain. Tingkat dan izin tab tetap
     * terkunci, hanya Pengelola Utama lain yang bisa mengubahnya.
     * Prosedur break glass bila satu-satunya Head Admin kehilangan
     * authenticator dan kode pemulihan: buat kode undangan Head Admin baru
     * dari server oleh pemilik hosting, terima dengan email terpisah, lalu
     * nonaktifkan akun lama dari akun baru. Semua tercatat di audit.
     */
    public function profil(Request $request)
    {
        $user = $request->user();
        $secretBaru = $request->session()->get('admin_2fa_secret_rotasi');
        return view('admin.profil', [
            'statistik' => $this->statistik(),
            'admin' => $user,
            'secretBaru' => $secretBaru,
            'urlBaru' => $secretBaru ? \App\Support\Totp::url($user->email, $secretBaru) : null,
            'sesiLain' => Schema::hasTable('sessions')
                ? DB::table('sessions')->where('user_id', $user->id)
                    ->where('id', '!=', $request->session()->getId())->count() : 0,
            'daftarSesi' => Schema::hasTable('sessions')
                ? DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->limit(50)->get()
                    ->map(function ($sesi) use ($user, $request) {
                        $ua = (string) ($sesi->user_agent ?? '');
                        $browser = str_contains($ua, 'Edg/') ? 'Edge' : (str_contains($ua, 'OPR/') ? 'Opera' : (str_contains($ua, 'Firefox/') ? 'Firefox' : (str_contains($ua, 'Chrome/') ? 'Chrome' : (str_contains($ua, 'Safari/') ? 'Safari' : 'Browser tidak dikenal'))));
                        $os = str_contains($ua, 'Android') ? 'Android' : (preg_match('/iPhone|iPad/', $ua) ? 'iOS' : (str_contains($ua, 'Windows') ? 'Windows' : (str_contains($ua, 'Mac OS') ? 'macOS' : (str_contains($ua, 'Linux') ? 'Linux' : 'Perangkat tidak dikenal'))));
                        return [
                        'id' => $sesi->id,
                        'akun' => $user->name . ' · ' . $user->email,
                        'perangkat' => $browser . ' di ' . $os,
                        'jenis' => preg_match('/Android|iPhone|Mobile/', $ua) ? 'hp' : 'desktop',
                        'ua' => mb_substr($ua !== '' ? $ua : 'User agent tidak tercatat', 0, 240),
                        'ip' => $sesi->ip_address ?? '-',
                        'terakhir' => \Illuminate\Support\Carbon::createFromTimestamp((int) $sesi->last_activity)->diffForHumans(),
                        'ini' => $sesi->id === $request->session()->getId(),
                        ];
                    })->all() : [],
        ]);
    }

    public function profilCabutSesiSatu(Request $request)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        $data = $request->validate(['sesi_id' => ['required', 'string', 'max:255']]);
        if ($data['sesi_id'] === $request->session()->getId()) {
            return back()->with('gagal', 'Sesi ini tidak bisa dicabut dari sini.');
        }
        $terhapus = DB::table('sessions')->where('user_id', $request->user()->id)
            ->where('id', $data['sesi_id'])->delete();
        AuditAdminPlatform::catat($request->user(), 'Mencabut satu sesi admin sendiri', 'pengguna', $request->user()->id);
        return back()->with('sukses', $terhapus ? 'Sesi itu sudah dicabut.' : 'Sesi tidak ditemukan.');
    }

    public function profilCabutSesiTerpilih(Request $request)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        $data = $request->validate([
            'sesi_ids' => ['required', 'array', 'min:1', 'max:50'],
            'sesi_ids.*' => ['string', 'max:255'],
            'konfirmasi' => ['accepted'],
        ]);
        $ids = array_values(array_diff(array_unique($data['sesi_ids']), [$request->session()->getId()]));
        if (! $ids) {
            return back()->with('gagal', 'Pilih sesi lain dulu. Sesi ini tidak bisa dipilih.');
        }
        $terhapus = DB::table('sessions')->where('user_id', $request->user()->id)
            ->whereIn('id', $ids)->delete();
        AuditAdminPlatform::catat($request->user(), 'Mencabut sesi admin terpilih', 'pengguna', $request->user()->id, null, $terhapus . ' sesi');
        return back()->with('sukses', $terhapus . ' sesi terpilih sudah dicabut. Sesi ini tetap masuk.');
    }

    public function profilKataSandi(Request $request)
    {
        $data = $request->validate([
            'kata_sandi_lama' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], ['password.min' => 'Kata sandi admin minimal 12 karakter.']);
        $user = $request->user();
        if (! Hash::check($data['kata_sandi_lama'], $user->password)) {
            return back()->withErrors(['kata_sandi_lama' => 'Kata sandi lama salah.']);
        }
        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        $user->cabutSesiDanToken($request->session()->getId(), false);
        AuditAdminPlatform::catat($user, 'Mengganti kata sandi admin sendiri', 'pengguna', $user->id);
        return back()->with('sukses', 'Kata sandi admin diganti dan sesi lain sudah dicabut otomatis.');
    }

    public function profilMulaiRotasi(Request $request)
    {
        $data = $request->validate(['kode_lama' => ['required', 'string']]);
        $user = $request->user();
        $counter = \App\Support\Totp::counterCocok((string) $user->two_factor_secret, trim($data['kode_lama']));
        if ($counter === null || ! $user->konsumsiCounterTotp($counter)) {
            return back()->withErrors(['kode_lama' => 'Kode authenticator lama tidak cocok atau sudah pernah dipakai. Rotasi dibatalkan.']);
        }
        $request->session()->put('admin_2fa_secret_rotasi', \App\Support\Totp::buatSecret());
        return back()->with('sukses', 'Pindai QR baru atau salin kunci manual baru, lalu masukkan kode dari authenticator baru untuk mengaktifkan.');
    }

    public function profilRotasiDuaFaktor(Request $request)
    {
        $data = $request->validate(['kode_baru' => ['required', 'string']]);
        $user = $request->user();
        $secret = (string) $request->session()->get('admin_2fa_secret_rotasi', '');
        $counter = $secret !== '' ? \App\Support\Totp::counterCocok($secret, trim($data['kode_baru'])) : null;
        if ($counter === null) {
            return back()->withErrors(['kode_baru' => 'Kode authenticator baru tidak cocok. Kunci lama masih berlaku.']);
        }
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $user->konsumsiCounterTotp($counter);
        $request->session()->forget('admin_2fa_secret_rotasi');
        $request->session()->put('admin_2fa_pada', time());
        AuditAdminPlatform::catat($user, 'Merotasi authenticator admin sendiri', 'pengguna', $user->id);
        return back()->with('sukses', 'Authenticator baru aktif. Kunci lama tidak bisa dipakai lagi. Buat ulang kode pemulihan juga.');
    }

    public function profilKodePemulihan(Request $request)
    {
        $data = $request->validate(['kode' => ['required', 'string']]);
        $user = $request->user();
        $counterPemulihan = \App\Support\Totp::counterCocok((string) $user->two_factor_secret, trim($data['kode']));
        if ($counterPemulihan === null || ! $user->konsumsiCounterTotp($counterPemulihan)) {
            return back()->withErrors(['kode' => 'Kode authenticator tidak cocok atau sudah pernah dipakai. Kode pemulihan lama masih berlaku.']);
        }
        $mentah = []; $hash = [];
        for ($i = 0; $i < 8; $i++) {
            $kode = strtoupper(\Illuminate\Support\Str::random(5) . '-' . \Illuminate\Support\Str::random(5));
            $mentah[] = $kode; $hash[] = hash('sha256', $kode);
        }
        $user->forceFill(['two_factor_recovery_codes' => $hash])->save();
        AuditAdminPlatform::catat($user, 'Membuat ulang kode pemulihan admin sendiri', 'pengguna', $user->id);
        return back()->with('sukses', 'Kode pemulihan baru dibuat, yang lama hangus. Simpan di tempat aman, hanya tampil sekali.')
            ->with('kode_pemulihan', $mentah);
    }

    public function profilCabutSesi(Request $request)
    {
        $request->validate(['konfirmasi' => ['accepted']]);
        $user = $request->user();
        $jumlah = 0;
        if (Schema::hasTable('sessions')) {
            $jumlah = DB::table('sessions')->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())->delete();
        }
        AuditAdminPlatform::catat($user, 'Mencabut sesi admin lain', 'pengguna', $user->id, $jumlah . ' sesi dicabut');
        return back()->with('sukses', $jumlah . ' sesi lain dicabut. Sesi ini tetap masuk.');
    }

    public function profilMatikanDuaFaktor(Request $request)
    {
        $user = $request->user();
        if ($user->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        $data = $request->validate([
            'password' => ['required', 'string'],
            'kode_2fa' => ['required', 'string'],
            'paham_risiko' => ['accepted'],
        ], ['paham_risiko.accepted' => 'Centang paham risiko mematikan 2FA dulu.']);
        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Kata sandi salah. 2FA tetap aktif.']);
        }
        $counter = \App\Support\Totp::counterCocok((string) $user->two_factor_secret, trim($data['kode_2fa']));
        if ($counter === null || ! $user->konsumsiCounterTotp($counter)) {
            return back()->withErrors(['kode_2fa' => 'Kode 2FA tidak cocok atau sudah pernah dipakai. 2FA tetap aktif.']);
        }
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        AuditAdminPlatform::catat($user, 'Mematikan verifikasi dua langkah admin sendiri', 'pengguna', $user->id);
        $user->cabutSesiDanToken();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/admin/masuk')->with('sukses', '2FA dimatikan dan semua sesi dicabut. Masuk lagi lalu wajib mengatur ulang 2FA sebelum dashboard terbuka.');
    }

    /** Bukti refund untuk admin peninjau sengketa, berkas privat. */
    public function buktiSengketa(Request $request, int $pengajuan)
    {
        if ($request->user()->adminDemoBaca()) abort(403, 'Akun demo administrator hanya baca.');
        $pengajuan = PengajuanRefund::findOrFail($pengajuan);
        abort_unless($pengajuan->bukti_path
            && \Illuminate\Support\Facades\Storage::disk('local')->exists($pengajuan->bukti_path), 404);
        AuditAdminPlatform::catat($request->user(), 'Melihat bukti refund pesanan #' . $pengajuan->order_id, 'pengguna', $pengajuan->user_id);
        return \Illuminate\Support\Facades\Storage::disk('local')->response($pengajuan->bukti_path, null, [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
