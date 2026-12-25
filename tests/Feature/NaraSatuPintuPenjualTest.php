<?php
namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NaraSatuPintuPenjualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['services.gemini.key' => null]);
        $this->actingAs(User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail());
    }

    public function test_menu_agen_terpisah_dihilangkan_dan_url_lama_ke_nara(): void
    {
        $this->get('/konsol')->assertOk()
            ->assertSee('Pengaturan Nara')->assertSee('Perintah ke Nara')
            ->assertSee('Statistik Nara')->assertSee('data-form-nara', false)
            ->assertDontSee('Asisten Pemilik')->assertDontSee('Statistik Agen')
            ->assertDontSee('Pengaturan Agen')->assertDontSee('Agen rekap');
        $this->get('/asisten')->assertRedirect('/chat-agen?dari=asisten');
        $this->get('/statistik-agen')->assertRedirect('/rekap-optimasi?tab=nara&bab=agen');
        $this->get('/pagar')->assertRedirect('/pengaturan-nara?tab=lanjutan#pagar-harga');
        $this->get('/pengaturan-nara?tab=lanjutan')->assertOk()->assertSee('Pengaturan Nara')
            ->assertDontSee('Asisten Pemilik')->assertDontSee('Statistik Agen');
    }

    public function test_semua_status_pekerjaan_penjual_lewat_chat_nara(): void
    {
        foreach ([
            'Status persetujuan Nara' => 'Status persetujuan Nara',
            'Status sambungan Drive Telegram WhatsApp email' => 'Status sambungan lewat Nara',
            'Ulasan dan usulan Nara' => 'Status ulasan lewat Nara',
            'Status catatan' => 'Catatan juga lewat saya, Nara',
            'Kupon otomatis Nara' => 'Status kupon lewat Nara',
            'Rapikan katalog' => 'Rapian katalog lewat Nara',
            'Rekap dan statistik Nara' => 'Rekap dan statistik Nara',
        ] as $pesan => $jawaban) {
            $this->postJson('/agen/panel/tanya', ['pesan' => $pesan, 'konteks' => 'Ringkasan'])
                ->assertOk()->assertSee($jawaban)->assertDontSee('harga lantai');
        }
    }

    public function test_pintu_nara_berkonteks_di_tab_operasional(): void
    {
        foreach (['/persetujuan', '/ulasan', '/kupon', '/katalog', '/rekap-optimasi', '/sambungan'] as $url) {
            $this->get($url)->assertOk()->assertSee('Satu pintu Nara')
                ->assertSee('data-buka-nara', false)->assertSee('data-perintah-nara', false);
        }
    }
}
