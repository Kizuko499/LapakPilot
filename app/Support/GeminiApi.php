<?php

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Normalisasi konfigurasi Gemini tanpa pernah menampilkan nilai kunci.
 *
 * Kunci format lama (AIza...) dan format baru (AQ...) sama sama dikirim
 * lewat header x-goog-api-key. Spasi atau tanda kutip yang ikut tersalin
 * dari .env dibuang di sini supaya tidak membuat Google menolak kunci
 * yang sebenarnya benar.
 */
class GeminiApi
{
    public static function kunci(): string
    {
        return trim((string) config('services.gemini.key', ''), " \t\n\r\0\x0B\"'");
    }

    public static function model(): string
    {
        $model = trim((string) config('services.gemini.model', ''), " \t\n\r\0\x0B\"'");

        return $model !== '' ? $model : 'gemini-3.5-flash-lite';
    }

    public static function url(): string
    {
        return 'https://generativelanguage.googleapis.com/v1beta/models/'
            . self::model() . ':generateContent';
    }

    /** Kategori aman untuk diagnosis, bukan potongan kunci. */
    public static function kategoriKunci(): string
    {
        $kunci = self::kunci();
        if ($kunci === '') return 'kosong';
        if (str_starts_with($kunci, 'AQ.')) return 'format-baru';
        if (str_starts_with($kunci, 'AIza')) return 'format-lama';

        return 'format-lain';
    }

    /**
     * Path bundle CA untuk verifikasi TLS Gemini.
     *
     * Urutan: GEMINI_CA_BUNDLE, curl.cainfo, openssl.cafile. Di Windows
     * lokal, cURL PHP kadang tidak memakai curl.cainfo php.ini sehingga
     * error 60 muncul walau path benar; karena itu path diteruskan
     * eksplisit ke Guzzle sebagai opsi verify. Verifikasi tidak pernah
     * dimatikan: tanpa bundle yang ada, verify tetap true (bawaan sistem).
     */
    /**
     * Normalisasi path bundle: kutip dibuang, path Windows E:/... menjadi
     * E:\... (cURL/OpenSSL Windows menolak sebagian path slash saat
     * CURLOPT_CAINFO dipasang Guzzle, melempar InvalidArgumentException),
     * path UNC tetap \\server\share.
     */
    public static function normalisasiPathBundle(string $path): string
    {
        $path = trim($path, " \t\n\r\0\x0B\"'");
        if (preg_match('#^[A-Za-z]:/#', $path)) {
            $path = str_replace('/', '\\', $path);
        } elseif (str_starts_with($path, '//')) {
            $path = '\\\\' . str_replace('/', '\\', substr($path, 2));
        }
        return $path;
    }

    /** Normalisasi path Windows/relatif dan pastikan isinya bundle PEM. */
    private static function pathBundleValid(string $path): ?string
    {
        $path = self::normalisasiPathBundle($path);
        if ($path === '') return null;
        $kandidat = [$path, str_replace('\\', '/', $path)];
        if (! preg_match('#^(?:[A-Za-z]:[\\\\/]|/|\\\\\\\\)#', $path)) {
            $kandidat[] = base_path($path);
        }
        foreach (array_unique($kandidat) as $coba) {
            if (! is_file($coba) || ! is_readable($coba)) continue;
            $kepala = (string) @file_get_contents($coba, false, null, 0, 65536);
            if (! str_contains($kepala, '-----BEGIN CERTIFICATE-----')) continue;
            // realpath memberi bentuk kanonis OS (backslash di Windows),
            // bentuk yang diterima file_exists dan CURLOPT_CAINFO Guzzle.
            $nyata = realpath($coba);
            return $nyata !== false ? $nyata : self::normalisasiPathBundle($coba);
        }
        return null;
    }

    public static function caBundle(): ?string
    {
        foreach ([
            (string) config('services.gemini.ca_bundle', ''),
            (string) ini_get('curl.cainfo'),
            (string) ini_get('openssl.cafile'),
        ] as $path) {
            $valid = self::pathBundleValid($path);
            if ($valid !== null) return $valid;
        }
        return null;
    }

    public static function sumberCaBundle(): string
    {
        $env = trim((string) config('services.gemini.ca_bundle', ''), " \t\n\r\0\x0B\"'");
        if ($env !== '') {
            return self::pathBundleValid($env) !== null
                ? 'GEMINI_CA_BUNDLE'
                : 'GEMINI_CA_BUNDLE tidak valid atau tidak terbaca';
        }
        foreach (['curl.cainfo', 'openssl.cafile'] as $ini) {
            if (self::pathBundleValid((string) ini_get($ini)) !== null) return $ini;
        }
        return 'bawaan sistem';
    }

    /**
     * Diagnosis aman dari exception koneksi: errno cURL asli dari rantai
     * exception dan pesan asli yang disanitasi (tanpa kunci/token), bukan
     * label generik. InvalidArgumentException Guzzle soal bundle CA atau
     * opsi cURL disebut apa adanya supaya penyebabnya langsung ketahuan.
     */
    public static function diagnosisKoneksi(\Throwable $e): string
    {
        $errno = null;
        $pesan = '';
        for ($t = $e; $t !== null; $t = $t->getPrevious()) {
            $konteks = method_exists($t, 'getHandlerContext') ? $t->getHandlerContext() : [];
            if ($errno === null && is_array($konteks) && isset($konteks['errno'])) $errno = (int) $konteks['errno'];
            if ($errno === null && preg_match('/cURL error (\d+)/i', $t->getMessage(), $m)) $errno = (int) $m[1];
            if ($pesan === '' && $t->getMessage() !== '') $pesan = $t->getMessage();
        }
        // Sanitasi: buang nilai header kunci dan token panjang apa pun.
        $pesanAman = preg_replace('/(x-goog-api-key\s*[:=]\s*)\S+/i', '$1[disembunyikan]', $pesan) ?? '';
        $pesanAman = preg_replace('/\b(?:AIza|AQ\.)[A-Za-z0-9._\-]{8,}\b/', '[kunci disembunyikan]', $pesanAman) ?? '';
        $pesanAman = trim(mb_substr($pesanAman, 0, 220));

        $kategori = match (true) {
            $errno === 6 => 'DNS tidak bisa menerjemahkan host Google',
            $errno === 7 => 'koneksi ke Google ditolak atau tidak terjangkau',
            $errno === 28 => 'timeout menghubungi Google',
            $errno === 35 => 'handshake SSL gagal',
            $errno === 47 => 'redirect berputar',
            $errno === 60 => 'sertifikat Google tidak dipercaya bundle CA yang dipakai',
            $errno === 77 => 'file bundle CA tidak bisa dibaca cURL',
            str_contains($pesan, 'SSL CA bundle not found') => 'Guzzle tidak menemukan file bundle CA di path verify, periksa GEMINI_CA_BUNDLE memakai path absolut Windows backslash',
            str_contains($pesan, 'Unable to set cURL option') => 'cURL menolak opsi yang dipasang, biasanya CURLOPT_CAINFO dengan path bundle yang tidak diterima Windows',
            default => 'koneksi gagal sebelum respons HTTP',
        };
        return class_basename($e) . ($errno !== null ? ', cURL error ' . $errno : '') . ': ' . $kategori
            . ($pesanAman !== '' ? ' Pesan asli: ' . $pesanAman : '')
            . ' CA bundle: ' . self::sumberCaBundle() . '.';
    }

    /** Klien HTTP Gemini: header kunci, timeout, verify TLS eksplisit. */
    public static function http(int $timeout = 10): PendingRequest
    {
        $opsi = [
            'verify' => self::caBundle() ?? true,
            'connect_timeout' => min(5, $timeout),
        ];
        // Windows lokal sering menggantung di IPv6/DNS; Google punya IPv4.
        // Di server non-Windows perilaku jaringan tidak diubah.
        if (PHP_OS_FAMILY === 'Windows' && defined('CURL_IPRESOLVE_V4')) {
            // Tanpa opsi cURL mentah: sebagian build cURL Windows menolak
            // CURLOPT_HTTP_VERSION lewat Guzzle (InvalidArgumentException).
            $opsi['force_ip_resolve'] = 'v4';
        }
        return Http::withHeaders(['x-goog-api-key' => self::kunci()])
            ->timeout($timeout)
            ->withOptions($opsi);
    }

    public static function konfigurasiTercache(): bool
    {
        return app()->configurationIsCached();
    }
}
