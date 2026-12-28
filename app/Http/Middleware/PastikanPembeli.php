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
        if ($user && $user->adminPlatform()) {
            if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                return redirect('/admin');
            }
            abort(403, 'Akun admin platform hanya untuk moderasi, bukan belanja.');
        }
        if ($user && $user->dibatasi()) {
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/toko/masuk')->with('gagal', 'Akunmu sedang dibatasi admin platform. Hubungi bantuan LapakPilot bila ini keliru.');
        }
        if ($user && $user->akunPenjual()) {
            // Pengaturan akun sendiri (profil, saklar, privasi, keamanan,
            // Batasan Nara) milik penjual juga, bukan aksi belanja pembeli.
            if ($request->is('toko/pengaturan') || $request->is('toko/pengaturan/*')) {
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
