<?php
namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Verifikasi ulang segar untuk aksi sensitif konsol penjual, mengikuti
 * pola admin platform: bukti sandi (dan kode 2FA bila aktif) berlaku
 * 10 menit di sesi ini. Aksi yang belum segar tidak dijalankan, isian
 * form disimpan server (tanpa sandi, token CSRF, dan berkas) supaya
 * sesudah verifikasi pengguna bisa mengirim ulang aksi yang sama.
 */
class VerifikasiSegar
{
    public const MENIT_BERLAKU = 10;

    public static function segar(Request $request): bool
    {
        $user = $request->user();
        if (! $user) return false;
        // Akun demo bersama tidak punya sandi pribadi dan datanya contoh.
        if (User::emailDemo($user->email)) return true;
        $pada = (int) $request->session()->get('verifikasi_segar_pada', 0);
        return $pada > 0
            && (int) $request->session()->get('verifikasi_segar_user_id', 0) === (int) $user->id
            && time() - $pada <= self::MENIT_BERLAKU * 60;
    }

    /**
     * Null bila aksi boleh jalan. Bila belum segar, kembalikan redirect
     * ke halaman verifikasi dengan isian dan method aksi tersimpan.
     */
    public static function wajib(Request $request, string $labelAksi): ?RedirectResponse
    {
        if (self::segar($request)) {
            $pending = $request->session()->get('verifikasi_segar_pending');
            if (is_array($pending) && ($pending['path'] ?? null) === '/' . $request->path()) {
                $request->session()->forget('verifikasi_segar_pending');
            }
            return null;
        }
        // Sandi yang dikirim langsung bersama aksi juga diterima, sama
        // seperti pola field sandi di pengaturan keamanan akun.
        $sandi = (string) ($request->input('sandi') ?? $request->input('password') ?? '');
        if ($sandi !== '' && self::periksaBukti($request, $sandi, (string) ($request->input('kode_2fa') ?? $request->input('kode') ?? '')) === null) {
            return null;
        }
        $input = $request->except(['_token', 'sandi', 'password', 'password_confirmation', 'kode', 'kode_2fa']);
        $request->session()->put('verifikasi_segar_pending', [
            'label' => $labelAksi,
            'method' => $request->method(),
            'path' => '/' . $request->path() . ($request->getQueryString() ? '?' . $request->getQueryString() : ''),
            'input' => $input,
            'ada_berkas' => $request->allFiles() !== [],
            'kembali' => self::pathLokal($request->headers->get('referer')) ?: '/konsol',
            'kedaluwarsa' => time() + self::MENIT_BERLAKU * 60,
        ]);
        return redirect('/verifikasi-segar')
            ->with('gagal', 'Aksi sensitif (' . $labelAksi . ') wajib verifikasi kata sandi lagi. Isianmu tersimpan, verifikasi dulu lalu kirim ulang aksinya.');
    }

    /**
     * Periksa sandi dan 2FA. Null bila sah dan sesi ditandai segar,
     * selain itu pesan kesalahan untuk pengguna.
     */
    public static function periksaBukti(Request $request, string $sandi, string $kode = ''): ?string
    {
        $user = $request->user();
        if (! $user) return 'Sesi sudah berakhir. Masuk lagi dulu.';
        if (! Hash::check($sandi, (string) $user->password)) {
            return 'Kata sandi tidak cocok. Aksi sensitif tidak dijalankan.';
        }
        if ($user->two_factor_confirmed_at && $user->two_factor_secret) {
            $kode = trim($kode);
            if ($kode === '') return 'Akun ini memakai verifikasi dua langkah. Isi kode authenticator terbaru juga.';
            $counter = Totp::counterCocok((string) $user->two_factor_secret, $kode);
            if ($counter !== null) {
                if (! $user->konsumsiCounterTotp($counter)) {
                    return 'Kode itu sudah pernah dipakai. Tunggu kode authenticator berikutnya.';
                }
            } elseif (in_array(hash('sha256', strtoupper($kode)), $user->two_factor_recovery_codes ?? [], true)) {
                $user->forceFill(['two_factor_recovery_codes' => array_values(array_diff(
                    $user->two_factor_recovery_codes ?? [], [hash('sha256', strtoupper($kode))]))])->save();
            } else {
                return 'Kode verifikasi dua langkah tidak cocok.';
            }
        }
        $request->session()->put('verifikasi_segar_pada', time());
        $request->session()->put('verifikasi_segar_user_id', $user->id);
        return null;
    }

    public static function pending(Request $request): ?array
    {
        $pending = $request->session()->get('verifikasi_segar_pending');
        if (! is_array($pending) || (int) ($pending['kedaluwarsa'] ?? 0) < time()) {
            $request->session()->forget('verifikasi_segar_pending');
            return null;
        }
        return $pending;
    }

    private static function pathLokal(?string $url): ?string
    {
        if (! $url) return null;
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || ! str_starts_with($path, '/') || str_starts_with($path, '//')) return null;
        $query = parse_url($url, PHP_URL_QUERY);
        return $path . ($query ? '?' . $query : '');
    }
}
