<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * API publik baca-saja untuk katalog marketplace.
 * Hanya field yang memang tampil di etalase yang dibuka:
 * harga lantai, harga modal, dan data pribadi tidak pernah keluar.
 * Stok dibuka sebagai status kasar, bukan angka persis, supaya
 * kecepatan jual toko tidak bisa dipantau pesaing lewat API.
 * Respons di-cache 60 detik dan daftar memakai pagination.
 */
class ApiController extends Controller
{
    private function statusStok(int $stok): string
    {
        return $stok <= 0 ? 'habis' : ($stok <= 3 ? 'menipis' : 'tersedia');
    }

    private function formatProduk(Product $p): array
    {
        return [
            'id' => $p->id,
            'nama' => $p->name,
            'harga' => (int) $p->price,
            'bisa_nego' => (bool) $p->negotiable,
            'status_stok' => $this->statusStok((int) $p->stock),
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
            'jumlah_produk' => (int) ($s->products_count ?? $s->products()->where('is_active', true)->count()),
            'url' => url('/toko/' . $s->slug),
        ];
    }

    /** Parameter pagination yang aman: page mulai 1, per_page 1 sampai 50. */
    private function halaman(Request $request): array
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));
        return [$page, $perPage];
    }

    private function meta(int $total, int $page, int $perPage): array
    {
        return [
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    private function jsonCached(array $payload): JsonResponse
    {
        return response()->json($payload)->header('Cache-Control', 'public, max-age=60');
    }

    public function toko(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->halaman($request);
        $payload = Cache::remember("api:toko:{$page}:{$perPage}", 60, function () use ($page, $perPage) {
            $total = Store::where('is_active', true)->count();
            $data = Store::where('is_active', true)->withCount(['products' => fn ($q) => $q->where('is_active', true)->whereNull('archived_at')])
                ->orderBy('name')->forPage($page, $perPage)->get()
                ->map(fn ($s) => $this->formatToko($s))->all();
            return ['data' => $data, 'meta' => $this->meta($total, $page, $perPage)];
        });
        return $this->jsonCached($payload);
    }

    public function detailToko(Request $request, Store $store): JsonResponse
    {
        [$page, $perPage] = $this->halaman($request);
        $payload = Cache::remember("api:toko:{$store->slug}:{$page}:{$perPage}", 60, function () use ($store, $page, $perPage) {
            abort_unless($store->is_active, 404);
            $store->loadCount(['products' => fn ($q) => $q->where('is_active', true)->whereNull('archived_at')]);
            $query = $store->products()->where('is_active', true)->whereNull('archived_at')->with('store')->orderBy('name');
            $total = (clone $query)->count();
            $produk = $query->forPage($page, $perPage)->get()
                ->map(fn ($p) => $this->formatProduk($p))->all();
            return ['data' => $this->formatToko($store) + [
                'produk' => $produk,
                'meta_produk' => $this->meta($total, $page, $perPage),
            ]];
        });
        return $this->jsonCached($payload);
    }

    public function produk(Product $product): JsonResponse
    {
        abort_unless($product->is_active && ! $product->archived_at && $product->store?->is_active, 404);
        $payload = Cache::remember("api:produk:{$product->id}", 60, fn () => [
            'data' => $this->formatProduk($product->load('store')),
        ]);
        return $this->jsonCached($payload);
    }
}
