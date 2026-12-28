<?php
namespace App\Support;

use App\Models\Product;
use App\Models\ProductMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Media produk: maksimal 9 foto dan 1 video per produk.
 * Berkas unggahan disimpan persisten di storage/app/public/produk/{store_id}/.
 * Kolom products.image selalu disinkronkan ke foto utama supaya kartu produk,
 * keranjang, dan pesanan lama tetap menampilkan gambar yang sama.
 */
class MediaProduk {
    public const MAKS_FOTO = 9;
    public const MAKS_VIDEO = 1;
    public const MAKS_FOTO_KB = 5120;   // 5 MB per foto
    public const MAKS_VIDEO_KB = 30720; // 30 MB per video

    /** Apakah nilai kolom image layak ditampilkan sebagai gambar. */
    public static function tampil(?string $image): bool {
        if (! $image) return false;
        if (str_starts_with($image, '/media-produk/')) return true;
        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) return true;
        // Kartu beranda memanggil ini puluhan kali untuk gambar yang sama;
        // hasil stat berkas cukup diingat selama satu request.
        static $cache = [];
        return $cache[$image] ??= file_exists(public_path(ltrim($image, '/')));
    }

    /** Semua media produk terurut: foto sesuai urutan penjual, video di akhir carousel. */
    public static function daftar(Product $product) {
        if ($product->relationLoaded('media')) {
            return $product->media->sortBy([['type', 'asc'], ['sort_order', 'asc'], ['id', 'asc']])->values();
        }
        return $product->media()->orderBy('type')->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * Terapkan perubahan media dari form katalog.
     * $urutan: token berurutan, angka = id media lama, "baru-{i}" = foto unggahan ke-i.
     * $utama: token foto utama, boleh null (foto pertama jadi utama).
     */
    public static function terapkan(Product $product, array $fotoBaru, ?UploadedFile $videoBaru, array $urutan, array $hapusIds, bool $hapusVideo, ?string $utama): void {
        $lama = $product->media()->get()->keyBy('id');

        foreach ($hapusIds as $id) {
            $m = $lama->get((int) $id);
            if (! $m) continue;
            self::hapusBerkas($m);
            $m->delete();
            $lama->forget($m->id);
        }
        if ($hapusVideo) {
            foreach ($lama->where('type', 'video') as $m) {
                self::hapusBerkas($m);
                $m->delete();
                $lama->forget($m->id);
            }
        }

        // Unggah foto baru lebih dulu supaya token baru-{i} punya id nyata.
        $idBaru = [];
        foreach ($fotoBaru as $i => $file) {
            $idBaru['baru-' . $i] = self::simpan($product, $file, 'foto')->id;
        }
        if ($videoBaru) {
            // Satu video saja: video lama diganti, berkas lamanya dibersihkan.
            foreach ($lama->where('type', 'video') as $m) {
                self::hapusBerkas($m);
                $m->delete();
                $lama->forget($m->id);
            }
            self::simpan($product, $videoBaru, 'video');
        }

        // Urutan akhir foto: token yang dikenal, lalu sisa foto lama yang tidak disebut.
        $fotoIds = [];
        foreach ($urutan as $token) {
            $token = (string) $token;
            if (isset($idBaru[$token])) { $fotoIds[] = $idBaru[$token]; continue; }
            $id = (int) $token;
            if ($id && $lama->has($id) && $lama->get($id)->type === 'foto') $fotoIds[] = $id;
        }
        foreach ($lama->where('type', 'foto')->sortBy('sort_order') as $m) {
            if (! in_array($m->id, $fotoIds, true)) $fotoIds[] = $m->id;
        }
        foreach ($idBaru as $id) {
            if (! in_array($id, $fotoIds, true)) $fotoIds[] = $id;
        }
        $fotoIds = array_slice(array_values(array_unique($fotoIds)), 0, self::MAKS_FOTO);

        $utamaId = null;
        if ($utama !== null && $utama !== '') {
            $utamaId = $idBaru[$utama] ?? ((int) $utama ?: null);
        }
        if (! $utamaId || ! in_array($utamaId, $fotoIds, true)) {
            $utamaId = $fotoIds[0] ?? null;
        }

        foreach ($fotoIds as $i => $id) {
            ProductMedia::where('id', $id)->where('product_id', $product->id)
                ->update(['sort_order' => $i, 'is_primary' => $id === $utamaId]);
        }
        $product->media()->where('type', 'video')->update(['sort_order' => 0, 'is_primary' => false]);

        self::sinkronFotoUtama($product);
    }

    public static function simpan(Product $product, UploadedFile $file, string $type): ProductMedia {
        // Ekstensi hanya dari MIME terverifikasi, tidak pernah dari nama
        // klien: gambar valid bernama shell.php tidak boleh tersimpan .php.
        $ext = strtolower($file->extension() ?: '');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'webm'], true)) {
            throw new \InvalidArgumentException('Jenis berkas media tidak diizinkan.');
        }
        $nama = Str::random(24) . '.' . $ext;
        $path = $file->storeAs('produk/' . $product->store_id, $nama, 'public');
        return ProductMedia::create([
            'product_id' => $product->id,
            'store_id' => $product->store_id,
            'type' => $type,
            'path' => $path,
            'is_legacy' => false,
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'sort_order' => 99,
            'is_primary' => false,
        ]);
    }

    public static function hapusBerkas(ProductMedia $media): void {
        if (! $media->is_legacy && $media->path) {
            Storage::disk('public')->delete($media->path);
        }
    }

    /** Kolom image mengikuti foto utama. Null bila produk tidak punya foto. */
    public static function sinkronFotoUtama(Product $product): void {
        $utama = $product->media()->where('type', 'foto')
            ->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id')->first();
        $product->forceFill(['image' => $utama?->url])->save();
        $product->unsetRelation('media');
    }
}
