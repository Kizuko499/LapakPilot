<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\JsonResponse;

/**
 * API publik baca-saja untuk katalog marketplace.
 * Hanya field yang memang tampil di etalase yang dibuka:
 * harga lantai, harga modal, dan data pribadi tidak pernah keluar.
 */
class ApiController extends Controller
{
    private function formatProduk(Product $p): array
    {
        return [
            'id' => $p->id,
            'nama' => $p->name,
            'harga' => (int) $p->price,
            'bisa_nego' => (bool) $p->negotiable,
            'stok' => (int) $p->stock,
            'deskripsi' => $p->description,
            'toko' => [
                'nama' => $p->store->name,
                'slug' => $p->store->slug,
                'kota' => $p->store->city,
            ],
            'url' => url('/toko/produk/' . $p->id),
        ];
    }

    private function formatToko(Store $s): array
    {
        return [
            'nama' => $s->name,
            'slug' => $s->slug,
            'kota' => $s->city,
            'kategori' => $s->category,
            'deskripsi' => $s->description,
            'jumlah_produk' => $s->products()->where('is_active', true)->count(),
            'url' => url('/toko/' . $s->slug),
        ];
    }

    public function toko(): JsonResponse
    {
        return response()->json(['data' => Store::orderBy('name')->get()->map(fn ($s) => $this->formatToko($s))]);
    }

    public function detailToko(Store $store): JsonResponse
    {
        $produk = $store->products()->where('is_active', true)->with('store')->orderBy('name')->get();
        return response()->json(['data' => $this->formatToko($store) + [
            'produk' => $produk->map(fn ($p) => $this->formatProduk($p)),
        ]]);
    }

    public function produk(Product $product): JsonResponse
    {
        abort_unless($product->is_active, 404);
        return response()->json(['data' => $this->formatProduk($product->load('store'))]);
    }
}
