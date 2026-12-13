<?php
namespace App\Services\Agent;

use Illuminate\Support\Facades\Http;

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
        $key = config('services.gemini.key');
        if (!$key) {
            return null;
        }
        $model = config('services.gemini.model', 'gemini-3.5-flash-lite');
        try {
            $res = Http::timeout(8)
                ->withHeaders(['x-goog-api-key' => $key])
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
                return null;
            }
            foreach ($res->json('candidates.0.content.parts') ?? [] as $part) {
                $args = $part['functionCall']['args'] ?? null;
                if ($args && in_array($args['intent'] ?? '', ['negotiate', 'shipping', 'cod', 'product_question', 'accept', 'greeting', 'thanks'], true)) {
                    return ['type' => $args['intent'], 'offer' => isset($args['offer']) ? (int) $args['offer'] : null];
                }
            }
            return null;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('GeminiIntentService gagal', ['error' => $e->getMessage()]);
            return null;
        }
    }
}
