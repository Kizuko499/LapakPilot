<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Izin tab per admin ditegakkan server.
 * Pengelola Utama semua tab dan satu satunya yang kelola admin.
 * Admin biasa hanya tab yang diizinkan Pengelola Utama.
 */
class PastikanIzinAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->adminPlatform()) return $next($request);
        $path = $request->path();
        // Demo hanya baca diperiksa sebelum jalan pintas profil dan 2FA,
        // supaya kata sandi dan 2FA akun demo bersama tidak bisa diubah.
        if ($user->adminDemoBaca()
            && ! in_array($request->method(), ['GET', 'HEAD'], true)
            && $path !== 'admin/keluar'
            && ! preg_match('#^admin/bahasa/(id|en)$#', $path)) {
            abort(403, 'Akun demo administrator hanya baca. Tindakan mengubah data atau akses tidak diizinkan.');
        }
        if (in_array($path, ['admin/verifikasi', 'admin/atur-2fa', 'admin/keluar'], true)
            || str_starts_with($path, 'admin/profil')) return $next($request);
        if (str_starts_with($path, 'admin/database')) {
            if (! $user->pengelolaUtama()) abort(403, 'Penampil database hanya untuk Pengelola Utama.');
            return $next($request);
        }
        if (str_starts_with($path, 'admin/kelola-admin')) {
            if (! $user->pengelolaUtama()) abort(403, 'Kelola admin hanya untuk Pengelola Utama.');
            return $next($request);
        }
        // Demo panitia hanya baca di semua tab: tidak memberi atau mengubah
        // akses, tidak menulis data, tidak mengunduh berkas sensitif.
        // Ditegakkan server untuk semua metode tulis, bukan tombol saja.
        if ($user->adminDemoBaca()) {
            $unduhanSensitif = $path === 'admin/audit/ekspor.csv'
                || $path === 'admin/audit/terbaru'
                || $path === 'admin/ai/chat/ekspor'
                || str_starts_with($path, 'admin/sistem/backup/')
                || preg_match('#^admin/sengketa/\d+/bukti$#', $path)
                || preg_match('#^admin/ai/chat/lampiran/\d+$#', $path);
            if ($unduhanSensitif) {
                abort(403, 'Akun demo hanya baca, unduhan sensitif tidak dibuka.');
            }
            $bolehTulis = $path === 'admin/keluar'
                || preg_match('#^admin/bahasa/(id|en)$#', $path);
            if (! in_array($request->method(), ['GET', 'HEAD'], true) && ! $bolehTulis) {
                abort(403, 'Akun demo administrator hanya baca. Tindakan mengubah data atau akses tidak diizinkan.');
            }
        }
        $tab = match (true) {
            $path === 'admin' => 'ringkasan',
            str_starts_with($path, 'admin/moderasi') || str_starts_with($path, 'admin/laporan/') => 'moderasi',
            str_starts_with($path, 'admin/laporan') => 'laporan',
            str_starts_with($path, 'admin/toko') => 'toko',
            str_starts_with($path, 'admin/produk') => 'produk',
            str_starts_with($path, 'admin/pengguna') => 'pengguna',
            str_starts_with($path, 'admin/sengketa') => 'sengketa',
            str_starts_with($path, 'admin/pengumuman') => 'pengumuman',
            str_starts_with($path, 'admin/ai') => 'ai',
            str_starts_with($path, 'admin/pantau') => 'pantau',
            str_starts_with($path, 'admin/sistem') => 'sistem',
            str_starts_with($path, 'admin/audit') => 'audit',
            str_starts_with($path, 'admin/operasional') => 'operasional',
            default => 'ringkasan',
        };
        // Aksi moderasi dari kartu laporan ikut izin moderasi.
        if (preg_match('#^admin/(produk|toko|pengguna)/\d+/(sembunyikan|pulihkan|bekukan|cairkan|batasi|buka)$#', $path)
            && $user->bolehTabAdmin('moderasi')) {
            return $next($request);
        }
        if (! $user->bolehTabAdmin($tab)) {
            abort(403, 'Tab ini belum diizinkan Pengelola Utama untuk akun adminmu.');
        }
        // Tindakan sensitif hanya Pengelola Utama: pengaturan Raka, kata
        // terlarang, pemeliharaan, seluruh backup (buat dan unduh), antrean
        // gagal (ulang dan hapus), kategori massal, kupon platform, token API,
        // webhook, ekspor terjadwal, dan saklar dua admin.
        $khususUtama = in_array($path, [
            'admin/ai/pengaturan', 'admin/sistem/kata-terlarang', 'admin/sistem/pemeliharaan',
            'admin/operasional/kategori', 'admin/operasional/kupon-platform',
            'admin/operasional/api-token', 'admin/operasional/api-token/cabut',
            'admin/operasional/webhook', 'admin/operasional/ekspor-terjadwal',
            'admin/operasional/dua-admin',
        ], true)
            || str_starts_with($path, 'admin/sistem/backup')
            || str_starts_with($path, 'admin/sistem/antrean/')
            || preg_match('#^admin/operasional/kupon-platform/\d+/saklar$#', $path);
        if ($khususUtama && ! $user->pengelolaUtama()) {
            abort(403, 'Tindakan ini hanya untuk Pengelola Utama.');
        }
        return $next($request);
    }
}
