<?php
namespace App\Services\Agent;


/**
 * Mesin niat Gemini lewat function calling.
 *
 * Gemini hanya MEMILIH niat dan mengekstrak nominal tawaran lewat deklarasi
 * fungsi ambil_keputusan. Ia tidak pernah memutuskan angka final: semua
 * angka tetap dihitung tool server (HitungTawaran) yang menegakkan pagar.
 * Bila kunci belum terpasang atau API gagal, detect() mengembalikan null
 * dan AgentService jatuh ke IntentStub lokal di atas tool yang sama.
 */
class GeminiIntentService
{
    /** @return array{type:string, offer:?int}|null */
    public function detect(string $text): ?array
    {
        $key = \App\Support\GeminiApi::kunci();
        if (!$key) {
            return null;
        }
        $model = \App\Support\GeminiApi::model();
        try {
            $res = \App\Support\GeminiApi::http(8)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'systemInstruction' => ['parts' => [['text' =>
                        'Kamu pengklasifikasi niat untuk agen chat toko online Indonesia. '
                        . 'Panggil fungsi ambil_keputusan tepat satu kali. '
                        . 'intent negotiate hanya bila pembeli menyebut nominal tawaran harga; offer isi nominal rupiah penuh (contoh: 180rb = 180000). '
                        . 'intent shipping untuk pertanyaan ongkir atau pengiriman, cod untuk bayar di tempat, product_question untuk pertanyaan produk lain. '
                        . 'Jangan mengarang harga atau stok; tugasmu hanya klasifikasi.']]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $text]]]],
                    'tools' => [['functionDeclarations' => [[
                        'name' => 'ambil_keputusan',
                        'description' => 'Catat niat pesan pembeli dan nominal tawarannya bila ada.',
                        'parameters' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'intent' => ['type' => 'STRING', 'enum' => ['negotiate', 'shipping', 'cod', 'product_question', 'accept', 'greeting', 'thanks']],
                                'offer' => ['type' => 'INTEGER', 'description' => 'Nominal tawaran dalam rupiah penuh, hanya untuk intent negotiate.'],
                            ],
                            'required' => ['intent'],
                        ],
                    ]]]],
                    'toolConfig' => ['functionCallingConfig' => ['mode' => 'ANY', 'allowedFunctionNames' => ['ambil_keputusan']]],
                ]);
            if (!$res->successful()) {
                \Illuminate\Support\Facades\Log::warning('GeminiIntentService ditolak Google, fallback lokal dipakai', [
                    'http' => $res->status(), 'model' => $model,
                    'kategori_kunci' => \App\Support\GeminiApi::kategoriKunci(),
                    'config_cache' => \App\Support\GeminiApi::konfigurasiTercache(),
                ]);
                return null;
            }
            foreach ($res->json('candidates.0.content.parts') ?? [] as $part) {
                $args = $part['functionCall']['args'] ?? null;
                if ($args && in_array($args['intent'] ?? '', ['negotiate', 'shipping', 'cod', 'product_question', 'accept', 'greeting', 'thanks'], true)) {
                    $offer = isset($args['offer']) ? (int) $args['offer'] : null;
                    // Nominal Gemini wajib sama dengan nominal yang benar benar
                    // ditulis pembeli. Beda berarti salah baca, pakai teks server.
                    $nominalTeks = IntentStub::nominal($text);
                    if ($args['intent'] === 'negotiate') {
                        if ($nominalTeks === null || $nominalTeks <= 0) return null;
                        $offer = $nominalTeks;
                    }
                    if ($args['intent'] === 'accept' && ! IntentStub::frasaDeal($text)) {
                        return ['type' => 'product_question', 'offer' => null];
                    }
                    return ['type' => $args['intent'], 'offer' => $offer];
                }
            }
            return null;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('GeminiIntentService gagal', ['error' => class_basename($e), 'kategori_kunci' => \App\Support\GeminiApi::kategoriKunci()]);
            return null;
        }
    }
}
