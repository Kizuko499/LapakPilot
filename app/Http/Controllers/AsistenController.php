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
        $jawaban = $asisten->jawabPenjual($this->tokoAktif(), $pesan);
        $riwayat[] = ['dari' => 'agen', 'teks' => $jawaban,
            'langkah' => $asisten->langkah('penjual', $pesan, ! str_contains($jawaban, 'di luar batas'))];
        session(['asisten_penjual' => array_slice($riwayat, -20)]);
        return redirect('/asisten');
    }
    public function pembeli() {
        return view('shop.asisten', ['riwayat' => session('asisten_pembeli', [])]);
    }
    public function tanyaPembeli(Request $request, AsistenToko $asisten) {
        $pesan = trim((string) $request->validate(['pesan' => ['required', 'string', 'max:500']])['pesan']);
        // Aksi Navigator pembeli: memasukkan produk ke keranjang atas perintah chat.
        if (preg_match('/(masukkan|tambah|taruh).*(keranjang)/i', $pesan)) {
            $produk = \App\Models\Product::where('is_active', true)->where('stock', '>', 0)->get()
                ->first(fn ($x) => str_contains(strtolower($pesan), strtolower($x->name))
                    || collect(explode(' ', strtolower($x->name)))->filter(fn ($w) => strlen($w) > 3)
                        ->every(fn ($w) => str_contains(strtolower($pesan), $w)));
            if ($produk) {
                $cart = session('cart', []);
                $cart[$produk->id] = min(($cart[$produk->id] ?? 0) + 1, $produk->stock);
                session(['cart' => $cart]);
                $hasil = ['teks' => $produk->name . ' sudah saya masukkan ke keranjangmu. Buka menu Keranjang untuk checkout, atau lanjut cari barang lain.',
                    'produk' => collect([$produk->load('store')])];
            } else {
                $hasil = $asisten->jawabPembeli($pesan);
            }
        } else {
            $hasil = $asisten->jawabPembeli($pesan);
        }
        $riwayat = session('asisten_pembeli', []);
        $riwayat[] = ['dari' => 'kamu', 'teks' => $pesan, 'produk' => []];
        $riwayat[] = ['dari' => 'agen', 'teks' => $hasil['teks'],
            'langkah' => $asisten->langkah('pembeli', $pesan, ! str_contains($hasil['teks'], 'di luar batas')),
            'produk' => $hasil['produk']->map(fn ($x) => ['id' => $x->id, 'name' => $x->name,
                'price' => $x->price, 'image' => $x->image, 'store' => $x->store->name,
                'negotiable' => (bool) $x->negotiable])->all()];
        session(['asisten_pembeli' => array_slice($riwayat, -20)]);
        return redirect('/toko/asisten');
    }
}
