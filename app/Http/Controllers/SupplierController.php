<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $store = $this->tokoAktif();
        return view('pemasok.index', ['title' => 'Pemasok', 'store' => $store,
            'suppliers' => $store->suppliers()->with('product')->orderBy('name')->get(),
            'purchaseOrders' => $store->purchaseOrders()->with(['supplier', 'product'])->latest()->limit(50)->get()]);
    }

    public function create()
    {
        $store = $this->tokoAktif();
        return view('pemasok.form', ['title' => 'Tambah Pemasok', 'store' => $store, 'supplier' => new Supplier(),
            'products' => $store->products()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $store = $this->tokoAktif();
        $store->suppliers()->create($this->validasi($request));
        return redirect('/pengaturan-nara?tab=pemasok')->with('sukses', 'Pemasok ditambahkan.');
    }

    public function edit(Supplier $supplier)
    {
        $this->pastikanMilikToko($supplier);
        $store = $this->tokoAktif();
        return view('pemasok.form', ['title' => 'Ubah Pemasok', 'store' => $store, 'supplier' => $supplier,
            'products' => $store->products()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function update(Request $request, Supplier $supplier)
    {
        $this->pastikanMilikToko($supplier);
        $supplier->update($this->validasi($request));
        return redirect('/pengaturan-nara?tab=pemasok')->with('sukses', 'Pemasok diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        $this->pastikanMilikToko($supplier);
        $supplier->purchaseOrders()->update(['supplier_id' => null]);
        $supplier->delete();
        return redirect('/pengaturan-nara?tab=pemasok')->with('sukses', 'Pemasok dihapus. Purchase Order lama tetap tercatat tanpa nama pemasok.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'product_id' => ['nullable', 'integer'],
            'unit_price' => ['required', 'integer', 'min:0'],
            'moq' => ['required', 'integer', 'min:1'],
            'lead_days' => ['required', 'integer', 'min:0'],
        ]);
    }
}
