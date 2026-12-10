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
