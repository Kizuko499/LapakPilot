<?php
namespace Database\Seeders;
use App\Models\AgentLog;
use App\Models\Conversation;
use App\Models\Guardrail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        // Idempoten: seed ulang tidak menggandakan toko, produk, pesanan, atau akun demo.
        $sudah = Store::where('slug', 'kickshub-semarang')->first();
        if ($sudah) {
            Guardrail::firstOrCreate(['store_id' => $sudah->id], [
                'max_discount_percent' => 20, 'auto_order_limit' => 500000,
                'allow_orders' => true, 'allow_restock_proposals' => true, 'allow_refund_approval' => false,
                'platform_fee_percent' => 6, 'min_margin_percent' => 15,
            ]);
            User::firstOrCreate(['email' => 'pemilik@berkahsneakers.id'], [
                'name' => 'Pemilik KicksHub', 'password' => 'password', 'store_id' => $sudah->id,
                'role' => 'seller', 'avatar' => $sudah->avatar, 'phone' => '081200001111', 'city' => 'Semarang',
                'address' => 'Jl. Pandanaran No. 10, Semarang',
            ]);
            User::firstOrCreate(['email' => 'pembeli@contoh.id'], [
                'name' => 'Rani', 'password' => 'password', 'role' => 'buyer',
                'phone' => '081234567890', 'city' => 'Semarang', 'address' => 'Jl. Kenanga No. 8, Semarang',
            ]);
            return;
        }
        $store = Store::create([
            'name' => 'KicksHub Semarang', 'slug' => 'kickshub-semarang', 'city' => 'Semarang',
            'category' => 'Olahraga', 'description' => 'Toko sepatu lari, court, dan kasual. Semua harga bisa dinego ke Agen AI sampai batas harga terendahnya.',
            'tone' => 'ramah', 'agent_open_time' => '00:00:00', 'agent_close_time' => '00:00:00',
        ]);
        Guardrail::create([
            'store_id' => $store->id, 'nara_limits' => \App\Support\BatasanNara::bawaan($store), 'max_discount_percent' => 20, 'auto_order_limit' => 500000,
            'allow_orders' => true, 'allow_restock_proposals' => true, 'allow_refund_approval' => false,
            'platform_fee_percent' => 6, 'min_margin_percent' => 15,
        ]);
        // nama, harga jual, harga lantai (null = harga pas), stok, nego, deskripsi, harga modal, foto
        // Katalog selaras identitas toko KicksHub Semarang: semua produk alas kaki.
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
            $produkSeed = Product::create([
                'store_id' => $store->id, 'name' => $r[0], 'price' => $r[1], 'floor_price' => $r[2],
                'stock' => $r[3], 'negotiable' => $r[4], 'description' => $r[5], 'cost_price' => $r[6],
                'image' => $r[7], 'category' => 'Olahraga', 'statistik_mulai_at' => now(),
            ]);
            // Foto lama menjadi foto utama di tabel media, sama seperti hasil migrasi data lama.
            \App\Models\ProductMedia::create([
                'product_id' => $produkSeed->id, 'store_id' => $store->id, 'type' => 'foto',
                'path' => $r[7], 'is_legacy' => true, 'sort_order' => 0, 'is_primary' => true,
            ]);
            $products[] = $produkSeed;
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
        // Marketplace: toko-toko lain dengan katalog, pagar, dan riwayatnya sendiri,
        // supaya halaman utama terasa seperti marketplace umum (banyak toko, banyak pengguna).
        // Ditulis tetap (tanpa mt_rand) sesudah riwayat toko utama, jadi angka audit toko utama tidak bergeser.
        $tokoLain = [
            ['GadgetKita', 'gadgetkita', 'Jakarta', 15, 750000, [
                ['TWS Earbuds Pro', 185000, 165000, 21, true, 118000, 'Bluetooth 5.3, total putar 24 jam dengan casing USB-C.'],
                ['Power Bank 10000 mAh', 150000, null, 34, false, 96000, 'Harga pas. Dua port, fast charging 22.5W.'],
                ['Kabel USB-C Nylon 1 m', 45000, null, 2, false, 21000, 'Harga pas. Anyaman nylon, mendukung 100W.'],
                ['Mouse Wireless Silent', 120000, 100000, 17, true, 74000, 'Klik senyap, baterai sampai 12 bulan.'],
                ['Stand HP Aluminium', 65000, 55000, 26, true, 36000, 'Lipat, sudut bisa diatur, bahan aluminium.'],
            ], [
                ['Rani', 0, 1, 175000, 2], ['Bima', 3, 1, 110000, 5], ['Sinta', 1, 2, 150000, 9], ['Dewi', 4, 1, 60000, 13],
            ]],
            ['Aruna Fashion', 'aruna-fashion', 'Bandung', 25, 400000, [
                ['Kemeja Flanel Pria', 165000, 140000, 15, true, 102000, 'Flanel tebal, potongan regular. Ukuran M sampai XL.'],
                ['Kaos Polos Premium', 85000, null, 48, false, 51000, 'Harga pas. Katun combed 24s, adem.'],
                ['Celana Chino', 175000, 150000, 12, true, 110000, 'Stretch, potongan slim. Ukuran 28 sampai 34.'],
                ['Hoodie Basic', 150000, 130000, 9, true, 94000, 'Fleece tebal, kantong kanguru.'],
                ['Tas Selempang Kulit', 220000, 195000, 5, true, 141000, 'Kulit sintetis premium, muat tablet 8 inci.'],
            ], [
                ['Putri', 0, 1, 150000, 3], ['Agus', 2, 1, 160000, 7], ['Lala', 3, 2, 140000, 11],
            ]],
            ['DapurRapi', 'dapurrapi', 'Surabaya', 20, 500000, [
                ['Panci Stainless 24 cm', 135000, 118000, 14, true, 86000, 'Stainless 304, tutup kaca, cocok kompor induksi.'],
                ['Pisau Dapur Set 6', 98000, null, 22, false, 59000, 'Harga pas. Termasuk gunting dan pengasah.'],
                ['Wajan Anti Lengket 28 cm', 155000, 135000, 11, true, 99000, 'Lapisan marble, gagang kayu.'],
                ['Blender Mini Portable', 210000, 185000, 7, true, 136000, 'USB rechargeable, 400 ml, 6 mata pisau.'],
                ['Rak Bumbu Kayu', 75000, null, 18, false, 43000, 'Harga pas. Kayu jati belanda, 3 tingkat.'],
            ], [
                ['Dewi', 2, 1, 145000, 4], ['Rizky', 0, 1, 125000, 8], ['Sinta', 3, 1, 195000, 12], ['Maya', 1, 1, 98000, 15],
            ]],
        ];
        $kategoriToko = [
            'gadgetkita' => ['Elektronik', 'Gadget dan aksesori HP harian, harga bersahabat dan bisa nego.'],
            'aruna-fashion' => ['Fashion', 'Pakaian pria dan wanita bahan premium dari Bandung.'],
            'dapurrapi' => ['Rumah Tangga', 'Peralatan dapur praktis untuk rumah rapi dan masak cepat.'],
        ];
        foreach ($tokoLain as [$nama, $slug, $kota, $diskon, $limit, $rows, $orders]) {
            $s = Store::create([
                'name' => $nama, 'slug' => $slug, 'city' => $kota, 'tone' => 'ramah',
                'category' => $kategoriToko[$slug][0] ?? null, 'description' => $kategoriToko[$slug][1] ?? null,
                'agent_open_time' => '00:00:00', 'agent_close_time' => '00:00:00',
                'shipping_local_fee' => 10000, 'shipping_outside_fee' => 20000,
            ]);
            Guardrail::create([
                'store_id' => $s->id, 'nara_limits' => \App\Support\BatasanNara::bawaan($s), 'max_discount_percent' => $diskon, 'auto_order_limit' => $limit,
                'allow_orders' => true, 'allow_restock_proposals' => true, 'allow_refund_approval' => false,
                'platform_fee_percent' => 6, 'min_margin_percent' => 15,
            ]);
            $ps = [];
            foreach ($rows as $r) {
                $gambar = \App\Support\GambarProdukSampel::GAMBAR[$r[0]] ?? null;
                $produkBaru = Product::create([
                    'store_id' => $s->id, 'name' => $r[0], 'price' => $r[1], 'floor_price' => $r[2],
                    'stock' => $r[3], 'negotiable' => $r[4], 'description' => $r[6], 'cost_price' => $r[5],
                    'image' => $gambar,
                    'category' => $kategoriToko[$slug][0] ?? null, 'statistik_mulai_at' => now(),
                ]);
                if ($gambar) {
                    \App\Models\ProductMedia::create([
                        'product_id' => $produkBaru->id, 'store_id' => $s->id, 'type' => 'foto',
                        'path' => $gambar, 'is_legacy' => true, 'mime' => 'image/jpeg',
                        'sort_order' => 0, 'is_primary' => true,
                    ]);
                }
                $ps[] = $produkBaru;
            }
            foreach ($orders as [$buyer, $idx, $qty, $unit, $hariLalu]) {
                $p = $ps[$idx];
                $waktu = Carbon::today()->subDays($hariLalu)->setTime(10, 30);
                Order::create([
                    'store_id' => $s->id, 'product_id' => $p->id, 'buyer_name' => $buyer,
                    'qty' => $qty, 'final_price' => $unit * $qty, 'source' => 'agent', 'status' => 'done',
                    'created_at' => $waktu, 'updated_at' => $waktu,
                ]);
                $p->increment('sold_count', $qty);
            }
        }
        // Akun demo siap pakai: penjual pemilik toko demo dan pembeli contoh.
        // Kata sandi keduanya "password", tertulis juga di README sebagai kredensial demo.
        User::create([
            'name' => 'Pemilik KicksHub', 'email' => 'pemilik@berkahsneakers.id',
            'password' => 'password', 'store_id' => $store->id, 'role' => 'seller', 'avatar' => $store->avatar,
            'phone' => '081200001111', 'city' => 'Semarang', 'address' => 'Jl. Pandanaran No. 10, Semarang',
        ]);
        $pembeliDemo = User::create([
            'name' => 'Rani', 'email' => 'pembeli@contoh.id',
            'password' => 'password', 'role' => 'buyer',
            'phone' => '081234567890', 'city' => 'Semarang', 'address' => 'Jl. Kenanga No. 8, Semarang',
        ]);
        // Riwayat atas nama Rani diikat ke akun pembeli demo agar terlihat saat ia masuk.
        Product::where('name', 'Sepatu Runner X')->update([
            'panduan' => "Panduan ukuran: ukur panjang kaki dari tumit sampai ujung jari terpanjang, lalu tambahkan 0,5 cm.\nSize 40 untuk 25,0 cm, size 41 untuk 25,7 cm, size 42 untuk 26,0 cm, size 43 untuk 27,0 cm.\nPerawatan: sikat kering sesudah dipakai, jangan dijemur langsung di bawah matahari.",
            'info_penting' => "Syarat dan ketentuan garansi: tukar ukuran gratis dalam 7 hari selama sepatu belum dipakai di luar rumah dan label masih terpasang.\nOngkir dalam kota Semarang Rp10.000, luar kota Rp15.000. COD tersedia untuk semua wilayah.",
        ]);
        foreach ([
            ['Sepatu Runner X', 'Dimas', 5, 'Solnya empuk, dipakai lari pagi 5 km tetap nyaman. Ukuran sesuai panduan, ambil size biasa saja.'],
            ['Sepatu Runner X', 'Sinta', 5, 'Nego ke agennya cepat, harga turun bertahap dan jelas batasnya. Barang sampai sesuai foto.'],
            ['Sepatu Runner X', 'Bima', 4, 'Ringan dan adem. Pengiriman dua hari, dus agak penyok tetapi sepatu aman.'],
            ['Sepatu Kanvas Kyo', 'Lala', 5, 'Kanvasnya tebal, jahitan rapi. Cocok buat harian dan gampang dibersihkan.'],
            ['Sepatu Court Putih', 'Putri', 5, 'Putih bersih, tidak gampang kotor. Sudah dua minggu dipakai masih kinclong.'],
        ] as [$namaProduk, $pembeli, $bintang, $isi]) {
            $produkUlasan = Product::where('name', $namaProduk)->first();
            if ($produkUlasan) {
                \App\Models\Review::create(['product_id' => $produkUlasan->id, 'buyer_name' => $pembeli,
                    'rating' => $bintang, 'body' => $isi]);
            }
        }
        Order::where('buyer_name', 'Rani')->update(['user_id' => $pembeliDemo->id]);
        Conversation::where('buyer_name', 'Rani')->update(['user_id' => $pembeliDemo->id]);
    }
}
