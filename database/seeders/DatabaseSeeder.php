<?php
namespace Database\Seeders;
use App\Models\Guardrail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        $store = Store::create([
            'name' => 'Berkah Sneakers', 'slug' => 'berkah-sneakers', 'city' => 'Semarang',
            'tone' => 'ramah', 'agent_open_time' => '07:00:00', 'agent_close_time' => '23:00:00',
        ]);
        Guardrail::create([
            'store_id' => $store->id, 'max_discount_percent' => 20, 'auto_order_limit' => 500000,
            'allow_orders' => true, 'allow_restock_proposals' => true, 'allow_refund_approval' => false,
        ]);
        // nama, harga jual, harga lantai (null = harga pas), stok, nego, deskripsi
        $rows = [
            ['Sepatu Runner X', 250000, 200000, 14, true, 'Mesh ringan, sol empuk untuk lari harian. Ukuran 40-44.'],
            ['Kaos Polos Premium', 85000, 70000, 52, true, 'Katun combed 24s, adem. Ukuran S-XXL.'],
            ['Tas Selempang Kyo', 175000, 160000, 3, true, 'Bahan cordura, muat tablet 10 inci.'],
            ['Topi Corduroy', 60000, null, 27, false, 'Harga pas. Warna cokelat dan hitam.'],
            ['Sandal Gunung Pro', 135000, 120000, 19, true, 'Sol karet anti slip untuk trekking ringan.'],
            ['Hoodie Basic', 150000, 130000, 11, true, 'Fleece tebal, ukuran M-XL.'],
            ['Celana Chino', 165000, 145000, 8, true, 'Stretch, potongan slim. Ukuran 28-34.'],
            ['Kemeja Flanel', 140000, 125000, 6, true, 'Motif kotak klasik, lengan panjang.'],
        ];
        $products = [];
        foreach ($rows as $r) {
            $products[] = Product::create([
                'store_id' => $store->id, 'name' => $r[0], 'price' => $r[1], 'floor_price' => $r[2],
                'stock' => $r[3], 'negotiable' => $r[4], 'description' => $r[5],
            ]);
        }
        // 30 hari riwayat pesanan simulasi, deterministik (seed tetap) supaya angka rekap bisa diaudit ulang.
        mt_srand(20261207);
        $buyers = ['Rani','Dimas','Sinta','Bima','Lala','Putri','Agus','Dewi','Rizky',' Maya'];
        $buyers = array_map('trim', $buyers);
        for ($day = 29; $day >= 0; $day--) {
            $date = Carbon::today()->subDays($day);
            $count = mt_rand(1, 4);
            for ($i = 0; $i < $count; $i++) {
                $p = $products[mt_rand(0, count($products) - 1)];
                $qty = mt_rand(1, 2);
                $floor = $p->floor_price ?? $p->price;
                $unit = mt_rand($floor, $p->price);
                $unit = (int) (round($unit / 1000) * 1000);
                Order::create([
                    'store_id' => $store->id, 'product_id' => $p->id,
                    'buyer_name' => $buyers[mt_rand(0, count($buyers) - 1)],
                    'qty' => $qty, 'final_price' => $unit * $qty,
                    'source' => mt_rand(0, 9) < 8 ? 'agent' : 'human',
                    'status' => $day === 0 ? 'created' : 'done',
                    'created_at' => $date->copy()->setTime(mt_rand(8, 21), mt_rand(0, 59)),
                    'updated_at' => $date->copy()->setTime(mt_rand(8, 21), mt_rand(0, 59)),
                ]);
                $p->increment('sold_count', $qty);
            }
        }
    }
}
