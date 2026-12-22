<?php
namespace App\Support;
use App\Models\Review;
use Illuminate\Support\Collection;

/**
 * Analisis ulasan penjual yang jujur: tema dan sentimen dihitung hanya dari
 * teks ulasan asli toko sendiri, tidak mengarang. Usulan balasan agen disusun
 * dari rating dan tema yang benar benar disebut pembeli, dan tetap wajib
 * disetujui atau diedit penjual sebelum terkirim.
 */
class UlasanPenjual {
    /** tema => [pola sebutan, pola nada positif, pola nada negatif] */
    private const TEMA = [
        'Pengiriman' => ['/kirim|pengiriman|sampai|ekspedisi|kurir|ongkir/',
            '/cepat|dua hari|sehari|tepat waktu/', '/lama|lambat|telat|belum sampai|nyangkut/'],
        'Kualitas' => ['/kualitas|bahan|jahitan|sol|kanvas|awet|rusak|sobek|lem|warna/',
            '/bagus|tebal|rapi|empuk|awet|kinclong|bersih|premium/', '/rusak|sobek|jelek|tipis|pudar|luntur|lepas/'],
        'Ukuran' => ['/ukuran|size|pas di kaki|sempit|longgar|kekecilan|kebesaran/',
            '/pas|sesuai|nyaman/', '/sempit|longgar|kekecilan|kebesaran|tidak pas|nggak pas/'],
        'Harga' => ['/harga|mahal|murah|worth|sebanding|nego/',
            '/murah|terjangkau|worth|sebanding|turun/', '/mahal|kemahalan|tidak sebanding/'],
        'Packing' => ['/packing|kemasan|dus|kardus|bubble/',
            '/aman|rapi/', '/penyok|rusak|basah|robek/'],
        'Pelayanan' => ['/pelayanan|admin|penjual|agen|respon|dibalas|ramah/',
            '/ramah|cepat|membantu|jelas/', '/lambat|tidak dibalas|nggak dibalas|judes|lama dibalas/'],
        'Kesesuaian foto' => ['/foto|gambar|sesuai|persis|beda/',
            '/sesuai foto|sesuai gambar|persis|sama seperti/', '/tidak sesuai|nggak sesuai|beda|berbeda/'],
    ];

    /**
     * @return array<int,array{tema:string,total:int,positif:int,negatif:int,netral:int}>
     * Hanya tema yang benar benar disebut di ulasan asli.
     */
    public static function analisisTema(Collection $ulasan): array {
        $hasil = [];
        foreach (self::TEMA as $tema => [$pola, $pos, $neg]) {
            $total = 0; $positif = 0; $negatif = 0;
            foreach ($ulasan as $u) {
                $teks = mb_strtolower($u->body);
                if (! preg_match($pola, $teks)) continue;
                $total++;
                $adaPos = (bool) preg_match($pos, $teks);
                $adaNeg = (bool) preg_match($neg, $teks);
                if ($adaNeg && ! $adaPos) $negatif++;
                elseif ($adaPos && ! $adaNeg) $positif++;
                elseif ($adaPos && $adaNeg) { /* campuran, dihitung netral */ }
            }
            if ($total > 0) {
                $hasil[] = ['tema' => $tema, 'total' => $total, 'positif' => $positif,
                    'negatif' => $negatif, 'netral' => $total - $positif - $negatif];
            }
        }
        usort($hasil, fn ($a, $b) => $b['total'] <=> $a['total']);
        return $hasil;
    }

    /** Sentimen keseluruhan dari rating asli: positif 4-5, netral 3, negatif 1-2. */
    public static function sentimen(Collection $ulasan): array {
        return [
            'positif' => $ulasan->where('rating', '>=', 4)->count(),
            'netral' => $ulasan->where('rating', 3)->count(),
            'negatif' => $ulasan->where('rating', '<=', 2)->count(),
            'total' => $ulasan->count(),
        ];
    }

    /** Tema pertama yang disebut di satu ulasan, untuk konteks usulan. */
    public static function temaUlasan(Review $u): ?string {
        $teks = mb_strtolower($u->body);
        foreach (self::TEMA as $tema => [$pola]) {
            if (preg_match($pola, $teks)) return $tema;
        }
        return null;
    }

    /**
     * Usulan balasan agen. Isinya hanya merujuk rating, produk, dan tema yang
     * disebut pembeli. Tidak menjanjikan refund atau ganti baru, keputusan
     * seperti itu tetap di tangan penjual.
     */
    public static function usulanBalasan(Review $u, string $namaToko): string {
        $nama = trim(explode(' ', trim($u->buyer_name))[0] ?? 'Kak');
        $produk = $u->product?->name ?? 'produk ini';
        $tema = self::temaUlasan($u);
        $temaKecil = $tema ? mb_strtolower($tema) : null;
        if ($u->rating >= 4) {
            $isi = "Terima kasih banyak, Kak {$nama}, sudah memberi {$u->rating} bintang untuk {$produk}.";
            if ($temaKecil) $isi .= " Senang mendengar soal {$temaKecil} yang Kakak sebut.";
            $isi .= " Ditunggu pesanan berikutnya di {$namaToko}, ya.";
            return $isi;
        }
        if ($u->rating === 3) {
            $isi = "Terima kasih atas ulasannya, Kak {$nama}, untuk {$produk}.";
            if ($temaKecil) $isi .= " Catatan soal {$temaKecil} kami terima dan jadi bahan perbaikan.";
            $isi .= " Kalau ada yang bisa kami bantu lagi, silakan chat kami.";
            return $isi;
        }
        $isi = "Mohon maaf atas pengalaman yang kurang menyenangkan, Kak {$nama}, untuk {$produk}.";
        if ($temaKecil) $isi .= " Keluhan soal {$temaKecil} sudah kami catat dan kami periksa.";
        $isi .= " Silakan lanjut chat dengan kami supaya bisa kami bantu carikan jalan keluarnya.";
        return $isi;
    }
}
