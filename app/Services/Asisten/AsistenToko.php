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
    /** Persetujuan sekali jalan dari tombol Setuju di chat, untuk aksi yang meminta izin. */
    public bool $izinDisetujui = false;
    /** Diagnosis aman mesin jawaban terakhir, tanpa nilai kunci. */
    public ?string $statusGemini = null;
    private ?array $izinCache = null;
    private function izin(): array {
        return $this->izinCache ??= \App\Support\IzinAsisten::untukPengguna();
    }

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
        if (str_contains($p, 'bulan') || str_contains($p, '30 hari')) { $sejak = now()->subDays(30); $label = '30 hari'; }
        if (str_contains($p, 'minggu')) { $sejak = now()->subDays(7); $label = '7 hari terakhir'; }
        if (str_contains($p, 'hari ini')) { $sejak = now()->startOfDay(); $label = 'hari ini'; }

        // Satu pintu Nara penjual: perintah rencana dan status semua pekerjaan agen
        // dijawab di chat ini, bukan menu agen terpisah.
        if (preg_match('/(naikkan|naikan|turunkan).{0,80}harga|cek stok kritis|buatkan promo bundel|audit margin/', $p)) {
            $langkah = app(\App\Services\Agent\RencanaService::class)->jalankan($store, $pesan);
            return "Siap, saya Nara yang menjalankan perintah itu di dalam pagar server:\n" . collect($langkah)
                ->map(fn ($l, $i) => ($i + 1) . '. **' . $l['judul'] . '** (' . $l['status'] . '): ' . $l['detail'])->implode("\n");
        }
        if (preg_match('/persetujuan|antrean keputusan|keputusan menunggu|status keputusan/', $p)) {
            $antrean = \App\Models\Approval::where('store_id', $store->id)->where('status', 'pending')
                ->orderBy('created_at')->get();
            if ($antrean->isEmpty()) return 'Status persetujuan Nara: tidak ada keputusan yang menunggu. Semua pekerjaan rutin berjalan di dalam pagar server.';
            $label = ['below_floor' => 'tawaran di bawah batas harga terendah', 'over_limit' => 'pesanan besar',
                'refund' => 'refund', 'complaint' => 'komplain', 'restock' => 'pesanan ulang stok',
                'margin' => 'audit margin', 'catalog' => 'rapian katalog', 'deal_approval' => 'persetujuan deal',
                'agent_reply' => 'draf balasan Nara', 'coupon_rescue' => 'kupon penyelamat'];
            $rincian = $antrean->groupBy('type')->map(fn ($g, $jenis) => ($label[$jenis] ?? 'keputusan lain') . ' ' . $g->count())->implode(', ');
            return 'Status persetujuan Nara: ' . $antrean->count() . ' keputusan menunggu (' . $rincian
                . '). Yang paling lama: ' . $antrean->first()->proposal . '. Buka Antrean Persetujuan untuk memutuskan, refund dan nilai di atas Rp500.000 tetap keputusanmu.';
        }
        if (preg_match('/ulasan|review pembeli|usulan balasan/', $p)) {
            $ulasan = \App\Models\Review::whereHas('product', fn ($q) => $q->where('store_id', $store->id));
            $total = (clone $ulasan)->count();
            $belum = (clone $ulasan)->whereNull('balasan_toko')->whereNull('disembunyikan_pada')->count();
            $usulan = (clone $ulasan)->whereNotNull('usulan_balasan')->count();
            $rata = $total ? number_format((float) (clone $ulasan)->avg('rating'), 1, ',', '.') : '0';
            return "Status ulasan lewat Nara: {$total} ulasan, rata rata {$rata} bintang, {$belum} belum dibalas, {$usulan} usulan balasan Nara menunggu persetujuanmu. Usulan tidak terkirim sebelum kamu setujui atau edit di tab Ulasan Pembeli.";
        }
        if (preg_match('/catatan ai|bantuan catatan|status catatan|ringkas catatan|rapikan catatan/', $p)) {
            $jumlah = \App\Models\Catatan::where('store_id', $store->id)->where('is_template', false)->count();
            return "Catatan juga lewat saya, Nara. Ada {$jumlah} catatan toko. Sebut judulnya atau buka catatan lalu tekan Tanya Nara, saya bisa ringkas, rapikan, usul judul dan label, buat tabel atau grafik. Hasilnya usulan dan baru diterapkan sesudah persetujuanmu.";
        }
        if (preg_match('/kupon otomatis|status kupon|kupon penyelamat/', $p)) {
            $store->loadMissing('guardrail');
            $aktif = \App\Models\Kupon::where('store_id', $store->id)->where('aktif', true)->count();
            $drafNara = \App\Models\Kupon::where('store_id', $store->id)->where('sumber', 'nara')->where('aktif', false)->count();
            $saklar = $store->guardrail?->kupon_otomatis ? 'aktif' : 'mati';
            return "Status kupon lewat Nara: kupon otomatis {$saklar}, {$aktif} kupon aktif, {$drafNara} draf kupon Nara menunggu kamu aktifkan. Saya hanya membuat kupon di dalam pagar persen dan kuota pemilik, tercatat di jurnal Nara.";
        }
        if (preg_match('/rapikan katalog|rapian katalog|katalog rapi/', $p)) {
            $menunggu = \App\Models\Approval::where('store_id', $store->id)->where('type', 'catalog')->where('status', 'pending')->count();
            return $menunggu
                ? "Rapian katalog lewat Nara: {$menunggu} usulan menunggu persetujuanmu di Antrean Persetujuan. Belum ada yang diterapkan diam diam."
                : 'Rapian katalog lewat Nara: belum ada usulan yang menunggu. Sebut produknya, misalnya rapikan katalog Sepatu Runner X, nanti usulannya masuk persetujuan dulu.';
        }
        if (preg_match('/statistik nara|statistik agen|rekap nara|rekap agen|kinerja nara|kinerja agen/', $p)) {
            $stat = app(\App\Services\Agent\StatistikAgen::class)->untukToko($store);
            return 'Rekap dan statistik Nara dari data server: nego berhasil ' . number_format($stat['nego_berhasil'], 0, ',', '.')
                . ', rata rata diskon ' . number_format($stat['rata_rata_diskon_persen'], 1, ',', '.') . ' persen, eskalasi '
                . number_format($stat['eskalasi'], 0, ',', '.') . ' (' . number_format($stat['eskalasi_menunggu'], 0, ',', '.')
                . ' menunggu), hemat pembeli ' . $this->rp((int) $stat['hemat_pembeli']) . '.';
        }
        if (preg_match('/sambungan|google drive|\\bdrive\\b|telegram|whatsapp|email otomatis|notifikasi email|\\bemail\\b/', $p)) {
            $semua = \App\Models\SambunganToko::where('store_id', $store->id)->get()->keyBy('channel');
            $email = $semua->get('email'); $drive = $semua->get('drive');
            $teksEmail = $email
                ? 'Email ' . $email->labelStatus() . ($email->external_label ? ' (' . $email->external_label . ')' : '')
                : 'Email fondasi persiapan, belum ada alamat tercatat';
            if ($email && $email->status !== 'terhubung') $teksEmail .= ', pengirim email dan verifikasi belum tuntas jadi belum ada email terkirim';
            $lingkup = $drive?->folder_nama ? 'berkas LapakPilot di folder ' . $drive->folder_nama : 'berkas yang dibuat atau dibuka LapakPilot';
            $teksDrive = $drive
                ? 'Google Drive ' . $drive->labelStatus() . ', akses ' . $lingkup
                : 'Google Drive fondasi persiapan, akses folder pilihan belum ditentukan';
            if (! $drive || $drive->status !== 'terhubung') $teksDrive .= ', OAuth belum tuntas jadi AI belum membaca berkas Drive';
            $labelKanal = ['telegram' => 'Telegram', 'whatsapp' => 'WhatsApp', 'discord' => 'Discord'];
            $kanalLain = collect($labelKanal)->map(function ($label, $channel) use ($semua) {
                $item = $semua->get($channel);
                return $label . ' ' . ($item ? $item->labelStatus() : 'belum terhubung');
            })->implode(', ');
            return 'Status sambungan lewat Nara untuk ' . $store->name . ': ' . $kanalLain . '. ' . $teksEmail . '. ' . $teksDrive
                . '. Hubungkan sekali di menu Sambungan, sesudah itu perintah dan statusnya lewat saya. Token akses tidak pernah saya tampilkan, dan menulis, mengubah, atau menghapus berkas Drive selalu wajib persetujuanmu dulu.';
        }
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
                ->where('created_at', '>=', $sejak)
                ->whereIn('status', \App\Support\StatusPesanan::OMZET_SAH)->get();
            $orders = \App\Support\OmzetSah::saring($orders);
            $omzet = \App\Support\OmzetSah::total($orders);
            $modal = (int) $orders->sum(fn ($o) => \App\Support\RekapPenjual::modalPesanan($o));
            $laba = $omzet - $modal;
            $agen = $orders->where('source', 'agent')->count();
            return 'Ringkasan ' . $store->name . ' ' . $label . ': ' . $orders->count() . ' pesanan sah (' . $agen
                . ' dari Nara). Omzet ' . $label . ' ' . $this->rp($omzet) . ', perkiraan modal barang ' . $this->rp($modal)
                . ', perkiraan laba kotor ' . $this->rp($laba) . '. Angka modal memakai harga modal katalog saat ini.';
        }
        return 'Saya Nara, satu pintu pengelola ' . $store->name . '. Coba tanya: status persetujuan, status sambungan, ulasan, kupon otomatis, rapikan katalog, rekap Nara, ringkas laba, stok menipis, atau produk terlaris. Di luar pengelolaan tokomu saya tidak bisa membantu.';
    }

    /** @return array{teks:string, produk:\Illuminate\Support\Collection} */
    public function jawabPembeli(string $pesan): array {
        $this->pakaiGemini = false;
        $this->statusGemini = null;
        // Sapaan, identitas, dan kemampuan dijawab lokal dengan sengaja:
        // cepat, pasti benar, dan tidak membakar kuota Gemini. Ini bukan
        // tanda kunci tidak terbaca. Penjual tetap boleh menerima jawaban
        // pengantar ini, tetapi aksi belanja tetap ditutup untuk penjual.
        $umumAwal = $this->jawabUmumPembeli($pesan, true);
        if ($umumAwal !== null) {
            $this->statusGemini = 'lokal-sengaja';
            if (auth()->user()?->akunPenjual()) {
                $umumAwal .= ' Akunmu akun penjual, jadi di sini hanya pratinjau. Kelola toko lewat Nara di konsol ya.';
            }
            return ['teks' => $umumAwal, 'produk' => collect()];
        }
        if (auth()->user()?->akunPenjual()) return ['teks' => 'Akun penjual hanya bisa pratinjau beranda dan produk, jadi Asisten Belanja tidak saya jalankan. Kelola toko lewat Nara di konsol.', 'produk' => collect()];
        if ($this->ditolak($pesan)) {
            return ['teks' => 'Maaf, itu di luar batas saya. Saya hanya membantu mencarikan barang di katalog LapakPilot sesuai permintaan dan anggaranmu. '
                . 'Saya tidak bisa membuka data toko, harga modal, kredensial, atau membantu pembobolan dan serangan siber.',
                'produk' => collect()];
        }
        if ($this->gibberish($pesan)) {
            return ['teks' => 'Maaf, saya belum paham maksud pesan itu. Sebut barang yang kamu cari dan anggarannya ya, misalnya: cari sepatu lari sekitar 200 ribu.',
                'produk' => collect()];
        }
        // Gerbang Izin Asisten AI: saklar mati ditolak sopan, mode izin meminta
        // persetujuan di chat sebelum aksi dijalankan. Alamat ongkir khusus:
        // saklar mati berarti ongkir dijawab tanpa membaca alamat tersimpan.
        $kemampuan = \App\Support\IzinAsisten::kemampuanUntuk($pesan);
        if ($kemampuan !== null && $kemampuan !== 'ai_alamat_ongkir') {
            if (! \App\Support\IzinAsisten::boleh($this->izin(), $kemampuan)) {
                return ['teks' => \App\Support\IzinAsisten::pesanTolak($kemampuan), 'produk' => collect()];
            }
            if (! $this->izinDisetujui && \App\Support\IzinAsisten::perluMinta($this->izin(), $kemampuan)) {
                return ['teks' => \App\Support\IzinAsisten::pesanMinta($kemampuan), 'produk' => collect(),
                    'minta_izin' => ['kemampuan' => $kemampuan, 'pesan' => $pesan]];
            }
        }
        // Kota tujuan yang disebut sendiri tidak memakai alamat tersimpan, jadi tidak perlu minta izin alamat.
        $pakaiAlamatTersimpan = ! preg_match('/\bke\s+(?!alamatku|rumahku|alamat saya|rumah saya)[a-z]{3,}/', strtolower($pesan));
        if ($kemampuan === 'ai_alamat_ongkir' && $pakaiAlamatTersimpan && ! $this->izinDisetujui
            && \App\Support\IzinAsisten::boleh($this->izin(), $kemampuan)
            && \App\Support\IzinAsisten::perluMinta($this->izin(), $kemampuan)) {
            return ['teks' => \App\Support\IzinAsisten::pesanMinta($kemampuan), 'produk' => collect(),
                'minta_izin' => ['kemampuan' => $kemampuan, 'pesan' => $pesan]];
        }
        // Cari barang diskon harus ke katalog, bukan cabang hemat akun.
        $diskon = $this->cariDiskonPembeli($pesan);
        if ($diskon !== null) return $diskon;
        // Informasi akun sendiri: hanya data milik pengguna yang sedang masuk,
        // supaya pengguna tidak perlu membuka halaman satu per satu.
        $akun = $this->infoAkunPembeli($pesan);
        if ($akun !== null) return ['teks' => $akun, 'produk' => collect()];

        // Lanjutan obrolan yang sama: pilihan urutan, lebih murah, dan
        // penyaringan hasil terakhir tidak boleh dianggap chat atau cari baru.
        $lanjutan = $this->lanjutanPembeli($pesan);
        if ($lanjutan !== null) return $lanjutan;
        if (preg_match('/yang tadi|itu tadi|harganya berapa|stoknya|bisa nego|masukkan itu|beli itu/', strtolower($pesan))
            && ! preg_match('/paket\s+(hemat|di bawah|dibawah)|buatkan paket|kabari|beri tahu|beritahu|kasih tahu|ongkir|ongkos kirim|biaya kirim/', strtolower($pesan))) {
            $terakhir = collect($this->memori)->where('dari', 'agen')->last();
            $namaProduk = collect($terakhir['produk'] ?? [])->first()['name'] ?? null;
            if ($namaProduk) {
                $produk = Product::with('store')->where('name', $namaProduk)->first();
                if ($produk) {
                    if (preg_match('/masukkan|beli/', strtolower($pesan)) && auth()->user()?->pemilikToko($produk->store_id)) {
                        return ['teks' => $produk->name . ' adalah produk toko kamu sendiri, jadi tidak saya masukkan ke keranjang.',
                            'produk' => collect([$produk])];
                    }
                    if (preg_match('/masukkan|beli/', strtolower($pesan))) {
                        if ((int) $produk->stock < 1) {
                            return ['teks' => $produk->name . ' stoknya habis, jadi tidak saya masukkan ke keranjang.', 'produk' => collect([$produk])];
                        }
                        $cart = session('cart', []);
                        $cart[$produk->id] = min(($cart[$produk->id] ?? 0) + 1, (int) $produk->stock);
                        session(['cart' => $cart]);
                        return ['teks' => $produk->name . ' yang tadi sudah saya masukkan ke keranjangmu.', 'produk' => collect([$produk])];
                    }
                    return ['teks' => 'Yang tadi itu ' . $produk->name . ' di ' . $produk->store->name . ', harga '
                        . $this->rp($produk->price) . ', stok ' . $produk->stock . ' pcs, '
                        . ($produk->negotiable ? 'bisa ditawar ke agen toko.' : 'harga pas.'), 'produk' => collect([$produk])];
                }
            }
        }
        $fiturBaru = $this->fiturPembeliBaru($pesan);
        if ($fiturBaru !== null) return $fiturBaru;
        $aksi = $this->aksiPembeli($pesan);
        if ($aksi !== null) return $aksi;
        // Database katalog hanya dibuka bila maksud mencari barang jelas dari
        // barang, kategori, anggaran, atau frasa pendek nama barang. Gemini
        // boleh membantu menjawab pertanyaan umum, tetapi klasifikasinya
        // tidak boleh mengubah pertanyaan umum menjadi daftar produk.
        if (! $this->maksudCariJelas($pesan)) {
            $umum = $this->jawabUmumPembeli($pesan);
            if ($umum !== null) return ['teks' => $umum, 'produk' => collect()];
            $maksud = $this->maksudGemini($pesan, 'pembeli');
            if ($maksud && ($maksud['jenis'] ?? '') === 'umum' && trim((string) ($maksud['jawaban'] ?? '')) !== '') {
                return ['teks' => $maksud['jawaban'], 'produk' => collect()];
            }
            return ['teks' => 'Saya belum menangkap barang yang kamu maksud. Sebut jenis barang, kategori, atau anggarannya ya, misalnya: cari sepatu lari sekitar 200 ribu, atau barang elektronik yang murah.',
                'produk' => collect()];
        }
        if (! \App\Support\IzinAsisten::boleh($this->izin(), 'ai_cari_produk')) {
            return ['teks' => \App\Support\IzinAsisten::pesanTolak('ai_cari_produk'), 'produk' => collect()];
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
        $kataUmum = ['cari','carikan','mau','ingin','yang','untuk','dengan','harga','sekitar','budget','anggaran','di','ke','dan','atau','ribu','juta','tolong','ada','barang','produk','beli','murah','bagus','penting','elektronik','fashion','olahraga','gadget',
            'ini','itu','siapa','kamu','anda','halo','hai','terima','kasih','makasih','apa','bagaimana','gimana','kenapa','kapan','dimana','apakah','kak','dong','ya','saya','aku'];
        $kata = array_values(array_filter(preg_split('/[^a-z0-9]+/', $p), fn ($w) =>
            strlen($w) >= 3 && ! in_array($w, $kataUmum, true)));
        $kataGemini = array_values(array_filter(array_map(fn ($w) => strtolower(trim((string) $w)), $kataGemini),
            fn ($w) => strlen($w) >= 3 && ! in_array($w, $kataUmum, true)));
        $kata = array_values(array_unique(array_merge($kata, $kataGemini)));
        // Saring, beri skor, urutkan, dan batasi di database supaya katalog
        // utuh tidak dimuat ke memori. Rumus skor database sama dengan rumus
        // PHP di bawah, jadi enam hasil teratasnya sama. PHP tetap menghitung
        // ulang skor enam baris itu sebagai penentu akhir.
        $polaKata = array_map(fn ($w) => '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $w) . '%', $kata);
        $skorDb = '0 + 0';
        $ikatSkor = [];
        foreach ($polaKata as $pola) {
            $skorDb .= " + (CASE WHEN LOWER(products.name) LIKE ? ESCAPE '!' OR LOWER(COALESCE(products.description, '')) LIKE ? ESCAPE '!' THEN 2 ELSE 0 END)";
            $ikatSkor[] = $pola;
            $ikatSkor[] = $pola;
        }
        if ($kategori) {
            $skorDb .= ' + (CASE WHEN (SELECT stores.category FROM stores WHERE stores.id = products.store_id) = ? COLLATE BINARY THEN 4 ELSE 0 END)';
            $ikatSkor[] = $kategori;
        }
        if ($anggaran) {
            if ($anggaran > 0) {
                // Sama dengan 3 - int((harga - anggaran) / anggaran * 10),
                // dibatasi bawah 0, tanpa pembagian di database.
                $skorDb .= ' + (CASE WHEN products.price * 10 < ? THEN 3 WHEN products.price * 10 < ? THEN 2 WHEN products.price * 10 < ? THEN 1 ELSE 0 END)';
                array_push($ikatSkor, $anggaran * 11, $anggaran * 12, $anggaran * 13);
            } else {
                $skorDb .= ' + (CASE WHEN products.price <= ? THEN 3 ELSE 0 END)';
                $ikatSkor[] = $anggaran;
            }
        }
        if ($mintaMurah) {
            $skorDb .= ' + (CASE WHEN products.price < 100000 THEN 4 WHEN products.price < 200000 THEN 3 WHEN products.price < 300000 THEN 2 WHEN products.price < 400000 THEN 1 ELSE 0 END)';
        }
        $kueriProduk = Product::with('store')->where('products.is_active', true)->whereNull('products.archived_at')
            ->where('products.stock', '>', 0)
            ->whereHas('store', fn ($q) => $q->where('is_active', true));
        if ($kata !== []) {
            // Barang spesifik wajib cocok kata, sama seperti saringan PHP.
            $kueriProduk->where(function ($q) use ($polaKata) {
                foreach ($polaKata as $pola) {
                    $q->orWhereRaw("(LOWER(products.name) LIKE ? ESCAPE '!' OR LOWER(COALESCE(products.description, '')) LIKE ? ESCAPE '!')", [$pola, $pola]);
                }
            });
        } elseif ($kategori || $anggaran || $mintaMurah) {
            // Tanpa kata, hanya baris berskor positif yang bisa lolos. Kasus
            // minta murah saja semua baris berskor minimal 1 di PHP, jadi
            // tidak disaring dan cukup diambil enam termurah di bawah.
            if ($kategori || $anggaran) {
                $kueriProduk->where(function ($q) use ($kategori, $anggaran, $mintaMurah) {
                    if ($kategori) {
                        $q->orWhereRaw('(SELECT stores.category FROM stores WHERE stores.id = products.store_id) = ? COLLATE BINARY', [$kategori]);
                    }
                    if ($anggaran) {
                        if ($anggaran > 0) $q->orWhereRaw('products.price * 10 < ?', [$anggaran * 13]);
                        else $q->orWhere('products.price', '<=', $anggaran);
                    }
                    if ($mintaMurah) $q->orWhere('products.price', '<', 400000);
                });
            }
        } else {
            $kueriProduk->whereRaw('1 = 0');
        }
        if ($mintaMurah && ! $anggaran) {
            $kueriProduk->orderBy('products.price');
        } else {
            $kueriProduk->orderByRaw('(' . $skorDb . ') DESC', $ikatSkor);
        }
        $produk = $kueriProduk->orderBy('products.id')->limit(6)->get()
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


    /** Jawab rujukan ke hasil terakhir dalam obrolan aktif yang sama. */
    private function lanjutanPembeli(string $pesan): ?array {
        $p = $this->normalisasiPesan($pesan);
        $terakhir = collect($this->memori)->reverse()
            ->first(fn ($m) => ($m['dari'] ?? '') === 'agen' && ! empty($m['produk']));
        $daftar = collect($terakhir['produk'] ?? []);
        if ($daftar->isEmpty()) return null;

        $urutan = ['pertama' => 0, 'kedua' => 1, 'ketiga' => 2, 'keempat' => 3, 'kelima' => 4, 'keenam' => 5];
        foreach ($urutan as $kata => $indeks) {
            if (! preg_match('/\byang ' . $kata . '\b/', $p)) continue;
            $pilihan = $daftar->get($indeks);
            if (! $pilihan) return ['teks' => 'Di hasil terakhir hanya ada ' . $daftar->count() . ' pilihan, jadi yang ' . $kata . ' tidak ada. Mau saya carikan pilihan lain?', 'produk' => collect()];
            $produk = Product::with('store')->whereKey($pilihan['id'] ?? 0)->publik()->first();
            if (! $produk) return ['teks' => 'Pilihan yang ' . $kata . ' tadi sudah tidak tersedia. Mau saya carikan penggantinya?', 'produk' => collect()];
            return ['teks' => 'Yang ' . $kata . ' itu ' . $produk->name . ' di ' . $produk->store->name
                . ', harga ' . $this->rp($produk->price) . ', stok ' . $produk->stock . ' pcs, '
                . ($produk->negotiable ? 'bisa ditawar ke agen toko.' : 'harga pas.')
                . ' Ketuk kartunya untuk detail atau nego.', 'produk' => collect([$produk])];
        }

        if (preg_match('/\b(lebih murah|murahan|turunkan anggaran|ada yang murah)\b/', $p)
            && ! preg_match('/\b(cari|carikan)\b.*\b(elektronik|fashion|sepatu|baju|tas|blender|earbuds)\b/', $p)) {
            $acuan = $daftar->min('price');
            $kategori = Product::with('store')->whereIn('id', $daftar->pluck('id')->filter()->all())->get()
                ->pluck('store.category')->filter()->unique()->all();
            $produk = Product::with('store')->where('is_active', true)->whereNull('archived_at')->where('stock', '>', 0)
                ->whereHas('store', fn ($q) => $q->where('is_active', true)
                    ->when($kategori !== [], fn ($q) => $q->whereIn('category', $kategori)))
                ->where('price', '<', $acuan)->orderByDesc('price')->limit(6)->get();
            if ($produk->isEmpty()) return ['teks' => 'Dari hasil tadi, belum ada yang lebih murah dari ' . $this->rp((int) $acuan) . ' di katalog aktif. Mau naikkan sedikit anggarannya atau ganti kategori?', 'produk' => collect()];
            $baris = $produk->map(fn ($x) => $x->name . ' di ' . $x->store->name . ' ' . $this->rp($x->price))->implode('. ');
            return ['teks' => 'Ada yang lebih murah dari hasil tadi: ' . $baris . '. Ketuk kartunya untuk detail atau nego.', 'produk' => $produk];
        }

        if (preg_match('/^(terus|lanjut|lanjutkan|kemudian)\b/', $p) || preg_match('/\byang bisa nego\b.*\b(mana|apa)\b/', $p)) {
            $ids = $daftar->pluck('id')->filter()->all();
            $produk = Product::with('store')->whereIn('id', $ids)->publik()->get()
                ->sortBy(fn ($x) => array_search($x->id, $ids, true))->values();
            if (str_contains($p, 'nego')) $produk = $produk->where('negotiable', true)->values();
            if ($produk->isEmpty()) return ['teks' => 'Dari hasil terakhir belum ada yang bisa nego. Mau saya carikan barang lain yang bisa ditawar?', 'produk' => collect()];
            $baris = $produk->map(fn ($x) => $x->name . ' ' . $this->rp($x->price) . ' di ' . $x->store->name)->implode('. ');
            return ['teks' => 'Melanjutkan hasil tadi, pilihannya: ' . $baris . '. Mau yang mana, atau saya carikan yang lebih murah?', 'produk' => $produk];
        }
        return null;
    }


    /**
     * Barang diskon dari katalog server: kupon aktif yang cocok untuk
     * pembeli ini (produk, kategori, atau toko) dan produk bisa nego.
     * Harga coret ditampilkan sebagai harga katalog dicoret ke estimasi
     * sesudah kupon, potongan final tetap dihitung server saat checkout.
     * Harga lantai tidak pernah dibaca.
     */
    private function cariDiskonPembeli(string $pesan): ?array {
        $p = strtolower($pesan);
        if (! preg_match('/diskon|promo|kupon|harga coret|potongan harga|sale|obral/', $p)) return null;
        // Bukan pencarian katalog: hemat akun, mode hemat, pantau, pakai kupon.
        if (preg_match('/diskon yang kudapat|diskonku|sudah hemat|hematku|mode hemat|target hemat|pantau|kabari|ingatkan|pakai kupon|pasang kupon|klaim kupon|redeem/', $p)) return null;
        if (! preg_match('/cari|carikan|tampilkan|lihatkan|tunjukkan|rekomendasikan|ada|barang|produk|yang|apa|mana|list|daftar/', $p)) return null;
        if (! \App\Support\IzinAsisten::boleh($this->izin(), 'ai_cari_produk')) {
            return ['teks' => \App\Support\IzinAsisten::pesanTolak('ai_cari_produk'), 'produk' => collect()];
        }
        $user = auth()->user();
        $anggaran = null;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(juta|jt|ribu|rb|k)\b/', $p, $m)) {
            $anggaran = (int) ((float) str_replace(',', '.', $m[1]) * (in_array($m[2], ['juta', 'jt'], true) ? 1000000 : 1000));
        } elseif (preg_match('/rp\.?\s*([\d.]+)/', $p, $m)) {
            $anggaran = (int) str_replace('.', '', $m[1]);
        }
        $kupon = \App\Models\Kupon::with(['store', 'product'])->berlaku()->get()
            ->filter(fn ($k) => \App\Support\KuponPromo::targetCocok($k, $user?->id)[0])
            ->filter(fn ($k) => ! $user || ! $user->pemilikToko($k->store_id))
            ->values();
        $produk = Product::with('store')->publik()->where('stock', '>', 0)
            ->when($anggaran, fn ($q) => $q->where('price', '<=', $anggaran))
            ->get()
            ->reject(fn ($x) => $user && $user->pemilikToko($x->store_id));
        // Kata barang/kategori yang disebut menyaring katalog, kata umum dibuang.
        $buang = ['cari','carikan','tampilkan','lihatkan','tunjukkan','rekomendasikan','barang','produk','diskon','promo','kupon','harga','coret','potongan','sale','obral','yang','ada','apa','mana','tolong','dong','kak','ya','di','bawah','dibawah','sekitar','anggaran','ribu','juta','rp','list','daftar','lagi','paling','besar','murah'];
        $kata = collect(preg_split('/[^a-z0-9]+/', $p))->filter(fn ($w) => strlen($w) > 2 && ! in_array($w, $buang, true) && ! is_numeric($w))->values();
        if ($kata->isNotEmpty()) {
            $cocok = $produk->filter(function ($x) use ($kata) {
                $teks = strtolower($x->name . ' ' . $x->category . ' ' . $x->store->name . ' ' . $x->description);
                return $kata->contains(fn ($w) => str_contains($teks, $w));
            })->values();
            if ($cocok->isNotEmpty()) $produk = $cocok;
        }
        $hasil = $produk->map(function ($x) use ($kupon) {
            $k = $kupon->filter(fn ($k) => $k->store_id === $x->store_id
                && (! $k->product_id || $k->product_id === $x->id)
                && (! $k->kategori || strtolower($k->kategori) === strtolower((string) $x->category)))
                ->sortByDesc(fn ($k) => ($k->jenis ?? 'persen') === 'persen' ? (int) $k->persen : 0)->first();
            $potongan = 0;
            if ($k) {
                $potongan = match ($k->jenis ?? 'persen') {
                    'persen' => intdiv($x->price * (int) $k->persen, 100),
                    'nominal' => min((int) $k->nominal, $x->price),
                    default => 0,
                };
                if ($k->maks_potongan) $potongan = min($potongan, (int) $k->maks_potongan);
            }
            return ['produk' => $x, 'kupon' => $k, 'potongan' => $potongan,
                'skor' => ($k ? 1000000 : 0) + $potongan + ($x->negotiable ? 1 : 0)];
        })->filter(fn ($x) => $x['kupon'] || $x['produk']->negotiable)
            ->sortByDesc('skor')->take(6)->values();
        if ($hasil->isEmpty()) {
            return ['teks' => 'Di katalog aktif saat ini belum ada barang berkupon aktif atau bisa nego yang cocok'
                . ($anggaran ? ' di bawah ' . $this->rp($anggaran) : '') . '. Mau saya carikan barang lain sesuai anggaranmu, atau pantau harga barang tertentu?',
                'produk' => collect()];
        }
        $baris = $hasil->map(function ($x) {
            $pr = $x['produk'];
            if ($x['kupon'] && $x['potongan'] > 0) {
                return $pr->name . ' di ' . $pr->store->name . ', harga coret ' . $this->rp($pr->price)
                    . ' jadi sekitar ' . $this->rp(max(0, $pr->price - $x['potongan']))
                    . ' pakai kupon ' . $x['kupon']->kode . ' (' . $x['kupon']->jenisLabel() . ', ' . $x['kupon']->syaratTeks() . ')';
            }
            if ($x['kupon']) {
                return $pr->name . ' di ' . $pr->store->name . ' ' . $this->rp($pr->price)
                    . ', ada kupon ' . $x['kupon']->kode . ' (' . $x['kupon']->jenisLabel() . ', ' . $x['kupon']->syaratTeks() . ')';
            }
            return $pr->name . ' di ' . $pr->store->name . ' ' . $this->rp($pr->price) . ', bisa nego ke agen toko';
        })->implode('. ');
        return ['teks' => 'Ada, ini barang diskon dari katalog aktif: ' . $baris
            . '. Ketuk kartunya untuk detail. Potongan kupon final dihitung server dari isi keranjangmu saat checkout, dan harga nego tetap di dalam pagar pemilik toko.',
            'produk' => $hasil->map(fn ($x) => $x['produk'])->values()];
    }

    /** Riwayat dan ringkasan akun pembeli yang sedang masuk, murni user_id sendiri. */
    private function infoAkunPembeli(string $pesan): ?string {
        $p = strtolower($pesan);
        // Frasa fitur aksi jangan tertangkap kata kunci akun seperti hemat atau paketku.
        if (preg_match('/\bpaket\b.*(hemat|di bawah|dibawah|buatkan|susun)|buatkan paket|ongkir|ongkos kirim|biaya kirim/', $p)) return null;
        if (preg_match('/kabari|beri tahu|beritahu|kasih tahu/', $p)
            && preg_match('/turun harga|harga turun|stok kembali|restock/', $p)) return null;
        if (preg_match('/mode hemat|target hemat|di mana pesananku|pesananku di mana|kapan.*(sampai|tiba)|kenapa status|status.*kenapa|pesanan.*belum (sampai|dikirim|bergerak)/', $p)) return null;
        $kunci = ['riwayat pembelian','riwayat belanja','riwayat transaksi','transaksi akhir','transaksi terakhir','transaksiku','transaksi saya','pesananku','pesanan saya','pesanan terakhir',
            'status pesanan','cek pesanan','total belanja','sudah belanja','pengeluaran','hemat',
            'ulasanku','ulasan saya','akunku','info akun','profilku','keranjangku','isi keranjang',
            'pernah beli','belanja terakhir','orderanku','pembelian saya','cek transaksi','barangku sudah',
            'paketku','orderan saya','sudah irit','diskon yang kudapat','diskonku'];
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
        if (str_contains($p, 'hemat') || str_contains($p, 'irit') || str_contains($p, 'diskon')) {
            return $hemat > 0
                ? 'Dari nego ke agen kamu sudah hemat total ' . $this->rp($hemat) . ' dari harga katalog, di ' . $orders->count() . ' pesanan.'
                : 'Belum ada hemat dari nego, pesananmu sejauh ini harga katalog. Coba tawar produk berlabel bisa nego.';
        }
        if (str_contains($p, 'total') || str_contains($p, 'pengeluaran') || str_contains($p, 'sudah belanja')) {
            return 'Total belanjamu ' . $this->rp($total) . ' dari ' . $orders->count() . ' pesanan'
                . ($hemat > 0 ? ', dan kamu hemat ' . $this->rp($hemat) . ' dari nego' : '') . '.';
        }
        $terakhir = $orders->take(5)->map(fn ($o) => ($o->product->name ?? 'Produk') . ' di ' . ($o->store->name ?? 'toko')
            . ' seharga ' . $this->rp($o->final_price) . ', status ' . \App\Support\StatusPesanan::labelPesanan($o)
            . ', ' . $o->created_at->translatedFormat('d M Y'))->implode('. ');
        $berjalan = $orders->whereIn('status', ['created','paid','packed','shipped'])->count();
        return 'Ini riwayat pembelian akun ' . $user->name . ', ' . $orders->count() . ' pesanan, total '
            . $this->rp($total) . ($berjalan ? ', ' . $berjalan . ' masih berjalan' : '') . '. Terakhir: ' . $terakhir
            . '. Ketuk menu Pesanan lalu Detail untuk rincian tiap transaksi.';
    }

    /**
     * Delapan kemampuan AI pembeli lanjutan. Semua angka dari server,
     * harga lantai tidak pernah dibaca atau dibuka, izin ditegakkan
     * gerbang Izin Asisten AI sebelum metode ini dipanggil.
     */
    private function fiturPembeliBaru(string $pesan): ?array {
        $p = strtolower($pesan);
        $user = auth()->user();
        $anggaran = null;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(juta|jt|ribu|rb|k)\b/', $p, $m)) {
            $anggaran = (int) ((float) str_replace(',', '.', $m[1]) * (in_array($m[2], ['juta', 'jt'], true) ? 1000000 : 1000));
        } elseif (preg_match('/rp\.?\s*([\d.]+)/', $p, $m)) {
            $anggaran = (int) str_replace('.', '', $m[1]);
        }
        $semuaProduk = fn () => Product::with(['store', 'reviews'])->where('is_active', true)->whereNull('archived_at')
            ->whereHas('store', fn ($q) => $q->where('is_active', true))->get();
        $cariDisebut = function () use ($p, $semuaProduk) {
            return $semuaProduk()->sortByDesc(fn ($x) => strlen($x->name))->first(function ($x) use ($p) {
                if (str_contains($p, strtolower($x->name))) return true;
                $kata = collect(explode(' ', strtolower($x->name)))->filter(fn ($w) => strlen($w) > 3);
                return $kata->isNotEmpty() && $kata->every(fn ($w) => str_contains($p, $w));
            });
        };

        // 8. Mode hemat: target hemat bulanan tersimpan di preferensi akun,
        // capaian dan peluang hemat dihitung dari pesanan dan kupon server.
        if (preg_match('/mode hemat|target hemat|hemat bulan ini|targetku.*hemat/', $p)) {
            if (! $user) return ['teks' => 'Masuk dulu ya, sesudah itu saya bisa menyimpan target hemat dan menghitung capaianmu.', 'produk' => collect()];
            $pref = is_array($user->preferences) ? $user->preferences : [];
            $bulanIni = now()->format('Y-m');
            if ($anggaran && preg_match('/target|mode hemat.*(ribu|juta|rp)/', $p)) {
                $pref['target_hemat_bulan'] = $anggaran;
                $pref['target_hemat_periode'] = $bulanIni;
                $user->update(['preferences' => $pref]);
            }
            $target = ($pref['target_hemat_periode'] ?? null) === $bulanIni ? (int) ($pref['target_hemat_bulan'] ?? 0) : 0;
            $pesananBulan = Order::with('product')->where('user_id', $user->id)->where('status', 'done')
                ->where('created_at', '>=', now()->startOfMonth())->get();
            $hematBulan = (int) $pesananBulan->sum(fn ($o) => max(0, (($o->product->price ?? 0) * $o->qty) - $o->final_price));
            $kuponTerbaik = \App\Models\Kupon::with(['store','product'])->berlaku()->get()->filter(fn ($k) => \App\Support\KuponPromo::targetCocok($k, $user->id)[0])->sortByDesc('persen')->first();
            $negoTerbaik = Order::with('product')->where('user_id', $user->id)->where('status', 'done')->get()
                ->groupBy('product_id')
                ->map(fn ($grup) => ['produk' => $grup->first()->product,
                    'rata' => (int) $grup->avg(fn ($o) => max(0, (($o->product->price ?? 0) * $o->qty) - $o->final_price))])
                ->filter(fn ($x) => $x['produk'] && $x['rata'] > 0)->sortByDesc('rata')->first();
            $baris = [];
            $baris[] = $target > 0
                ? 'Mode hemat aktif, targetmu bulan ini ' . $this->rp($target) . '. Dari pesanan Selesai bulan ini kamu sudah hemat '
                    . $this->rp($hematBulan) . ' (' . min(100, (int) round($hematBulan / max($target, 1) * 100)) . '% target)'
                    . ($hematBulan >= $target ? ', target tercapai.' : ', sisa ' . $this->rp($target - $hematBulan) . ' lagi.')
                : 'Mode hemat belum punya target bulan ini. Sebut targetnya ya, misalnya: mode hemat target 100 ribu bulan ini. Hematmu dari pesanan Selesai bulan ini sejauh ini ' . $this->rp($hematBulan) . '.';
            if ($kuponTerbaik) {
                $acuan = max($kuponTerbaik->min_belanja, 100000);
                $baris[] = 'Kupon aktif untukmu saat ini ' . $kuponTerbaik->kode . ' (' . $kuponTerbaik->jenisLabel() . ') di '
                    . $kuponTerbaik->store->name . ' (' . $kuponTerbaik->syaratTeks() . '). Potongan finalnya dihitung server dari isi keranjangmu saat checkout.';
            }
            if ($negoTerbaik) {
                $baris[] = 'Peluang nego paling terbukti dari riwayatmu: ' . $negoTerbaik['produk']->name
                    . ' pernah hemat rata rata ' . $this->rp($negoTerbaik['rata']) . ' per pesanan Selesai.';
            } else {
                $bisaNego = $semuaProduk()->where('negotiable', true)->where('stock', '>', 0)->sortByDesc('sold_count')->first();
                if ($bisaNego) $baris[] = 'Belum ada hemat nego tercatat, mulai dari produk bisa nego terlaris: '
                    . $bisaNego->name . ' ' . $this->rp($bisaNego->price) . ' di ' . $bisaNego->store->name . '.';
            }
            $baris[] = 'Angka hemat hanya dari pesanan Selesai dan kupon aktif server, bukan janji diskon.';
            return ['teks' => implode(' ', $baris), 'produk' => collect()];
        }

        // 5. Ingatkan beli ulang barang habis pakai dari riwayat sendiri,
        // siapkan keranjang bila diminta. Pengingat tampil di Notifikasi.
        if (preg_match('/ingatkan.*beli (lagi|ulang)|beli ulang|pengingat beli|barang habis pakai|stok rumah.*habis|siapkan.*beli (lagi|ulang)/', $p)) {
            if (! $user) return ['teks' => 'Masuk dulu ya, sesudah itu saya bisa mengecek riwayat beli ulang akunmu.', 'produk' => collect()];
            $kataHabis = ['sabun', 'sampo', 'shampoo', 'deterjen', 'tisu', 'kopi', 'teh', 'gula', 'beras', 'minyak',
                'pasta gigi', 'skincare', 'vitamin', 'baterai', 'refill', 'isi ulang', 'susu', 'makanan kucing', 'pakan'];
            $riwayat = Order::with('product.store')->where('user_id', $user->id)
                ->where('status', 'done')->latest()->get()->filter(fn ($o) => $o->product);
            $perProduk = $riwayat->groupBy('product_id')->map(function ($grup) use ($kataHabis) {
                $terakhir = $grup->first();
                $teksProduk = strtolower($terakhir->product->name . ' ' . $terakhir->product->description);
                $habisPakai = collect($kataHabis)->contains(fn ($k) => str_contains($teksProduk, $k));
                return ['order' => $terakhir, 'produk' => $terakhir->product, 'jumlahBeli' => $grup->count(),
                    'hari' => (int) $terakhir->created_at->diffInDays(now()),
                    'calon' => $habisPakai || $grup->count() >= 2];
            })->filter(fn ($x) => $x['calon'])->sortByDesc('hari')->values();
            $pref = is_array($user->preferences) ? $user->preferences : [];
            $pref['pengingat_beli_ulang'] = true;
            $user->update(['preferences' => $pref]);
            if ($perProduk->isEmpty()) {
                return ['teks' => 'Pengingat beli ulang sudah saya nyalakan untuk akunmu. Dari riwayat pesanan Selesaimu belum ada barang habis pakai atau barang yang dibeli berulang, jadi belum ada yang perlu diingatkan. Nanti kabarnya muncul di Notifikasi saat ada yang waktunya beli lagi.',
                    'produk' => collect()];
            }
            $mauSiapkan = (bool) preg_match('/siapkan|masukkan|isi keranjang|keranjangkan/', $p);
            $disiapkan = collect();
            if ($mauSiapkan) {
                $cart = session('cart', []);
                foreach ($perProduk->take(4) as $x) {
                    if ($x['produk']->stock < 1 || $user->pemilikToko($x['produk']->store_id)) continue;
                    $cart[$x['produk']->id] = min(($cart[$x['produk']->id] ?? 0) + 1, $x['produk']->stock);
                    $disiapkan->push($x['produk']);
                }
                session(['cart' => $cart]);
            }
            $baris = $perProduk->take(4)->map(fn ($x) => $x['produk']->name . ' terakhir dibeli '
                . $x['order']->created_at->translatedFormat('d M Y') . ' (' . $x['hari'] . ' hari lalu, sudah '
                . $x['jumlahBeli'] . ' kali beli), harga sekarang ' . $this->rp($x['produk']->price)
                . ($x['produk']->stock > 0 ? ', stok ' . $x['produk']->stock . ' pcs' : ', stok sedang habis'))->implode('. ');
            return ['teks' => 'Pengingat beli ulang aktif. Dari riwayatmu yang paling mungkin habis: ' . $baris . '.'
                . ($mauSiapkan
                    ? ($disiapkan->isNotEmpty() ? ' Yang stoknya ada sudah saya siapkan di keranjangmu, checkout tetap kamu yang menekan.' : ' Belum ada yang bisa disiapkan karena stoknya habis.')
                    : ' Bilang siapkan beli ulang kalau mau saya masukkan ke keranjang, atau tunggu kabarnya di Notifikasi.'),
                'produk' => $perProduk->take(4)->map(fn ($x) => $x['produk'])->values()];
        }

        // 2. Pantau wishlist: peringatan harga turun dan stok kembali untuk
        // semua isi wishlist, kabar tampil di Notifikasi.
        if (preg_match('/(pantau|awasi|kabari|ingatkan).*(wishlist|daftar keinginan|daftar favorit)|(wishlist|daftar keinginan|daftar favorit).*(pantau|harga turun|stok kembali|turun harga)/', $p)) {
            if (! $user) return ['teks' => 'Masuk dulu ya, sesudah itu saya bisa memantau wishlist akunmu.', 'produk' => collect()];
            $semuaWishlist = \App\Models\Wishlist::with('product.store')->where('user_id', $user->id)->get()
                ->filter(fn ($w) => $w->product)->values();
            $semuaWishlist->filter(fn ($w) => $user->pemilikToko($w->product->store_id))->each(function ($w) use ($user) {
                \App\Models\PeringatanProduk::where('user_id', $user->id)->where('product_id', $w->product_id)->delete();
                $w->delete();
            });
            $isi = $semuaWishlist->reject(fn ($w) => $user->pemilikToko($w->product->store_id))->values();
            if ($isi->isEmpty()) return ['teks' => 'Wishlistmu masih kosong, jadi belum ada yang bisa saya pantau. Tambahkan produk ke wishlist dulu, lalu perintah saya: pantau wishlistku.',
                'produk' => collect()];
            foreach ($isi as $w) {
                try {
                    \App\Support\PantauHarga::simpan($user, $w->product,
                        \App\Support\PantauHarga::targetPersen((int) $w->product->price, 10), 10);
                } catch (\DomainException) {}
                \App\Models\PeringatanProduk::updateOrCreate(
                    ['user_id' => $user->id, 'product_id' => $w->product_id, 'jenis' => 'stok'],
                    ['harga_awal' => $w->product->price, 'stok_awal' => $w->product->stock, 'aktif' => true,
                        'berlaku_sampai' => now()->addDays(30)]);
            }
            $baris = $isi->map(fn ($w) => $w->product->name . ' ' . $this->rp($w->product->price)
                . ', target ' . $this->rp(\App\Support\PantauHarga::targetPersen((int) $w->product->price, 10))
                . ', stok ' . $w->product->stock . ' pcs')->implode('. ');
            return ['teks' => 'Siap, ' . $isi->count() . ' produk wishlistmu saya pantau turun 10 persen: ' . $baris
                . '. Harga katalog, kupon yang layak, dan deal nego milikmu dicek berkala. Kabar sekali muncul di Notifikasi saat target tercapai, berlaku 30 hari.',
                'produk' => $isi->map(fn ($w) => $w->product)->values()];
        }

        // 6. Cari dari foto: warna dominan dan jenis barang dicocokkan ke
        // teks katalog. Bukan pengenalan gambar AI, batasnya disebut jujur.
        if (preg_match('/cari.*(foto|gambar)|dari foto|foto.*(warna|jenis)|warna.*foto/', $p)) {
            $warnaDikenal = ['hitam', 'putih', 'biru', 'merah', 'hijau', 'kuning', 'oranye', 'jingga', 'pink', 'merah muda',
                'ungu', 'abu', 'abu-abu', 'cokelat', 'coklat', 'krem', 'emas', 'perak', 'navy', 'toska'];
            $jenisDikenal = ['sepatu', 'tas', 'baju', 'kaos', 'jaket', 'celana', 'kemeja', 'blender', 'earbuds',
                'stand hp', 'hp', 'panci', 'wajan', 'botol', 'topi', 'jam', 'kacamata', 'sandal'];
            $warna = collect($warnaDikenal)->first(fn ($w) => str_contains($p, $w));
            $jenis = collect($jenisDikenal)->first(fn ($j) => str_contains($p, $j));
            if (! $warna && ! $jenis) {
                return ['teks' => 'Sebut warna dominan dan jenis barang dari fotonya ya, misalnya: cari dari foto sepatu warna putih. Saya mencocokkan warna dan jenis itu ke teks katalog, bukan pengenalan gambar AI, jadi hasilnya bisa meleset dari foto aslinya.',
                    'produk' => collect()];
            }
            $hasil = $semuaProduk()->where('stock', '>', 0)->map(function ($x) use ($warna, $jenis) {
                $teks = strtolower($x->name . ' ' . $x->description . ' ' . ($x->store->category ?? ''));
                $skor = 0;
                if ($jenis && str_contains($teks, $jenis)) $skor += 3;
                if ($warna && str_contains($teks, $warna)) $skor += 2;
                return ['produk' => $x, 'skor' => $skor];
            })->filter(fn ($x) => $x['skor'] > 0)
                ->sortBy(fn ($x) => [-$x['skor'], -$x['produk']->sold_count])->take(6)->values();
            if ($hasil->isEmpty()) {
                return ['teks' => 'Belum ketemu produk ' . trim(($jenis ?? '') . ' warna ' . ($warna ?? ''))
                    . ' di teks katalog saat ini. Pencarian foto ini hanya mencocokkan warna dan jenis ke nama serta deskripsi katalog, bukan pengenalan gambar AI. Coba sebut jenis atau warna lain.',
                    'produk' => collect()];
            }
            $baris = $hasil->map(fn ($x) => $x['produk']->name . ' ' . $this->rp($x['produk']->price)
                . ' di ' . $x['produk']->store->name)->implode('. ');
            return ['teks' => 'Dari foto itu saya cocokkan jenis ' . ($jenis ?? 'barang') . ' dan warna ' . ($warna ?? 'apa saja')
                . ' ke teks katalog, hasilnya: ' . $baris
                . '. Ini bukan pengenalan gambar AI, jadi periksa kartunya ya, bisa saja beda dari foto aslinya.',
                'produk' => $hasil->map(fn ($x) => $x['produk'])->values()];
        }

        // 7. Tanya jawab pesanan dari data asli akun sendiri.
        if (preg_match('/di mana pesananku|pesananku di mana|kapan.*(sampai|tiba)|kenapa status|status.*kenapa|pesanan.*belum (sampai|dikirim|bergerak)|pesanan #?\d+.*(gimana|bagaimana|di mana|kapan)/', $p)) {
            if (! $user) return ['teks' => 'Masuk dulu ya, sesudah itu saya bisa menjawab soal pesanan akunmu.', 'produk' => collect()];
            $milik = Order::with(['product', 'store'])->where('user_id', $user->id)->latest()->get();
            $order = null;
            if (preg_match('/#(\d+)|\bpesanan (\d+)\b/', $p, $m)) {
                $id = (int) ($m[1] ?: $m[2]);
                $order = $milik->firstWhere('id', $id);
                if (! $order) return ['teks' => 'Pesanan #' . $id . ' tidak ketemu di akunmu, jadi saya tidak bisa menjawab soal pesanan itu. Cek nomornya di menu Pesanan ya.',
                    'produk' => collect()];
            }
            $order ??= $milik->first(fn ($o) => in_array($o->status, ['waiting_approval', 'created', 'paid', 'packed', 'shipped'], true))
                ?? $milik->first();
            if (! $order) return ['teks' => 'Akunmu belum punya pesanan. Mau saya carikan barang dulu?', 'produk' => collect()];
            $lacak = \App\Support\LacakPengiriman::buat($order, $user->city);
            $langkahBerikut = match ($order->status) {
                'waiting_approval' => 'Langkah berikutnya penjual menyetujui atau menolak deal di menu Nego Lanjutan konsolnya.',
                'created' => $order->deal_checkout_at
                    ? 'Langkah berikutnya toko mengonfirmasi pesanan COD ini.'
                    : 'Langkah berikutnya kamu menyelesaikan pembayaran supaya toko bisa memproses.',
                'paid' => 'Langkah berikutnya toko mengemas pesananmu.',
                'packed' => 'Langkah berikutnya paket diserahkan ke pengiriman.',
                'shipped' => 'Langkah berikutnya paket tiba dan pesanan ditandai Selesai.',
                'done' => 'Pesanan sudah selesai, kamu bisa memberi ulasan satu kali dari Detail pesanan.',
                'cancelled' => 'Pesanan dibatalkan, stok sudah dikembalikan ke toko.',
                default => 'Rinciannya ada di Detail pesanan.',
            };
            $eta = in_array($order->status, ['done', 'cancelled'], true)
                ? ''
                : ' Estimasi tiba simulasi demo ' . $lacak['etaAwal']->translatedFormat('d M Y') . ' sampai '
                    . $lacak['etaAkhir']->translatedFormat('d M Y') . ' (' . $lacak['minHari'] . ' sampai ' . $lacak['maksHari']
                    . ' hari dari pesanan dibuat, ' . ($lacak['samaKota'] ? 'sama kota' : 'beda kota atau kota tujuan belum diisi') . ').';
            return ['teks' => 'Pesanan #' . $order->id . ' ' . ($order->product->name ?? 'Produk') . ' dari '
                . ($order->store->name ?? 'toko') . ' statusnya ' . \App\Support\StatusPesanan::labelPesanan($order)
                . '. ' . (\App\Support\StatusPesanan::keterangan($order) ?? '') . $eta . ' ' . $langkahBerikut
                . ' Ini dari data pesanan aslimu, estimasinya simulasi demo bukan pelacakan kurir sungguhan.',
                'produk' => $order->product ? collect([$order->product]) : collect()];
        }

        // 4. Bandingkan dengan ringkasan ulasan asli: kelebihan dan
        // kekurangan hanya kutipan pembeli, tidak dikarang.
        if (preg_match('/bandingkan|perbandingan|kelebihan.*kekurangan/', $p)
            && preg_match('/ulasan|review|kata pembeli|kelebihan|kekurangan/', $p)) {
            $dua = $semuaProduk()->filter(fn ($x) => str_contains($p, strtolower($x->name))
                || collect(explode(' ', strtolower($x->name)))->filter(fn ($w) => strlen($w) > 3)
                    ->every(fn ($w) => str_contains($p, $w)))->take(2)->values();
            if ($dua->count() < 2) {
                return ['teks' => 'Sebutkan dua nama barangnya ya, misalnya: bandingkan ulasan Sepatu Runner X dan Sepatu Trail Pro. Nanti saya ringkas kelebihan dan kekurangannya dari ulasan asli pembeli.',
                    'produk' => collect()];
            }
            $bagian = $dua->map(function ($x) {
                $ulasan = $x->reviews->sortByDesc('created_at')->values();
                if ($ulasan->isEmpty()) {
                    return $x->name . ' (' . $this->rp($x->price) . ' di ' . $x->store->name
                        . ') belum punya ulasan, jadi kelebihan dan kekurangannya belum bisa saya ringkas tanpa mengarang.';
                }
                $positif = $ulasan->where('rating', '>=', 4)->first();
                $negatif = $ulasan->where('rating', '<=', 3)->first();
                return $x->name . ' (' . $this->rp($x->price) . ' di ' . $x->store->name . ') rating '
                    . number_format($ulasan->avg('rating'), 1, ',', '.') . ' dari ' . $ulasan->count() . ' ulasan. Kelebihan menurut pembeli: '
                    . ($positif ? '"' . $positif->body . '" (' . $positif->rating . ' bintang)' : 'belum ada ulasan positif tercatat')
                    . '. Kekurangan menurut pembeli: '
                    . ($negatif ? '"' . $negatif->body . '" (' . $negatif->rating . ' bintang)' : 'belum ada ulasan negatif tercatat') . '.';
            })->implode(' ');
            $berulasan = $dua->filter(fn ($x) => $x->reviews->isNotEmpty());
            $kesimpulan = $berulasan->count() === 2
                ? ' Dari ulasan asli, rating lebih tinggi ' . $berulasan->sortByDesc(fn ($x) => $x->reviews->avg('rating'))->first()->name
                    . ', harga lebih murah ' . $dua->sortBy('price')->first()->name . '.'
                : ' Kesimpulan ulasan belum adil karena baru satu yang punya ulasan, harga lebih murah '
                    . $dua->sortBy('price')->first()->name . '.';
            return ['teks' => 'Perbandingan dari ulasan asli. ' . $bagian . $kesimpulan, 'produk' => $dua];
        }

        // 1. Negosiasi pintar: tawaran wajar disusun dari harga katalog dan
        // anggaranmu saja, lalu nego dimulai ke agen toko sesudah izinmu.
        // Harga lantai tidak dibaca, agen toko tetap di pagar pemilik.
        $mintaNegoPintar = preg_match('/(nego|tawar).*(pintar|otomatis|buatkan|mulai|susun|tawaran)|buatkan tawaran|susun tawaran|mulai nego|negoin|tawarin/', $p)
            || (preg_match('/\b(tawar|nego)\b/', $p) && $anggaran);
        if ($mintaNegoPintar) {
            if (! $user) return ['teks' => 'Masuk dulu ya, sesudah itu saya bisa menyusun tawaran dan memulai nego ke agen toko untuk akunmu.', 'produk' => collect()];
            $produk = $cariDisebut();
            if (! $produk && $anggaran) {
                $kata = array_values(array_filter(preg_split('/[^a-z0-9]+/', $p), fn ($w) => strlen($w) >= 4
                    && ! in_array($w, ['nego', 'tawar', 'pintar', 'mulai', 'buatkan', 'susun', 'tawaran', 'anggaran', 'ribu', 'juta', 'tolong', 'barang', 'produk'], true)));
                $produk = $semuaProduk()->where('negotiable', true)->where('stock', '>', 0)
                    ->filter(fn ($x) => collect($kata)->contains(fn ($w) =>
                        str_contains(strtolower($x->name . ' ' . $x->description . ' ' . ($x->store->category ?? '')), $w)))
                    ->sortBy(fn ($x) => abs($x->price - $anggaran))->first();
            }
            if (! $produk) {
                return ['teks' => 'Sebut nama barangnya dan anggarannya ya, misalnya: nego pintar Sepatu Runner X anggaran 200 ribu. Nanti saya susunkan tawaran wajar dari harga katalog lalu saya mulai nego ke agen tokonya sesudah izinmu.',
                    'produk' => collect()];
            }
            if ($user && $user->pemilikToko($produk->store_id)) {
                return ['teks' => $produk->name . ' adalah produk toko kamu sendiri, jadi nego tidak saya mulai. Kelola harga dan pagar nego dari katalog penjual.',
                    'produk' => collect([$produk])];
            }
            if (! $produk->negotiable) {
                return ['teks' => $produk->name . ' di ' . $produk->store->name . ' harganya pas ' . $this->rp($produk->price)
                    . ', jadi tidak bisa ditawar. Mau saya carikan barang mirip yang bisa nego?', 'produk' => collect([$produk])];
            }
            if ($produk->stock < 1) {
                return ['teks' => $produk->name . ' stoknya sedang habis, jadi nego belum bisa dimulai. Perintah saya: kabari kalau ' . $produk->name . ' stok kembali.',
                    'produk' => collect([$produk])];
            }
            $sekelas = $semuaProduk()->filter(fn ($x) => ($x->store->category ?? '') === ($produk->store->category ?? ''))
                ->pluck('price')->sort()->values();
            $median = $sekelas->isNotEmpty() ? (int) $sekelas[intdiv($sekelas->count(), 2)] : $produk->price;
            $dasar = $anggaran && $anggaran < $produk->price ? $anggaran : (int) round($produk->price * 0.85);
            $tawaran = max(1000, (int) (round(min($dasar, $produk->price - 1000) / 1000) * 1000));
            $conv = \App\Models\Conversation::create(['store_id' => $produk->store_id, 'user_id' => $user->id,
                'buyer_name' => $user->name, 'product_id' => $produk->id, 'status' => 'agent']);
            $balasan = app(\App\Services\Agent\AgentService::class)->handle($conv,
                'Halo, saya tertarik ' . $produk->name . ' seharga ' . $this->rp($produk->price)
                . '. Saya tawar ' . $this->rp($tawaran) . ', bisa?');
            return ['teks' => 'Tawaran wajar yang saya susun dari harga katalog ' . $this->rp($produk->price)
                . ' (median barang sekelas ' . $this->rp($median) . ($anggaran ? ', anggaranmu ' . $this->rp($anggaran) : '')
                . ') adalah ' . $this->rp($tawaran) . ' untuk ' . $produk->name . ' di ' . $produk->store->name
                . '. Nego sudah saya mulai ke agen toko, balasannya: "' . $balasan->body . '" Lanjutkan di chat nego /toko/chat/'
                . $conv->id . '. Agen toko tetap bernegosiasi di dalam pagar pemilik, tawaran di bawah batas harga terendah diteruskan ke pemilik untuk diputuskan.',
                'produk' => collect([$produk])];
        }
        return null;
    }

    /** Aksi pembeli dari chat: beli lagi, nego, rekomendasi personal, bandingkan, lacak, ulasan. */
    /**
     * Isi keranjang terpilih yang benar benar bisa dibeli, sama seperti
     * checkout: produk dan toko aktif, stok ada, qty dijepit ke stok.
     * Barang yang tidak dicentang tidak ikut hitungan kupon/ringkasan.
     */
    private function isiKeranjangAsisten() {
        $pilih = session('cart_pilih');
        return collect(session('cart', []))->map(function ($qty, $id) use ($pilih) {
            if ($pilih !== null && ! in_array((int) $id, array_map('intval', (array) $pilih), true)) return null;
            $x = Product::with('store')->find($id);
            if (! $x || ! $x->is_active || $x->archived_at || ! $x->store?->is_active || $x->stock < 1) return null;
            $qty = max(1, min((int) $qty, (int) $x->stock));
            return ['produk' => $x, 'qty' => $qty, 'total' => $x->price * $qty];
        })->filter()->values();
    }

    private function aksiPembeli(string $pesan): ?array {
        $p = strtolower($pesan);
        $user = auth()->user();
        $cariProduk = fn () => Product::with('store')->publik()->where('stock', '>', 0)->get()
            ->sortByDesc(fn ($x) => strlen($x->name))
            ->first(fn ($x) => str_contains($p, strtolower($x->name))
                || collect(explode(' ', strtolower($x->name)))->filter(fn ($w) => strlen($w) > 3)
                    ->every(fn ($w) => str_contains($p, $w)));


        // Pembantu bersama fitur 8, 9, dan 11. Angka selalu dari katalog server.
        $anggaranDariPesan = function () use ($p) {
            if (preg_match('/(\d+(?:[.,]\d+)?)\s*(juta|jt|ribu|rb|k)\b/', $p, $m)) {
                $angka = (float) str_replace(',', '.', $m[1]);
                return (int) ($angka * (in_array($m[2], ['juta', 'jt'], true) ? 1000000 : 1000));
            }
            if (preg_match('/rp\.?\s*([\d.]+)/', $p, $m)) return (int) str_replace('.', '', $m[1]);
            if (preg_match('/(?:di bawah|dibawah|maksimal|maks|budget|anggaran|senilai|seharga)\s*(?:rp\.?\s*)?([\d.]{4,})/', $p, $m)) {
                return (int) str_replace('.', '', $m[1]);
            }
            return null;
        };
        // Seperti cariProduk, tetapi stok habis tetap ketemu supaya peringatan stok dan ongkir bisa dijawab.
        $cariProdukLonggar = function () use ($p) {
            $semua = Product::with('store')->where('is_active', true)->whereNull('archived_at')->get()
                ->filter(fn ($x) => $x->store && $x->store->is_active)->values();
            $persis = $semua->sortByDesc(fn ($x) => strlen($x->name))->first(function ($x) use ($p) {
                if (str_contains($p, strtolower($x->name))) return true;
                $kata = collect(explode(' ', strtolower($x->name)))->filter(fn ($w) => strlen($w) > 3);
                return $kata->isNotEmpty() && $kata->every(fn ($w) => str_contains($p, $w));
            });
            if ($persis) return $persis;
            $umum = ['sepatu', 'baju', 'kaos', 'tas', 'produk', 'barang', 'jaket', 'celana', 'kemeja'];
            $skor = $semua->map(function ($x) use ($p, $umum) {
                $kata = collect(preg_split('/[^a-z0-9]+/', strtolower($x->name)))
                    ->filter(fn ($w) => strlen($w) >= 4 && ! in_array($w, $umum, true));
                return ['produk' => $x, 'cocok' => $kata->filter(fn ($w) => str_contains($p, $w))->count()];
            })->filter(fn ($x) => $x['cocok'] > 0)->sortByDesc('cocok')->values();
            if ($skor->count() === 1) return $skor->first()['produk'];
            if ($skor->count() > 1 && $skor[0]['cocok'] > $skor[1]['cocok']) return $skor[0]['produk'];
            return null;
        };

        // Batal pesanan belum dibayar: hanya pesanan akun sendiri status
        // Menunggu pembayaran, stok dikembalikan seperti tombol Batalkan.
        if (preg_match('/(batalkan|batalin|cancel).*(pesanan|order|checkout)|pesanan.*(batalkan|dibatalkan)/', $p)) {
            if (! $user) return ['teks' => 'Masuk dulu ya, sesudah itu saya bisa membatalkan pesanan belum dibayar dari akunmu.', 'produk' => collect()];
            $pesananSaya = Order::with(['product', 'store'])->where('user_id', $user->id)->latest()->get();
            $target = null;
            if (preg_match('/#(\d+)/', $p, $m)) {
                $target = $pesananSaya->firstWhere('id', (int) $m[1]);
                if (! $target) return ['teks' => 'Pesanan #' . $m[1] . ' tidak ketemu di akunmu, jadi tidak ada yang saya batalkan.', 'produk' => collect()];
            } else {
                $produkDisebut = $cariProdukLonggar();
                $target = $produkDisebut
                    ? $pesananSaya->first(fn ($o) => $o->product_id === $produkDisebut->id && $o->status === 'created')
                        ?? $pesananSaya->first(fn ($o) => $o->product_id === $produkDisebut->id)
                    : $pesananSaya->firstWhere('status', 'created');
            }
            if (! $target) {
                return ['teks' => 'Tidak ada pesanan Menunggu pembayaran di akunmu yang bisa dibatalkan. Pesanan yang sudah dibayar tidak bisa dibatalkan lewat saya, hubungi toko lewat chat komplain di Detail pesanan ya.', 'produk' => collect()];
            }
            if ($user->pemilikToko($target->store_id)) {
                return ['teks' => 'Pesanan #' . $target->id . ' berasal dari toko kamu sendiri, jadi tidak saya batalkan lewat Asisten Belanja.',
                    'produk' => collect()];
            }
            if ($target->status !== 'created') {
                return ['teks' => 'Pesanan #' . $target->id . ' (' . ($target->product->name ?? 'Produk') . ') statusnya '
                    . \App\Support\StatusPesanan::labelPesanan($target)
                    . ', jadi tidak bisa saya batalkan. Yang bisa dibatalkan hanya yang masih Menunggu pembayaran.', 'produk' => collect()];
            }
            $dibatalkan = \Illuminate\Support\Facades\DB::transaction(function () use ($target, $user) {
                $o = Order::whereKey($target->id)->lockForUpdate()->first();
                if (! $o || $o->user_id !== $user->id || $o->status !== 'created') return false;
                // Pagar sama dengan tombol batal: QRIS berbukti tidak batal sepihak.
                if ($o->payment_method === 'qris_manual' && ($o->payment_proof_path
                    || in_array($o->payment_status, ['menunggu_verifikasi', 'terverifikasi', 'ditolak'], true))) return false;
                $o->update(['status' => 'cancelled']);
                \App\Support\KuponPromo::pulihkanKuota($o);
                $produk = $o->product_id ? Product::whereKey($o->product_id)->lockForUpdate()->first() : null;
                if ($produk) {
                    $produk->increment('stock', $o->qty);
                    $produk->decrement('sold_count', min($o->qty, max(0, $produk->sold_count)));
                }
                return true;
            });
            if (! $dibatalkan) {
                return ['teks' => 'Pesanan #' . $target->id . ' sudah berubah status, jadi tidak saya batalkan. Cek menu Pesanan untuk status terbarunya.', 'produk' => collect()];
            }
            return ['teks' => 'Pesanan #' . $target->id . ' (' . ($target->product->name ?? 'Produk') . ' x' . $target->qty
                . ' di ' . ($target->store->name ?? 'toko') . ', ' . $this->rp($target->final_price)
                . ') sudah saya batalkan dan stoknya dikembalikan ke toko.', 'produk' => collect()];
        }

        // Wishlist lewat asisten: lihat, tambah, hapus, hanya akun sendiri.
        if (preg_match('/wishlist|daftar keinginan|daftar favorit/', $p)) {
            if (! $user) return ['teks' => 'Masuk dulu ya, sesudah itu saya bisa mengelola wishlist akunmu.', 'produk' => collect()];
            $mauHapus = preg_match('/hapus|keluarkan|buang/', $p);
            $mauTambah = preg_match('/tambah|masukkan|simpan|taruh/', $p);
            if ($mauHapus || $mauTambah) {
                $produk = $cariProdukLonggar();
                if (! $produk) return ['teks' => 'Sebut nama produknya yang persis seperti di katalog ya, misalnya: '
                    . ($mauHapus ? 'hapus Sepatu Runner X dari wishlist.' : 'tambah Sepatu Runner X ke wishlist.'), 'produk' => collect()];
                if ($user->pemilikToko($produk->store_id)) {
                    \App\Models\Wishlist::where('user_id', $user->id)->where('product_id', $produk->id)->delete();
                    return ['teks' => $produk->name . ' adalah produk toko kamu sendiri, jadi tidak saya masukkan ke wishlist.',
                        'produk' => collect([$produk])];
                }
                if ($mauHapus) {
                    $terhapus = \App\Models\Wishlist::where('user_id', $user->id)->where('product_id', $produk->id)->delete();
                    return ['teks' => $terhapus
                        ? $produk->name . ' sudah saya hapus dari wishlistmu.'
                        : $produk->name . ' memang belum ada di wishlistmu, jadi tidak ada yang dihapus.',
                        'produk' => collect([$produk])];
                }
                \App\Models\Wishlist::firstOrCreate(['user_id' => $user->id, 'product_id' => $produk->id]);
                return ['teks' => $produk->name . ' sudah masuk wishlistmu. Buka menu Wishlist untuk melihatnya, atau perintah saya: lihat wishlistku.',
                    'produk' => collect([$produk])];
            }
            $isi = \App\Models\Wishlist::with('product.store')->where('user_id', $user->id)->latest()->get()
                ->filter(fn ($w) => $w->product && $w->product->is_active && ! $w->product->archived_at
                    && $w->product->store?->is_active && ! $user->pemilikToko($w->product->store_id))->values();
            if ($isi->isEmpty()) return ['teks' => 'Wishlistmu masih kosong. Perintah saya misalnya: tambah Sepatu Runner X ke wishlist.', 'produk' => collect()];
            $baris = $isi->map(fn ($w) => $w->product->name . ' ' . $this->rp($w->product->price)
                . ' di ' . ($w->product->store->name ?? 'toko'))->implode('. ');
            return ['teks' => 'Wishlistmu ada ' . $isi->count() . ' produk: ' . $baris . '. Ketuk kartunya untuk detail atau nego.',
                'produk' => $isi->map(fn ($w) => $w->product)->values()];
        }

        // Kupon promo: pilihkan kupon aktif terbaik untuk isi keranjang dari
        // data server, simpan pilihannya supaya form checkout terisi sendiri.
        // Pembayaran tetap ditekan manusia.
        if (preg_match('/kupon|pakai promo|promo.*checkout|checkout.*promo/', $p)) {
            $isiKeranjang = $this->isiKeranjangAsisten();
            if ($isiKeranjang->isEmpty()) {
                $tokoPernah = $user ? Order::where('user_id', $user->id)->pluck('store_id')->unique() : collect();
                $kuponPernah = $tokoPernah->isNotEmpty()
                    ? \App\Models\Kupon::with('store')->berlaku()->whereIn('store_id', $tokoPernah)->get()
                    : collect();
                if ($kuponPernah->isNotEmpty()) {
                    $baris = $kuponPernah->filter(fn ($k) => \App\Support\KuponPromo::targetCocok($k, $user?->id)[0])->map(fn ($k) => $k->kode . ' (' . $k->jenisLabel() . ') di ' . $k->store->name)->implode(', ');
                    return ['teks' => 'Keranjangmu masih kosong, jadi belum ada kupon yang bisa saya pasangkan. Dari toko yang pernah kamu beli ada kupon aktif: '
                        . $baris . '. Isi keranjang dulu, nanti saya pilihkan yang potongannya paling besar.', 'produk' => collect()];
                }
                return ['teks' => 'Keranjangmu masih kosong, jadi belum ada kupon yang bisa saya pasangkan. Isi keranjang dulu, nanti saya cek kupon aktif dari toko di keranjangmu.', 'produk' => collect()];
            }
            $itemsKupon = $isiKeranjang->map(fn ($it) => ['product' => $it['produk'], 'qty' => (int) $it['qty'], 'total' => (int) $it['total']])->all();
            $tokoDiKeranjang = $isiKeranjang->map(fn ($it) => $it['produk']->store_id)->unique();
            $kuponAktif = \App\Models\Kupon::with(['store', 'product'])->berlaku()
                ->whereIn('store_id', $tokoDiKeranjang)->get()
                ->map(function ($k) use ($itemsKupon, $user) {
                    $toko = $k->store;
                    $utama = $user ? \App\Models\Alamat::where('user_id', $user->id)->orderByDesc('utama')->first() : null;
                    $ongkir = \App\Support\OngkirToko::hitung($toko,
                        collect($itemsKupon)->filter(fn ($it) => (int) $it['product']->store_id === (int) $toko->id)->values()->all(),
                        $utama?->kota ?? $user?->city, $utama?->provinsi)['fee'];
                    $cek = \App\Support\KuponPromo::evaluasi($k, $itemsKupon, $user?->id, $ongkir);
                    return ['kupon' => $k, 'diskon' => $cek['diskon'], 'ok' => $cek['ok']];
                })
                ->filter(fn ($x) => $x['ok'] && $x['diskon'] > 0)->sortByDesc('diskon')->values();
            if (preg_match('/kupon\s+([a-z0-9]{3,30})/', $p, $m) && ! in_array($m[1], ['promo', 'apa', 'yang', 'terbaik', 'untuk', 'checkout'], true)) {
                $kodeMinta = strtoupper($m[1]);
                $dipilih = $kuponAktif->first(fn ($x) => strtoupper($x['kupon']->kode) === $kodeMinta);
                if (! $dipilih) {
                    return ['teks' => 'Kupon ' . $kodeMinta . ' tidak berlaku untuk toko di keranjangmu atau sudah tidak aktif, jadi tidak saya pasangkan.'
                        . ($kuponAktif->isNotEmpty() ? ' Yang berlaku saat ini: '
                            . $kuponAktif->map(fn ($x) => $x['kupon']->kode . ' potongan ' . $this->rp($x['diskon']))->implode(', ') . '.' : ''),
                        'produk' => collect()];
                }
            } else {
                $dipilih = $kuponAktif->first();
            }
            if (! $dipilih) {
                return ['teks' => 'Belum ada kupon promo aktif dari toko di keranjangmu saat ini, jadi tidak ada potongan yang bisa saya pasangkan. Harga barangmu tetap dari katalog, coba nego ke agen toko untuk hemat.', 'produk' => collect()];
            }
            \App\Models\KuponEvent::catat($dipilih['kupon'], 'klaim', $user?->id, (int) $dipilih['diskon']);
            session(['kupon_pilihan' => $dipilih['kupon']->kode, 'kupon_pilihan_id' => $dipilih['kupon']->id, 'kupon_sumber' => 'asisten']);
            return ['teks' => 'Kupon ' . $dipilih['kupon']->kode . ' dari ' . $dipilih['kupon']->store->name
                . ' sudah saya pasangkan, potongannya sekitar ' . $this->rp($dipilih['diskon'])
                . ' dari barang toko itu di keranjangmu. Kode itu akan terisi sendiri di form checkout, angka finalnya dihitung server saat checkout dan pembayaran tetap kamu yang menekan.',
                'produk' => $isiKeranjang->map(fn ($it) => $it['produk'])->values()];
        }

        // 8. Paket hemat: susun kombinasi 2 sampai 4 produk aktif dalam anggaran.
        $mintaPaket = (preg_match('/\bpaket\b/', $p)
                && preg_match('/hemat|buatkan|buat|susun|rakit|di bawah|dibawah|anggaran|budget|maksimal|juta|ribu|\d\s*(rb|jt)\b|rp\.?\s*\d|belanja|kombinasi/', $p))
            || preg_match('/\b(bundle|bundling)\b/', $p)
            || preg_match('/kombinasi.*(ribu|juta|anggaran|budget)|susun.*barang.*(ribu|juta)/', $p)
            || preg_match('/paket.*lintas toko|lintas toko.*(ribu|juta|anggaran)/', $p);
        if ($mintaPaket) {
            $anggaran = $anggaranDariPesan();
            if (! $anggaran) {
                return ['teks' => 'Bisa, sebut anggarannya ya, misalnya: buatkan paket di bawah 300 ribu, atau paket hemat 200rb. Nanti saya susunkan kombinasi barang yang totalnya tidak lewat anggaran itu.',
                    'produk' => collect()];
            }
            $tersedia = Product::with('store')->where('is_active', true)->whereNull('archived_at')->where('stock', '>', 0)
                ->whereHas('store', fn ($q) => $q->where('is_active', true))->get();
            $kataPaket = array_values(array_filter(preg_split('/[^a-z0-9]+/', $p), fn ($w) => strlen($w) >= 4
                && ! in_array($w, ['paket', 'hemat', 'buatkan', 'buat', 'susun', 'bawah', 'anggaran', 'budget', 'ribu', 'juta', 'tolong', 'barang', 'produk', 'belanja', 'kombinasi', 'bundle', 'bundling'], true)));
            $cocokKata = fn ($x) => collect($kataPaket)->contains(fn ($w) =>
                str_contains(strtolower($x->name . ' ' . $x->description . ' ' . ($x->store->category ?? '')), $w));
            $kandidat = $tersedia->where('price', '<', $anggaran)->values();
            $lintasToko = (bool) preg_match('/lintas toko/', $p);
            $susunGreedy = function ($urut) use ($anggaran, $lintasToko) {
                $terpilih = collect(); $sisa = $anggaran;
                $termurahLain = fn ($id) => $urut->where('id', '!=', $id)->min('price');
                foreach ([true, false] as $bedaKategori) {
                    foreach ($urut as $x) {
                        if ($terpilih->count() >= 4 || $terpilih->contains('id', $x->id)) continue;
                        if ($bedaKategori && $lintasToko && $terpilih->contains(fn ($y) => $y->store_id === $x->store_id)) continue;
                        if ($bedaKategori && ! $lintasToko && $terpilih->contains(fn ($y) => ($y->store->category ?? '') === ($x->store->category ?? ''))) continue;
                        if ($x->price > $sisa) continue;
                        // Barang pertama jangan menghabiskan anggaran, sisakan untuk barang kedua.
                        if ($terpilih->isEmpty() && $sisa - $x->price < (int) $termurahLain($x->id)) continue;
                        $terpilih->push($x); $sisa -= $x->price;
                    }
                }
                return $terpilih;
            };
            $mahalDulu = $kandidat->sortBy(fn ($x) => [$cocokKata($x) ? 0 : 1, -$x->price, -$x->sold_count])->values();
            $murahDulu = $kandidat->sortBy(fn ($x) => [$cocokKata($x) ? 0 : 1, $x->price, -$x->sold_count])->values();
            $paketA = $susunGreedy($mahalDulu);
            $paketB = $susunGreedy($murahDulu);
            $paket = $paketA->count() >= 2 && $paketA->sum('price') >= $paketB->sum('price') ? $paketA
                : ($paketB->count() >= 2 ? $paketB : $paketA);
            if ($paket->count() < 2) {
                $duaTermurah = $tersedia->sortBy('price')->take(2)->values();
                if ($duaTermurah->count() < 2) {
                    return ['teks' => 'Katalog yang stoknya tersedia saat ini belum cukup untuk paket isi 2 barang, jadi saya tidak mau menyusun paket asal. Coba lagi nanti atau sebut jenis barangnya, saya carikan satu dulu.',
                        'produk' => collect()];
                }
                return ['teks' => 'Anggaran ' . $this->rp($anggaran) . ' belum cukup untuk paket isi 2 barang dari katalog saat ini. Dua barang termurah yang tersedia totalnya '
                    . $this->rp((int) $duaTermurah->sum('price')) . ', yaitu ' . $duaTermurah[0]->name . ' ' . $this->rp($duaTermurah[0]->price)
                    . ' dan ' . $duaTermurah[1]->name . ' ' . $this->rp($duaTermurah[1]->price)
                    . '. Naikkan anggarannya ke sekitar itu, nanti saya susunkan lagi.',
                    'produk' => collect()];
            }
            $totalPaket = (int) $paket->sum('price');
            $baris = $paket->map(fn ($x) => $x->name . ' seharga ' . $this->rp($x->price) . ' di ' . $x->store->name
                . ($x->store->category ? ' (' . $x->store->category . ')' : ''))->implode('. ');
            $jumlahToko = $paket->pluck('store_id')->unique()->count();
            return ['teks' => 'Paket hemat' . ($lintasToko ? ' lintas ' . $jumlahToko . ' toko' : '') . ' di bawah ' . $this->rp($anggaran) . ' yang bisa saya susun dari katalog saat ini: ' . $baris
                . '. Totalnya ' . $this->rp($totalPaket) . ', sisa anggaranmu ' . $this->rp($anggaran - $totalPaket)
                . '. Ketuk kartunya untuk detail atau nego, pembayaran tetap kamu yang menyelesaikan saat checkout.',
                'produk' => $paket->values()];
        }

        // 9. Peringatan turun harga atau stok kembali, disimpan per akun.
        $mintaPeringatan = preg_match('/kabari|kabarin|beri tahu|beritahu|kasih tahu|kasihtau|ingatkan|ingetin|pantau|awasi|notifikasi|info(?:kan)? (?:kalau|bila|jika)|\balert\b/', $p)
            && preg_match('/turun harga|harga turun|harga.*turun|lebih murah|diskon|promo|stok|restock|tersedia lagi|ready lagi|kembali tersedia|barang.*kembali|pantau|awasi/', $p);
        if ($mintaPeringatan) {
            if (! $user) {
                return ['teks' => 'Masuk dulu ya, sesudah itu saya bisa menyimpan peringatan turun harga atau stok kembali untuk akunmu dan mengabarimu saat halaman dibuka.',
                    'produk' => collect()];
            }
            $produk = $cariProdukLonggar();
            if (! $produk && trim($p) === 'pantau harga') {
                return ['teks' => 'Bisa. Sebut produknya dan targetnya, misalnya: pantau harga Sepatu Runner X turun 10 persen, atau pantau harga Sepatu Runner X target 225 ribu. Kamu juga bisa ketuk Pantau Harga di kartu produk.',
                    'produk' => collect()];
            }
            if (! $produk) {
                $kataPesan = array_filter(preg_split('/[^a-z0-9]+/', $p), fn ($w) => strlen($w) >= 4);
                $mirip = Product::publik()->get()
                    ->filter(fn ($x) => collect($kataPesan)->contains(fn ($w) => str_contains(strtolower($x->name), $w)))
                    ->take(3)->pluck('name')->implode(', ');
                return ['teks' => 'Produknya belum ketemu di katalog, jadi peringatannya belum saya simpan. Sebut nama produknya yang persis seperti di katalog ya, misalnya: kabari kalau Sepatu Runner X turun harga.'
                    . ($mirip ? ' Yang namanya mirip: ' . $mirip . '.' : ''),
                    'produk' => collect()];
            }
            if ($user->pemilikToko($produk->store_id)) {
                \App\Models\PeringatanProduk::where('user_id', $user->id)->where('product_id', $produk->id)->delete();
                return ['teks' => $produk->name . ' adalah produk toko kamu sendiri, jadi peringatan pembeli tidak saya simpan. Pantau stok dan harga dari katalog penjual.',
                    'produk' => collect([$produk])];
            }
            if (preg_match('/berhenti|stop|matikan|hapus.*pantau/', $p)) {
                $pantau = \App\Support\PantauHarga::untukProduk($user, $produk);
                if ($pantau) \App\Support\PantauHarga::berhenti($user, $pantau);
                return ['teks' => 'Pantauan harga ' . $produk->name . ' sudah dihentikan.', 'produk' => collect([$produk])];
            }
            $jenis = [];
            if (preg_match('/stok|restock|tersedia lagi|ready lagi|kembali tersedia|barang.*kembali/', $p)) $jenis[] = 'stok';
            if (preg_match('/turun harga|harga turun|harga.*turun|lebih murah|diskon|promo|pantau harga/', $p)) $jenis[] = 'harga';
            if ($jenis === []) $jenis[] = 'harga';
            $persen = 10; $target = null;
            if (preg_match('/\b(5|10|15)\s*(%|persen)\b/', $p, $m)) $persen = (int) $m[1];
            if (preg_match('/target(?:nya)?\s*(?:rp\s*)?([\d.]+)\s*(ribu|rb|k|juta|jt)?\b/', $p, $m)) {
                $target = (int) str_replace('.', '', $m[1]);
                if (in_array($m[2] ?? '', ['ribu', 'rb', 'k'], true)) $target *= 1000;
                if (in_array($m[2] ?? '', ['juta', 'jt'], true)) $target *= 1000000;
                $persen = null;
            }
            try {
                if (in_array('harga', $jenis, true)) {
                    \App\Support\PantauHarga::simpan($user, $produk,
                        $target ?? \App\Support\PantauHarga::targetPersen((int) $produk->price, $persen), $persen);
                }
                if (in_array('stok', $jenis, true)) {
                    \App\Models\PeringatanProduk::updateOrCreate(
                        ['user_id' => $user->id, 'product_id' => $produk->id, 'jenis' => 'stok'],
                        ['harga_awal' => $produk->price, 'stok_awal' => $produk->stock, 'aktif' => true,
                            'berlaku_sampai' => now()->addDays(30)]);
                }
            } catch (\DomainException $e) {
                return ['teks' => $e->getMessage(), 'produk' => collect([$produk])];
            } catch (\Throwable) {
                return ['teks' => 'Maaf, Pantau Harga untuk ' . $produk->name . ' belum bisa saya simpan saat ini, jadi belum tercatat. Coba lagi sebentar lagi ya.',
                    'produk' => collect([$produk])];
            }
            $targetTampil = $target ?? \App\Support\PantauHarga::targetPersen((int) $produk->price, $persen);
            $labelJenis = collect($jenis)->map(fn ($j) => $j === 'stok' ? 'stoknya kembali' : 'harganya mencapai ' . $this->rp($targetTampil) . ' atau lebih rendah')->implode(' atau ');
            return ['teks' => 'Siap, Pantau Harga ' . $produk->name . ' aktif untuk akunmu. Saya kabari sekali kalau ' . $labelJenis . '.'
                . ' Harga sekarang ' . $this->rp($produk->price) . ' di ' . $produk->store->name
                . ', stok ' . $produk->stock . ' pcs. Harga katalog, kupon yang layak, dan deal nego milikmu dicek berkala selama 30 hari.',
                'produk' => collect([$produk])];
        }

        // 11. Tanya ongkir dan estimasi tiba, jelas berlabel perkiraan demo.
        $mintaOngkir = preg_match('/ongkir|ongkos kirim|biaya kirim|biaya pengiriman/', $p)
            || (preg_match('/kirim|pengiriman/', $p) && preg_match('/berapa lama|sampai kapan|berapa biayanya|biayanya berapa/', $p));
        if ($mintaOngkir) {
            $normalKota = fn ($kota) => trim(preg_replace('/^(kota|kabupaten|kab\.?)\s+/', '', strtolower(trim((string) $kota))));
            $kotaTujuan = null; $sumberTujuan = null;
            if (preg_match('/(?:dikirim ke|kirim ke|pengiriman ke|ongkir ke|tujuan(?:nya)?(?: ke)?|alamat(?:nya)? di|ke kota|ke kabupaten|ke)\s+([a-z][a-z ]*?)(?=\s+(?:berapa|kapan|sampai|biaya|ongkir|ongkos|ya|dong|kak|min|admin)\b|[?.!,]|$)/', $p, $m)) {
                $calon = trim(preg_replace('/^(kota|kabupaten)\s+/', '', trim($m[1])));
                $calon = trim(preg_replace('/\s+(saya|aku|rumahku|alamatku)$/', '', $calon));
                if (strlen($calon) >= 3 && ! in_array($calon, ['alamatku', 'rumahku', 'rumah', 'sini', 'saya', 'aku', 'keranjang', 'alamat saya', 'rumah saya'], true)) {
                    $kotaTujuan = ucwords($calon); $sumberTujuan = 'yang kamu sebut';
                }
            }
            $kotaDikenal = Store::where('is_active', true)->pluck('city')->filter()->unique()
                ->sortByDesc(fn ($kota) => strlen($kota))->values();
            if (! $kotaTujuan) {
                foreach ($kotaDikenal as $kota) {
                    if (str_contains($p, strtolower($kota)) && ! str_contains($p, 'dari ' . strtolower($kota))) {
                        $kotaTujuan = $kota; $sumberTujuan = 'yang kamu sebut'; break;
                    }
                }
            }
            if (! $kotaTujuan && $user && \App\Support\IzinAsisten::boleh($this->izin(), 'ai_alamat_ongkir')) {
                $pref = is_array($user->preferences ?? null) ? $user->preferences : [];
                $kotaTujuan = $user->city ?: ($pref['city'] ?? $pref['kota'] ?? $pref['alamat_kota'] ?? null);
                if ($kotaTujuan) $sumberTujuan = 'dari kota alamat akunmu';
                if (! $kotaTujuan && class_exists(\App\Models\Alamat::class)) {
                    try {
                        $kotaTujuan = \App\Models\Alamat::where('user_id', $user->id)
                            ->orderByDesc('utama')->value('kota');
                        if ($kotaTujuan) $sumberTujuan = 'dari alamat utama akunmu';
                    } catch (\Throwable) {
                        $kotaTujuan = null;
                    }
                }
                if (! $kotaTujuan && ! empty($user->address)) {
                    foreach ($kotaDikenal as $kota) {
                        if (str_contains(strtolower($user->address), strtolower($kota))) {
                            $kotaTujuan = $kota; $sumberTujuan = 'dari alamat akunmu'; break;
                        }
                    }
                }
            }
            $produkOngkir = collect(); $tokoOngkir = collect();
            $produkDisebut = $cariProdukLonggar();
            if ($produkDisebut) {
                $produkOngkir = collect([$produkDisebut]);
                $tokoOngkir = collect([$produkDisebut->store]);
            } elseif (session('cart', [])) {
                $produkOngkir = collect(session('cart', []))->keys()
                    ->map(fn ($id) => Product::with('store')->find($id))->filter()->values();
                $tokoOngkir = $produkOngkir->pluck('store')->filter()->unique('id')->values();
            } elseif ($user) {
                $terakhir = Order::with(['product', 'store'])->where('user_id', $user->id)->latest()->first();
                if ($terakhir && $terakhir->store) {
                    $tokoOngkir = collect([$terakhir->store]);
                    if ($terakhir->product) $produkOngkir = collect([$terakhir->product]);
                }
            }
            if ($tokoOngkir->isEmpty()) {
                $semuaToko = Store::where('is_active', true)->get();
                if ($semuaToko->isEmpty()) {
                    return ['teks' => 'Belum ada toko yang buka, jadi ongkirnya belum bisa saya perkirakan. Coba lagi nanti ya.', 'produk' => collect()];
                }
                return ['teks' => 'Perkiraan demo: ongkir dalam kota mulai ' . $this->rp((int) $semuaToko->min('shipping_local_fee'))
                    . ' sampai ' . $this->rp((int) $semuaToko->max('shipping_local_fee'))
                    . ', luar kota mulai ' . $this->rp((int) $semuaToko->min('shipping_outside_fee'))
                    . ' sampai ' . $this->rp((int) $semuaToko->max('shipping_outside_fee'))
                    . ', tergantung toko yang kamu pilih' . ($kotaTujuan ? ' untuk tujuan ' . $kotaTujuan : '')
                    . '. Estimasi tiba perkiraan demo 1 sampai 2 hari bila sama kota dan 2 sampai 4 hari bila beda kota. '
                    . 'Sebut nama produknya atau isi keranjang dulu supaya saya hitung dari kota tokonya, angka finalnya dihitung saat checkout.',
                    'produk' => collect()];
            }
            if ($kotaTujuan) {
                $totalOngkir = 0; $baris = [];
                foreach ($tokoOngkir as $toko) {
                    $samaKota = $normalKota($kotaTujuan) === $normalKota($toko->city);
                    $itemsToko = $produkOngkir->filter(fn ($pr) => (int) $pr->store_id === (int) $toko->id)
                        ->map(fn ($pr) => ['product' => $pr, 'qty' => 1, 'total' => (int) $pr->price])->values()->all();
                    $utama = $user ? \App\Models\Alamat::where('user_id', $user->id)->orderByDesc('utama')->first() : null;
                    $hitung = \App\Support\OngkirToko::hitung($toko, $itemsToko, $kotaTujuan, $utama?->provinsi);
                    $fee = (int) $hitung['fee'];
                    $totalOngkir += $fee;
                    $baris[] = 'dari ' . $toko->name . ' di ' . $toko->city . ' ke ' . $kotaTujuan . ' sekitar ' . $this->rp($fee)
                        . ' (' . $hitung['label'] . ')'
                        . ', estimasi tiba ' . ($samaKota ? '1 sampai 2 hari karena sama kota' : '2 sampai 4 hari karena beda kota');
                }
                return ['teks' => 'Perkiraan demo, ongkirnya ' . implode('. Ongkir ', $baris) . '.'
                    . ($tokoOngkir->count() > 1 ? ' Total perkiraan ongkir semua toko ' . $this->rp($totalOngkir) . '.' : '')
                    . ' Tujuan ' . $kotaTujuan . ' saya ambil ' . $sumberTujuan
                    . '. Angka finalnya dihitung saat checkout dari kota toko ke alamatmu, pembayaran tetap kamu selesaikan sendiri.',
                    'produk' => $produkOngkir];
            }
            $baris = $tokoOngkir->map(fn ($toko) => 'dari ' . $toko->name . ' di ' . $toko->city . ': '
                . lcfirst(\App\Support\OngkirToko::ringkasanTeks($toko))
                . ' Estimasi tiba 1 sampai 2 hari bila tujuanmu sama kota, atau 2 sampai 4 hari bila beda kota')->implode(' Ongkir ');
            return ['teks' => 'Perkiraan demo, ongkirnya ' . $baris
                . '. Saya belum tahu kota tujuanmu, sebut saja misalnya: ongkir ke Rembang berapa sampai kapan, atau lengkapi kota alamatmu di menu Akun. Angka finalnya dihitung saat checkout.',
                'produk' => $produkOngkir];
        }

        // 7. Cari berdasarkan ulasan dan anggaran.
        if ((str_contains($p, 'ulasan') || str_contains($p, 'rating') || str_contains($p, 'review'))
            && preg_match('/(\d+)\s*(ribu|rb|juta|jt)/', $p, $m)) {
            $batas = (int) $m[1] * (str_starts_with($m[2], 'j') ? 1000000 : 1000);
            $produk = Product::with(['store', 'reviews'])->publik()->where('stock', '>', 0)
                ->where('price', '<=', $batas)->get()
                ->map(fn ($x) => ['produk' => $x, 'rata' => $x->reviews->avg('rating'), 'jumlah' => $x->reviews->count()])
                ->sortBy(fn ($x) => [$x['jumlah'] > 0 ? 0 : 1, -($x['rata'] ?? 0), -$x['jumlah'], $x['produk']->price])
                ->take(6)->values();
            if ($produk->isEmpty()) return ['teks' => 'Belum ada produk di bawah ' . $this->rp($batas) . ' yang stoknya tersedia. Naikkan anggarannya sedikit?', 'produk' => collect()];
            $baris = $produk->map(fn ($x) => $x['produk']->name . ' rating '
                . ($x['jumlah'] ? number_format($x['rata'], 1, ',', '.') . ' dari ' . $x['jumlah'] . ' ulasan' : 'belum ada ulasan')
                . ', ' . $this->rp($x['produk']->price) . ' di ' . $x['produk']->store->name)->implode('. ');
            return ['teks' => 'Di bawah ' . $this->rp($batas) . ', urutan ulasan terbaiknya: ' . $baris . '. Ketuk kartunya untuk detail atau nego.',
                'produk' => $produk->map(fn ($x) => $x['produk'])];
        }
        // 10. Asisten menyiapkan ringkasan checkout, pembayaran tetap manusia.
        if (str_contains($p, 'checkoutkan') || str_contains($p, 'siapkan checkout') || str_contains($p, 'ringkasan checkout')) {
            $isi = $this->isiKeranjangAsisten();
            if ($isi->isEmpty()) return ['teks' => 'Keranjangmu masih kosong atau belum ada barang yang dicentang, jadi belum ada yang bisa disiapkan. Mau saya carikan barang dulu?', 'produk' => collect()];
            $baris = []; $total = 0; $produk = collect();
            foreach ($isi as $it) {
                $x = $it['produk'];
                $total += $it['total']; $produk->push($x);
                $baris[] = $x->name . ' x' . $it['qty'] . ' dari ' . $x->store->name . ' seharga ' . $this->rp($it['total']);
            }
            return ['teks' => 'Ringkasan checkoutmu siap: ' . implode('. ', $baris) . '. Total barang ' . $this->rp($total)
                . ', ongkir dihitung saat checkout dari kota toko ke alamatmu. Saya tidak menekan bayar untukmu, buka menu Keranjang lalu tekan Checkout untuk menyelesaikan.',
                'produk' => $produk];
        }
        // 12. Asisten membaca ulasan produk tertentu dari data asli.
        if (str_contains($p, 'kata pembeli') || str_contains($p, 'kata orang') || str_contains($p, 'ulasan soal') || str_contains($p, 'review soal')) {
            $produk = $cariProduk();
            if (! $produk) return ['teks' => 'Sebut nama produknya ya, misalnya: kata pembeli soal Sepatu Runner X gimana.', 'produk' => collect()];
            $ulasan = $produk->reviews()->latest()->get();
            if ($ulasan->isEmpty()) return ['teks' => $produk->name . ' belum punya ulasan pembeli, jadi saya tidak mau mengarang. Harganya '
                . $this->rp($produk->price) . ' di ' . $produk->store->name . ', stok ' . $produk->stock . ' pcs.', 'produk' => collect([$produk])];
            $kutip = $ulasan->take(3)->map(fn ($r) => '"' . $r->body . '" (' . $r->rating . ' bintang)')->implode('. ');
            return ['teks' => 'Kata pembeli soal ' . $produk->name . ', rata rata '
                . number_format($ulasan->avg('rating'), 1, ',', '.') . ' bintang dari ' . $ulasan->count() . ' ulasan. ' . $kutip . '.',
                'produk' => collect([$produk])];
        }
        if (str_contains($p, 'rating') || str_contains($p, 'terbagus') || str_contains($p, 'terbaik') || str_contains($p, 'bintang')
            || str_contains($p, 'paling bagus') || str_contains($p, 'review terbaik') || str_contains($p, 'ulasan bagus')
            || str_contains($p, 'ulasannya bagus') || str_contains($p, 'yang jelek')) {
            $produk = Product::with(['store', 'reviews'])->publik()->get()
                ->map(fn ($x) => ['produk' => $x, 'rata' => $x->reviews->avg('rating'), 'jumlah' => $x->reviews->count()])
                ->sortBy(fn ($x) => [$x['jumlah'] > 0 ? 0 : 1, -($x['rata'] ?? 0), -$x['jumlah'], -$x['produk']->sold_count])
                ->values();
            $terbaik = $produk->take(6);
            $baris = $terbaik->map(fn ($x, $i) => ($i + 1) . '. ' . $x['produk']->name . ' rating '
                . ($x['jumlah'] ? number_format($x['rata'], 1, ',', '.') . ' dari ' . $x['jumlah'] . ' ulasan' : 'belum ada ulasan')
                . ', ' . $this->rp($x['produk']->price) . ' di ' . $x['produk']->store->name)->implode('. ');
            $terburuk = $produk->filter(fn ($x) => $x['jumlah'] > 0)->last();
            $ekor = $terburuk && $produk->filter(fn ($x) => $x['jumlah'] > 0)->count() > 1
                ? ' Rating terendah saat ini ' . $terburuk['produk']->name . ' '
                    . number_format($terburuk['rata'], 1, ',', '.') . ' dari ' . $terburuk['jumlah'] . ' ulasan.'
                : ' Baru sedikit produk yang punya ulasan, jadi urutannya akan makin akurat seiring ulasan masuk.';
            return ['teks' => 'Bisa. Ini urutan produk dari rating terbagus: ' . $baris . '.' . $ekor
                . ' Ketuk kartunya untuk melihat ulasan lengkapnya.',
                'produk' => $terbaik->map(fn ($x) => $x['produk'])->values()];
        }
        if (str_contains($p, 'beli lagi') || str_contains($p, 'pesan lagi') || str_contains($p, 'pesan yang sama')
            || str_contains($p, 'ulang pesanan') || str_contains($p, 'beli yang itu lagi')) {
            if (! $user) return ['teks' => 'Masuk dulu ya, sesudah itu saya bisa membelikan lagi dari riwayatmu.', 'produk' => collect()];
            $terakhir = Order::with('product.store')->where('user_id', $user->id)->where('status', '!=', 'cancelled')->latest()->first();
            $produk = $cariProduk() ?? $terakhir?->product;
            if (! $produk || ! $produk->is_active || $produk->archived_at || ! $produk->store?->is_active || $produk->stock < 1) return ['teks' => 'Barang terakhir yang kamu beli sedang habis atau tidak dijual lagi. Mau saya carikan yang mirip?', 'produk' => collect()];
            if ($user->pemilikToko($produk->store_id)) return ['teks' => $produk->name . ' adalah produk toko kamu sendiri, jadi tidak saya masukkan lagi ke keranjang.',
                'produk' => collect([$produk])];
            $cart = session('cart', []);
            $cart[$produk->id] = min(($cart[$produk->id] ?? 0) + 1, $produk->stock);
            session(['cart' => $cart]);
            return ['teks' => $produk->name . ' sudah saya masukkan lagi ke keranjangmu seharga ' . $this->rp($produk->price)
                . '. Buka menu Keranjang untuk checkout, atau nego dulu lewat kartu produknya.', 'produk' => collect([$produk])];
        }
        if (preg_match('/\b(tawar|nego)\b/', $p)) {
            $produk = $cariProduk();
            if ($produk && $user && $user->pemilikToko($produk->store_id)) return ['teks' => $produk->name . ' adalah produk toko kamu sendiri, jadi tidak bisa kamu tawar. Kelola dari Edit produk di katalog.',
                'produk' => collect([$produk])];
            if ($produk) return ['teks' => 'Siap, ' . $produk->name . ' di ' . $produk->store->name . ' seharga ' . $this->rp($produk->price)
                . ($produk->negotiable ? '. Ketuk kartunya lalu tombol Nego, agen toko akan menanggapi tawaranmu di dalam pagar pemilik.' : ', harganya pas jadi tidak bisa ditawar. Mau saya carikan yang bisa nego?'),
                'produk' => collect([$produk])];
        }
        if (str_contains($p, 'bandingkan') || str_contains($p, 'perbandingan')) {
            $dua = Product::with('store')->publik()->get()
                ->filter(fn ($x) => str_contains($p, strtolower($x->name))
                    || collect(explode(' ', strtolower($x->name)))->filter(fn ($w) => strlen($w) > 3)->every(fn ($w) => str_contains($p, $w)))
                ->take(2)->values();
            if ($dua->count() === 2) {
                $baris = $dua->map(fn ($x) => $x->name . ': ' . $this->rp($x->price) . ' di ' . $x->store->name
                    . ', stok ' . $x->stock . ', ' . ($x->negotiable ? 'bisa nego' : 'harga pas')
                    . ', terjual ' . $x->sold_count)->implode('. ');
                $murah = $dua->sortBy('price')->first();
                return ['teks' => 'Perbandingannya. ' . $baris . '. Yang lebih murah ' . $murah->name . '.', 'produk' => $dua];
            }
            return ['teks' => 'Sebutkan dua nama barangnya ya, misalnya: bandingkan Sepatu Runner X dan Sepatu Trail Pro.', 'produk' => collect()];
        }
        if (str_contains($p, 'lacak') || str_contains($p, 'sampai mana') || str_contains($p, 'estimasi tiba')
            || str_contains($p, 'sudah dikirim belum') || str_contains($p, 'paketku di mana') || str_contains($p, 'orderan saya gimana')) {
            if (! $user) return ['teks' => 'Masuk dulu ya, sesudah itu saya bisa melacak pesananmu.', 'produk' => collect()];
            $jalan = Order::with(['product', 'store'])->where('user_id', $user->id)
                ->whereIn('status', ['created','paid','packed','shipped'])->latest()->get();
            if ($jalan->isEmpty()) return ['teks' => 'Tidak ada pesanan yang sedang berjalan. Semua pesananmu sudah selesai atau dibatalkan.', 'produk' => collect()];
            $baris = $jalan->map(fn ($o) => ($o->product->name ?? 'Produk') . ' dari ' . ($o->store->name ?? 'toko')
                . ' status ' . \App\Support\StatusPesanan::labelPesanan($o))->implode('. ');
            return ['teks' => 'Pesananmu yang berjalan: ' . $baris . '. Estimasi tiba perkiraan demo 2 sampai 4 hari dari kota toko. Rinciannya di menu Pesanan lalu Detail.', 'produk' => collect()];
        }
        if (str_contains($p, 'rekomendasi') || str_contains($p, 'sarankan') || str_contains($p, 'cocok untukku') || str_contains($p, 'buat aku')
            || str_contains($p, 'cocok buat saya') || str_contains($p, 'kasih saran') || str_contains($p, 'bingung mau beli')) {
            $riwayat = $user ? Order::with('product.store')->where('user_id', $user->id)->latest()->get() : collect();
            $kategoriSering = $riwayat->map(fn ($o) => $o->product->store->category ?? null)->filter()->countBy()->sortDesc()->keys()->first();
            $sudahBeli = $riwayat->pluck('product_id')->all();
            $produk = Product::with('store')->publik()->where('stock', '>', 0)
                ->whereNotIn('id', $sudahBeli)->get()
                ->sortBy(fn ($x) => [$kategoriSering && $x->store->category === $kategoriSering ? 0 : 1, -$x->sold_count])
                ->take(4)->values();
            $awal = $kategoriSering
                ? 'Dari riwayatmu kamu sering belanja kategori ' . $kategoriSering . ', ini rekomendasi yang belum pernah kamu beli:'
                : 'Ini rekomendasi terlaris yang bisa kamu pertimbangkan:';
            $baris = $produk->map(fn ($x) => $x->name . ' ' . $this->rp($x->price) . ' di ' . $x->store->name
                . ($x->negotiable ? ', bisa nego' : ''))->implode('. ');
            return ['teks' => $awal . ' ' . $baris . '. Ketuk kartunya untuk detail atau nego.', 'produk' => $produk];
        }
        if (str_contains($p, 'belum diulas') || str_contains($p, 'ingatkan ulasan')) {
            if (! $user) return ['teks' => 'Masuk dulu ya, sesudah itu saya cek pesanan yang belum kamu ulas.', 'produk' => collect()];
            $selesai = Order::with('product')->where('user_id', $user->id)->where('status', 'done')->latest()->get();
            $sudah = \App\Models\Review::where('user_id', $user->id)->pluck('product_id')->all();
            $belum = $selesai->reject(fn ($o) => in_array($o->product_id, $sudah, true) || $user->pemilikToko($o->store_id));
            if ($belum->isEmpty()) return ['teks' => 'Semua pesanan Selesaimu sudah diulas. Terima kasih.', 'produk' => collect()];
            return ['teks' => 'Ada ' . $belum->count() . ' pesanan Selesai yang belum diulas: '
                . $belum->map(fn ($o) => $o->product->name ?? 'Produk')->implode(', ')
                . '. Buka menu Pesanan, ketuk Detail, lalu beri ulasan di sana.', 'produk' => collect()];
        }
        $toko = Store::where('is_active', true)->get()->first(fn ($s) => str_contains($p, strtolower($s->name)));
        if ($toko && (str_contains($p, 'ada apa') || str_contains($p, 'nego') || str_contains($p, 'produk'))) {
            $produk = $toko->products()->where('is_active', true)->whereNull('archived_at')->where('stock', '>', 0)
                ->when(str_contains($p, 'nego'), fn ($q) => $q->where('negotiable', true))
                ->orderByDesc('sold_count')->limit(6)->get()->each(fn ($x) => $x->setRelation('store', $toko));
            if ($produk->isEmpty()) return ['teks' => 'Di ' . $toko->name . ' belum ada produk yang cocok dengan permintaan itu.', 'produk' => collect()];
            $baris = $produk->map(fn ($x) => $x->name . ' ' . $this->rp($x->price) . ($x->negotiable ? ', bisa nego' : ', harga pas'))->implode('. ');
            return ['teks' => 'Di ' . $toko->name . ' (' . $toko->city . ') ada: ' . $baris . '.', 'produk' => $produk];
        }
        return null;
    }

    /** Pertanyaan umum seputar LapakPilot dijawab sesuai konteks, bukan dilempar ke pencarian produk. */
    public bool $pakaiGemini = false;
    /** Memori obrolan aktif: sampai 6 pertukaran chat sebelumnya dari obrolan aktif. */
    public array $memori = [];
    private function teksMemori(): string {
        if ($this->memori === []) return '';
        $baris = collect($this->memori)->map(fn ($m) => ($m['dari'] === 'kamu' ? 'Pengguna' : 'Asisten') . ': ' . $m['teks'])->implode("\n");
        return " Konteks chat sebelumnya dalam obrolan yang sama:\n" . $baris . "\nGunakan konteks itu bila pesan sekarang merujuk yang tadi, itu, atau lanjutannya.";
    }

    private function normalisasiPesan(string $pesan): string {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9]+/', ' ', strtolower($pesan))));
    }

    private function gibberish(string $pesan): bool {
        $p = $this->normalisasiPesan($pesan);
        if ($p === '') return true;
        $kata = explode(' ', $p);
        if (count($kata) !== 1) return false;
        $w = $kata[0];
        if (strlen($w) < 4) return false;
        if (preg_match('/(.)\1{3,}/', $w)) return true;
        if (! preg_match('/[aiueo]/', $w)) return true;
        foreach (['qwerty', 'asdf', 'zxcv', 'hjkl', 'uiop'] as $pola) {
            if (str_contains($w, $pola)) return true;
        }
        return false;
    }

    /** Pencarian katalog hanya untuk barang, kategori, anggaran, atau nama barang yang jelas. */
    private function maksudCariJelas(string $pesan): bool {
        $p = $this->normalisasiPesan($pesan);
        if ($p === '' || $this->gibberish($pesan)) return false;
        if (preg_match('/\b(siapa|cuaca|lelucon|puisi|cerita|berita|terjemahkan|hitung)\b/', $p)) return false;
        if (preg_match('/^cara\b|\b(pembayaran|retur|refund|komplain)\b/', $p)) return false;
        if (preg_match('/\b(terlaris|paling laku|produk apa|barang apa)\b/', $p)) return true;
        if (preg_match('/\b(cari|carikan|tampilkan|lihatkan|tunjukkan|rekomendasikan|butuh)\b/', $p)) return true;
        if (preg_match('/\b(mau|ingin|pengen|pengin)\s+(beli|belanja)\b/', $p)) return true;
        if (preg_match('/\b(elektronik|fashion|olahraga|rumah tangga|gadget|sepatu|baju|pakaian|tas|jaket|kaos|celana|kemeja|earbuds|blender|stand hp|hp)\b/', $p)) return true;
        if (preg_match('/\b(murah|termurah|bisa nego|yang nego)\b/', $p)) return true;
        if (preg_match('/\b\d+(?:[.,]\d+)?\s*(juta|jt|ribu|rb|k)\b/', $p)
            || preg_match('/\brp\s*[\d.]+\b/', $p)
            || preg_match('/\b(anggaran|budget)\b/', $p)) return true;
        if (preg_match('/\b(apa|bagaimana|gimana|kenapa|kapan|dimana|apakah|siapa)\b/', $p)) return false;
        if (preg_match('/^(aku|saya|kamu|dia|kami|kita)\b/', $p)) return false;
        $kata = array_values(array_filter(explode(' ', $p), fn ($w) =>
            ! in_array($w, ['tolong', 'dong', 'kak', 'ya', 'min', 'admin', 'please'], true)));
        if ($kata === [] || count($kata) > 4) return false;
        // Frasa pendek seperti "sepatu lari" atau "kasur empuk" adalah nama
        // barang. Kata tanpa vokal sudah ditolak sebagai gibberish di atas.
        return collect($kata)->every(fn ($w) => preg_match('/[aiueo]/', $w) || $w === 'hp');
    }

    private function jawabUmumPembeli(string $pesan, bool $awal = false): ?string {
        $p = $this->normalisasiPesan($pesan);
        if (preg_match('/\b(siapa ini|ini siapa|siapa kamu|siapa kmau|kamu siapa|siapa anda|namamu siapa|nama kamu siapa|perkenalkan dirimu|perkenalkan diri|kamu itu siapa|ini asisten apa|asisten apa ini|kamu apa|apa ini|ini apa)\b/', $p)) {
            return 'Saya Asisten Belanja LapakPilot. Saya membantu mencarikan produk dari semua toko sesuai anggaranmu, membandingkan opsi, dan memasukkan pilihanmu ke keranjang. Untuk menawar harga, saya arahkan ke agen AI tiap toko yang bernegosiasi di dalam pagar pemiliknya.';
        }
        if (preg_match('/^(halo|hai|hei|hello|hi|permisi|pagi|siang|sore|malam|selamat pagi|selamat siang|selamat sore|selamat malam|assalamualaikum)( kak| min| admin| asisten| lapakpilot)?$/', $p)) {
            return 'Halo! Mau cari barang apa hari ini? Sebut jenis barang dan anggarannya, misalnya: cari sepatu lari sekitar 200 ribu.';
        }
        if (preg_match('/^(oke |ok |baik |siap )?(terima kasih|makasih|thanks)( banyak| kak| ya)?$/', $p)) {
            return 'Sama sama, senang bisa membantu. Kalau mau lanjut cari barang lain atau menawar harga, tinggal bilang.';
        }
        if (preg_match('/\b(apa yang kamu bisa|apa yang bisa kamu|kamu bisa apa|kamu bisa bantu apa|bisa bantu apa|bisa apa saja|bisa apa aja|fiturmu apa|fiturnya apa saja|fitur apa saja|apa saja yang bisa kamu|kemampuanmu apa|apa kemampuanmu|kemampuan kamu apa|layananmu apa|tugasmu apa|kamu ngapain|kamu bisa ngapain|bantu apa saja)\b/', $p)) {
            return 'Saya Asisten Belanja LapakPilot. Saya bisa mencarikan produk sesuai anggaran, membandingkan opsi, membaca riwayat dan status pesanan akunmu, mengelola wishlist dan kupon, menyiapkan ringkasan checkout, nego pintar ke agen AI tiap toko, memantau wishlist, paket lintas toko, ringkasan ulasan, pengingat beli ulang, cari dari warna foto, tanya jawab pesanan, dan mode hemat. Mau mulai dari cari barang apa?';
        }
        if (preg_match('/\b(apa itu lapakpilot|lapakpilot itu apa|lapakpilot apa)\b/', $p)) {
            return 'LapakPilot adalah marketplace UMKM dengan agen AI nego di dalam pagar pemilik toko. Saya Asisten Belanjanya, siap mencarikan produk dari semua toko sesuai anggaranmu atau membantu urusan pesanan akunmu.';
        }
        if ($awal) return null;
        if (preg_match('/\b(cuaca|lelucon|puisi|cerita|berita)\b/', $p)) {
            return 'Itu di luar tugas saya sebagai Asisten Belanja LapakPilot, jadi saya tidak mau menjawab asal. Saya bisa membantu mencarikan barang sesuai anggaran, membandingkan produk, atau mengecek pesanan akunmu. Mau cari barang apa?';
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

    /** Kegagalan Gemini dicatat aman: status saja, tidak ada kunci atau isi pesan. */
    private function catatGagalGemini(string $sebab, ?\Throwable $e = null): void {
        $this->statusGemini = $sebab;
        \Illuminate\Support\Facades\Log::warning('Gemini Asisten Belanja gagal, fallback lokal dipakai', [
            'sebab' => $sebab,
            'model' => \App\Support\GeminiApi::model(),
            'kategori_kunci' => \App\Support\GeminiApi::kategoriKunci(),
            'config_cache' => \App\Support\GeminiApi::konfigurasiTercache(),
            'error' => $e ? class_basename($e) : null,
        ]);
    }

    /** Gemini memahami maksud pertanyaan: cari barang, tanya barang, atau umum. */
    private function maksudGemini(string $pesan, string $peran): ?array {
        $kunci = \App\Support\GeminiApi::kunci();
        if ($kunci === '') return null;
        try {
            $respon = \App\Support\GeminiApi::http(10)->post('https://generativelanguage.googleapis.com/v1beta/models/'
                    . \App\Support\GeminiApi::model() . ':generateContent', [
                    'contents' => [['parts' => [['text' =>
                        'Kamu otak Asisten ' . ($peran === 'penjual' ? 'Pemilik toko' : 'Belanja') . ' LapakPilot, marketplace UMKM dengan agen nego berpagar. '
                        . 'Pahami maksud pesan pengguna, termasuk typo dan bahasa santai, lalu balas JSON saja tanpa markdown: '
                        . '{"jenis":"cari|umum","jawaban":"jawaban singkat Bahasa Indonesia bila jenis umum, kosong bila cari"}. '
                        . 'Jenis cari hanya bila pengguna ingin dicarikan, direkomendasikan, dibandingkan, atau menanyakan harga stok barang. '
                        . 'Selain itu jenis umum, jawab sesuai pertanyaan di dalam batas LapakPilot, maksimal 3 kalimat, '
                        . 'jangan menyebut harga lantai, modal, data toko lain, atau hal di luar toko.' . $this->teksMemori() . ' Pesan: ' . $pesan]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);
            if (! $respon->ok()) { $this->catatGagalGemini('http-' . $respon->status()); return null; }
            $teks = $respon->json('candidates.0.content.parts.0.text');
            $data = is_string($teks) ? json_decode($teks, true) : null;
            if (is_array($data) && isset($data['jawaban']) && ! $this->jawabanGeminiUmumAman((string) $data['jawaban'])) {
                $data['jawaban'] = '';
                if (($data['jenis'] ?? '') === 'umum') return null;
            }
            if (is_array($data)) $this->pakaiGemini = true;
            return is_array($data) ? $data : null;
        } catch (\Throwable $e) {
            $this->catatGagalGemini('koneksi', $e);
            return null;
        }
    }

    /** Gemini menjawab pertanyaan umum di dalam pagar LapakPilot. Gagal berarti cadangan lokal. */
    private function jawabGeminiUmum(string $pesan, string $peran): ?string {
        $kunci = \App\Support\GeminiApi::kunci();
        if ($kunci === '') return null;
        try {
            $respon = \App\Support\GeminiApi::http(10)->post('https://generativelanguage.googleapis.com/v1beta/models/'
                    . \App\Support\GeminiApi::model() . ':generateContent', [
                    'contents' => [['parts' => [['text' =>
                        'Kamu Asisten ' . ($peran === 'penjual' ? 'Pemilik toko' : 'Belanja') . ' LapakPilot, marketplace UMKM Indonesia dengan agen AI nego di dalam pagar pemilik. '
                        . 'Jawab singkat maksimal 3 kalimat Bahasa Indonesia, hanya seputar LapakPilot, belanja, nego, pembayaran, ongkir, retur. '
                        . 'Jangan menyebut harga lantai, modal, data toko lain, atau hal di luar toko. Pertanyaan: ' . $pesan]]]],
                ]);
            if (! $respon->ok()) { $this->catatGagalGemini('http-' . $respon->status()); return null; }
            $teks = trim((string) $respon->json('candidates.0.content.parts.0.text'));
            if ($teks === '' || ! $this->jawabanGeminiUmumAman($teks)) return null;
            $this->pakaiGemini = true;
            return $teks;
        } catch (\Throwable $e) {
            $this->catatGagalGemini('koneksi', $e);
            return null;
        }
    }

    /** Jawaban umum Gemini tidak boleh mengarang nominal atau membuka pagar pemilik. */
    private function jawabanGeminiUmumAman(string $teks): bool {
        return ! preg_match('/Rp\s*[0-9]|harga\s+lantai|harga\s+modal|\bmodal\b|floor[_ ]?price/i', $teks);
    }

    /** Gemini hanya memahami permintaan jadi kata kunci, kategori, anggaran. Pencarian dan harga tetap dari katalog server. */
    private function pahamGemini(string $pesan): ?array {
        $kunci = \App\Support\GeminiApi::kunci();
        if ($kunci === '') return null;
        try {
            $respon = \App\Support\GeminiApi::http(8)->post('https://generativelanguage.googleapis.com/v1beta/models/' . \App\Support\GeminiApi::model() . ':generateContent', [
                    'contents' => [['parts' => [['text' =>
                        'Ubah permintaan belanja ini jadi JSON saja tanpa markdown: '
                        . '{"kata_kunci":["..."],"kategori":"Elektronik|Fashion|Olahraga|Rumah Tangga|null","anggaran":angka rupiah atau null,"urut_murah":true/false}. '
                        . 'Permintaan: ' . $pesan]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);
            if (! $respon->ok()) { $this->catatGagalGemini('http-' . $respon->status()); return null; }
            $teks = $respon->json('candidates.0.content.parts.0.text');
            $data = is_string($teks) ? json_decode($teks, true) : null;
            if (is_array($data)) $this->pakaiGemini = true;
            return is_array($data) ? $data : null;
        } catch (\Throwable $e) {
            $this->catatGagalGemini('koneksi', $e);
            return null;
        }
    }
}
