<?php
namespace Tests\Feature;
use App\Models\Approval;
use App\Models\Catatan;
use App\Models\CatatanLampiran;
use App\Models\CatatanShare;
use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\PoinPenukaran;
use App\Models\Product;
use App\Models\User;
use App\Services\Persetujuan\KeputusanPersetujuan;
use App\Support\CatatanHtml;
use App\Support\NaraBerkasBaca;
use App\Support\PoinHemat;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KeamananAudit24DesTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(DatabaseSeeder::class); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function pemilik(): User { return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }

    public function test_webhook_telegram_fail_closed_saat_secret_kosong_atau_salah(): void {
        $approval = Approval::create(['store_id' => $this->pemilik()->store_id, 'type' => 'refund',
            'proposal' => 'Refund uji', 'reason' => 'Uji', 'status' => 'pending']);
        $payload = ['callback_query' => ['data' => 'tolak:' . $approval->id, 'message' => ['chat' => ['id' => 777]]]];
        config(['services.telegram.webhook_secret' => '']);
        $this->postJson('/api/webhook/telegram', $payload)->assertForbidden()
            ->assertJsonPath('pesan', 'Webhook secret belum diatur atau tidak valid.');
        $this->assertGuest();
        $this->assertSame('pending', $approval->fresh()->status);
        config(['services.telegram.webhook_secret' => 'rahasia-benar']);
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'rahasia-salah')
            ->postJson('/api/webhook/telegram', $payload)->assertForbidden();
        $this->assertGuest();
        $this->assertSame('pending', $approval->fresh()->status);
    }

    public function test_tukar_poin_tidak_bisa_double_spend_dan_memakai_lock_transaksi(): void {
        $p = $this->runner();
        $kupon = Kupon::create(['store_id' => $p->store_id, 'kode' => 'AMAN10', 'persen' => 10, 'aktif' => true]);
        Order::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id, 'product_id' => $p->id,
            'buyer_name' => 'Rani', 'qty' => 1, 'final_price' => $p->price - 100000, 'source' => 'human',
            'status' => 'done', 'kupon_kode' => 'AMAN10', 'diskon_kupon' => 10000]);
        $this->assertSame(10, PoinHemat::ringkasan($this->pembeli()->id)['saldo']);
        $this->actingAs($this->pembeli())->post('/toko/poin/tukar', ['kupon_id' => $kupon->id])
            ->assertRedirect('/toko/kupon');
        $this->actingAs($this->pembeli())->post('/toko/poin/tukar', ['kupon_id' => $kupon->id])
            ->assertSessionHas('gagal');
        $this->assertSame(1, PoinPenukaran::count());
        $this->assertSame(0, PoinHemat::ringkasan($this->pembeli()->id)['saldo']);
        $kode = file_get_contents(app_path('Http/Controllers/PembeliLanjutanController.php'));
        $this->assertStringContainsString('DB::transaction', $kode);
        $this->assertStringContainsString('lockForUpdate()->first()', $kode);
    }

    public function test_below_floor_harga_nol_tidak_membuat_pesanan(): void {
        $p = $this->runner();
        $conv = Conversation::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $p->id, 'buyer_name' => 'Rani', 'status' => 'waiting_human']);
        $approval = Approval::create(['store_id' => $p->store_id, 'conversation_id' => $conv->id,
            'type' => 'below_floor', 'proposal' => 'Harga nol', 'reason' => 'Uji', 'status' => 'pending',
            'payload' => ['product_id' => $p->id, 'floor_price' => 0, 'qty' => 1]]);
        $sebelum = Order::count();
        $hasil = app(KeputusanPersetujuan::class)->setujui($approval, ['edit_harga' => 0, 'via' => 'manual']);
        $this->assertTrue($hasil['ok']);
        $this->assertStringContainsString('Harga tidak valid', $hasil['pesan']);
        $this->assertSame($sebelum, Order::count());
        $this->assertSame(0, Order::where('final_price', '<=', 0)->count());
    }

    public function test_deal_checkout_ditolak_saat_dibatalkan_atau_kedaluwarsa(): void {
        $p = $this->runner();
        $buat = fn (array $isi) => Order::create(array_merge([
            'store_id' => $p->store_id, 'user_id' => $this->pembeli()->id, 'product_id' => $p->id,
            'buyer_name' => 'Rani', 'qty' => 1, 'final_price' => 210000, 'source' => 'agent',
            'status' => 'created', 'deal_expires_at' => now()->addHour(),
        ], $isi));
        $batal = $buat(['status' => 'cancelled']);
        $this->actingAs($this->pembeli())->post('/toko/pesanan/' . $batal->id . '/checkout', [
            'buyer_name' => 'Rani', 'alamat' => 'Jl. Contoh 1', 'metode' => 'ewallet_gopay',
        ])->assertForbidden();
        $this->assertSame('cancelled', $batal->fresh()->status);
        $this->assertNull($batal->fresh()->deal_checkout_at);

        $kedaluwarsa = $buat(['deal_expires_at' => now()->subMinute()]);
        $this->actingAs($this->pembeli())->post('/toko/pesanan/' . $kedaluwarsa->id . '/checkout', [
            'buyer_name' => 'Rani', 'alamat' => 'Jl. Contoh 1', 'metode' => 'ewallet_gopay',
        ])->assertForbidden();
        $this->assertSame('cancelled', $kedaluwarsa->fresh()->status);
        $this->assertNull($kedaluwarsa->fresh()->deal_checkout_at);
        $kode = file_get_contents(app_path('Http/Controllers/ShopController.php'));
        $this->assertStringContainsString('DB::transaction(function () use ($order, $data)', $kode);
        $this->assertStringContainsString('Order::whereKey($order->id)->lockForUpdate()', $kode);
    }

    public function test_nara_menolak_entri_zip_dan_stream_pdf_di_atas_batas_dekompresi(): void {
        $dir = storage_path('framework/testing');
        if (! is_dir($dir)) mkdir($dir, 0777, true);
        $docx = $dir . '/zip-bomb-uji.docx';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($docx, \ZipArchive::CREATE | \ZipArchive::OVERWRITE));
        $zip->addFromString('word/document.xml', '<w:document>' . str_repeat('A', 2097153) . '</w:document>');
        $zip->close();
        $this->assertSame('', NaraBerkasBaca::teks($docx, 'zip-bomb-uji.docx'));
        @unlink($docx);

        $normal = $dir . '/normal-uji.docx';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($normal, \ZipArchive::CREATE | \ZipArchive::OVERWRITE));
        $zip->addFromString('word/document.xml', '<w:document><w:p><w:r><w:t>Isi normal terbaca</w:t></w:r></w:p></w:document>');
        $zip->close();
        $this->assertStringContainsString('Isi normal terbaca', NaraBerkasBaca::teks($normal, 'normal-uji.docx'));
        @unlink($normal);

        $pdf = $dir . '/stream-besar-uji.pdf';
        $aliran = gzcompress(str_repeat('(Besar) Tj ', 300000));
        file_put_contents($pdf, "%PDF-1.4\n1 0 obj\nstream\n" . $aliran . "\nendstream\nendobj\n%%EOF");
        $this->assertSame('', NaraBerkasBaca::teks($pdf, 'stream-besar-uji.pdf'));
        @unlink($pdf);
    }

    public function test_electron_allowlist_protokol_dan_data_ditolak(): void {
        $kode = file_get_contents(base_path('../aplikasi/electron/main.js'));
        $this->assertStringNotContainsString("u.protocol === 'data:'", $kode);
        $this->assertSame(2, substr_count($kode, "u.protocol === 'https:' || u.protocol === 'http:'"));
        $this->assertSame(2, substr_count($kode, 'shell.openExternal(url)'));
    }

    public function test_lampiran_bersama_throttle_header_aman_dan_url_protocol_relative_ditolak(): void {
        $rute = collect(Route::getRoutes())->first(fn ($r) => $r->uri() === 'catatan-bersama/{token}/lampiran/{lampiran}');
        $this->assertNotNull($rute);
        $this->assertContains('throttle:60,1', $rute->gatherMiddleware());

        Storage::fake('local');
        Storage::disk('local')->put('catatan/uji/berkas.txt', 'isi aman');
        $catatan = Catatan::create(['store_id' => $this->pemilik()->store_id, 'judul' => 'Uji header',
            'isi_html' => '<p>Uji</p>', 'isi_teks' => 'Uji']);
        $lampiran = CatatanLampiran::create(['catatan_id' => $catatan->id, 'store_id' => $catatan->store_id,
            'path' => 'catatan/uji/berkas.txt', 'nama' => "jahat\r\n\"/\\berkas.txt",
            'mime' => 'text/plain', 'ukuran' => 8, 'jenis' => 'file', 'urutan' => 1]);
        CatatanShare::create(['catatan_id' => $catatan->id,
            'token_hash' => hash('sha256', 'token-uji-keamanan'), 'expires_at' => now()->addDay()]);
        $respons = $this->get('/catatan-bersama/token-uji-keamanan/lampiran/' . $lampiran->id)->assertOk();
        $header = $respons->headers->get('Content-Disposition');
        $this->assertStringNotContainsString("\r", $header);
        $this->assertStringNotContainsString("\n", $header);
        $this->assertStringContainsString('filename="_berkas.txt"', $header);
        $this->assertSame('nosniff', $respons->headers->get('X-Content-Type-Options'));

        $html = CatatanHtml::sanitasi('<p><a href="//contoh.test">tes</a> <a href="/aman">aman</a></p>');
        $this->assertStringNotContainsString('//contoh.test', $html);
        $this->assertStringContainsString('href="/aman"', $html);
    }
}
