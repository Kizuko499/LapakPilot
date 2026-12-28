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
        app()->setLocale(in_array($bahasa, ['id', 'en'], true) ? $bahasa : 'id');
        $user = $request->user();
        if (! $user) {
            return redirect('/admin/masuk');
        }
        if (! $user->adminPlatform()) {
            abort(403, 'Halaman ini hanya untuk admin platform LapakPilot.');
        }
        if ($user->aksesAdminKedaluwarsa()) {
            abort(403, 'Akses admin sementaramu sudah berakhir. Minta Pengelola Utama memperpanjang bila masih diperlukan.');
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
        return $next($request);
    }
}
