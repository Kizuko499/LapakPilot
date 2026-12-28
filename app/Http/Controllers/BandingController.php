<?php
namespace App\Http\Controllers;
use App\Models\BandingModerasi;
use App\Models\Product;
use Illuminate\Http\Request;

/** Bantuan banding untuk pemilik toko, produk, atau akun yang ditindak admin. */
class BandingController extends Controller
{
    public function form(Request $request)
    {
        $user = $request->user();
        $target = collect();
        if ($user->store && $user->store->dibekukan_pada) {
            $target->push(['jenis' => 'toko', 'id' => $user->store->id, 'nama' => 'Toko ' . $user->store->name . ' dibekukan']);
        }
        if ($user->store_id) {
            Product::where('store_id', $user->store_id)->whereNotNull('disembunyikan_admin_pada')->get()
                ->each(fn ($p) => $target->push(['jenis' => 'produk', 'id' => $p->id, 'nama' => 'Produk ' . $p->name . ' disembunyikan']));
        }
        if ($user->dibatasi_pada) {
            $target->push(['jenis' => 'pengguna', 'id' => $user->id, 'nama' => 'Akunmu dibatasi']);
        }
        return view('shop.banding', [
            'target' => $target,
            'riwayat' => BandingModerasi::siap()
                ? BandingModerasi::where('user_id', $user->id)->latest()->limit(10)->get() : collect(),
        ]);
    }
    public function kirim(Request $request)
    {
        $data = $request->validate([
            'target' => ['required', 'string', 'regex:/^(toko|produk|pengguna):\d+$/'],
            'alasan' => ['required', 'string', 'min:10', 'max:1000'],
        ]);
        [$jenis, $id] = explode(':', $data['target']);
        $user = $request->user();
        $sah = match ($jenis) {
            'toko' => $user->store_id === (int) $id,
            'produk' => Product::whereKey($id)->where('store_id', $user->store_id)->exists(),
            'pengguna' => $user->id === (int) $id,
            default => false,
        };
        if (! $sah) return back()->with('gagal', 'Target banding bukan milik akunmu.');
        if (BandingModerasi::where('user_id', $user->id)->where('jenis', $jenis)
            ->where('target_id', $id)->where('status', 'menunggu')->exists()) {
            return back()->with('gagal', 'Banding untuk target ini masih menunggu keputusan admin.');
        }
        BandingModerasi::create(['user_id' => $user->id, 'jenis' => $jenis, 'target_id' => (int) $id,
            'alasan' => trim($data['alasan']), 'status' => 'menunggu']);
        return back()->with('sukses', 'Banding terkirim. Admin platform meninjau dan keputusannya tercatat.');
    }
}
