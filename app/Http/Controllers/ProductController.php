<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
class ProductController extends Controller {
    public function index() {
        $products = Product::orderBy('name')->get();
        return view('katalog.index', ['title' => 'Katalog & Stok', 'products' => $products]);
    }
    public function create() {
        return view('katalog.form', ['title' => 'Tambah Produk', 'product' => new Product()]);
    }
    public function store(Request $request) {
        $data = $this->validasi($request);
        $data['store_id'] = Store::firstOrFail()->id;
        Product::create($data);
        return redirect('/katalog')->with('sukses', 'Produk baru tersimpan di katalog.');
    }
    public function edit(Product $product) {
        return view('katalog.form', ['title' => 'Ubah Produk', 'product' => $product]);
    }
    public function update(Request $request, Product $product) {
        $product->update($this->validasi($request));
        return redirect('/katalog')->with('sukses', 'Produk ' . $product->name . ' diperbarui.');
    }
    public function destroy(Product $product) {
        $product->update(['is_active' => false]);
        return back()->with('sukses', 'Produk ' . $product->name . ' dinonaktifkan. Agen tidak akan menawarkannya lagi.');
    }
    private function validasi(Request $request): array {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:1000'],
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
