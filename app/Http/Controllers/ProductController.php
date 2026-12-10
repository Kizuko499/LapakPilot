<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
class ProductController extends Controller {
    public function index() {
        $products = Product::where('store_id', $this->tokoAktif()->id)->orderBy('name')->get();
        return view('katalog.index', ['title' => 'Katalog & Stok', 'products' => $products]);
    }
    public function create() {
        return view('katalog.form', ['title' => 'Tambah Produk', 'product' => new Product()]);
    }
    public function store(Request $request) {
        $data = $this->validasi($request);
        $data['store_id'] = $this->tokoAktif()->id;
        Product::create($data);
        return redirect('/katalog')->with('sukses', 'Produk baru tersimpan di katalog.');
    }
    public function edit(Product $product) {
        $this->pastikanMilikToko($product);
        return view('katalog.form', ['title' => 'Ubah Produk', 'product' => $product]);
    }
    public function update(Request $request, Product $product) {
        $this->pastikanMilikToko($product);
        $product->update($this->validasi($request));
        return redirect('/katalog')->with('sukses', 'Produk ' . $product->name . ' diperbarui.');
    }
    public function destroy(Product $product) {
        $this->pastikanMilikToko($product);
        $product->update(['is_active' => false]);
        return back()->with('sukses', 'Produk ' . $product->name . ' dinonaktifkan. Agen tidak akan menawarkannya lagi.');
    }
    public function rapikan(Product $product, \App\Services\Agent\Tools\RapikanKatalog $rapikan) {
        $this->pastikanMilikToko($product);
        $r = $rapikan->usul($this->tokoAktif(), $product);
        return back()->with('sukses', $r['created']
            ? 'Usul deskripsi terstruktur untuk ' . $product->name . ' dibuat. Bandingkan dan putuskan di Antrean Persetujuan.'
            : 'Deskripsi ' . $product->name . ' sudah terstruktur atau usulnya sedang menunggu keputusan.');
    }
    private function validasi(Request $request): array {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1200'],
            'price' => ['required', 'integer', 'min:1000'],
            'cost_price' => ['nullable', 'integer', 'min:0'],
            'floor_price' => ['nullable', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);
        if (!empty($data['floor_price']) && $data['floor_price'] > $data['price']) {
            abort(422, 'Harga lantai tidak boleh di atas harga jual.');
        }
        $data['negotiable'] = $request->boolean('negotiable') && !empty($data['floor_price']);
        if (!$data['negotiable']) $data['floor_price'] = null;
        $data['is_active'] = $request->boolean('is_active', true);
        return $data;
    }
}
