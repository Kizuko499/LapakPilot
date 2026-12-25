<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun penjual hanya pratinjau beranda, toko, dan produk.
 * Halaman pembeli diarahkan ke konsol, aksi pembeli ditolak server.
 */
class PastikanPembeli
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->akunPenjual()) {
            // Profil pengguna dan Batasan Nara memang milik penjual juga.
            if ($request->is('toko/pengaturan/profil') || $request->is('toko/pengaturan/profil/nara')) {
                return $next($request);
            }
            $request->session()->forget(['cart', 'cart_pilih', 'kupon_pilihan', 'kupon_pilihan_id', 'kupon_sumber']);
            \App\Models\TokoDiikuti::where('user_id', $user->id)->delete();
            \App\Models\Wishlist::where('user_id', $user->id)->delete();
            \App\Models\PeringatanProduk::where('user_id', $user->id)->delete();
            if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                return redirect('/konsol')->with('gagal',
                    'Akun penjual hanya bisa pratinjau beranda dan produk. Kelola toko dari konsol, atau masuk akun pembeli untuk belanja.');
            }
            abort(403, 'Akun penjual tidak bisa melakukan aksi pembeli. Masuk akun pembeli untuk belanja.');
        }

        return $next($request);
    }
}
