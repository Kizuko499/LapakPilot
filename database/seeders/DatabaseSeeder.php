<?php
namespace Database\Seeders;
use App\Models\AgentLog;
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
            'platform_fee_percent' => 6, 'min_margin_percent' => 15,
        ]);
        // nama, harga jual, harga lantai (null = harga pas), stok, nego, deskripsi, harga modal, foto
        // Katalog selaras identitas toko Berkah Sneakers: semua produk alas kaki.
        $rows = [
            ['Sepatu Runner X', 250000, 200000, 14, true, 'Mesh ringan, sol empuk untuk lari harian. Ukuran 40-44.', 165000, '/images/produk/runner-x.jpg'],
            ['Sepatu Court Putih', 85000, 70000, 52, true, 'Kulit sintetis putih, sol karet anti slip. Ukuran 39-44.', 52000, '/images/produk/court-putih.jpg'],
            ['Sepatu Kanvas Kyo', 175000, 160000, 3, true, 'Bahan kanvas cordura, ringan dan awet.', 148000, '/images/produk/kanvas-kyo.jpg'],
            ['Sepatu Skate Corduroy', 60000, null, 27, false, 'Harga pas. Bahan corduroy cokelat dan hitam.', 38000, '/images/produk/skate-corduroy.jpg'],
            ['Sepatu Trail Pro', 135000, 120000, 19, true, 'Sol karet anti slip untuk trekking ringan.', 88000, '/images/produk/trail-pro.jpg'],
            ['Sepatu Basic Urban', 150000, 130000, 11, true, 'Knit ringan dan breathable, ukuran 39-44.', 98000, '/images/produk/basic-urban.jpg'],
            ['Sepatu Kasual Khaki', 165000, 145000, 8, true, 'Stretch di pergelangan, potongan low cut.', 108000, '/images/produk/kasual-khaki.jpg'],
            ['Sepatu Slip-On Flanel', 140000, 125000, 6, true, 'Motif kotak klasik, tanpa tali.', 92000, '/images/produk/slip-on-flanel.jpg'],
        ];
        $products = [];
        foreach ($rows as $r) {
            $products[] = Product::create([
                'store_id' => $store->id, 'name' => $r[0], 'price' => $r[1], 'floor_price' => $r[2],
                'stock' => $r[3], 'negotiable' => $r[4], 'description' => $r[5], 'cost_price' => $r[6],
                'image' => $r[7],
            ]);
        }
        // Pemasok contoh untuk usul pesan ulang (agen membandingkan total biaya + MOQ).
        $tas = collect($products)->firstWhere('name', 'Sepatu Kanvas Kyo');
        $sepatu = collect($products)->firstWhere('name', 'Sepatu Runner X');
        foreach ([
            [$tas->id, 'Grosir Sepatu Semarang', 132000, 10, 3],
            [$tas->id, 'Pabrik Sepatu Bandung Jaya', 128000, 25, 5],
            [$tas->id, 'SupplierKu Jakarta', 135000, 5, 2],
            [$sepatu->id, 'Distributor Sportindo', 150000, 12, 4],
            [$sepatu->id, 'Grosir Sepatu Solo', 155000, 6, 3],
        ] as [$pid, $nama, $hargaSatuan, $moq, $lead]) {
            \App\Models\Supplier::create([
                'store_id' => $store->id, 'product_id' => $pid, 'name' => $nama,
                'unit_price' => $hargaSatuan, 'moq' => $moq, 'lead_days' => $lead,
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
                $buyer = $buyers[mt_rand(0, count($buyers) - 1)];
                $sumber = mt_rand(0, 9) < 8 ? 'agent' : 'human';
                $waktu = $date->copy()->setTime(mt_rand(8, 21), mt_rand(0, 59));
                $waktuUbah = $date->copy()->setTime(mt_rand(8, 21), mt_rand(0, 59));
                $order = Order::create([
                    'store_id' => $store->id, 'product_id' => $p->id,
                    'buyer_name' => $buyer,
                    'qty' => $qty, 'final_price' => $unit * $qty,
                    'source' => $sumber,
                    'status' => $day === 0 ? 'created' : 'done',
                    'created_at' => $waktu,
                    'updated_at' => $waktuUbah,
                ]);
                // Pesanan buatan agen wajib punya jejak di jurnal agen, sama seperti jalur live,
                // supaya kartu Aktivitas agen terakhir di Ringkasan konsisten dengan daftar pesanan.
                if ($sumber === 'agent') {
                    if ($unit < $p->price) {
                        $logNego = new AgentLog([
                            'store_id' => $store->id, 'action' => 'tool:hitung_tawaran',
                            'context' => json_encode(['produk' => $p->name, 'tawaran_pembeli' => $unit, 'ronde' => 1]),
                            'reason' => 'Tawaran diterima: harga final Rp' . number_format($unit, 0, ',', '.') . ' tetap di atas harga lantai Rp' . number_format($floor, 0, ',', '.') . '.',
                            'result' => 'accept @ Rp' . number_format($unit, 0, ',', '.'),
                        ]);
                        $logNego->created_at = $waktu->copy()->subMinutes(2);
                        $logNego->updated_at = $waktu->copy()->subMinutes(2);
                        $logNego->save();
                    }
                    $logOrder = new AgentLog([
                        'store_id' => $store->id, 'action' => 'tool:buat_pesanan',
                        'context' => json_encode(['produk' => $p->name, 'harga_final' => $unit]),
                        'reason' => 'Pesanan dibuat agen sesudah kesepakatan harga di dalam pagar.',
                        'result' => 'pesanan #' . $order->id,
                    ]);
                    $logOrder->created_at = $waktu;
                    $logOrder->updated_at = $waktu;
                    $logOrder->save();
                }
                $p->increment('sold_count', $qty);
            }
        }
    }
}
