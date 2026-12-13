<?php

namespace App\Console\Commands;

use App\Services\Agent\GeminiIntentService;
use Illuminate\Console\Command;

/**
 * Uji jalur Gemini dengan kunci yang terpasang di .env, tanpa mencetak kunci.
 * Keluar 0 bila niat contoh terbaca benar, 1 bila kunci kosong atau API gagal.
 */
class TesGemini extends Command
{
    protected $signature = 'gemini:tes';
    protected $description = 'Uji koneksi dan function calling Gemini memakai GEMINI_API_KEY yang terpasang';

    public function handle(GeminiIntentService $gemini): int
    {
        if (!config('services.gemini.key')) {
            $this->error('GEMINI_API_KEY belum terpasang. Agen berjalan dengan IntentStub lokal.');
            return self::FAILURE;
        }
        // Panggilan mentah dulu supaya status dan pesan error Google terlihat, tanpa mencetak kunci.
        try {
            $mentah = \Illuminate\Support\Facades\Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->timeout(10)->post('https://generativelanguage.googleapis.com/v1beta/models/'
                    . config('services.gemini.model', 'gemini-3.5-flash-lite') . ':generateContent',
                    ['contents' => [['parts' => [['text' => 'Balas satu kata: halo']]]]]);
            $this->line('Model: ' . config('services.gemini.model', 'gemini-3.5-flash-lite') . ', status HTTP: ' . $mentah->status());
            if (! $mentah->ok()) {
                $this->error('Pesan Google: ' . ($mentah->json('error.message') ?? 'tanpa pesan'));
                return self::FAILURE;
            }
        } catch (\Throwable $e) {
            $this->error('Gagal menghubungi Google: ' . $e->getMessage());
            return self::FAILURE;
        }
        $hasil = $gemini->detect('Sepatu Runner X 180rb bisa?');
        if ($hasil === null) {
            $this->error('API Gemini tidak menjawab niat yang valid. Periksa kunci, kuota, dan nama model.');
            return self::FAILURE;
        }
        $this->info('Gemini menjawab: niat=' . $hasil['type'] . ', tawaran=' . ($hasil['offer'] ? 'Rp' . number_format($hasil['offer'], 0, ',', '.') : '-'));
        if ($hasil['type'] === 'negotiate' && $hasil['offer'] === 180000) {
            $this->info('LULUS: function calling Gemini bekerja, angka final tetap diputuskan tool server.');
            return self::SUCCESS;
        }
        $this->warn('Jawaban di luar dugaan, periksa lagi sebelum demo.');
        return self::FAILURE;
    }
}
