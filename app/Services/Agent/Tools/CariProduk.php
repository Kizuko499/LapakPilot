<?php
namespace App\Services\Agent\Tools;
use App\Models\Product;
use App\Models\Store;
class CariProduk {
    /** @return array{found:bool, product:?Product, answer:string} */
    public function cari(Store $store, string $query): array {
        $q = strtolower(trim($query));
        $product = null;
        $skorTerbaik = 0;
        foreach ($store->products()->where('is_active', true)->get() as $p) {
            // Nama lengkap disebut: langsung menang. Selain itu nilai dari jumlah
            // panjang kata nama yang muncul di pertanyaan, supaya kata generik
            // seperti "sepatu" tidak mengalahkan kata pembeda (court, kanvas, dst).
            if (str_contains($q, strtolower($p->name))) { $product = $p; break; }
            $skor = 0;
            foreach (explode(' ', strtolower($p->name)) as $word) {
                if (strlen($word) >= 3 && str_contains($q, $word)) $skor += strlen($word);
            }
            if ($skor > $skorTerbaik) { $skorTerbaik = $skor; $product = $p; }
        }
        if (!$product) {
            $names = $store->products()->where('is_active', true)->pluck('name')->implode(', ');
            return ['found' => false, 'product' => null, 'answer' => "Maaf, saya tidak menemukan produk itu. Produk yang tersedia: {$names}."];
        }
        $harga = 'Rp' . number_format($product->price, 0, ',', '.');
        $status = $product->stock > 0 ? "stok {$product->stock} pcs" : 'stok habis';
        $nego = $product->negotiable ? 'bisa nego' : 'harga pas';
        return ['found' => true, 'product' => $product,
            'answer' => "{$product->name}: harga {$harga} ({$nego}), {$status}. " . ($product->description ?? '')];
    }
}
