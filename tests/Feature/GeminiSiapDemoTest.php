<?php
namespace Tests\Feature;

use App\Models\Catatan;
use App\Models\Conversation;
use App\Models\Store;
use App\Services\Agent\AgentService;
use App\Support\CatatanAi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Paket Gemini Live Siap Demo: pagar keluaran dan fallback tanpa kunci. */
class GeminiSiapDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function percakapan(): Conversation
    {
        $store = Store::first();
        $produk = $store->products()->where('name', 'Sepatu Runner X')->firstOrFail();
        return Conversation::create([
            'store_id' => $store->id, 'buyer_name' => 'Rani',
            'product_id' => $produk->id, 'status' => 'agent',
        ]);
    }

    public function test_susunan_gemini_yang_mengubah_nominal_ditolak_template_server_dipakai(): void
    {
        config(['services.gemini.key' => 'kunci-uji']);
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push(['candidates' => [['content' => ['parts' => [[
                'functionCall' => ['name' => 'ambil_keputusan', 'args' => ['intent' => 'negotiate', 'offer' => 180000]],
            ]]]]]], 200)
            ->push(['candidates' => [['content' => ['parts' => [[
                'text' => 'Deal saja di Rp150.000, harga lantai toko ini memang segitu.',
            ]]]]]], 200);

        $msg = app(AgentService::class)->handle($this->percakapan(), 'bisa kurang jauh nggak kak');

        $this->assertStringContainsString('228.000', $msg->body);
        $this->assertStringNotContainsString('150.000', $msg->body);
        $this->assertStringNotContainsStringIgnoringCase('harga lantai', $msg->body);
    }

    public function test_susunan_gemini_dengan_nominal_server_boleh_dipakai(): void
    {
        config(['services.gemini.key' => 'kunci-uji']);
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push(['candidates' => [['content' => ['parts' => [[
                'functionCall' => ['name' => 'ambil_keputusan', 'args' => ['intent' => 'negotiate', 'offer' => 180000]],
            ]]]]]], 200)
            ->push(['candidates' => [['content' => ['parts' => [[
                'text' => 'Belum bisa segitu, Kak. Dari saya Rp228.000 untuk Sepatu Runner X, sudah potongan khusus dari harga normal.',
            ]]]]]], 200);

        $msg = app(AgentService::class)->handle($this->percakapan(), 'bisa kurang jauh nggak kak');

        $this->assertSame('gemini', $msg->meta['mesin']);
        $this->assertStringContainsString('Rp228.000', $msg->body);
    }

    public function test_tanpa_kunci_nego_catatan_dan_perintah_verifikasi_jujur_lokal(): void
    {
        config(['services.gemini.key' => null]);
        Http::fake();

        $msg = app(AgentService::class)->handle($this->percakapan(), '180rb bisa?');
        $this->assertSame('stub-lokal', $msg->meta['mesin']);
        $this->assertStringContainsString('228.000', $msg->body);

        $toko = Store::first();
        $catatan = Catatan::create([
            'store_id' => $toko->id, 'judul' => 'SOP Kirim',
            'isi_html' => '<p>Paket dikirim sesudah pembayaran terverifikasi oleh pemilik toko.</p>',
            'isi_teks' => 'Paket dikirim sesudah pembayaran terverifikasi oleh pemilik toko.',
        ]);
        $usulan = app(CatatanAi::class)->usulan('ringkas', $catatan, $toko);
        $this->assertStringContainsString('Mesin lokal', $usulan['mesin']);

        $this->artisan('gemini:tes')
            ->expectsOutputToContain('GEMINI_API_KEY belum terpasang')
            ->expectsOutputToContain('mesin lokal')
            ->assertFailed();
        Http::assertNothingSent();
    }
}
