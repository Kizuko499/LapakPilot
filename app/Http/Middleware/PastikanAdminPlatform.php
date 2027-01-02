<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin platform adalah peran terpisah dari penjual dan pembeli.
 * Wajib verifikasi dua langkah: belum diatur diarahkan mengatur dulu,
 * sudah diatur wajib kode sekali per sesi sebelum dashboard terbuka.
 */
class PastikanAdminPlatform
{
    public function handle(Request $request, Closure $next): Response
    {
        $bahasa = $request->session()->get('admin_bahasa', 'id');
        $lokal = in_array($bahasa, ['id', 'en'], true) ? $bahasa : 'id';
        app()->setLocale($lokal);
        \Illuminate\Support\Carbon::setLocale($lokal);
        $user = $request->user();
        if (! $user) {
            return redirect('/admin/masuk');
        }
        if (! $user->adminPlatform()) {
            abort(403, 'Halaman ini hanya untuk admin platform LapakPilot.');
        }
        $masukPada = (int) $request->session()->get('admin_masuk_pada', 0);
        if ($masukPada > 0 && time() - $masukPada > 8 * 3600) {
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/admin/masuk')->with('gagal', 'Sesi admin sudah melewati batas 8 jam. Masuk lagi demi keamanan.');
        }
        if ($user->aksesAdminKedaluwarsa()) {
            abort(403, 'Akses admin sementaramu sudah berakhir. Minta Pengelola Utama memperpanjang bila masih diperlukan.');
        }
        // Demo panitia bersama hanya baca dan berumur pendek, jadi tidak
        // mengikat 2FA ke satu orang. Semua aksi tulis tetap ditolak
        // middleware izin, dan masa aksesnya ditegakkan di atas.
        if ($user->adminDemoBaca()) {
            return $next($request);
        }
        if (! $user->two_factor_confirmed_at || ! $user->two_factor_secret) {
            if ($request->is('admin/atur-2fa') || $request->is('admin/atur-2fa/*')) {
                return $next($request);
            }
            return redirect('/admin/atur-2fa')
                ->with('gagal', 'Admin platform wajib verifikasi dua langkah. Atur dulu sebelum membuka dashboard.');
        }
        if (! $request->session()->get('admin_2fa_terverifikasi')) {
            if ($request->is('admin/verifikasi')) {
                return $next($request);
            }
            return redirect('/admin/verifikasi');
        }
        // Aksi sensitif wajib verifikasi ulang bila kode terakhir sudah
        // lebih dari 10 menit, supaya sesi yang ditinggal tidak disalahgunakan.
        $path = $request->path();
        $sensitif = str_starts_with($path, 'admin/kelola-admin')
            || str_starts_with($path, 'admin/database')
            || str_starts_with($path, 'admin/sistem/backup')
            || str_starts_with($path, 'admin/sistem/antrean/')
            || in_array($path, ['admin/sistem/pemeliharaan', 'admin/sistem/kata-terlarang',
                'admin/ai/pengaturan', 'admin/operasional/webhook',
                'admin/operasional/ekspor-terjadwal', 'admin/operasional/api-token',
                'admin/operasional/api-token/cabut', 'admin/profil/kata-sandi',
                'admin/profil/rotasi-2fa', 'admin/profil/kode-pemulihan', 'admin/profil/matikan-2fa', 'admin/audit/ekspor.csv'], true);
        if ($sensitif && ! $request->is('admin/verifikasi')) {
            $terakhir = (int) $request->session()->get('admin_2fa_pada', 0);
            if ($terakhir === 0 || time() - $terakhir > 600) {
                // Isian form dan method disimpan, tidak dibuang. Sesudah
                // verifikasi, form asal dipulihkan lewat old input dan
                // pengguna mengirim ulang, bukan dieksekusi diam diam.
                $request->session()->put('admin_tujuan_sesudah_verifikasi', '/' . $path
                    . ($request->getQueryString() ? '?' . $request->getQueryString() : ''));
                $request->session()->put('admin_aksi_sesudah_verifikasi', [
                    'method' => $request->method(),
                    'path' => '/' . $path,
                    'input' => $request->except(['_token', 'password', 'password_confirmation', 'kode', 'kode_2fa']),
                    'ada_berkas' => $request->allFiles() !== [],
                    'kembali' => $this->pathLokal($request->headers->get('referer')) ?: '/admin',
                ]);
                return redirect('/admin/verifikasi')
                    ->with('gagal', 'Tindakan sensitif wajib verifikasi dua langkah lagi. Masukkan kode terbaru, isian formmu tersimpan.');
            }
        }
        return $next($request);
    }

    private function pathLokal(?string $url): ?string
    {
        if (! $url) return null;
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || ! str_starts_with($path, '/admin')) return null;
        $query = parse_url($url, PHP_URL_QUERY);
        return $path . ($query ? '?' . $query : '');
    }
}
