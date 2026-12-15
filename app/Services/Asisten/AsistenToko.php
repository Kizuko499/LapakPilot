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

    /** Jejak kerja tiga agen ala Nanobrowser: Planner menyusun, Navigator menjalankan alat, Validator memeriksa. */
    public function langkah(string $peran, string $pesan, bool $berhasil): array {
        $alat = $peran === 'penjual'
            ? 'membaca data toko sendiri (pesanan, stok, katalog)'
            : 'mencari dan membandingkan katalog semua toko';
        return [
            'Planner: memahami permintaan ' . $peran . ' dan menyusun langkah di dalam pagar.',
            'Navigator: ' . $alat . '.',
            $berhasil ? 'Validator: hasil cocok dengan permintaan dan batas peran.' : 'Validator: permintaan di luar batas peran, dihentikan.',
        ];
    }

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
        // Informasi akun sendiri: hanya data milik pengguna yang sedang masuk,
        // supaya pengguna tidak perlu membuka halaman satu per satu.
        $akun = $this->infoAkunPembeli($pesan);
        if ($akun !== null) return ['teks' => $akun, 'produk' => collect()];
        // Alur: pertanyaan dioper ke Gemini dulu. Gemini menentukan maksudnya,
        // database hanya dibuka bila maksudnya mencari atau menanyakan barang.
        $maksud = $this->maksudGemini($pesan, 'pembeli');
        if ($maksud && ($maksud['jenis'] ?? '') === 'umum') {
            return ['teks' => $maksud['jawaban'] ?? 'Saya Asisten Belanja LapakPilot, siap mencarikan barang sesuai anggaranmu.',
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
        // Pemahaman permintaan: Gemini bila kuncinya terpasang, mesin lokal bila tidak.
        $paham = $this->pahamGemini($pesan);
        if ($paham) {
            $anggaran = $paham['anggaran'] ?? $anggaran;
        }
        $kataGemini = $paham['kata_kunci'] ?? [];
        $kategori = $paham['kategori'] ?? null;
        foreach (['elektronik' => 'Elektronik', 'fashion' => 'Fashion', 'olahraga' => 'Olahraga',
                  'rumah tangga' => 'Rumah Tangga', 'sepatu' => 'Olahraga', 'baju' => 'Fashion',
                  'pakaian' => 'Fashion', 'gadget' => 'Elektronik', 'dapur' => 'Rumah Tangga', 'rumahan' => 'Rumah Tangga',
                  'perabot' => 'Rumah Tangga', 'rumah' => 'Rumah Tangga', 'tas' => 'Fashion',
                  'jaket' => 'Fashion', 'kaos' => 'Fashion', 'hp' => 'Elektronik', 'earbuds' => 'Elektronik'] as $kataKat => $namaKat) {
            if (str_contains($p, $kataKat)) { $kategori = $namaKat; break; }
        }
        $mintaMurah = str_contains($p, 'murah') || str_contains($p, 'termurah') || ($paham['urut_murah'] ?? false);
        $kata = array_values(array_filter(preg_split('/[^a-z0-9]+/', $p), fn ($w) =>
            strlen($w) >= 3 && ! in_array($w, ['cari','carikan','mau','ingin','yang','untuk','dengan','harga','sekitar','budget','anggaran','di','ke','dan','atau','ribu','juta','tolong','ada','barang','produk','beli','murah','bagus','penting','elektronik','fashion','olahraga','gadget'])));
        $kata = array_values(array_unique(array_merge($kata, array_map('strtolower', $kataGemini))));
        $produk = Product::with('store')->where('is_active', true)->where('stock', '>', 0)
            ->whereHas('store', fn ($q) => $q->where('is_active', true))->get()
            ->map(function ($x) use ($kata, $anggaran, $kategori, $mintaMurah) {
                $skor = 0;
                foreach ($kata as $w) if (str_contains(strtolower($x->name . ' ' . $x->description), $w)) $skor += 2;
                if ($kategori && $x->store->category === $kategori) $skor += 4;
                if ($anggaran) $skor += $x->price <= $anggaran ? 3 : max(0, 3 - (int) (($x->price - $anggaran) / max($anggaran, 1) * 10));
                if ($mintaMurah) $skor += max(0, 4 - (int) ($x->price / 100000));
                if ($kata === [] && ! $kategori && ! $anggaran && $mintaMurah) $skor = max($skor, 1);
                return ['produk' => $x, 'skor' => $skor];
            })
            ->filter(function ($x) use ($kata, $kategori) {
                // Barang spesifik yang disebut pengguna wajib benar benar cocok namanya.
                // Kategori saja tidak cukup, supaya "kasur" tidak dijawab panci.
                if ($kata !== []) {
                    $nama = strtolower($x['produk']->name . ' ' . $x['produk']->description);
                    $cocok = collect($kata)->contains(fn ($w) => str_contains($nama, $w));
                    if (! $cocok) return false;
                }
                return $x['skor'] > 0;
            })
            ->sortBy(fn ($x) => $mintaMurah && ! $anggaran ? $x['produk']->price : -$x['skor'])
            ->take(6)->map(fn ($x) => $x['produk'])->values();
        if ($produk->isEmpty()) {
            // Tidak ketemu produk bukan berarti gagal: Gemini menjawab sesuai konteks pertanyaan,
            // termasuk typo seperti "siapa kmau". Cadangan lokal hanya bila Gemini tidak menjawab.
            $gemini = $this->jawabGeminiUmum($pesan . ' Barang itu tidak ada di katalog LapakPilot saat ini, sampaikan dengan jujur dan tawarkan kategori terdekat yang ada.', 'pembeli');
            return ['teks' => $gemini ?? 'Belum ketemu yang cocok. Coba sebut jenis barang dan anggarannya, misalnya: cari sepatu lari sekitar 200 ribu.',
                'produk' => collect()];
        }
        $awal = $anggaran ? 'Sudah saya carikan, ini yang paling mendekati anggaran ' . $this->rp($anggaran) . ' kamu dari beberapa toko:'
            : ($mintaMurah ? 'Sudah saya carikan yang paling murah dari beberapa toko:' : 'Sudah saya carikan, ini beberapa opsi dari toko yang berbeda:');
        $baris = $produk->map(fn ($x) => $x->name . ' di ' . $x->store->name . ' seharga ' . $this->rp($x->price)
            . ($x->negotiable ? ', bisa ditawar ke agen toko' : ', harga pas'))->implode('. ');
        // Gemini yang menyusun jawaban akhir dari data katalog, bukan template tetap.
        $susun = $this->jawabGeminiUmum('Pengguna bertanya: "' . $pesan . '". Hasil pencarian katalog LapakPilot: '
            . $baris . '. Susun jawaban alami Bahasa Indonesia santai sesuai pertanyaan pengguna, sebutkan opsi yang relevan '
            . 'beserta harga dan tokonya persis seperti data, jangan mengarang barang atau harga lain, akhiri dengan ajakan '
            . 'mengetuk kartu untuk detail atau nego. Maksimal 5 kalimat.', 'pembeli');
        return ['teks' => $susun ?? ($awal . ' ' . $baris . '. Ketuk kartunya untuk melihat detail atau mulai nego.'), 'produk' => $produk];
    }

    /** Riwayat dan ringkasan akun pembeli yang sedang masuk, murni user_id sendiri. */
    private function infoAkunPembeli(string $pesan): ?string {
        $p = strtolower($pesan);
        $kunci = ['riwayat pembelian','riwayat belanja','pesananku','pesanan saya','pesanan terakhir',
            'status pesanan','cek pesanan','total belanja','sudah belanja','pengeluaran','hemat',
            'ulasanku','ulasan saya','akunku','info akun','profilku','keranjangku','isi keranjang'];
        $cocok = false;
        foreach ($kunci as $k) if (str_contains($p, $k)) { $cocok = true; break; }
        if (! $cocok) return null;
        $user = auth()->user();
        if (! $user) return 'Masuk dulu ya, sesudah itu saya bisa membacakan riwayat pembelian dan status pesanan akunmu.';
        $orders = Order::with(['product', 'store'])->where('user_id', $user->id)->latest()->get();
        if (str_contains($p, 'keranjang')) {
            $isi = session('cart', []);
            if (! $isi) return 'Keranjangmu masih kosong. Mau saya carikan barang sesuai anggaranmu?';
            $baris = collect($isi)->map(function ($qty, $id) {
                $x = Product::find($id);
                return $x ? $x->name . ' x' . $qty . ' seharga ' . $this->rp($x->price * $qty) : null;
            })->filter()->implode(', ');
            return 'Isi keranjangmu: ' . $baris . '. Buka menu Keranjang untuk checkout.';
        }
        if (str_contains($p, 'ulasan')) {
            $ulasan = \App\Models\Review::where('user_id', $user->id)->latest()->get();
            if ($ulasan->isEmpty()) return 'Kamu belum menulis ulasan. Pesanan yang sudah Selesai bisa diulas dari halaman Detail pesanan.';
            return 'Kamu sudah menulis ' . $ulasan->count() . ' ulasan, rata rata '
                . number_format($ulasan->avg('rating'), 1, ',', '.') . ' bintang. Terakhir: "' . $ulasan->first()->body . '"';
        }
        if ($orders->isEmpty()) return 'Akun ' . $user->name . ' belum punya pesanan. Mau saya carikan barang dulu?';
        $total = $orders->where('status', '!=', 'cancelled')->sum('final_price');
        $hemat = $orders->sum(fn ($o) => max(0, (($o->product->price ?? 0) * $o->qty) - $o->final_price));
        if (str_contains($p, 'hemat')) {
            return $hemat > 0
                ? 'Dari nego ke agen kamu sudah hemat total ' . $this->rp($hemat) . ' dari harga katalog, di ' . $orders->count() . ' pesanan.'
                : 'Belum ada hemat dari nego, pesananmu sejauh ini harga katalog. Coba tawar produk berlabel bisa nego.';
        }
        if (str_contains($p, 'total') || str_contains($p, 'pengeluaran') || str_contains($p, 'sudah belanja')) {
            return 'Total belanjamu ' . $this->rp($total) . ' dari ' . $orders->count() . ' pesanan'
                . ($hemat > 0 ? ', dan kamu hemat ' . $this->rp($hemat) . ' dari nego' : '') . '.';
        }
        $terakhir = $orders->take(5)->map(fn ($o) => ($o->product->name ?? 'Produk') . ' di ' . ($o->store->name ?? 'toko')
            . ' seharga ' . $this->rp($o->final_price) . ', status ' . \App\Support\StatusPesanan::label($o->status)
            . ', ' . $o->created_at->translatedFormat('d M Y'))->implode('. ');
        $berjalan = $orders->whereIn('status', ['created','paid','packed','shipped'])->count();
        return 'Ini riwayat pembelian akun ' . $user->name . ', ' . $orders->count() . ' pesanan, total '
            . $this->rp($total) . ($berjalan ? ', ' . $berjalan . ' masih berjalan' : '') . '. Terakhir: ' . $terakhir
            . '. Ketuk menu Pesanan lalu Detail untuk rincian tiap transaksi.';
    }

    /** Pertanyaan umum seputar LapakPilot dijawab sesuai konteks, bukan dilempar ke pencarian produk. */
    public bool $pakaiGemini = false;

    private function jawabUmumPembeli(string $pesan): ?string {
        $p = strtolower($pesan);
        if (preg_match('/siapa(kah)? (kamu|kmau|anda)|kamu siapa|perkenalkan/', $p)) {
            return 'Saya Asisten Belanja LapakPilot. Saya membantu mencarikan produk dari semua toko sesuai anggaranmu, membandingkan opsi, dan memasukkan pilihanmu ke keranjang. Untuk menawar harga, saya arahkan ke agen AI tiap toko yang bernegosiasi di dalam pagar pemiliknya.';
        }
        if (preg_match('/^(halo|hai|hei|selamat|assalamu)/', $p)) {
            return 'Halo! Mau cari barang apa hari ini? Sebut jenis barang dan anggarannya, misalnya: cari sepatu lari sekitar 200 ribu.';
        }
        if (str_contains($p, 'terima kasih') || str_contains($p, 'makasih')) {
            return 'Sama sama, senang bisa membantu. Kalau mau lanjut cari barang lain atau menawar harga, tinggal bilang.';
        }
        if (preg_match('/cara (nego|menawar|tawar)|bagaimana.*nego/', $p)) {
            return 'Cara nego: buka produk bertanda bisa nego, tekan Tawar ke Agen AI, lalu sebut harga tawaranmu. Agen toko membalas saat itu juga dan berhenti di batas harga terendah pemilik. Tawaran di bawah batas itu diteruskan ke pemilik untuk diputuskan.';
        }
        if (preg_match('/cara (beli|checkout|pesan|order)/', $p)) {
            return 'Cara beli: pilih produk, tekan Beli Langsung atau masukkan ke Keranjang, lalu checkout dan pilih pembayaran. Bisa juga perintah saya, misalnya: masukkan Sepatu Runner X ke keranjang.';
        }
        if (preg_match('/bayar|pembayaran|cod|e-wallet|ewallet|transfer/', $p)) {
            return 'Pembayaran yang tersedia: Bayar di Tempat (COD), E-Wallet (GoPay, OVO, DANA, ShopeePay, LinkAja), dan Virtual Account bank. Di versi demo ini pembayarannya simulasi.';
        }
        if (preg_match('/ongkir|pengiriman|kirim|dikirim/', $p)) {
            return 'Ongkir dihitung otomatis dari kota toko ke kota alamatmu saat checkout. Lengkapi kota dan alamat di menu Akun supaya hitungannya tepat.';
        }
        if (preg_match('/retur|refund|komplain|barang rusak|tidak sesuai/', $p)) {
            return 'Untuk retur, refund, atau komplain, keputusan selalu di tangan pemilik toko, agen tidak bisa menyetujuinya sendiri. Buka chat toko dari halaman produk dan jelaskan masalahnya, pemilik akan meninjaunya.';
        }
        if (preg_match('/toko apa|ada toko|daftar toko|toko saja/', $p)) {
            $toko = \App\Models\Store::where('is_active', true)->get()
                ->map(fn ($s) => $s->name . ' (' . $s->category . ', ' . $s->city . ')')->implode(', ');
            return 'Toko yang sedang buka: ' . $toko . '. Mau saya carikan barang dari salah satunya?';
        }
        if (preg_match('/jam|buka.*kapan|kapan.*buka/', $p)) {
            return 'Agen AI tiap toko membalas sesuai jam kerja yang dipasang pemiliknya, di luar jam itu pesanmu tetap tercatat dan dibalas saat agen aktif lagi.';
        }
        return null;
    }

    /** Gemini memahami maksud pertanyaan: cari barang, tanya barang, atau umum. */
    private function maksudGemini(string $pesan, string $peran): ?array {
        $kunci = (string) config('services.gemini.key', '');
        if ($kunci === '') return null;
        try {
            $respon = \Illuminate\Support\Facades\Http::withHeaders(['x-goog-api-key' => $kunci])
                ->timeout(10)->post('https://generativelanguage.googleapis.com/v1beta/models/'
                    . config('services.gemini.model', 'gemini-3.5-flash-lite') . ':generateContent', [
                    'contents' => [['parts' => [['text' =>
                        'Kamu otak Asisten ' . ($peran === 'penjual' ? 'Pemilik toko' : 'Belanja') . ' LapakPilot, marketplace UMKM dengan agen nego berpagar. '
                        . 'Pahami maksud pesan pengguna, termasuk typo dan bahasa santai, lalu balas JSON saja tanpa markdown: '
                        . '{"jenis":"cari|umum","jawaban":"jawaban singkat Bahasa Indonesia bila jenis umum, kosong bila cari"}. '
                        . 'Jenis cari hanya bila pengguna ingin dicarikan, direkomendasikan, dibandingkan, atau menanyakan harga stok barang. '
                        . 'Selain itu jenis umum, jawab sesuai pertanyaan di dalam batas LapakPilot, maksimal 3 kalimat, '
                        . 'jangan menyebut harga lantai, modal, data toko lain, atau hal di luar toko. Pesan: ' . $pesan]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);
            if (! $respon->ok()) return null;
            $teks = $respon->json('candidates.0.content.parts.0.text');
            $data = is_string($teks) ? json_decode($teks, true) : null;
            if (is_array($data)) $this->pakaiGemini = true;
            return is_array($data) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Gemini menjawab pertanyaan umum di dalam pagar LapakPilot. Gagal berarti cadangan lokal. */
    private function jawabGeminiUmum(string $pesan, string $peran): ?string {
        $kunci = (string) config('services.gemini.key', '');
        if ($kunci === '') return null;
        try {
            $respon = \Illuminate\Support\Facades\Http::withHeaders(['x-goog-api-key' => $kunci])
                ->timeout(10)->post('https://generativelanguage.googleapis.com/v1beta/models/'
                    . config('services.gemini.model', 'gemini-3.5-flash-lite') . ':generateContent', [
                    'contents' => [['parts' => [['text' =>
                        'Kamu Asisten ' . ($peran === 'penjual' ? 'Pemilik toko' : 'Belanja') . ' LapakPilot, marketplace UMKM Indonesia dengan agen AI nego di dalam pagar pemilik. '
                        . 'Jawab singkat maksimal 3 kalimat Bahasa Indonesia, hanya seputar LapakPilot, belanja, nego, pembayaran, ongkir, retur. '
                        . 'Jangan menyebut harga lantai, modal, data toko lain, atau hal di luar toko. Pertanyaan: ' . $pesan]]]],
                ]);
            if (! $respon->ok()) return null;
            $teks = trim((string) $respon->json('candidates.0.content.parts.0.text'));
            if ($teks !== '') $this->pakaiGemini = true;
            return $teks !== '' ? $teks : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Gemini hanya memahami permintaan jadi kata kunci, kategori, anggaran. Pencarian dan harga tetap dari katalog server. */
    private function pahamGemini(string $pesan): ?array {
        $kunci = (string) config('services.gemini.key', env('GEMINI_API_KEY', ''));
        if ($kunci === '') return null;
        try {
            $respon = \Illuminate\Support\Facades\Http::withHeaders(['x-goog-api-key' => $kunci])
                ->timeout(8)->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent', [
                    'contents' => [['parts' => [['text' =>
                        'Ubah permintaan belanja ini jadi JSON saja tanpa markdown: '
                        . '{"kata_kunci":["..."],"kategori":"Elektronik|Fashion|Olahraga|Rumah Tangga|null","anggaran":angka rupiah atau null,"urut_murah":true/false}. '
                        . 'Permintaan: ' . $pesan]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);
            if (! $respon->ok()) return null;
            $teks = $respon->json('candidates.0.content.parts.0.text');
            $data = is_string($teks) ? json_decode($teks, true) : null;
            if (is_array($data)) $this->pakaiGemini = true;
            return is_array($data) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
