<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\Agent\IntentStub;
use App\Support\BatasanNara;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditAgenNaraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.gemini.key' => null]);
    }

    private function penjual(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    public function test_selalu_aktif_menyalakan_chat_di_form(): void
    {
        $this->actingAs($this->penjual())->get('/pengaturan-nara?tab=lanjutan')->assertOk()
            ->assertSee('nyalakanChat', false)
            ->assertSee("radio.value === 'selalu'", false)
            ->assertSee('Chat Nara mati');
    }

    public function test_chat_mati_menolak_semua_perintah_panel(): void
    {
        $setelan = BatasanNara::preset('cepat');
        $setelan['kemampuan']['chat'] = false;
        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        $toko->guardrail->update(['nara_limits' => $setelan]);
        $this->actingAs($this->penjual())
            ->postJson('/agen/panel/tanya', ['pesan' => 'stok apa yang menipis'])
            ->assertForbidden();
    }

    public function test_sinonim_promo_barang_email_terklasifikasi(): void
    {
        $this->assertContains('kupon', BatasanNara::kemampuanSemuaUntukPesan('buatkan promo 20%'));
        $this->assertContains('katalog', BatasanNara::kemampuanSemuaUntukPesan('daftar barang'));
        $this->assertContains('sambungan', BatasanNara::kemampuanSemuaUntukPesan('status email'));
        $this->assertContains('drive', BatasanNara::kemampuanSemuaUntukPesan('buka docs.google.com/file'));
    }

    public function test_intent_deal_ketat_dan_nominal(): void
    {
        $stub = new IntentStub();
        $this->assertSame('product_question', $stub->detect('boleh tanya stok?')['type']);
        $this->assertSame('product_question', $stub->detect('iya kak')['type']);
        $this->assertSame('accept', $stub->detect('deal')['type']);
        $this->assertSame('shipping', $stub->detect('ongkir 20rb ya?')['type']);
        $this->assertSame(180000, $stub->detect('180rb')['offer']);
        $this->assertSame(1500000, $stub->detect('tawar 1,5 juta')['offer']);
        $this->assertSame(228000, $stub->detect('228.000 bisa?')['offer']);
    }

    public function test_script_ruang_penuh_tidak_rusak_dan_mic_digerbang(): void
    {
        $blade = file_get_contents(resource_path('views/chat-agen/index.blade.php'));
        $this->assertStringNotContainsString("<script>\n    });", $blade);
        $this->assertStringContainsString("batasanNara['kemampuan']['mic']", $blade);
    }
}
