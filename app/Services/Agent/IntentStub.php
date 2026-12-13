<?php
namespace App\Services\Agent;
/**
 * Mesin niat lokal yang dipakai saat GEMINI_API_KEY belum terpasang.
 * Berjalan di atas tool yang sama persis dengan jalur Gemini, jadi pagar
 * dan jurnal tidak berubah saat nanti diganti model bahasa sungguhan.
 */
class IntentStub {
    /** @return array{type:string, offer:?int} */
    public function detect(string $text): array {
        $t = strtolower($text);
        if (preg_match('/(\d{2,3})\s*(rb|ribu|k\b)/', $t, $m)) {
            return ['type' => 'negotiate', 'offer' => ((int) $m[1]) * 1000];
        }
        if (preg_match('/\brp\s*([\d.]+)/', $t, $m)) {
            return ['type' => 'negotiate', 'offer' => (int) str_replace('.', '', $m[1])];
        }
        if (preg_match('/\b(\d{3}\.\d{3}|\d{5,6})\b/', $t, $m)) {
            return ['type' => 'negotiate', 'offer' => (int) str_replace('.', '', $m[1])];
        }
        if (preg_match('/\b(deal|setuju|sepakat|ambil|gas|oke|ok|iya|boleh)\b/', $t) && !preg_match('/\d/', $t)) return ['type' => 'accept', 'offer' => null];
        if (preg_match('/^(halo|hai|hello|permisi|assalamualaikum|selamat (pagi|siang|sore|malam)|pagi|siang|sore|malam)[\s!.,]*$/', trim($t))) return ['type' => 'greeting', 'offer' => null];
        if (str_contains($t, 'terima kasih') || str_contains($t, 'makasih') || str_contains($t, 'thanks')) return ['type' => 'thanks', 'offer' => null];
        if (str_contains($t, 'ongkir') || str_contains($t, 'kirim')) return ['type' => 'shipping', 'offer' => null];
        if (str_contains($t, 'cod') || str_contains($t, 'bayar di tempat')) return ['type' => 'cod', 'offer' => null];
        return ['type' => 'product_question', 'offer' => null];
    }
}
