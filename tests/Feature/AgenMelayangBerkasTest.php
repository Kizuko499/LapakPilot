<?php
namespace Tests\Feature;

use App\Models\AgenBerkas;
use App\Models\Store;
use App\Models\User;
use App\Support\BerkasAgen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AgenMelayangBerkasTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    private Store $store;

    protected function setUp(): void {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->store = $this->pemilik->store;
        $this->actingAs($this->pemilik);
    }

    public function test_tombol_bundaran_dan_panel_ada_di_semua_tab_penjual(): void {
        foreach (['/konsol', '/pesanan', '/katalog', '/rekap-optimasi', '/chat-agen', '/catatan'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('id="tombol-agen"', false)
                ->assertSee('id="panel-agen"', false)
                ->assertSee('maskot-agen', false)
                ->assertSee('Konteks tab aktif:', false);
        }
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('width: 56px; height: 56px', $css);
        // Maskot berkas eksternal ter-cache, bukan data URI di CSS tiap halaman.
        $this->assertStringContainsString('url("/images/maskot-agen.gif', $css);
        $this->assertStringContainsString('url("/images/maskot-agen.png', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
        $this->assertStringContainsString('Nara sedang mikir', file_get_contents(resource_path('views/partials/pill-berpikir.blade.php')));
        $this->assertLessThan(90000, filesize(public_path('images/maskot-agen.gif')));
        $this->assertLessThan(40000, filesize(public_path('images/maskot-agen.png')));
    }

    public function test_panel_menjawab_dengan_konteks_tab_dan_menyimpan_riwayat(): void {
        $this->postJson('/agen/panel/tanya', ['pesan' => 'Ringkas laba bulan ini', 'konteks' => 'Rekap'])
            ->assertOk()->assertJsonStructure(['teks', 'berkas', 'konteks'])
            ->assertJsonPath('konteks', 'Rekap');
        $teks = session('agen_panel_riwayat')[1]['teks'];
        $this->assertStringContainsString('omzet', strtolower($teks));
        $this->assertStringContainsString('Konteks tab aktif: Rekap', $teks);
        $this->get('/konsol')->assertOk()->assertSee('Ringkas laba bulan ini');
    }

    public function test_agen_membuat_semua_format_dan_unduhan_bisa_diparse(): void {
        $perintah = [
            'xlsx' => 'Buatkan Excel ringkasan laba omzet modal',
            'docx' => 'Buatkan Word ringkasan laba omzet modal',
            'pdf' => 'Buatin pdfnya ringkasan laba omzet modal',
            'csv' => 'Buatkan CSV ringkasan laba omzet modal',
            'md' => 'Buatkan Markdown ringkasan laba omzet modal',
        ];
        foreach ($perintah as $format => $pesan) {
            $hasil = $this->postJson('/agen/panel/tanya', ['pesan' => $pesan, 'konteks' => 'Rekap'])
                ->assertOk()->json();
            $this->assertSame($format, $hasil['berkas']['format'], $pesan);
            $unduh = $this->get($hasil['berkas']['url'])->assertOk();
            $isi = $unduh->streamedContent() ?: $unduh->getContent();
            if ($isi === '' || $isi === false) {
                $isi = Storage::disk('local')->get(AgenBerkas::latest()->first()->path);
            }
            $this->assertNotSame('', $isi, $format);
            if ($format === 'xlsx' || $format === 'docx') {
                $tmp = tempnam(sys_get_temp_dir(), 'uji-');
                file_put_contents($tmp, $isi);
                $zip = new \ZipArchive();
                $this->assertTrue($zip->open($tmp) === true, $format . ' zip sah');
                if ($format === 'xlsx') {
                    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
                    $this->assertStringContainsString('Omzet (Rp)', $sheet);
                    $this->assertStringContainsString('customWidth="1"', $sheet);
                    $this->assertNotFalse(simplexml_load_string($sheet));
                } else {
                    $dok = $zip->getFromName('word/document.xml');
                    $this->assertStringContainsString('Ringkasan Laba', $dok);
                    $this->assertNotFalse(simplexml_load_string($dok));
                }
                $zip->close();
                unlink($tmp);
            }
            if ($format === 'pdf') $this->assertStringStartsWith('%PDF', $isi);
            if ($format === 'csv') {
                $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
                $this->assertStringContainsString('Produk,Qty Terjual,Omzet (Rp),Modal (Rp),Laba Kotor (Rp)', $isi);
                $this->assertStringContainsString('TOTAL', $isi);
            }
            if ($format === 'md') {
                $this->assertStringContainsString('# Ringkasan Laba, Omzet, dan Modal', $isi);
                $this->assertStringContainsString('| Produk |', $isi);
            }
        }
        $this->assertSame(5, AgenBerkas::where('store_id', $this->store->id)->count());
        $riwayat = $this->getJson('/agen/berkas/riwayat')->assertOk()->json('berkas');
        $this->assertCount(5, $riwayat);
        $this->assertNotNull($riwayat[0]['url']);
    }

    public function test_asisten_pemilik_dan_chat_agen_membuat_kartu_unduhan(): void {
        $this->post('/asisten', ['pesan' => 'Buatin pdfnya ringkasan laba omzet modal'])
            ->assertRedirect('/chat-agen');
        $this->get('/chat-agen')->assertOk()
            ->assertSee('data-kartu-berkas', false)->assertSee('Unduh PDF');
        $this->post('/chat-agen', ['pesan' => 'Buatkan Excel stok'])->assertRedirect('/chat-agen');
        $this->get('/chat-agen')->assertOk()
            ->assertSee('data-kartu-berkas', false)->assertSee('Unduh Excel');
        $this->assertSame(2, AgenBerkas::count());
    }

    public function test_token_kedaluwarsa_dan_toko_lain_ditolak(): void {
        $hasil = $this->postJson('/agen/panel/tanya',
            ['pesan' => 'Buatkan CSV stok', 'konteks' => 'Produk'])->assertOk()->json();
        $url = $hasil['berkas']['url'];
        // Pemilik toko lain tidak bisa mengunduh walau memegang tautan.
        $lain = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $tokoLain = Store::create(['name' => 'Toko Lain Berkas', 'slug' => 'toko-lain-berkas']);
        $lain->update(['store_id' => $tokoLain->id, 'role' => 'seller']);
        $this->actingAs($lain->fresh())->get($url)->assertNotFound();
        // Kedaluwarsa: 410 dan berkas dibersihkan.
        $this->actingAs($this->pemilik);
        AgenBerkas::latest()->first()->update(['expires_at' => now()->subMinute()]);
        $this->get($url)->assertStatus(410);
        $this->assertSame(0, AgenBerkas::count());
        // Token acak tidak ditemukan.
        $this->get('/agen/berkas/' . str_repeat('a', 48))->assertNotFound();
    }

    public function test_deteksi_berkas_tidak_menelan_pertanyaan_biasa(): void {
        $this->assertNull(BerkasAgen::deteksi('Ringkas laba bulan ini'));
        $this->assertNull(BerkasAgen::deteksi('Apa itu PDF?'));
        $this->assertNull(BerkasAgen::deteksi('Buatkan PDF data toko lain'));
        $this->assertSame('pdf', BerkasAgen::deteksi('Buatin pdfnya ringkasan laba omzet modal'));
        $this->assertSame('xlsx', BerkasAgen::deteksi('tolong ekspor excel pesanan'));
        $this->assertSame('docx', BerkasAgen::deteksi('jadikan word laporan stok'));
    }
}
