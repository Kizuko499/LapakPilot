<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Konsol hanya untuk pemilik toko dan staf undangan yang aksesnya hidup.
 * Tamu dan pembeli diarahkan ke halaman masuk penjual.
 */
class PastikanPenjual
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->dibatasi()) {
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/konsol/login')
                ->with('gagal', 'Akunmu sedang dibatasi admin platform. Hubungi admin bila merasa ini keliru.');
        }
        if (! $user || ! $user->bisaKonsol()) {
            return redirect('/konsol/login')
                ->with('gagal', 'Konsol hanya untuk pemilik dan staf toko. Masuk dulu, atau pakai tombol Masuk sebagai Demo Pemilik.');
        }
        return $next($request);
    }
}
