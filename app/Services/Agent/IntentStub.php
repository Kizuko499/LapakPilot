<?php
namespace App\Services\Agent;
/**
 * Mesin niat lokal yang dipakai saat GEMINI_API_KEY belum terpasang.
 * Berjalan di atas tool yang sama persis dengan jalur Gemini, jadi pagar
 * dan jurnal tidak berubah saat nanti diganti model bahasa sungguhan.
 *
 * Aturan aman: kata sopan umum seperti iya, boleh, oke tidak pernah jadi
 * deal. Angka pertanyaan ongkir atau harga tidak pernah jadi tawaran.
 * Deal hanya frasa utuh yang jelas menyetujui harga terakhir.
 */
class IntentStub {
    /** Parser nominal rupiah bersama, dipakai stub dan verifikasi Gemini. */
    public static function nominal(string $text): ?int {
        $t = strtolower($text);
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(juta|jt)\b/', $t, $m)) {
            return (int) round(((float) str_replace(',', '.', $m[1])) * 1000000);
        }
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(rb|ribu|k)\b/', $t, $m)) {
            return (int) round(((float) str_replace(',', '.', $m[1])) * 1000);
        }
        if (preg_match('/\brp\s*([\d.]+)/', $t, $m)) {
            $n = (int) str_replace('.', '', $m[1]);
            return $n > 0 ? $n : null;
        }
        if (preg_match('/\b(\d{1,3}(?:\.\d{3})+|\d{5,9})\b/', $t, $m)) {
            return (int) str_replace('.', '', $m[1]);
        }
        return null;
    }

    /** Frasa deal utuh saja. Kata umum tidak cukup untuk membuat pesanan. */
    public static function frasaDeal(string $text): bool {
        $t = trim(preg_replace('/[^a-z ]/', ' ', strtolower($text)));
        $t = preg_replace('/\s+/', ' ', $t);
        return in_array($t, [
            'deal', 'oke deal', 'ok deal', 'siap deal', 'deal kak', 'oke kak deal',
            'setuju', 'setuju harga itu', 'setuju di harga itu', 'sepakat',
            'ambil di harga terakhir', 'ambil harga terakhir', 'saya ambil',
            'jadi ambil', 'gas deal', 'fix deal', 'deal ya', 'deal ya kak',
        ], true);
    }

    /** @return array{type:string, offer:?int} */
    public function detect(string $text): array {
        $t = strtolower(trim($text));
        $nominal = self::nominal($t);
        $pertanyaan = (bool) preg_match('/\b(berapa|ongkir|kode pos|apakah|boleh tanya|tanya dulu)\b/', $t);
        $konteksTawar = (bool) preg_match('/\b(tawar|menawar|bisa|kurang|jadi|ambil|deal|harga terakhir|mentok|pasnya|net)\b/', $t);
        // Nominal murni boleh ditemani kata sopan pendek: 190rb ya, 195rb deh.
        $nominalMurni = (bool) preg_match('/^(rp\s*)?[\d.,]+\s*(juta|jt|rb|ribu|k)?([\s,]+(ya|deh|kak|dong|nih|plis|please|terakhir|terakhir nih))*[.!?]*$/', $t);
        if ($nominal !== null && $nominal > 0 && ($nominalMurni || ($konteksTawar && ! $pertanyaan))) {
            return ['type' => 'negotiate', 'offer' => $nominal];
        }
        if (self::frasaDeal($t)) return ['type' => 'accept', 'offer' => null];
        if (preg_match('/^(halo|hai|hello|permisi|assalamualaikum|selamat (pagi|siang|sore|malam)|pagi|siang|sore|malam)[\s!.,]*$/', $t)) return ['type' => 'greeting', 'offer' => null];
        if (str_contains($t, 'terima kasih') || str_contains($t, 'makasih') || str_contains($t, 'thanks')) return ['type' => 'thanks', 'offer' => null];
        if (str_contains($t, 'ongkir') || str_contains($t, 'kirim')) return ['type' => 'shipping', 'offer' => null];
        if (str_contains($t, 'cod') || str_contains($t, 'bayar di tempat')) return ['type' => 'cod', 'offer' => null];
        return ['type' => 'product_question', 'offer' => null];
    }
}
