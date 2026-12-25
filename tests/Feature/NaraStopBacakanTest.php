<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NaraStopBacakanTest extends TestCase {
    use RefreshDatabase;

    public function test_stop_bacakan_nara_panel_dan_ruang_penuh(): void {
        $this->seed();
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($pemilik);

        foreach (['/konsol', '/chat-agen'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Stop bacakan')
                ->assertSee('Stop bacakan jawaban Nara')
                ->assertSee('Bacakan jawaban Nara')
                ->assertSee('aria-pressed', false)
                ->assertSee('naraTombolBacaAktif === baca', false)
                ->assertSee('hentikanBacakan();', false)
                ->assertSee('speechSynthesis.cancel();', false)
                ->assertSee('ucap.onend = bacaBerikutnya;', false)
                ->assertSee('antre.push(sisa.slice(0, batas).trim());', false)
                ->assertSee('speechSynthesis.resume()', false)
                ->assertSee('Suara tersimpan tidak tersedia lagi di browser ini', false)
                ->assertSee("window.addEventListener('pagehide', hentikanBacakan);", false)
                ->assertSee('Bacakan dihentikan.')
                ->assertSee('Pilih suara bacakan Nara')
                ->assertSee('Suara bacakan Nara')
                ->assertSee('Perempuan server langsung')
                ->assertSee('Suara perempuan server dicoba langsung')
                ->assertSee('/nara/suara/bacakan', false)
                ->assertSee('Suara perempuan Indonesia tidak tersedia di browser ini')
                ->assertSee('lp-nara-suara-bacakan', false)
                ->assertSee('speechSynthesis.getVoices()', false)
                ->assertSee('ucap.voice = hasilSuara.suara;', false)
                ->assertSee("speechSynthesis.addEventListener('voiceschanged'", false)
                ->assertSee('data-nara-suara-panel', false)
                ->assertSee('data-nara-suara-pilih', false);
        }

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.nara-baca.is-bacakan', $css);
        $this->assertStringContainsString('html.gelap .nara-baca.is-bacakan', $css);
        $this->assertStringContainsString('@media(max-width:640px){.nara-baca{min-height:36px', $css);
        $this->assertStringContainsString('.nara-suara-panel', $css);
        $this->assertStringContainsString('html.gelap .nara-suara-panel', $css);
    }
}
