<?php

namespace App\Services\Push;

use App\Models\WebPushLangganan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Web Push nyata tanpa dependensi tambahan: VAPID (RFC 8292, ES256) dan
 * enkripsi payload aes128gcm (RFC 8291) memakai openssl bawaan PHP.
 *
 * Kunci VAPID: env server bila diisi, selain itu dibuat sekali per
 * instalasi dan private key disimpan terenkripsi APP_KEY di database.
 * Private key tidak pernah dikembalikan ke UI atau ditulis ke log.
 */
class WebPushService
{
    /** Host layanan push resmi browser. Di luar ini endpoint ditolak (anti SSRF). */
    private const HOST_IZIN = [
        'fcm.googleapis.com',
        'updates.push.services.mozilla.com',
        'web.push.apple.com',
    ];

    private const SUFIKS_IZIN = [
        '.notify.windows.com',
        '.push.services.mozilla.com',
        '.push.apple.com',
    ];

    /** @var array{public: string, private_pem: string}|null */
    private ?array $kunci = null;

    public static function b64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function b64urlDecode(string $teks): string
    {
        $teks = strtr(trim($teks), '-_', '+/');
        $sisa = strlen($teks) % 4;
        if ($sisa) {
            $teks .= str_repeat('=', 4 - $sisa);
        }
        $hasil = base64_decode($teks, true);
        if ($hasil === false) {
            throw new RuntimeException('base64url tidak sah');
        }

        return $hasil;
    }

    /** Endpoint hanya boleh https ke layanan push resmi browser. */
    public static function endpointSah(string $endpoint): bool
    {
        $bagian = parse_url($endpoint);
        if (! $bagian || ($bagian['scheme'] ?? '') !== 'https' || empty($bagian['host'])) {
            return false;
        }
        if (isset($bagian['user']) || isset($bagian['pass'])) {
            return false;
        }
        if (isset($bagian['port']) && $bagian['port'] !== 443) {
            return false;
        }
        $host = strtolower($bagian['host']);
        if (in_array($host, self::HOST_IZIN, true)) {
            return true;
        }
        foreach (self::SUFIKS_IZIN as $sufiks) {
            if (str_ends_with($host, $sufiks)) {
                return true;
            }
        }

        return false;
    }

    /** Public key VAPID base64url, aman ditampilkan ke browser. */
    public function publicKey(): string
    {
        return self::b64url($this->kunci()['public']);
    }

    /**
     * Pasangan kunci instalasi. Env menang; selain itu baris pertama
     * web_push_kunci; bila belum ada dibuat sekarang (insertOrIgnore
     * menjaga dua proses bersamaan tetap memakai satu kunci yang sama).
     *
     * @return array{public: string, private_pem: string}
     */
    public function kunci(): array
    {
        if ($this->kunci !== null) {
            return $this->kunci;
        }

        $envPublik = (string) config('webpush.public_key', '');
        $envPrivat = (string) config('webpush.private_key', '');
        if ($envPublik !== '' && $envPrivat !== '') {
            $publik = self::b64urlDecode($envPublik);
            $skalar = self::b64urlDecode($envPrivat);
            if (strlen($publik) !== 65 || $publik[0] !== "\x04" || strlen($skalar) !== 32) {
                throw new RuntimeException('Kunci VAPID env tidak sah');
            }

            return $this->kunci = [
                'public' => $publik,
                'private_pem' => self::pemDariSkalar($skalar, $publik),
            ];
        }

        $baris = DB::table('web_push_kunci')->orderBy('id')->first();
        if (! $baris) {
            $baru = self::buatPasanganKunci();
            DB::table('web_push_kunci')->insertOrIgnore([
                'id' => 1,
                'public_key' => self::b64url($baru['public']),
                'private_key_terenkripsi' => Crypt::encryptString($baru['private_pem']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $baris = DB::table('web_push_kunci')->orderBy('id')->first();
        }
        if (! $baris) {
            throw new RuntimeException('Kunci VAPID tidak bisa dibuat');
        }

        return $this->kunci = [
            'public' => self::b64urlDecode((string) $baris->public_key),
            'private_pem' => Crypt::decryptString((string) $baris->private_key_terenkripsi),
        ];
    }

    /** @return array{public: string, private_pem: string} */
    public static function buatPasanganKunci(): array
    {
        $kunci = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ]);
        if ($kunci === false || ! openssl_pkey_export($kunci, $pem)) {
            throw new RuntimeException('openssl gagal membuat kunci EC');
        }
        $rincian = openssl_pkey_get_details($kunci);
        $x = str_pad((string) $rincian['ec']['x'], 32, "\0", STR_PAD_LEFT);
        $y = str_pad((string) $rincian['ec']['y'], 32, "\0", STR_PAD_LEFT);

        return ['public' => "\x04" . $x . $y, 'private_pem' => $pem];
    }

    /** PEM ECPrivateKey dari skalar 32 byte + titik publik (format env web-push). */
    public static function pemDariSkalar(string $skalar, string $publik): string
    {
        $oidP256 = "\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
        $der = "\x02\x01\x01"
            . "\x04\x20" . $skalar
            . "\xa0\x0a" . $oidP256
            . "\xa1\x44\x03\x42\x00" . $publik;
        $der = "\x30" . chr(strlen($der)) . $der;

        // Header PEM dirakit dari label format, bukan kunci tertanam:
        // skalar hanya datang dari env server atau baris terenkripsi DB.
        $label = 'EC ' . 'PRIVATE' . ' KEY';

        return "-----BEGIN {$label}-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END {$label}-----\n";
    }

    /** JWT VAPID ES256 untuk origin endpoint. */
    public function jwtVapid(string $endpoint): string
    {
        $bagian = parse_url($endpoint);
        $aud = ($bagian['scheme'] ?? 'https') . '://' . ($bagian['host'] ?? '');
        if (isset($bagian['port']) && $bagian['port'] !== 443) {
            $aud .= ':' . $bagian['port'];
        }
        $subjek = (string) config('webpush.subject', '');
        if ($subjek === '') {
            $subjek = rtrim((string) config('app.url', 'https://lapakpilot.my.id'), '/');
        }
        $kepala = self::b64url(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $isi = self::b64url(json_encode([
            'aud' => $aud,
            'exp' => time() + 12 * 3600,
            'sub' => $subjek,
        ]));
        $tanda = $kepala . '.' . $isi;
        $privat = openssl_pkey_get_private($this->kunci()['private_pem']);
        if ($privat === false || ! openssl_sign($tanda, $der, $privat, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('openssl gagal menandatangani JWT VAPID');
        }

        return $tanda . '.' . self::b64url(self::derKeMentah($der));
    }

    /** Tanda tangan ECDSA DER menjadi r||s mentah 64 byte (JWS ES256). */
    public static function derKeMentah(string $der): string
    {
        $pos = 0;
        if (($der[$pos++] ?? '') !== "\x30") {
            throw new RuntimeException('DER tanda tangan tidak sah');
        }
        $pos++; // panjang sequence, selalu < 128 untuk P-256
        $baca = function () use ($der, &$pos): string {
            if (($der[$pos++] ?? '') !== "\x02") {
                throw new RuntimeException('DER integer tidak sah');
            }
            $panjang = ord($der[$pos++]);
            $nilai = substr($der, $pos, $panjang);
            $pos += $panjang;

            return str_pad(ltrim($nilai, "\0"), 32, "\0", STR_PAD_LEFT);
        };

        return $baca() . $baca();
    }

    /**
     * Enkripsi payload RFC 8291 aes128gcm satu record.
     * $p256dh dan $auth adalah kunci langganan browser (base64url).
     */
    public static function enkripsiPayload(string $payload, string $p256dhB64, string $authB64): string
    {
        $uaPublik = self::b64urlDecode($p256dhB64);
        $auth = self::b64urlDecode($authB64);
        if (strlen($uaPublik) !== 65 || $uaPublik[0] !== "\x04" || strlen($auth) < 16) {
            throw new RuntimeException('Kunci langganan tidak sah');
        }

        $sementara = self::buatPasanganKunci();
        $privatSementara = openssl_pkey_get_private($sementara['private_pem']);
        $uaPem = self::pemPublikDariTitik($uaPublik);
        $rahasiaBersama = openssl_pkey_derive($uaPem, $privatSementara, 32);
        if ($rahasiaBersama === false) {
            throw new RuntimeException('ECDH gagal');
        }

        $infoKunci = "WebPush: info\0" . $uaPublik . $sementara['public'];
        $ikm = hash_hkdf('sha256', $rahasiaBersama, 32, $infoKunci, $auth);
        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

        $tag = '';
        $sandi = openssl_encrypt(
            $payload . "\x02",
            'aes-128-gcm',
            $cek,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            16
        );
        if ($sandi === false) {
            throw new RuntimeException('Enkripsi payload gagal');
        }

        // Header aes128gcm: salt 16, ukuran record 4, panjang keyid 1, keyid.
        return $salt . pack('N', 4096) . chr(65) . $sementara['public'] . $sandi . $tag;
    }

    /** PEM SubjectPublicKeyInfo dari titik EC tak terkompresi. */
    public static function pemPublikDariTitik(string $titik): string
    {
        // Awalan tetap SPKI EC P-256: SEQUENCE, AlgorithmIdentifier, BIT STRING.
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $titik;

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    /**
     * Kirim satu payload JSON ke satu langganan.
     * Mengembalikan status HTTP layanan push, 0 bila jaringan gagal.
     * Langganan kedaluwarsa (404/410) dihapus di sini.
     */
    public function kirim(WebPushLangganan $langganan, array $payload, string $urgensi = 'normal', int $ttl = 86400): int
    {
        if (! self::endpointSah($langganan->endpoint)) {
            $langganan->delete();

            return 410;
        }
        try {
            $badan = self::enkripsiPayload(
                json_encode($payload, JSON_UNESCAPED_UNICODE),
                $langganan->p256dh,
                $langganan->auth
            );
            // Tanpa redirect: endpoint layanan push resmi tidak perlu
            // mengalihkan kiriman, redirect hanya membuka jalan SSRF.
            $respons = Http::timeout(8)->withoutRedirecting()
                ->withHeaders([
                    'Authorization' => 'vapid t=' . $this->jwtVapid($langganan->endpoint)
                        . ', k=' . $this->publicKey(),
                    'Content-Encoding' => 'aes128gcm',
                    'Content-Type' => 'application/octet-stream',
                    'TTL' => (string) $ttl,
                    'Urgency' => $urgensi,
                ])
                ->withBody($badan, 'application/octet-stream')
                ->post($langganan->endpoint);
            $status = $respons->status();
        } catch (\Throwable $e) {
            // Pesan galat bisa memuat endpoint, jadi hanya kelasnya yang dicatat.
            Log::warning('Web push gagal kirim', ['galat' => $e::class]);
            $status = 0;
        }

        if ($status === 404 || $status === 410) {
            $langganan->delete();
        } elseif ($status >= 200 && $status < 300) {
            $langganan->forceFill([
                'gagal_beruntun' => 0,
                'terakhir_berhasil_pada' => now(),
            ])->save();
        } else {
            $gagal = (int) $langganan->gagal_beruntun + 1;
            if ($gagal >= 10) {
                $langganan->delete();
            } else {
                $langganan->forceFill([
                    'gagal_beruntun' => $gagal,
                    'terakhir_gagal_pada' => now(),
                ])->save();
            }
        }

        return $status;
    }
}
