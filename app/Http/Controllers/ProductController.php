<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
class ProductController extends Controller {
    public function index(\Illuminate\Http\Request $request) {
        $q = trim((string) $request->query('q', ''));
        $products = Product::where('store_id', $this->tokoAktif()->id)
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%' . $q . '%'))
            ->when($request->query('stok') === 'menipis', fn ($query) => $query->where('is_active', true)->where('stock', '<=', 3))
            ->orderBy('name')->paginate(12)->withQueryString();
        return view('katalog.index', ['title' => 'Produk', 'products' => $products, 'q' => $q]);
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
        $product->update($this->validasi($request, $product));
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
    private function validasi(Request $request, ?Product $produkLama = null): array {
        $storeId = $this->tokoAktif()->id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', function (string $attr, mixed $value, \Closure $fail) use ($storeId, $produkLama) {
                $duplikat = Product::where('store_id', $storeId)->where('is_active', true)
                    ->whereRaw('LOWER(name) = ?', [strtolower(trim((string) $value))])
                    ->when($produkLama, fn ($q) => $q->where('id', '!=', $produkLama->id))
                    ->exists();
                if ($duplikat) {
                    $fail('Nama produk ini sudah ada di katalog tokomu. Agen mencocokkan produk dari nama, jadi nama ganda membuatnya bingung memilih.');
                }
            }],
            'description' => ['nullable', 'string', 'max:1200'],
            'panduan' => ['nullable', 'string', 'max:3000'],
            'info_penting' => ['nullable', 'string', 'max:3000'],
            'price' => ['required', 'integer', 'min:1000'],
            'cost_price' => ['nullable', 'integer', 'min:0'],
            'floor_price' => ['nullable', 'integer', 'min:0', 'lte:price'],
            'stock' => ['required', 'integer', 'min:0'],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'name.max' => 'Nama produk maksimal 120 karakter.',
            'description.max' => 'Deskripsi maksimal 1200 karakter.',
            'price.required' => 'Harga jual wajib diisi.',
            'price.integer' => 'Harga jual harus berupa angka bulat rupiah, tanpa titik atau koma.',
            'price.min' => 'Harga jual minimal Rp1.000.',
            'cost_price.integer' => 'Harga modal harus berupa angka bulat rupiah.',
            'cost_price.min' => 'Harga modal tidak boleh negatif.',
            'floor_price.integer' => 'Harga lantai harus berupa angka bulat rupiah.',
            'floor_price.min' => 'Harga lantai tidak boleh negatif.',
            'floor_price.lte' => 'Harga lantai tidak boleh di atas harga jual.',
            'stock.required' => 'Stok wajib diisi.',
            'stock.integer' => 'Stok harus berupa angka bulat.',
            'stock.min' => 'Stok tidak boleh negatif.',
        ]);
        // Saklar pemilik: panduan dan info penting hanya tersimpan bila diaktifkan.
        if (! $request->boolean('pakai_panduan')) $data['panduan'] = null;
        if (! $request->boolean('pakai_info')) $data['info_penting'] = null;
        $data['negotiable'] = $request->boolean('negotiable') && !empty($data['floor_price']);
        if (!$data['negotiable']) $data['floor_price'] = null;
        $data['is_active'] = $request->boolean('is_active', true);
        return $data;
    }
}
