<?php
namespace Tests\Feature;

use App\Models\AgenBerkas;
use App\Models\AgenChat;
use App\Models\Store;
use App\Models\User;
use App\Support\AgenChatService;
use App\Support\BerkasAgen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AgenChatDaftarTest extends TestCase {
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

    public function test_intent_file_variasi_dan_perintah_belum_jelas(): void {
        foreach ([
            'Buatin ana' => null,
            'buatin pdfnya ringkasan laba omzet modal' => 'pdf',
            'bikinin PDF laba omzet modal' => 'pdf',
            'tolong buatkan excelnya stok' => 'xlsx',
            'kasih file word ringkasan laba' => 'docx',
            'minta csv pesanan' => 'csv',
            'jadikan markdown rekap penjualan' => 'md',
            'pdf ringkasan laba omzet modal' => 'pdf',
        ] as $pesan => $format) {
            $this->assertSame($format, BerkasAgen::deteksi($pesan), $pesan);
        }
        $hasil = $this->postJson('/agen/panel/tanya', ['pesan' => 'Buatin ana', 'konteks' => 'Ringkasan'])
            ->assertOk()->json();
        $this->assertStringContainsString('mau saya buatkan berkas apa', $hasil['teks']);
        $this->assertNull($hasil['berkas']);
    }

    public function test_pdf_langsung_kartu_aktif_get_post_dan_sesi_baru(): void {
        $hasil = $this->postJson('/agen/panel/tanya', [
            'pesan' => 'Buatin pdfnya ringkasan laba omzet modal', 'konteks' => 'Ringkasan',
        ])->assertOk()->json();
        $this->assertSame('pdf', $hasil['berkas']['format']);
        $this->assertStringContainsString('/agen/berkas/unduh/', $hasil['berkas']['url']);
        $this->assertStringContainsString('signature=', $hasil['berkas']['url']);

        $get = $this->get($hasil['berkas']['url'])->assertOk();
        $this->assertStringStartsWith('%PDF', $get->streamedContent() ?: $get->getContent());
        $post = $this->post($hasil['berkas']['url'])->assertOk();
        $this->assertStringStartsWith('%PDF', $post->streamedContent() ?: $post->getContent());

        // Sesi baru/login ulang: riwayat berkas tetap memberi URL aktif, bukan sesi berakhir.
        $this->flushSession();
        $this->actingAs($this->pemilik);
        $riwayat = $this->getJson('/agen/berkas/riwayat')->assertOk()->json('berkas');
        $this->assertNotNull($riwayat[0]['url']);
        $this->get($riwayat[0]['url'])->assertOk();
        $this->get('/konsol')->assertOk()
            ->assertSee('Unduh PDF')
            ->assertDontSee('Tautan sesi berakhir');
    }

    public function test_daftar_chat_panel_persisten_crud_dan_lanjut(): void {
        $satu = $this->postJson('/agen/panel/tanya', ['pesan' => 'Ringkas laba bulan ini', 'konteks' => 'Rekap'])
            ->assertOk()->json();
        $chatId = $satu['chat_id'];
        $this->assertNotNull($chatId);
        $this->postJson('/agen/panel/tanya', [
            'pesan' => 'Buatin pdfnya ringkasan laba omzet modal', 'konteks' => 'Rekap', 'chat_id' => $chatId,
        ])->assertOk()->assertJsonPath('chat_id', $chatId);
        $this->assertSame(4, AgenChat::find($chatId)->pesan()->count());

        $baru = $this->postJson('/agen/panel/chats/baru', ['konteks' => 'Pesanan'])->assertOk()->json();
        $this->assertNotSame($chatId, $baru['chat']['id']);
        $daftar = $this->getJson('/agen/panel/chats')->assertOk()->json();
        $this->assertCount(2, $daftar['chats']);

        $this->postJson('/agen/panel/chats/' . $chatId . '/ubah', ['aksi' => 'pin'])->assertOk();
        $this->postJson('/agen/panel/chats/' . $chatId . '/ubah', ['aksi' => 'nama', 'judul' => 'Laba Desember'])->assertOk();
        $this->postJson('/agen/panel/chats/' . $chatId . '/ubah', ['aksi' => 'arsip'])->assertOk();
        $chat = AgenChat::find($chatId);
        $this->assertTrue((bool) $chat->pin);
        $this->assertTrue((bool) $chat->arsip);
        $this->assertSame('Laba Desember', $chat->judul);

        $buka = $this->getJson('/agen/panel/chats/' . $chatId)->assertOk()->json();
        $this->assertCount(4, $buka['pesan']);
        $this->assertSame('pdf', $buka['pesan'][3]['berkas']['format']);
        $this->assertNotNull($buka['pesan'][3]['berkas']['url']);

        // Chat Agen tab memakai daftar yang sama.
        $this->get('/chat-agen')->assertOk()->assertSee('Laba Desember')->assertSee('Chats');
        $this->post('/chat-agen/ubah/' . $chatId, ['aksi' => 'arsip'])->assertRedirect('/chat-agen');
        $this->assertFalse((bool) AgenChat::find($chatId)->arsip);

        $this->postJson('/agen/panel/chats/' . $chatId . '/hapus')->assertOk();
        $this->assertNull(AgenChat::find($chatId));
    }

    public function test_panel_tidak_ditimbun_riwayat_berkas_dan_chat_kosong_tidak_menumpuk(): void {
        $hasil = $this->postJson('/agen/panel/tanya', [
            'pesan' => 'Buatin pdfnya ringkasan laba omzet modal', 'konteks' => 'Antrean Persetujuan',
        ])->assertOk()->json();
        $lama = $hasil['chat_id'];

        $html = $this->get('/persetujuan')->assertOk()->getContent();
        $posisiPesan = strpos($html, 'id="pesan-panel-agen"');
        $posisiBerkas = strpos($html, 'Berkas terakhir, aktif 7 hari');
        $posisiDaftar = strpos($html, 'id="panel-agen-daftar"');
        $this->assertNotFalse($posisiPesan);
        $this->assertNotFalse($posisiBerkas);
        // Riwayat berkas berada di overlay Chats, sebelum area pesan, bukan
        // sesudah pesan yang membuat panel terbuka hanya berisi kartu PDF.
        $this->assertLessThan($posisiPesan, $posisiBerkas);
        $this->assertLessThan($posisiBerkas, $posisiDaftar);
        $this->assertStringContainsString('segarkanChatDariServer', $html);
        $this->assertStringContainsString("cache: 'no-store'", $html);

        $baru1 = $this->postJson('/agen/panel/chats/baru', ['konteks' => 'Persetujuan'])->assertOk()->json();
        $baru2 = $this->postJson('/agen/panel/chats/baru', ['konteks' => 'Persetujuan'])->assertOk()->json();
        $this->assertSame($baru1['chat']['id'], $baru2['chat']['id']);
        $this->assertCount(2, $baru2['chats']);
        $this->assertSame(2, AgenChat::where('store_id', $this->store->id)->count());

        $bukaLama = $this->getJson('/agen/panel/chats/' . $lama)->assertOk()->json();
        $this->assertCount(2, $bukaLama['pesan']);
        $this->assertSame('pdf', $bukaLama['pesan'][1]['berkas']['format']);
        $this->getJson('/agen/panel/chats')->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store');
        $this->get('/chat-agen')->assertOk()->assertSee('Sedang dibuka')
            ->assertSee('2 pesan');
    }

    public function test_pesan_array_mengambil_pesan_terakhir_bukan_awal(): void {
        $chat = AgenChatService::baru($this->store, 'Uji');
        for ($i = 1; $i <= 205; $i++) AgenChatService::catat($chat, 'kamu', 'Pesan ' . $i);
        $pesan = AgenChatService::pesanArray($chat->fresh());
        $this->assertCount(200, $pesan);
        $this->assertSame('Pesan 6', $pesan[0]['teks']);
        $this->assertSame('Pesan 205', $pesan[199]['teks']);
    }

    public function test_chat_dan_berkas_toko_lain_ditolak(): void {
        $hasil = $this->postJson('/agen/panel/tanya', ['pesan' => 'Buatkan CSV stok', 'konteks' => 'Produk'])
            ->assertOk()->json();
        $lain = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $tokoLain = Store::create(['name' => 'Toko Lain Chat', 'slug' => 'toko-lain-chat']);
        $lain->update(['store_id' => $tokoLain->id, 'role' => 'seller']);
        $this->actingAs($lain->fresh());
        $this->getJson('/agen/panel/chats/' . $hasil['chat_id'])->assertNotFound();
        $this->get($hasil['berkas']['url'])->assertNotFound();
        $this->post($hasil['berkas']['url'])->assertNotFound();
        $this->assertSame(1, AgenBerkas::count());
    }

    public function test_rekap_ringkas_dan_panel_daftar_tampil(): void {
        $this->get('/rekap-optimasi?tab=nara&bab=agen')->assertOk()
            ->assertSee('rekap-ekspor', false)
            ->assertSee('<span>Excel</span>', false)
            ->assertSee('<span>CSV</span>', false)
            ->assertSee('<span>PDF</span>', false)
            ->assertSee('rekap-rentang', false)
            ->assertSee('Bandingkan periode')
            ->assertSee('id="daftar-panel-agen"', false)
            ->assertSee('id="cari-panel-agen"', false);
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.rekap-metrik{', $css);
        $this->assertStringContainsString('padding-bottom:88px', $css);
        $this->assertStringContainsString('.panel-agen-daftar{', $css);
    }
}
