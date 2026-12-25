<?php
namespace Tests\Feature;

use App\Support\GeminiApi;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Error SSL 60 lokal Windows: bundle CA diteruskan eksplisit, verify tidak dimatikan. */
class GeminiCaBundleTest extends TestCase
{
    public function test_ca_bundle_env_diteruskan_sebagai_verify_guzzle(): void
    {
        $bundle = tempnam(sys_get_temp_dir(), 'cacert');
        file_put_contents($bundle, "-----BEGIN CERTIFICATE-----\nuji\n-----END CERTIFICATE-----\n");
        try {
            config(['services.gemini.key' => 'kunci-uji', 'services.gemini.ca_bundle' => '"' . $bundle . '"']);
            Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['ok' => true], 200)]);

            $this->assertSame($bundle, GeminiApi::caBundle());
            $this->assertSame('GEMINI_CA_BUNDLE', GeminiApi::sumberCaBundle());
            $this->assertSame($bundle, GeminiApi::http(5)->getOptions()['verify']);

            GeminiApi::http(5)->post(GeminiApi::url(), ['contents' => []]);
            Http::assertSent(fn ($req) => $req->hasHeader('x-goog-api-key', 'kunci-uji'));
        } finally {
            @unlink($bundle);
        }
    }

    public function test_bundle_bukan_pem_ditolak_dan_diagnosis_errno_aman(): void
    {
        $bundle = tempnam(sys_get_temp_dir(), 'cacert');
        file_put_contents($bundle, '<html>bukan sertifikat</html>');
        try {
            config(['services.gemini.ca_bundle' => $bundle]);
            $this->assertStringContainsString('tidak valid', GeminiApi::sumberCaBundle());
            $e = new \Illuminate\Http\Client\ConnectionException('cURL error 60: SSL certificate problem');
            $d = GeminiApi::diagnosisKoneksi($e);
            $this->assertStringContainsString('cURL error 60', $d);
            $this->assertStringContainsString('sertifikat Google tidak dipercaya', $d);
            $this->assertStringNotContainsString('kunci-uji', $d);
        } finally { @unlink($bundle); }
    }

    public function test_path_windows_slash_dinormalisasi_backslash_dan_realpath(): void
    {
        $this->assertSame(
            'E:\\APK\\laragon\\bin\\php\\php-8.3.37-Win32-vs16-x64\\cacert.pem',
            GeminiApi::normalisasiPathBundle('"E:/APK/laragon/bin/php/php-8.3.37-Win32-vs16-x64/cacert.pem"')
        );
        $this->assertSame('\\\\server\\share\\cacert.pem', GeminiApi::normalisasiPathBundle('//server/share/cacert.pem'));

        $bundle = tempnam(sys_get_temp_dir(), 'cacert');
        file_put_contents($bundle, "-----BEGIN CERTIFICATE-----\nuji\n-----END CERTIFICATE-----\n");
        try {
            // Path tidak kanonis (/./) harus kembali sebagai realpath untuk verify.
            config(['services.gemini.ca_bundle' => dirname($bundle) . '/./' . basename($bundle)]);
            $this->assertSame(realpath($bundle), GeminiApi::caBundle());
            $this->assertSame(realpath($bundle), GeminiApi::http(5)->getOptions()['verify']);
        } finally { @unlink($bundle); }
    }

    public function test_diagnosis_invalid_argument_menyebut_pesan_asli_tanpa_kunci(): void
    {
        config(['services.gemini.ca_bundle' => 'E:/APK/laragon/bin/php/php-8.3.37-Win32-vs16-x64/cacert.pem']);
        $e = new \InvalidArgumentException('SSL CA bundle not found: E:/APK/cacert.pem');
        $d = GeminiApi::diagnosisKoneksi($e);
        $this->assertStringContainsString('SSL CA bundle not found', $d);
        $this->assertStringContainsString('path absolut Windows backslash', $d);

        $e2 = new \InvalidArgumentException('Unable to set cURL option CURLOPT_CAINFO. x-goog-api-key: AQ.rahasia123456');
        $d2 = GeminiApi::diagnosisKoneksi($e2);
        $this->assertStringContainsString('CURLOPT_CAINFO', $d2);
        $this->assertStringNotContainsString('rahasia123456', $d2);
    }

    public function test_bundle_tidak_ada_verify_tetap_true_bukan_false(): void
    {
        config(['services.gemini.ca_bundle' => '/path/tidak/ada/cacert.pem']);
        // Bila php.ini mesin uji punya bundle, itu yang dipakai; selain itu true.
        $verify = GeminiApi::http(5)->getOptions()['verify'];
        $this->assertNotFalse($verify);
        $this->assertTrue($verify === true || (is_string($verify) && is_file($verify)));
    }
}
