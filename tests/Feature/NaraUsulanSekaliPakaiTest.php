<?php
namespace Tests\Feature;

use App\Models\Catatan;
use App\Models\NaraUsulanAksi;
use App\Models\Store;
use App\Models\User;
use App\Support\MarkdownAgen;
use App\Support\UrlAman;
use App\Support\UsulanAksiNara;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regresi jalur A: XSS atribut di panel Nara dan usulan aksi server
 * sekali pakai. Payload eksekusi tidak pernah datang dari klien.
 */
class NaraUsulanSekaliPakaiTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    private Store $store;

    protected function setUp(): void {
        parent::setUp();
        $this->seed();
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->store = $this->pemilik->store;
        $this->actingAs($this->pemilik);
    }

    private function usulanCatatan(string $judul = 'Catatan usulan'): array {
        $hasil = $this->postJson('/agen/panel/tanya', [
            'pesan' => 'Buatkan catatan tentang ' . $judul, 'konteks' => 'Catatan',
        ])->assertOk()->json();
        $aksi = collect($hasil['meta']['aksi'] ?? [])->firstWhere('jenis', 'catatan');
        $this->assertNotNull($aksi, 'Usulan catatan harus ada di meta.');
        return $aksi;
    }

    public function test_esc_meng_escape_kutip_dan_url_berbahaya_ditolak(): void {
        foreach (['partials/agen-melayang.blade.php', 'shop/asisten.blade.php'] as $view) {
            $sumber = file_get_contents(resource_path('views/' . $view));
            // esc lama lewat textContent tidak meng-escape kutip untuk atribut.
            $this->assertStringNotContainsString('d.textContent = s == null', $sumber);
            $this->assertStringNotContainsString('d.textContent = t == null', $sumber);
            $this->assertStringContainsString("'&': '&amp;'", $sumber);
            $this->assertStringContainsString('\'"\': \'&quot;\'', $sumber);
            $this->assertStringContainsString('"\'": \'&#39;\'', $sumber);
            $this->assertStringContainsString('function urlAman', $sumber);
        }
        $panel = file_get_contents(resource_path('views/partials/agen-melayang.blade.php'));
        // Klien hanya mengirim token, bukan payload usulan.
        $this->assertStringContainsString("{ token_usulan: payload.token_usulan }", $panel);
        $this->assertStringNotContainsString("api('/nara/aksi', 'POST', payload)", $panel);
        $this->assertStringContainsString('function jsonAman', $panel);

        foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html,x',
                  'vbscript:x', '//evil.example/x', '/x" onclick="alert(1)',
                  "java\tscript:alert(1)", '\\\\evil.example'] as $jahat) {
            $this->assertFalse(UrlAman::boleh($jahat), $jahat);
        }
        foreach (['https://contoh.id/a?b=1&c=2', 'http://contoh.id', '/katalog',
                  '/nara/lampiran/3/unduh', '#bagian', 'catatan/1'] as $aman) {
            $this->assertTrue(UrlAman::boleh($aman), $aman);
        }
        $html = MarkdownAgen::render('[x](javascript:alert(1)) [y](//evil.example) [z](https://contoh.id)');
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('//evil.example', $html);
        $this->assertStringContainsString('href="https://contoh.id"', $html);
    }

    public function test_token_sekali_pakai_pakai_dua_kali_ditolak(): void {
        $aksi = $this->usulanCatatan();
        // Payload lengkap tidak bocor ke klien, hanya token dan label.
        $this->assertArrayHasKey('token_usulan', $aksi);
        $this->assertArrayNotHasKey('isi', $aksi);
        $this->assertArrayNotHasKey('judul', $aksi);
        // Server hanya menyimpan hash token.
        $baris = NaraUsulanAksi::firstOrFail();
        $this->assertSame(hash('sha256', $aksi['token_usulan']), $baris->token_hash);
        $this->assertNotSame($aksi['token_usulan'], $baris->token_hash);

        $sebelum = Catatan::where('store_id', $this->store->id)->count();
        $this->postJson('/nara/aksi', ['token_usulan' => $aksi['token_usulan']])->assertOk();
        $this->assertSame($sebelum + 1, Catatan::where('store_id', $this->store->id)->count());

        $this->postJson('/nara/aksi', ['token_usulan' => $aksi['token_usulan']])
            ->assertStatus(422)->assertJsonPath('pesan', fn ($p) => str_contains($p, 'sudah pernah dipakai'));
        $this->assertSame($sebelum + 1, Catatan::where('store_id', $this->store->id)->count());
    }

    public function test_payload_diubah_klien_diabaikan_dan_tanpa_token_ditolak(): void {
        $aksi = $this->usulanCatatan('judul asli server');
        // Klien mencoba mengganti payload, termasuk jenis dan file_id Drive.
        $this->postJson('/nara/aksi', [
            'token_usulan' => $aksi['token_usulan'],
            'jenis' => 'drive_hapus', 'file_id' => 'file-orang-lain',
            'judul' => 'Judul hasil ubahan klien', 'isi' => 'isi ubahan',
        ])->assertOk();
        $this->assertDatabaseMissing('catatans', ['judul' => 'Judul hasil ubahan klien']);
        $catatan = Catatan::where('store_id', $this->store->id)->latest('id')->firstOrFail();
        $this->assertStringContainsString('judul asli server', $catatan->judul . $catatan->isi_teks);

        // Payload mentah tanpa token tidak pernah dijalankan.
        $sebelum = Catatan::where('store_id', $this->store->id)->count();
        $this->postJson('/nara/aksi', ['jenis' => 'catatan', 'judul' => 'Tanpa token', 'isi' => 'x'])
            ->assertStatus(422);
        $this->postJson('/nara/aksi', ['token_usulan' => 'token-ngawur'])
            ->assertStatus(422);
        $this->assertSame($sebelum, Catatan::where('store_id', $this->store->id)->count());
    }

    public function test_token_toko_lain_dan_kedaluwarsa_ditolak(): void {
        $aksi = $this->usulanCatatan('milik toko pertama');
        $tokoLain = Store::create(['name' => 'Toko Lain Uji', 'slug' => 'toko-lain-uji']);
        $lain = User::create(['name' => 'Pemilik Lain', 'email' => 'lain@uji.id',
            'password' => bcrypt('rahasia-uji'), 'role' => 'seller', 'store_id' => $tokoLain->id]);
        $this->actingAs($lain);
        $this->postJson('/nara/aksi', ['token_usulan' => $aksi['token_usulan']])
            ->assertStatus(422)->assertJsonPath('pesan', fn ($p) => str_contains($p, 'bukan untuk toko'));
        $this->assertDatabaseMissing('catatans', ['store_id' => $lain->store_id, 'judul' => 'milik toko pertama']);

        // Token yang sama masih sah untuk pemiliknya, belum terklaim toko lain.
        $this->actingAs($this->pemilik);
        NaraUsulanAksi::query()->update(['kedaluwarsa_at' => now()->subMinute()]);
        $this->postJson('/nara/aksi', ['token_usulan' => $aksi['token_usulan']])
            ->assertStatus(422)->assertJsonPath('pesan', fn ($p) => str_contains($p, 'kedaluwarsa'));
    }

    public function test_kanvas_hasil_edit_lewat_usulan_token(): void {
        $usulan = $this->postJson('/nara/usulan/kanvas', [
            'judul' => 'Kanvas "uji" <b>', 'isi' => "Isi kanvas hasil edit pemilik.",
        ])->assertOk()->json();
        $this->assertNotEmpty($usulan['token_usulan']);
        $this->postJson('/nara/aksi', ['token_usulan' => $usulan['token_usulan']])->assertOk();
        $this->assertDatabaseHas('catatans', ['store_id' => $this->store->id, 'judul' => 'Kanvas "uji" <b>']);
        // Sekali pakai juga untuk kanvas.
        $this->postJson('/nara/aksi', ['token_usulan' => $usulan['token_usulan']])->assertStatus(422);
        $this->assertSame(UsulanAksiNara::MENIT_BERLAKU, 30);
    }
}
