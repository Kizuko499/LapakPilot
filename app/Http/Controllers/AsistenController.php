<?php
namespace App\Http\Controllers;
use App\Services\Asisten\AsistenToko;
use Illuminate\Http\Request;
class AsistenController extends Controller {
    public function penjual() {
        return view('asisten.penjual', ['title' => 'Asisten Pemilik', 'store' => $this->tokoAktif(),
            'riwayat' => session('asisten_penjual', [])]);
    }
    public function tanyaPenjual(Request $request, AsistenToko $asisten) {
        $pesan = trim((string) $request->validate(['pesan' => ['required', 'string', 'max:500']])['pesan']);
        $riwayat = session('asisten_penjual', []);
        $riwayat[] = ['dari' => 'kamu', 'teks' => $pesan];
        $riwayat[] = ['dari' => 'agen', 'teks' => $asisten->jawabPenjual($this->tokoAktif(), $pesan)];
        session(['asisten_penjual' => array_slice($riwayat, -20)]);
        return redirect('/asisten');
    }
    public function pembeli() {
        return view('shop.asisten', ['riwayat' => session('asisten_pembeli', [])]);
    }
    public function tanyaPembeli(Request $request, AsistenToko $asisten) {
        $pesan = trim((string) $request->validate(['pesan' => ['required', 'string', 'max:500']])['pesan']);
        $hasil = $asisten->jawabPembeli($pesan);
        $riwayat = session('asisten_pembeli', []);
        $riwayat[] = ['dari' => 'kamu', 'teks' => $pesan, 'produk' => []];
        $riwayat[] = ['dari' => 'agen', 'teks' => $hasil['teks'],
            'produk' => $hasil['produk']->map(fn ($x) => ['id' => $x->id, 'name' => $x->name,
                'price' => $x->price, 'image' => $x->image, 'store' => $x->store->name,
                'negotiable' => (bool) $x->negotiable])->all()];
        session(['asisten_pembeli' => array_slice($riwayat, -20)]);
        return redirect('/toko/asisten');
    }
}
