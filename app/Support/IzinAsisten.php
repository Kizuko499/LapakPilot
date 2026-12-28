<?php
namespace App\Support;

/**
 * Izin Asisten AI pembeli, diatur pemilik akun di Pengaturan, Izin Asisten AI.
 * Saklar per kemampuan ditegakkan server sebelum asisten membaca data akun
 * atau mengubah data. Mode izin meniru pola Permissions: minta izin untuk
 * aksi tertentu (yang mengubah data), atau selalu minta izin sebelum aksi.
 */
class IzinAsisten {
    /** Kemampuan: kunci preferensi, label, keterangan, mengubah data atau tidak. */
    public const KEMAMPUAN = [
        'ai_cari_produk' => ['Mencari produk', 'Mencari produk dari katalog semua toko sesuai kata kunci dan anggaranmu.', false],
        'ai_bandingkan_produk' => ['Membandingkan produk', 'Membandingkan harga, stok, nego, dan penjualan dua produk dari katalog.', false],
        'ai_paket_hemat' => ['Menyusun paket hemat anggaran', 'Menyusun kombinasi beberapa barang yang totalnya tidak lewat anggaranmu.', false],
        'ai_baca_ulasan' => ['Membaca ulasan produk', 'Membacakan rating dan kata pembeli soal produk dari ulasan asli.', false],
        'ai_riwayat_pesanan' => ['Melihat riwayat dan status pesanan', 'Membaca riwayat, status, lacak, dan total belanja akunmu sendiri.', false],
        'ai_ingatkan_ulasan' => ['Mengingatkan ulasan yang belum ditulis', 'Mengecek pesanan Selesai akunmu yang belum kamu ulas.', false],
        'ai_ringkasan_checkout' => ['Menyiapkan ringkasan checkout', 'Menyiapkan ringkasan isi keranjang dan totalnya, tanpa menekan bayar.', false],
        'ai_rekomendasi_personal' => ['Rekomendasi personal', 'Memakai riwayat belanjamu untuk menyarankan produk yang cocok.', false],
        'ai_alamat_ongkir' => ['Memakai alamat tersimpan untuk ongkir', 'Memakai kota alamat utama akunmu saat memperkirakan ongkir.', false],
        'ai_keranjang' => ['Memasukkan ke keranjang', 'Menambah produk ke keranjangmu, termasuk beli lagi barang terakhir.', true],
        'ai_wishlist' => ['Mengelola wishlist', 'Melihat, menambah, dan menghapus produk dari wishlist akunmu.', true],
        'ai_kupon_promo' => ['Memakai kupon promo saat checkout', 'Memilihkan kupon aktif terbaik untuk keranjangmu dan mengisikannya di checkout.', true],
        'ai_nego' => ['Memulai nego', 'Mengarahkanmu memulai tawar menawar dengan agen AI toko.', true],
        'ai_peringatan_harga' => ['Peringatan harga dan stok', 'Menyimpan pantauan turun harga atau stok kembali untuk akunmu.', true],
        'ai_batal_pesanan' => ['Membatalkan pesanan belum dibayar', 'Membatalkan pesananmu yang masih Menunggu pembayaran dan mengembalikan stoknya.', true],
        'ai_mode_hemat' => ['Mode hemat dan target hemat', 'Menyimpan target hemat bulananmu dan menunjukkan kupon serta peluang nego paling menghemat dari data server.', true],
        'ai_beli_ulang' => ['Mengingatkan dan menyiapkan beli ulang', 'Mengecek barang habis pakai dari riwayatmu, mengingatkan di Notifikasi, dan menyiapkan keranjang beli ulang.', true],
        'ai_cari_foto' => ['Mencari dari warna dan jenis foto', 'Mencocokkan warna dominan dan jenis barang dari foto ke katalog, bukan pengenalan gambar AI.', false],
    ];

    public static function bawaan(): array {
        $hasil = ['ai_mode_izin' => 'tertentu'];
        foreach (self::KEMAMPUAN as $kunci => $info) $hasil[$kunci] = true;
        return $hasil;
    }

    public static function dariPreferensi(?array $preferensi): array {
        $hasil = array_merge(self::bawaan(), is_array($preferensi) ? $preferensi : []);
        if (! in_array($hasil['ai_mode_izin'], ['tertentu', 'selalu'], true)) $hasil['ai_mode_izin'] = 'tertentu';
        foreach (self::KEMAMPUAN as $kunci => $info) $hasil[$kunci] = (bool) $hasil[$kunci];
        return $hasil;
    }

    public static function untukPengguna(): array {
        return self::dariPreferensi(auth()->user()?->preferences);
    }

    public static function boleh(array $izin, string $kunci): bool {
        return (bool) ($izin[$kunci] ?? true);
    }

    /** Mode selalu: semua kemampuan minta persetujuan. Mode tertentu: hanya yang mengubah data. */
    public static function perluMinta(array $izin, string $kunci): bool {
        if (($izin['ai_mode_izin'] ?? 'tertentu') === 'selalu') return true;
        return (bool) (self::KEMAMPUAN[$kunci][2] ?? false);
    }

    public static function label(string $kunci): string {
        return self::KEMAMPUAN[$kunci][0] ?? $kunci;
    }

    public static function pesanTolak(string $kunci): string {
        return 'Maaf, izin "' . self::label($kunci) . '" sedang mati di Pengaturan, Izin Asisten AI, '
            . 'jadi saya tidak menjalankannya. Nyalakan saklarnya di sana bila kamu mau saya membantu itu lagi.';
    }

    public static function pesanMinta(string $kunci): string {
        return 'Sebelum saya jalankan, saya minta izin dulu ya: ' . lcfirst(self::label($kunci)) . '. '
            . 'Ketuk Setuju untuk melanjutkan, atau Batal bila tidak jadi. '
            . 'Aturan ini bisa diubah di Pengaturan, Izin Asisten AI.';
    }

    /**
     * Kemampuan yang diminta pesan pembeli, atau null untuk obrolan umum.
     * Urutan penting: peringatan dan keranjang sebelum kata kunci akun dan cari.
     */
    public static function kemampuanUntuk(string $pesan): ?string {
        $p = strtolower($pesan);
        // Urutan dari yang paling spesifik: batal, wishlist, kupon, dan
        // ingatkan ulasan harus menang atas kata kunci umum di bawahnya.
        if (preg_match('/mode hemat|target hemat|hemat bulan ini|targetku.*hemat/', $p)) {
            return 'ai_mode_hemat';
        }
        if (preg_match('/ingatkan.*beli (lagi|ulang)|beli ulang|pengingat beli|barang habis pakai|stok rumah.*habis/', $p)) {
            return 'ai_beli_ulang';
        }
        if (preg_match('/cari.*(foto|gambar)|dari foto|foto.*(warna|jenis)|warna.*foto/', $p)) {
            return 'ai_cari_foto';
        }
        if (preg_match('/(pantau|awasi|kabari|ingatkan).*(wishlist|daftar keinginan|daftar favorit)|(wishlist|daftar keinginan).*(pantau|harga|stok)/', $p)) {
            return 'ai_peringatan_harga';
        }
        if (preg_match('/(nego|tawar).*(pintar|otomatis|buatkan|mulai|susun|tawaran)|buatkan tawaran|susun tawaran|mulai nego|negoin|tawarin/', $p)
            && ! preg_match('/cara (nego|menawar|tawar)/', $p)) {
            return 'ai_nego';
        }
        if (preg_match('/di mana pesananku|pesananku di mana|kapan.*(sampai|tiba).*pesanan|pesanan.*kapan (sampai|tiba)|kenapa status|status.*kenapa|pesanan.*belum (sampai|dikirim|bergerak)/', $p)) {
            return 'ai_riwayat_pesanan';
        }
        if (preg_match('/(batalkan|batalin|cancel).*(pesanan|order|checkout)|pesanan.*(batalkan|dibatalkan)/', $p)) {
            return 'ai_batal_pesanan';
        }
        if (preg_match('/belum diulas|ingatkan ulasan|ingetin ulasan|pesanan.*belum.*ulas|yang belum.*ulas/', $p)) {
            return 'ai_ingatkan_ulasan';
        }
        if (preg_match('/kabari|kabarin|beri tahu|beritahu|kasih tahu|ingatkan|pantau|awasi/', $p)
            && preg_match('/turun harga|harga turun|lebih murah|diskon|promo|stok|restock|tersedia lagi|pantau harga/', $p)) {
            return 'ai_peringatan_harga';
        }
        if (preg_match('/wishlist|daftar keinginan|daftar favorit/', $p)) {
            return 'ai_wishlist';
        }
        if (preg_match('/(pakai|pasang|gunakan|klaim|redeem).*kupon|kupon.*(checkout|keranjang)|pakai promo|promo.*checkout|checkout.*promo/', $p)) {
            return 'ai_kupon_promo';
        }
        if (preg_match('/ringkasan checkout|siapkan checkout|checkoutkan|siapkan pembayaran/', $p)) {
            return 'ai_ringkasan_checkout';
        }
        if (preg_match('/(masukkan|tambah|taruh).*(keranjang)|beli lagi|pesan lagi|masukkan itu|beli itu|ulang pesanan/', $p)) {
            return 'ai_keranjang';
        }
        if (preg_match('/ongkir|ongkos kirim|biaya kirim|biaya pengiriman/', $p)) {
            return 'ai_alamat_ongkir';
        }
        if (preg_match('/bandingkan|perbandingan/', $p)) {
            return 'ai_bandingkan_produk';
        }
        if (preg_match('/paket hemat|buatkan paket|buat paket|susun paket|bundling|\bbundle\b|kombinasi.*(ribu|juta|anggaran)/', $p)) {
            return 'ai_paket_hemat';
        }
        if (preg_match('/rekomendasi|sarankan|cocok untukku|cocok buat saya|kasih saran|bingung mau beli/', $p)) {
            return 'ai_rekomendasi_personal';
        }
        if (preg_match('/\b(tawar|nego)\b/', $p)
            && ! preg_match('/bisa nego|yang nego|produk nego|cari.*nego|nego.*(ribu|juta|sekitar)/', $p)
            && ! preg_match('/cara (nego|menawar|tawar)/', $p)) {
            return 'ai_nego';
        }
        if (! preg_match('/ulasanku|ulasan saya/', $p)
            && preg_match('/kata pembeli|kata orang|ulasan soal|review soal|ulasan|review|rating|terbagus|bintang/', $p)) {
            return 'ai_baca_ulasan';
        }
        if (preg_match('/riwayat|transaksiku|transaksi saya|pesananku|pesanan saya|status pesanan|cek pesanan|total belanja|pengeluaran|hemat|ulasanku|akunku|profilku|keranjangku|isi keranjang|lacak|sampai mana|paketku/', $p)) {
            return 'ai_riwayat_pesanan';
        }
        if (preg_match('/cari|carikan|murah|sepatu|elektronik|fashion|olahraga|rumah tangga|gadget|earbuds|baju|tas|jaket/', $p)) {
            return 'ai_cari_produk';
        }
        return null;
    }
}
