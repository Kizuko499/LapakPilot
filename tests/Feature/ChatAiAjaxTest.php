<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ChatAiAjaxTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); config(['services.gemini.key' => '']); }

    public function test_asisten_belanja_ajax_menjawab_json_tanpa_redirect(): void {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $hasil = $this->actingAs($pembeli)
            ->postJson('/toko/asisten', ['pesan' => 'Cari sepatu lari sekitar 200 ribu'])
            ->assertOk()
            ->assertJsonStructure(['pesan' => ['dari', 'teks', 'produk'], 'chat_id', 'izin_pending']);
        $this->assertSame('agen', $hasil->json('pesan.dari'));
        $this->assertNotEmpty($hasil->json('pesan.produk'));
        // Riwayat tetap tersimpan untuk kunjungan berikutnya.
        $this->get('/toko/asisten')->assertOk()->assertSee('Sepatu Runner X');
    }

    public function test_nara_panel_ajax_menjawab_json_tanpa_redirect(): void {
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($pemilik)
            ->postJson('/agen/panel/tanya', ['pesan' => 'Ringkasan barang yang ada', 'konteks' => 'Ringkasan'])
            ->assertOk()
            ->assertJsonStructure(['teks', 'chat_id']);
    }

    public function test_view_chat_ai_ajax_bubble_berpikir_draft_dan_retry(): void {
        $asisten = file_get_contents(resource_path('views/shop/asisten.blade.php'));
        $this->assertStringContainsString('bubblePengguna', $asisten);
        $this->assertStringContainsString('bubbleBerpikir', $asisten);
        $this->assertStringContainsString('lp-draft-asisten-belanja', $asisten);
        $this->assertStringContainsString('Coba lagi', $asisten);
        $this->assertStringContainsString("headers: { 'Accept': 'application/json'", $asisten);

        $nara = file_get_contents(resource_path('views/partials/agen-melayang.blade.php'));
        $this->assertStringContainsString('bubblePenuh', $nara);
        $this->assertStringContainsString('berpikirPenuh', $nara);
        $this->assertStringContainsString('lp-draft-nara-penuh', $nara);
        $this->assertStringContainsString('lp-draft-nara-panel', $nara);
        $this->assertStringNotContainsString('window.location.reload()', $nara);
    }
}
