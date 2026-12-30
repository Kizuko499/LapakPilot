<?php
namespace App\Http\Controllers;
use App\Models\ProductMedia;
use Illuminate\Support\Facades\Storage;

/**
 * Melayani berkas media unggahan dari storage/app/public.
 * Rute ini membuat foto dan video tetap tampil tanpa bergantung symlink
 * public/storage, dan media produk nonaktif hanya dibuka untuk pemilik toko.
 */
class MediaProdukController extends Controller {
    public function show(ProductMedia $media) {
        $product = $media->product;
        $publik = $product && $product->is_active && ! $product->archived_at
            && empty($product->disembunyikan_admin_pada) && $product->store?->is_active;
        $pemilik = auth()->check() && auth()->user()->store_id !== null
            && (int) auth()->user()->store_id === (int) $media->store_id;
        abort_unless($publik || $pemilik, 404);
        abort_if($media->is_legacy, 404);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($media->path), 404);
        return $disk->response($media->path, null, [
            'Cache-Control' => $publik ? 'public, max-age=86400, stale-while-revalidate=604800' : 'private, no-store',
            'Content-Type' => $media->mime ?: $disk->mimeType($media->path),
        ]);
    }
}
