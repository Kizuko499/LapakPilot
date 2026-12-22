<?php
namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductEvent;
use App\Models\ProductHistory;
use App\Models\Supplier;

/**
 * Logika katalog penjual: skor kesehatan, statistik jujur, riwayat perubahan,
 * dan usul restock dari pemasok yang benar benar tercatat di toko sendiri.
 */
class KatalogPenjual {
    public const KATEGORI_USULAN = [
        'Fashion', 'Elektronik', 'Makanan & Minuman', 'Rumah Tangga', 'Kecantikan',
        'Olahraga', 'Kesehatan', 'Mainan & Hobi', 'Otomotif', 'Lainnya',
    ];

    /** Skor kelengkapan 0 sampai 100 beserta daftar yang masih kurang. */
    public static function kesehatan(Product $p): array {
        $foto = $p->foto_count ?? ($p->relationLoaded('media')
            ? $p->media->where('type', 'foto')->count() : $p->foto()->count());
        $media = $p->media_count ?? ($p->relationLoaded('media') ? $p->media->count() : $p->media()->count());
        $cek = [
            ['Foto utama', $foto >= 1, 20, 'Tambah minimal 1 foto'],
            ['Media lengkap', $foto >= 3 || $media > $foto, 10, 'Tambah foto sampai 3 atau 1 video'],
            ['Deskripsi jelas', mb_strlen(trim((string) $p->description)) >= 50, 20, 'Deskripsi minimal 50 karakter'],
            ['Kategori', filled($p->category), 15, 'Isi kategori produk'],
            ['Harga modal', ! empty($p->cost_price), 10, 'Isi harga modal untuk audit margin'],
            ['Panduan atau info', filled($p->panduan) || filled($p->info_penting), 10, 'Aktifkan Panduan atau Info Penting'],
            ['Stok tersedia', $p->stock > 0, 15, 'Stok sedang habis'],
        ];
        $skor = 0;
        $kurang = [];
        foreach ($cek as [$label, $lolos, $bobot, $saran]) {
            if ($lolos) $skor += $bobot;
            else $kurang[] = $saran;
        }
        return ['skor' => $skor, 'kurang' => $kurang,
            'label' => $skor >= 85 ? 'Sehat' : ($skor >= 60 ? 'Cukup' : 'Perlu dilengkapi')];
    }

    /**
     * Statistik mini per produk dari data asli.
     * Dilihat, keranjang, dan chat hanya tercatat sejak statistik_mulai_at.
     * Sebelum itu tidak ada angka, labelnya belum tercatat.
     */
    public static function statistik($products): array {
        $ids = collect($products)->pluck('id')->all();
        if (! $ids) return [];
        $peristiwa = ProductEvent::whereIn('product_id', $ids)
            ->selectRaw('product_id, type, COUNT(*) as jumlah, COALESCE(SUM(qty),0) as total_qty')
            ->groupBy('product_id', 'type')->get();
        $mulaiPalingAwal = collect($products)->min('statistik_mulai_at');
        $pesanan = Order::whereIn('product_id', $ids)
            ->where('status', '!=', 'cancelled')
            ->when($mulaiPalingAwal, fn ($q) => $q->where('created_at', '>=', $mulaiPalingAwal))
            ->get(['product_id', 'qty', 'created_at']);
        $hasil = [];
        foreach ($products as $p) {
            $ev = $peristiwa->where('product_id', $p->id);
            $dilihat = (int) ($ev->firstWhere('type', 'view')?->jumlah ?? 0);
            $keranjang = (int) ($ev->firstWhere('type', 'cart')?->jumlah ?? 0);
            $chat = (int) ($ev->firstWhere('type', 'chat')?->jumlah ?? 0);
            $pesananProduk = $pesanan->where('product_id', $p->id)
                ->filter(fn ($o) => ! $p->statistik_mulai_at || $o->created_at >= $p->statistik_mulai_at);
            $jumlahPesanan = $pesananProduk->count();
            $hasil[$p->id] = [
                'dilihat' => $dilihat,
                'keranjang' => $keranjang,
                'chat' => $chat,
                'terjual_total' => (int) $p->sold_count,
                'pesanan_tercatat' => $jumlahPesanan,
                'konversi' => $dilihat > 0 ? round($jumlahPesanan / $dilihat * 100, 1) : null,
                'rating' => isset($p->reviews_avg_rating) && $p->reviews_avg_rating !== null
                    ? round((float) $p->reviews_avg_rating, 1) : null,
                'ulasan' => (int) ($p->reviews_count ?? 0),
                'mulai' => $p->statistik_mulai_at,
                'ada_catatan' => $dilihat + $keranjang + $chat > 0,
            ];
        }
        return $hasil;
    }

    /** Catat perubahan harga, lantai, stok, dan saklar ke riwayat. */
    public static function catatRiwayat(Product $p, array $sebelum, string $source): void {
        foreach (['price', 'floor_price', 'stock', 'is_active', 'negotiable', 'category', 'archived_at'] as $field) {
            if (! array_key_exists($field, $sebelum)) continue;
            $lama = $sebelum[$field];
            $baru = $p->{$field};
            $lamaStr = $lama === null ? null : (is_bool($lama) ? ($lama ? '1' : '0') : (string) $lama);
            $baruStr = $baru === null ? null : (is_bool($baru) ? ($baru ? '1' : '0') : (string) $baru);
            if ($lamaStr === $baruStr) continue;
            ProductHistory::create([
                'product_id' => $p->id, 'store_id' => $p->store_id,
                'user_id' => auth()->id(), 'field' => $field,
                'old_value' => $lamaStr, 'new_value' => $baruStr,
                'source' => $source, 'created_at' => now(),
            ]);
        }
    }

    public static function potret(Product $p): array {
        return $p->only(['price', 'floor_price', 'stock', 'is_active', 'negotiable', 'category', 'archived_at']);
    }

    /**
     * Peringatan restock dan usul pemasok termurah dari data pemasok toko sendiri.
     * Usul jumlah menutup kekurangan sampai stok aman 10, dibulatkan ke MOQ pemasok.
     */
    public static function usulRestock(Product $p): ?array {
        if ($p->archived_at || ! $p->is_active || $p->stock > 3) return null;
        $pemasok = Supplier::where('store_id', $p->store_id)->where('product_id', $p->id)
            ->orderBy('unit_price')->first();
        $kekurangan = max(1, 10 - (int) $p->stock);
        $usulQty = $pemasok ? (int) (ceil($kekurangan / max(1, $pemasok->moq)) * max(1, $pemasok->moq)) : $kekurangan;
        return [
            'stok' => (int) $p->stock,
            'habis' => $p->stock < 1,
            'pemasok' => $pemasok,
            'usul_qty' => $usulQty,
            'perkiraan_biaya' => $pemasok ? $usulQty * (int) $pemasok->unit_price : null,
        ];
    }
}
