<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Konsol hanya untuk penjual yang masuk dan punya toko.
 * Tamu dan pembeli diarahkan ke halaman masuk penjual.
 */
class PastikanPenjual
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->penjual()) {
            return redirect('/konsol/login')
                ->with('gagal', 'Konsol hanya untuk pemilik toko. Masuk dulu sebagai penjual, atau pakai tombol Masuk sebagai Demo Pemilik.');
        }
        return $next($request);
    }
}
