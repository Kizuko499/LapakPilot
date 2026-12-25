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
        if (\App\Support\GeminiApi::kunci() === '') {
            $this->error('GEMINI_API_KEY belum terpasang. Agen berjalan dengan mesin lokal, bukan Gemini live.');
            $this->line('Isi kunci sendiri di dashboard Kosting atau .env server, lalu jalankan php artisan config:clear dan php artisan gemini:tes. Config cache saat ini: ' . (\App\Support\GeminiApi::konfigurasiTercache() ? 'aktif, nilai .env baru belum terbaca sebelum config:clear' : 'tidak aktif') . '.');
            $this->line('Checklist sesudah kunci terisi: nego pembeli, Asisten Belanja, Nara penjual, Catatan AI, fallback saat API gagal.');
            return self::FAILURE;
        }
        $bundle = \App\Support\GeminiApi::caBundle();
        $this->line('Diagnosis aman: CA bundle ' . \App\Support\GeminiApi::sumberCaBundle()
            . ($bundle !== null ? ', file terbaca ' . number_format((int) filesize($bundle), 0, ',', '.') . ' byte' : ', verify bawaan sistem')
            . ', PHP ' . PHP_VERSION . ', cURL ' . (curl_version()['version'] ?? '?')
            . ' ' . (curl_version()['ssl_version'] ?? '') . '.');
        // Panggilan mentah dulu supaya status dan pesan error Google terlihat, tanpa mencetak kunci.
        try {
            $mentah = \App\Support\GeminiApi::http(10)->post('https://generativelanguage.googleapis.com/v1beta/models/'
                    . \App\Support\GeminiApi::model() . ':generateContent',
                    ['contents' => [['parts' => [['text' => 'Balas satu kata: halo']]]]]);
            $this->line('Model: ' . \App\Support\GeminiApi::model() . ', kategori kunci: ' . \App\Support\GeminiApi::kategoriKunci() . ', config cache: ' . (\App\Support\GeminiApi::konfigurasiTercache() ? 'aktif' : 'tidak aktif') . ', CA bundle: ' . \App\Support\GeminiApi::sumberCaBundle() . ', status HTTP: ' . $mentah->status());
            if (! $mentah->ok()) {
                $this->error('Google menolak permintaan, status error: ' . ($mentah->json('error.status') ?? 'tidak diketahui') . '. Periksa kunci, kuota, model, lalu config:clear bila .env baru diubah.');
                return self::FAILURE;
            }
        } catch (\Throwable $e) {
            $this->error('Gagal menghubungi Google. ' . \App\Support\GeminiApi::diagnosisKoneksi($e));
            $this->line('Bila cURL error 60 padahal bundle terbaca, antivirus atau proxy lokal kemungkinan mengganti sertifikat Google dengan root sendiri; tambahkan root itu ke bundle atau matikan pemindaian HTTPS untuk php.exe. Bila error 6, 7, atau 28, masalahnya DNS, firewall, atau jaringan, bukan kunci.');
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
            $this->line('Lanjut uji manual: nego di bawah batas masuk persetujuan, Asisten Belanja cari produk, Nara tanya data toko, Catatan AI ringkas, lalu matikan kunci di staging untuk cek fallback lokal.');
            return self::SUCCESS;
        }
        $this->warn('Jawaban di luar dugaan, periksa lagi sebelum demo.');
        return self::FAILURE;
    }
}
