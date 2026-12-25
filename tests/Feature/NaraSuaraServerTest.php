<?php
namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NaraSuaraServerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        config([
            'services.gemini.key' => 'kunci-uji-tidak-boleh-bocor',
            'services.gemini.tts_model' => 'gemini-3.8-flash-lite-tts',
            'services.gemini.tts_voice' => 'Aoede',
        ]);
    }

    private function pemilik(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    public function test_suara_perempuan_server_dan_cache_tidak_memanggil_provider_lagi(): void
    {
        $pcm = str_repeat("\x01\x00", 2400);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [[
                'inlineData' => ['mimeType' => 'audio/l16; rate=24000; channels=1', 'data' => base64_encode($pcm)],
            ]]]]],
        ], 200)]);

        $respons = $this->actingAs($this->pemilik())->postJson('/nara/suara/bacakan', [
            'teks' => 'Halo, saya Nara. Stok toko aman hari ini.',
        ]);
        $respons->assertOk()
            ->assertHeader('Content-Type', 'audio/wav')
            ->assertHeader('X-Nara-Suara', 'gemini')
            ->assertHeader('X-Nara-Suara-Nama', 'Aoede')
            ->assertHeader('X-Nara-Suara-Cache', 'miss');
        $this->assertStringStartsWith('RIFF', $respons->getContent());
        $this->assertStringNotContainsString('kunci-uji-tidak-boleh-bocor', $respons->getContent());

        Http::assertSent(function ($request) {
            $data = $request->data();
            return str_contains($request->url(), 'gemini-3.8-flash-lite-tts:generateContent')
                && $request->hasHeader('x-goog-api-key', 'kunci-uji-tidak-boleh-bocor')
                && ($data['generationConfig']['responseModalities'][0] ?? null) === 'AUDIO'
                && ($data['generationConfig']['speechConfig']['languageCode'] ?? null) === 'id-ID'
                && ($data['generationConfig']['speechConfig']['voiceConfig']['voice'] ?? null) === 'Aoede';
        });

        $kedua = $this->actingAs($this->pemilik())->postJson('/nara/suara/bacakan', [
            'teks' => 'Halo, saya Nara. Stok toko aman hari ini.',
        ]);
        $kedua->assertOk()->assertHeader('X-Nara-Suara-Cache', 'hit');
        Http::assertSentCount(1);
    }

    public function test_provider_gagal_memberi_fallback_browser_tanpa_bocor_kunci_atau_error(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'error' => ['message' => 'detail provider kunci-uji-tidak-boleh-bocor'],
        ], 403)]);

        $this->actingAs($this->pemilik())->postJson('/nara/suara/bacakan', ['teks' => 'Halo dari Nara.'])
            ->assertStatus(503)
            ->assertJsonPath('fallback', 'browser')
            ->assertDontSee('kunci-uji-tidak-boleh-bocor')
            ->assertDontSee('detail provider');
    }

    public function test_saklar_bacakan_mati_dan_tamu_ditolak(): void
    {
        Http::fake();
        $this->postJson('/nara/suara/bacakan', ['teks' => 'Halo.'])->assertStatus(302);

        $toko = Store::firstOrFail();
        $setelan = \App\Support\BatasanNara::dariToko($toko);
        $setelan['kemampuan']['bacakan'] = false;
        $toko->guardrail->update(['nara_limits' => \App\Support\BatasanNara::normalisasi($setelan, $toko)]);

        $this->actingAs($this->pemilik())->postJson('/nara/suara/bacakan', ['teks' => 'Halo.'])
            ->assertStatus(403)->assertJsonPath('fallback', 'browser');
        Http::assertNothingSent();
    }

    public function test_panel_server_dulu_fallback_browser_dan_stop_abort(): void
    {
        $panel = file_get_contents(resource_path('views/partials/agen-melayang.blade.php'));
        foreach ([
            'Perempuan server langsung',
            'Suara perempuan server dicoba langsung',
            "fetch('/nara/suara/bacakan'",
            'new AbortController()',
            'naraFetchSuara.abort()',
            'naraAudioAktif.pause()',
            'fallbackSisa()',
            "modeSuaraNara() === 'server'",
        ] as $teks) {
            $this->assertStringContainsString($teks, $panel);
        }
    }
}
