<?php
namespace App\Support;
use Illuminate\Support\Collection;

/** Ringkasan jujur dari teks ulasan asli: chip kata kunci dihitung dari kemunculan frasa di body ulasan. */
class RingkasanUlasan {
    /** label chip => pola regex pada teks ulasan huruf kecil */
    private const KATA_KUNCI = [
        'kualitas bagus' => '/kualitas(nya)? (bagus|baik|oke|mantap)|bahan(nya)? (bagus|tebal|premium)|jahitan rapi|solnya empuk/',
        'nyaman dipakai' => '/nyaman|empuk|adem|ringan/',
        'sesuai foto' => '/sesuai foto|sesuai gambar|persis foto|sama seperti foto/',
        'pengiriman cepat' => '/pengiriman (cepat|dua hari|sehari)|cepat sampai|sampai(nya)? cepat|kirim(nya)? cepat/',
        'ukuran pas' => '/ukuran (pas|sesuai)|size (pas|sesuai)|pas di kaki/',
        'harga terjangkau' => '/harga (murah|terjangkau|oke)|worth|sebanding|harga turun/',
        'packing aman' => '/packing (aman|rapi)|kemasan (aman|rapi)|dus aman|sepatu aman/',
        'warna sesuai' => '/warna(nya)? (sesuai|bagus|bersih|cerah)|putih bersih/',
        'awet' => '/awet|tahan lama|masih kinclong|sudah .* masih/',
        'direkomendasikan' => '/rekomendasi|rekomen|recommended|cocok buat/',
        'rapi' => '/\brapi\b/',
        'asli' => '/\boriginal\b|\basli\b/',
    ];

    /** @return array<int,array{label:string,jumlah:int}> chip terurut jumlah terbanyak */
    public static function kataKunci(Collection $ulasan): array {
        $hasil = [];
        foreach (self::KATA_KUNCI as $label => $pola) {
            $jumlah = $ulasan->filter(fn ($u) => preg_match($pola, mb_strtolower($u->body)))->count();
            if ($jumlah > 0) $hasil[] = ['label' => $label, 'jumlah' => $jumlah];
        }
        usort($hasil, fn ($a, $b) => $b['jumlah'] <=> $a['jumlah']);
        return $hasil;
    }

    public static function cocokKataKunci($ulasan, ?string $label): bool {
        if (! $label || ! isset(self::KATA_KUNCI[$label])) return true;
        return (bool) preg_match(self::KATA_KUNCI[$label], mb_strtolower($ulasan->body));
    }

    public static function labelValid(?string $label): ?string {
        return $label && isset(self::KATA_KUNCI[$label]) ? $label : null;
    }

    /** Kalimat ringkasan hanya dari angka dan kata kunci yang benar benar ada. */
    public static function ringkasan(Collection $ulasan): ?string {
        if ($ulasan->isEmpty()) return null;
        $chip = self::kataKunci($ulasan);
        $positif = $ulasan->where('rating', '>=', 4)->count();
        $total = $ulasan->count();
        if (count($chip) >= 2) {
            return 'Pembeli paling sering menyebut ' . $chip[0]['label'] . ' (' . $chip[0]['jumlah'] . ' ulasan) dan '
                . $chip[1]['label'] . ' (' . $chip[1]['jumlah'] . ' ulasan). '
                . $positif . ' dari ' . $total . ' pembeli memberi 4 bintang ke atas.';
        }
        if (count($chip) === 1) {
            return 'Pembeli menyebut ' . $chip[0]['label'] . ' di ' . $chip[0]['jumlah'] . ' ulasan. '
                . $positif . ' dari ' . $total . ' pembeli memberi 4 bintang ke atas.';
        }
        return $positif . ' dari ' . $total . ' pembeli memberi 4 bintang ke atas untuk produk ini.';
    }
}
