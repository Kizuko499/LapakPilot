<?php

namespace App\Support;

use App\Models\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Suara perempuan Nara dari Gemini TTS di server.
 *
 * Kunci hanya dibaca GeminiApi dari konfigurasi server dan dikirim lewat
 * header x-goog-api-key. Kunci, respons mentah provider, dan pesan error
 * provider tidak pernah diteruskan ke browser. Audio hasil disimpan privat
 * per toko dengan nama hash, jadi teks sama tidak memanggil provider lagi.
 */
class SuaraNaraTts
{
    private const GAYA = 'Suara perempuan Indonesia yang hangat, jelas, ramah, dan natural. Baca persis teksnya dengan tempo santai.';
    private const MAKS_AUDIO = 8388608;
    private const MAKS_BERKAS_CACHE = 100;
    private const MAKS_BYTE_CACHE = 52428800;
    private const UMUR_CACHE_DETIK = 2592000;

    /** @return array{ok:bool,audio?:string,mime?:string,model?:string,suara?:string,cache?:bool,pesan?:string,status?:int} */
    public static function buat(Store $toko, string $teks): array
    {
        $teks = self::normalisasiTeks($teks);
        if ($teks === '') {
            return ['ok' => false, 'status' => 422, 'pesan' => 'Tidak ada teks yang bisa dibacakan.'];
        }
        if (GeminiApi::kunci() === '') {
            return ['ok' => false, 'status' => 503, 'pesan' => 'Suara server belum tersedia, memakai suara browser.'];
        }

        $suara = self::suara();
        $hash = hash('sha256', implode("\0", ['nara-tts-v1', $suara, self::GAYA, $teks]));
        $folder = 'nara-tts/' . (int) $toko->id;
        $pathAudio = $folder . '/' . $hash . '.audio';
        $pathMeta = $folder . '/' . $hash . '.json';

        $cache = self::dariCache($pathAudio, $pathMeta);
        if ($cache !== null) return $cache;

        try {
            $kunci = Cache::lock('nara-tts-' . $toko->id . '-' . $hash, 45);
            return $kunci->block(6, function () use ($toko, $teks, $suara, $folder, $pathAudio, $pathMeta) {
                $cache = self::dariCache($pathAudio, $pathMeta);
                if ($cache !== null) return $cache;

                $hasil = self::panggilGemini($teks, $suara);
                if (! $hasil['ok']) return $hasil;

                Storage::disk('local')->put($pathAudio, $hasil['audio']);
                Storage::disk('local')->put($pathMeta, json_encode([
                    'provider' => 'gemini',
                    'model' => $hasil['model'],
                    'suara' => $suara,
                    'mime' => $hasil['mime'],
                    'dibuat_pada' => time(),
                ], JSON_UNESCAPED_SLASHES));
                self::pangkasCache($folder, $pathAudio);
                $hasil['cache'] = false;
                return $hasil;
            });
        } catch (\Throwable) {
            // Lock/cache gagal tidak boleh membocorkan detail server. Browser
            // tetap bisa membacakan sebagai fallback.
            return ['ok' => false, 'status' => 503, 'pesan' => 'Suara server sedang sibuk, memakai suara browser.'];
        }
    }

    public static function suara(): string
    {
        $suara = trim((string) config('services.gemini.tts_voice', 'Aoede'), " \t\n\r\0\x0B\"'");
        // Aoede adalah suara perempuan breezy. Daftar ini mencegah env salah
        // diam diam mengganti Nara menjadi suara laki laki.
        return in_array($suara, ['Aoede', 'Kore', 'Leda', 'Achernar', 'Autonoe', 'Callirrhoe', 'Despina', 'Erinome', 'Laomedeia', 'Pulcherrima', 'Sulafat', 'Vindemiatrix'], true)
            ? $suara : 'Aoede';
    }

    /** @return list<string> */
    public static function modelKandidat(): array
    {
        $utama = trim((string) config('services.gemini.tts_model', ''), " \t\n\r\0\x0B\"'");
        $daftar = array_filter([
            $utama,
            'gemini-3.8-flash-lite-tts',
            'gemini-3.1-flash-tts-preview',
            'gemini-2.5-flash-preview-tts',
        ]);
        return array_values(array_unique($daftar));
    }

    private static function normalisasiTeks(string $teks): string
    {
        $teks = html_entity_decode(strip_tags($teks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teks = preg_replace('/\s+/u', ' ', $teks) ?? '';
        return trim(mb_substr($teks, 0, 900));
    }

    private static function dariCache(string $pathAudio, string $pathMeta): ?array
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($pathAudio) || ! $disk->exists($pathMeta)) return null;
        if (time() - (int) $disk->lastModified($pathAudio) > self::UMUR_CACHE_DETIK) {
            $disk->delete([$pathAudio, $pathMeta]);
            return null;
        }
        $meta = json_decode((string) $disk->get($pathMeta), true);
        $audio = (string) $disk->get($pathAudio);
        if (! is_array($meta) || ($meta['provider'] ?? null) !== 'gemini' || $audio === '' || strlen($audio) > self::MAKS_AUDIO) {
            $disk->delete([$pathAudio, $pathMeta]);
            return null;
        }
        return [
            'ok' => true,
            'audio' => $audio,
            'mime' => in_array($meta['mime'] ?? '', ['audio/wav', 'audio/mpeg'], true) ? $meta['mime'] : 'audio/wav',
            'model' => is_string($meta['model'] ?? null) ? $meta['model'] : '',
            'suara' => is_string($meta['suara'] ?? null) ? $meta['suara'] : self::suara(),
            'cache' => true,
        ];
    }

    private static function panggilGemini(string $teks, string $suara): array
    {
        foreach (self::modelKandidat() as $model) {
            foreach (self::payloadKandidat($model, $teks, $suara) as $payload) {
                try {
                    $respons = GeminiApi::http(35)->acceptJson()->post(
                        'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent',
                        $payload
                    );
                } catch (\Throwable) {
                    continue;
                }
                if (! $respons->successful()) continue;
                $audio = self::ambilAudio($respons->json());
                if ($audio !== null) {
                    return ['ok' => true, 'audio' => $audio['audio'], 'mime' => $audio['mime'],
                        'model' => $model, 'suara' => $suara, 'cache' => false];
                }
            }
        }
        return ['ok' => false, 'status' => 503, 'pesan' => 'Suara server belum bisa dibuat, memakai suara browser.'];
    }

    /** Skema 3.8 dan skema TTS lama sama sama dicoba tanpa membuka kunci. */
    private static function payloadKandidat(string $model, string $teks, string $suara): array
    {
        $baru = [
            'contents' => [[
                'role' => 'user',
                'parts' => [[
                    'text' => $teks,
                    'speechMetadata' => ['style' => self::GAYA],
                ]],
            ]],
            'generationConfig' => [
                'responseModalities' => ['AUDIO'],
                'speechConfig' => [
                    'languageCode' => 'id-ID',
                    'voiceConfig' => ['voice' => $suara],
                ],
            ],
        ];
        $lama = [
            'contents' => [[
                'parts' => [[
                    'text' => 'Ucapkan persis teks berikut dalam Bahasa Indonesia dengan suara perempuan yang hangat, jelas, dan natural: ' . $teks,
                ]],
            ]],
            'generationConfig' => [
                'responseModalities' => ['AUDIO'],
                'speechConfig' => [
                    'voiceConfig' => [
                        'prebuiltVoiceConfig' => ['voiceName' => $suara],
                    ],
                ],
            ],
        ];
        return str_contains($model, '3.8') ? [$baru, $lama] : [$lama, $baru];
    }

    private static function ambilAudio(mixed $json): ?array
    {
        if (! is_array($json)) return null;
        foreach (($json['candidates'] ?? []) as $kandidat) {
            foreach (($kandidat['content']['parts'] ?? []) as $bagian) {
                $inline = $bagian['inlineData'] ?? $bagian['inline_data'] ?? null;
                if (! is_array($inline) || ! is_string($inline['data'] ?? null)) continue;
                $audio = base64_decode($inline['data'], true);
                if ($audio === false || strlen($audio) < 1024 || strlen($audio) > self::MAKS_AUDIO) continue;
                $mime = strtolower((string) ($inline['mimeType'] ?? $inline['mime_type'] ?? ''));
                if (str_starts_with($audio, 'RIFF') && substr($audio, 8, 4) === 'WAVE') {
                    return ['audio' => $audio, 'mime' => 'audio/wav'];
                }
                if (str_starts_with($audio, 'ID3') || str_contains($mime, 'mpeg') || str_contains($mime, 'mp3')) {
                    return ['audio' => $audio, 'mime' => 'audio/mpeg'];
                }
                // Model lama mengembalikan PCM 16 bit 24 kHz mono. Bungkus
                // menjadi WAV agar browser dan aplikasi bisa memutarnya.
                if (strlen($audio) % 2 === 0) {
                    return ['audio' => self::pcmKeWav($audio), 'mime' => 'audio/wav'];
                }
            }
        }
        return null;
    }

    private static function pcmKeWav(string $pcm, int $sampleRate = 24000): string
    {
        $byteRate = $sampleRate * 2;
        return 'RIFF' . pack('V', 36 + strlen($pcm)) . 'WAVE'
            . 'fmt ' . pack('VvvVVvv', 16, 1, 1, $sampleRate, $byteRate, 2, 16)
            . 'data' . pack('V', strlen($pcm)) . $pcm;
    }

    private static function pangkasCache(string $folder, string $pertahankan): void
    {
        $disk = Storage::disk('local');
        $berkas = collect($disk->files($folder))
            ->filter(fn ($path) => str_ends_with($path, '.audio'))
            ->map(fn ($path) => ['path' => $path, 'waktu' => (int) $disk->lastModified($path), 'ukuran' => (int) $disk->size($path)])
            ->sortByDesc('waktu')->values();
        $total = 0;
        foreach ($berkas as $i => $item) {
            $total += $item['ukuran'];
            $kedaluwarsa = time() - $item['waktu'] > self::UMUR_CACHE_DETIK;
            if ($item['path'] !== $pertahankan && ($kedaluwarsa || $i >= self::MAKS_BERKAS_CACHE || $total > self::MAKS_BYTE_CACHE)) {
                $disk->delete([$item['path'], str_replace('.audio', '.json', $item['path'])]);
            }
        }
    }
}
