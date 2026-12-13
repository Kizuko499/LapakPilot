<?php
namespace App\Services\Asisten;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;

/**
 * Asisten chat dua peran dengan pagar keras.
 * Penjual: hanya data tokonya sendiri (laba, omzet, stok, pesanan, produk terlaris).
 * Pembeli: hanya katalog publik, mencari barang sesuai permintaan dan anggaran.
 * Di luar itu ditolak: informasi umum, data toko lain, harga lantai dan modal,
 * pembobolan, serangan siber, dan pengambilan data apa pun.
 */
class AsistenToko {
    private const TERLARANG = ['hack','bobol','pembobolan','serangan','cyber','siber','password','kata sandi akun',
        'harga lantai','harga modal','modal produk','floor','database','sql','token','api key','env',
        'data pembeli','nomor hp pembeli','email pembeli','alamat pembeli','toko lain','semua toko'];

    private function ditolak(string $pesan): bool {
        $p = strtolower($pesan);
        foreach (self::TERLARANG as $kata) if (str_contains($p, $kata)) return true;
        return false;
    }
    private function rp(int $n): string { return 'Rp' . number_format($n, 0, ',', '.'); }

    public function jawabPenjual(Store $store, string $pesan): string {
        if ($this->ditolak($pesan)) {
            return 'Maaf, itu di luar batas saya. Saya hanya membantu mengelola toko ' . $store->name
                . ' dari data tokomu sendiri, misalnya ringkasan laba, omzet, stok menipis, pesanan, dan produk terlaris. '
                . 'Saya tidak bisa membuka data toko lain, kredensial, atau membantu pembobolan dan serangan siber.';
        }
        $p = strtolower($pesan);
        $sejak = now()->subYear(); $label = 'setahun terakhir';
        if (str_contains($p, 'bulan')) { $sejak = now()->subDays(30); $label = '30 hari terakhir'; }
        if (str_contains($p, 'minggu')) { $sejak = now()->subDays(7); $label = '7 hari terakhir'; }
        if (str_contains($p, 'hari ini')) { $sejak = now()->startOfDay(); $label = 'hari ini'; }

        if (str_contains($p, 'stok') || str_contains($p, 'restock') || str_contains($p, 'habis')) {
            $kritis = $store->products()->where('is_active', true)->where('stock', '<=', 3)->orderBy('stock')->get();
            if ($kritis->isEmpty()) return 'Stok semua produk aktif di ' . $store->name . ' aman, tidak ada yang 3 pcs ke bawah.';
            $baris = $kritis->map(fn ($x) => $x->name . ' sisa ' . $x->stock . ' pcs')->implode(', ');
            return 'Stok menipis di ' . $store->name . ': ' . $baris . '. Usul pesanan ulang bisa dibuat dari halaman Rekap.';
        }
        if (str_contains($p, 'terlaris') || str_contains($p, 'paling laku')) {
            $atas = $store->products()->where('is_active', true)->orderByDesc('sold_count')->limit(3)->get();
            $baris = $atas->map(fn ($x) => $x->name . ' terjual ' . $x->sold_count)->implode(', ');
            return 'Produk terlaris ' . $store->name . ': ' . $baris . '.';
        }
        if (str_contains($p, 'pesanan') || str_contains($p, 'order')) {
            $menunggu = Order::where('store_id', $store->id)->whereIn('status', ['created', 'paid'])->count();
            $total = Order::where('store_id', $store->id)->where('created_at', '>=', $sejak)->count();
            return 'Pesanan ' . $label . ' ada ' . $total . ', yang masih perlu diproses ' . $menunggu . '. Detailnya di menu Pesanan.';
        }
        if (str_contains($p, 'laba') || str_contains($p, 'untung') || str_contains($p, 'omzet') || str_contains($p, 'pendapatan') || str_contains($p, 'ringkas')) {
            $orders = Order::with('product')->where('store_id', $store->id)
                ->where('created_at', '>=', $sejak)->whereNotIn('status', ['cancelled'])->get();
            $omzet = (int) $orders->sum('final_price');
            $modal = (int) $orders->sum(fn ($o) => (int) ($o->product->cost_price ?? 0) * $o->qty);
            $laba = $omzet - $modal;
            $agen = $orders->where('source', 'agent')->count();
            return 'Ringkasan ' . $store->name . ' ' . $label . ': ' . $orders->count() . ' pesanan (' . $agen
                . ' dari agen), omzet ' . $this->rp($omzet) . ', perkiraan modal barang ' . $this->rp($modal)
                . ', perkiraan laba kotor ' . $this->rp($laba) . '. Angka modal memakai harga modal katalog saat ini.';
        }
        return 'Saya asisten pengelola ' . $store->name . '. Coba tanya: ringkas laba setahun, omzet bulan ini, stok apa yang menipis, produk terlaris, atau berapa pesanan yang menunggu. Di luar pengelolaan tokomu saya tidak bisa membantu.';
    }

    /** @return array{teks:string, produk:\Illuminate\Support\Collection} */
    public function jawabPembeli(string $pesan): array {
        if ($this->ditolak($pesan)) {
            return ['teks' => 'Maaf, itu di luar batas saya. Saya hanya membantu mencarikan barang di katalog LapakPilot sesuai permintaan dan anggaranmu. '
                . 'Saya tidak bisa membuka data toko, harga modal, kredensial, atau membantu pembobolan dan serangan siber.',
                'produk' => collect()];
        }
        $p = strtolower($pesan);
        $anggaran = null;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(juta|jt|ribu|rb|k)\b/', $p, $m)) {
            $angka = (float) str_replace(',', '.', $m[1]);
            $anggaran = (int) ($angka * (in_array($m[2], ['juta', 'jt']) ? 1000000 : 1000));
        } elseif (preg_match('/rp\s*([\d.]+)/', $p, $m)) {
            $anggaran = (int) str_replace('.', '', $m[1]);
        }
        $kata = array_values(array_filter(preg_split('/[^a-z0-9]+/', $p), fn ($w) =>
            strlen($w) >= 3 && ! in_array($w, ['cari','carikan','mau','ingin','yang','untuk','dengan','harga','sekitar','budget','anggaran','di','ke','dan','atau','ribu','juta','tolong','ada','barang','produk','beli','murah','bagus'])));
        $produk = Product::with('store')->where('is_active', true)->where('stock', '>', 0)
            ->whereHas('store', fn ($q) => $q->where('is_active', true))->get()
            ->map(function ($x) use ($kata, $anggaran) {
                $skor = 0;
                foreach ($kata as $w) if (str_contains(strtolower($x->name . ' ' . $x->description), $w)) $skor += 2;
                if ($anggaran) $skor += $x->price <= $anggaran ? 3 : max(0, 3 - (int) (($x->price - $anggaran) / max($anggaran, 1) * 10));
                return ['produk' => $x, 'skor' => $skor];
            })
            ->filter(fn ($x) => $x['skor'] > 0)
            ->sortByDesc('skor')->take(4)->map(fn ($x) => $x['produk'])->values();
        if ($produk->isEmpty()) {
            return ['teks' => 'Belum ketemu yang cocok. Coba sebut jenis barang dan anggarannya, misalnya: cari sepatu lari sekitar 200 ribu.', 'produk' => collect()];
        }
        $awal = $anggaran ? 'Yang paling mendekati anggaran ' . $this->rp($anggaran) . ' kamu:' : 'Yang paling cocok dengan permintaanmu:';
        $baris = $produk->map(fn ($x) => $x->name . ' di ' . $x->store->name . ' seharga ' . $this->rp($x->price)
            . ($x->negotiable ? ', bisa ditawar ke agen toko' : ', harga pas'))->implode('. ');
        return ['teks' => $awal . ' ' . $baris . '. Ketuk kartunya untuk melihat detail atau mulai nego.', 'produk' => $produk];
    }
}
