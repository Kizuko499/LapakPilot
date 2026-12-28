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
        if (in_array($path, ['admin/verifikasi', 'admin/atur-2fa', 'admin/keluar'], true)) return $next($request);
        if (str_starts_with($path, 'admin/database')) {
            if (! $user->pengelolaUtama()) abort(403, 'Penampil database hanya untuk Pengelola Utama.');
            return $next($request);
        }
        if (str_starts_with($path, 'admin/kelola-admin')) {
            if (! $user->pengelolaUtama()) abort(403, 'Kelola admin hanya untuk Pengelola Utama.');
            return $next($request);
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
        // Pengaturan Raka dan kata terlarang hanya Pengelola Utama.
        if (in_array($path, ['admin/ai/pengaturan', 'admin/sistem/kata-terlarang', 'admin/sistem/pemeliharaan', 'admin/sistem/backup'], true)
            && ! $user->pengelolaUtama()) {
            abort(403, 'Tindakan ini hanya untuk Pengelola Utama.');
        }
        return $next($request);
    }
}
