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
        foreach ($store->products()->where('is_active', true)->whereNull('archived_at')->orderBy('id')->get() as $p) {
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
            // Daftar katalog hanya bila pembeli memang memintanya. Pesan acak atau
            // tidak dikenali cukup dijawab klarifikasi singkat, bukan daftar semua produk.
            $mintaDaftar = false;
            foreach (['produk apa saja', 'produk apa aja', 'ada produk apa', 'daftar produk', 'list produk', 'semua produk', 'jual apa', 'jualan apa', 'katalog'] as $frasa) {
                if (str_contains($q, $frasa)) { $mintaDaftar = true; break; }
            }
            if ($mintaDaftar) {
                $names = $store->products()->where('is_active', true)->whereNull('archived_at')->orderBy('id')->pluck('name');
                $daftar = $names->take(8)->implode(', ');
                if ($names->count() > 8) $daftar .= ', dan lainnya di halaman toko';
                return ['found' => false, 'product' => null, 'answer' => "Produk yang tersedia: {$daftar}. Sebutkan nama produknya, nanti saya bantu cek harga dan stoknya, Kak."];
            }
            return ['found' => false, 'product' => null,
                'answer' => 'Maaf Kak, saya belum paham maksudnya. Kakak lagi cari produk apa? Sebutkan nama produknya, nanti saya bantu cek harga dan stoknya.'];
        }
        $harga = 'Rp' . number_format($product->price, 0, ',', '.');
        $status = $product->stock > 0 ? "stok {$product->stock} pcs" : 'stok habis';
        $nego = $product->negotiable ? 'bisa nego' : 'harga pas';
        return ['found' => true, 'product' => $product,
            'answer' => "{$product->name}: harga {$harga} ({$nego}), {$status}. " . ($product->description ?? '')];
    }
}
