<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NaraMicTabTest extends TestCase {
    use RefreshDatabase;

    public function test_tab_mic_nara_panel_dan_ruang_penuh(): void {
        $this->seed();
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($pemilik);

        foreach (['/konsol', '/chat-agen'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('data-nara-mic-tab', false)
                ->assertSee('Bicara ke Nara')
                ->assertSee('data-mic-rekam', false)
                ->assertSee('data-mic-gelombang', false)
                ->assertSee('data-mic-timer', false)
                ->assertSee('data-mic-transkrip', false)
                ->assertSee('data-mic-jeda', false)
                ->assertSee('data-mic-selesai', false)
                ->assertSee('data-mic-batal', false)
                ->assertSee('data-mic-rekam-label', false)
                ->assertSee('data-mic-jeda-label', false)
                ->assertSee('nara-mic-ikon', false)
                ->assertSee('ikonJeda', false)
                ->assertSee('<rect x="6.5" y="5" width="4" height="14"', false)
                ->assertDontSee('Ⅱ', false)
                ->assertSee("pengenalIni.lang = 'id-ID'", false)
                ->assertSee('pengenalIni.maxAlternatives = 3', false)
                ->assertSee('function gabungTeks', false)
                ->assertSee('function komitSementara', false)
                ->assertSee('sesiPengenal', false)
                ->assertSee('finalDiproses', false)
                ->assertSee('noiseSuppression: true', false)
                ->assertSee("elTranskrip.contentEditable = bisaEdit ? 'true' : 'false'", false)
                ->assertSee('pengenal.interimResults = true', false)
                ->assertSee('MediaRecorder', false)
                ->assertSee('Izin mikrofon ditolak')
                ->assertSee('Hasil suara masuk kotak chat. Edit dulu bila perlu');
        }
    }
}
