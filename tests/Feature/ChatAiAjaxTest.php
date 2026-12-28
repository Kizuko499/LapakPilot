<?php
namespace Tests\Feature;
use App\Models\Kupon;
use App\Models\Product;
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

    public function test_bila_carikan_barang_diskon_tampil_kartu_produk_server(): void {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $produk = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        Kupon::create(['store_id' => $produk->store_id, 'kode' => 'DISKONBILA10', 'jenis' => 'persen',
            'persen' => 10, 'aktif' => true, 'status' => 'aktif', 'target' => 'semua', 'min_belanja' => 0]);
        $hasil = $this->actingAs($pembeli)
            ->postJson('/toko/asisten', ['pesan' => 'Carikan barang diskon'])
            ->assertOk();
        $this->assertStringContainsString('DISKONBILA10', $hasil->json('pesan.teks'));
        $this->assertStringContainsString('harga coret', $hasil->json('pesan.teks'));
        $this->assertNotEmpty($hasil->json('pesan.produk'));
        $this->assertContains($produk->id, collect($hasil->json('pesan.produk'))->pluck('id')->all());
    }

    public function test_raka_ajax_json_tanpa_redirect_dan_riwayat_tetap(): void {
        $admin = new User();
        $admin->name = 'Admin Uji'; $admin->email = 'admin-ajax@lapakpilot.my.id';
        $admin->role = 'admin_platform'; $admin->password = bcrypt('kata-sandi-admin-uji');
        $admin->two_factor_secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $admin->two_factor_confirmed_at = now(); $admin->save();
        $hasil = $this->actingAs($admin)->withSession(['admin_2fa_terverifikasi' => true])
            ->postJson('/admin/ai/chat/kirim', ['pesan' => 'Ringkas laporan menunggu'])
            ->assertOk()->assertJsonStructure(['chat_id', 'pesan_admin' => ['id', 'isi'], 'pesan_raka' => ['id', 'isi']]);
        $chatId = $hasil->json('chat_id');
        $this->actingAs($admin)->withSession(['admin_2fa_terverifikasi' => true])
            ->getJson('/admin/ai/chat?chat=' . $chatId)->assertOk()
            ->assertJsonCount(2, 'pesan');
    }

    public function test_semua_ai_streaming_tanpa_reload(): void {
        $bila = file_get_contents(resource_path('views/shop/asisten.blade.php'));
        $this->assertStringContainsString('data-mengalir', $bila);
        $this->assertStringContainsString('Carikan barang diskon', $bila);
        $nara = file_get_contents(resource_path('views/partials/agen-melayang.blade.php'));
        $this->assertStringContainsString('alirkanTeks', $nara);
        $raka = file_get_contents(resource_path('views/admin/raka-chat.blade.php'));
        $this->assertStringContainsString('kirimRaka', $raka);
        $this->assertStringContainsString('Raka sedang berpikir', $raka);
        $this->assertStringNotContainsString('window.location.reload()', $raka);
    }
}
