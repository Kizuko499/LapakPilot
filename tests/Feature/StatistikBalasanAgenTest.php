<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Conversation;
use App\Models\Guardrail;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\Agent\AgentService;
use App\Services\Agent\StatistikAgen;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StatistikBalasanAgenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['services.gemini.key' => null]);
    }

    private function percakapanRunner(): Conversation
    {
        $store = Store::firstOrFail();
        $produk = Product::where('name', 'Sepatu Runner X')->firstOrFail();

        return Conversation::create([
            'store_id' => $store->id, 'buyer_name' => 'Rani',
            'product_id' => $produk->id, 'status' => 'agent',
        ]);
    }

    public function test_statistik_agen_dari_data_asli_dan_tampil_di_konsol(): void
    {
        $store = Store::create([
            'name' => 'Toko Statistik', 'slug' => 'toko-statistik', 'city' => 'Semarang',
            'agent_open_time' => '07:00', 'agent_close_time' => '23:00',
        ]);
        Guardrail::create(['store_id' => $store->id]);
        $produk = Product::create([
            'store_id' => $store->id, 'name' => 'Produk Statistik', 'price' => 100000,
            'floor_price' => 70000, 'stock' => 10, 'negotiable' => true,
        ]);
        $conv = Conversation::create([
            'store_id' => $store->id, 'buyer_name' => 'Rani',
            'product_id' => $produk->id, 'status' => 'agent',
        ]);
        // Harga nego 170000 dari katalog 200000. Kupon 10000 bukan hemat nego.
        Order::create(['store_id' => $store->id, 'product_id' => $produk->id, 'buyer_name' => 'A',
            'qty' => 2, 'final_price' => 160000, 'diskon_kupon' => 10000,
            'source' => 'agent', 'status' => 'done']);
        // Persetujuan manusia dari chat tetap nego berhasil.
        Order::create(['store_id' => $store->id, 'conversation_id' => $conv->id,
            'product_id' => $produk->id, 'buyer_name' => 'B', 'qty' => 1,
            'final_price' => 80000, 'source' => 'human', 'status' => 'created']);
        // Pesanan agen tanpa diskon adalah pembanding nego berhasil.
        Order::create(['store_id' => $store->id, 'product_id' => $produk->id, 'buyer_name' => 'F',
            'qty' => 1, 'final_price' => 100000, 'source' => 'agent', 'status' => 'done']);
        // Menunggu, batal, dan checkout manusia tanpa chat tidak dihitung.
        Order::create(['store_id' => $store->id, 'product_id' => $produk->id, 'buyer_name' => 'C',
            'qty' => 1, 'final_price' => 50000, 'source' => 'agent', 'status' => 'waiting_approval']);
        Order::create(['store_id' => $store->id, 'product_id' => $produk->id, 'buyer_name' => 'D',
            'qty' => 1, 'final_price' => 50000, 'source' => 'agent', 'status' => 'cancelled']);
        Order::create(['store_id' => $store->id, 'product_id' => $produk->id, 'buyer_name' => 'E',
            'qty' => 1, 'final_price' => 50000, 'source' => 'human', 'status' => 'done']);
        Approval::create(['store_id' => $store->id, 'conversation_id' => $conv->id,
            'type' => 'below_floor', 'proposal' => 'Di bawah lantai', 'reason' => 'Uji', 'status' => 'pending']);
        Approval::create(['store_id' => $store->id, 'conversation_id' => $conv->id,
            'type' => 'refund', 'proposal' => 'Refund', 'reason' => 'Uji', 'status' => 'approved']);
        Approval::create(['store_id' => $store->id, 'conversation_id' => $conv->id,
            'type' => 'agent_reply', 'proposal' => 'Draf', 'reason' => 'Uji', 'status' => 'pending']);

        $statistik = app(StatistikAgen::class)->untukToko($store);
        $this->assertSame(2, $statistik['nego_berhasil']);
        $this->assertSame(17.5, $statistik['rata_rata_diskon_persen']);
        $this->assertSame(2, $statistik['eskalasi']);
        $this->assertSame(1, $statistik['eskalasi_menunggu']);
        $this->assertSame(50000, $statistik['hemat_pembeli']);
        $this->assertSame(3, $statistik['total_pesanan_agen']);
        $this->assertSame(66.7, $statistik['nego_berhasil_persen']);
        $this->assertSame(50.0, $statistik['eskalasi_menunggu_persen']);
        $this->assertSame(300000, $statistik['total_katalog_nego']);
        $this->assertSame(16.7, $statistik['hemat_pembeli_persen']);

        $penjual = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $penjual->update(['store_id' => $store->id]);
        $this->actingAs($penjual->fresh());
        $this->get('/statistik-agen')->assertRedirect('/rekap-optimasi?tab=nara&bab=agen');
        $this->postJson('/agen/panel/tanya', ['pesan' => 'Statistik Nara', 'konteks' => 'Ringkasan'])
            ->assertOk()->assertSee('nego berhasil 2')->assertSee('17,5 persen')->assertSee('Rp50.000');
        $this->get('/konsol')->assertOk()
            ->assertSee('Statistik Nara')->assertSee('Rp50.000')->assertDontSee('Statistik Agen')
            ->assertSee('66,7% dari 3 pesanan agen')->assertSee('16,7% dari harga katalog')
            ->assertSee('1 menunggu keputusan')->assertSee('lp-stat-kartu', false);
    }

    public function test_semua_balasan_agen_menunggu_persetujuan_lalu_terkirim_persis(): void
    {
        Store::firstOrFail()->guardrail->update(['reply_approval' => true]);
        $conv = $this->percakapanRunner();

        $pemberitahuan = app(AgentService::class)->handle($conv, '180rb bisa?');

        $this->assertSame('system', $pemberitahuan->sender);
        $this->assertStringContainsString('menunggu persetujuan pemilik', $pemberitahuan->body);
        $this->assertSame('waiting_human', $conv->fresh()->status);
        $this->assertSame(0, Message::where('conversation_id', $conv->id)->where('sender', 'agent')->count());
        $approval = Approval::where('type', 'agent_reply')->firstOrFail();
        $this->assertStringContainsString('228.000', $approval->payload['body']);
        $this->assertStringNotContainsString('228.000', $pemberitahuan->body);

        $this->sebagaiPenjualDemo();
        $this->get('/persetujuan')->assertOk()
            ->assertSee('Balasan Nara')->assertSee('Draf balasan Nara, belum terkirim')
            ->assertSee('228.000');
        $this->post('/persetujuan/' . $approval->id . '/setujui')->assertRedirect();

        $pesanAgen = Message::where('conversation_id', $conv->id)->where('sender', 'agent')->firstOrFail();
        $this->assertSame($approval->payload['body'], $pesanAgen->body);
        $this->assertSame('agent', $conv->fresh()->status);
    }

    public function test_tolak_draf_deal_membatalkan_pesanan_dan_mengembalikan_stok(): void
    {
        $store = Store::firstOrFail();
        $store->guardrail->update(['reply_approval' => true]);
        $produk = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $stokAwal = $produk->stock;
        $conv = $this->percakapanRunner();

        app(AgentService::class)->handle($conv, '210rb bisa?');

        $order = Order::where('conversation_id', $conv->id)->firstOrFail();
        $this->assertSame('waiting_approval', $order->status);
        $this->assertSame($stokAwal - 1, $produk->fresh()->stock);
        $this->assertSame(0, Message::where('conversation_id', $conv->id)->where('sender', 'agent')->count());
        $approval = Approval::where('type', 'agent_reply')->firstOrFail();
        $this->assertSame($order->id, $approval->payload['order_id']);

        $this->sebagaiPenjualDemo();
        $this->post('/persetujuan/' . $approval->id . '/tolak')->assertRedirect();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame($stokAwal, $produk->fresh()->stock);
        $this->assertSame('agent', $conv->fresh()->status);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conv->id, 'sender' => 'system',
        ]);
        $this->assertSame(0, Message::where('conversation_id', $conv->id)->where('sender', 'agent')->count());
    }

    public function test_setujui_draf_deal_melepas_pesanan_dan_eskalasi_tidak_dobel(): void
    {
        $store = Store::firstOrFail();
        $store->guardrail->update(['reply_approval' => true, 'deal_approval' => true]);
        $conv = $this->percakapanRunner();
        app(AgentService::class)->handle($conv, '210rb bisa?');

        $this->assertSame(1, Approval::where('conversation_id', $conv->id)->count());
        $approval = Approval::where('type', 'agent_reply')->firstOrFail();
        $order = Order::where('conversation_id', $conv->id)->firstOrFail();
        $this->sebagaiPenjualDemo();
        $this->post('/persetujuan/' . $approval->id . '/setujui')->assertRedirect();
        $this->assertSame('created', $order->fresh()->status);
        $this->assertDatabaseHas('messages', ['conversation_id' => $conv->id, 'sender' => 'agent']);

        $convRefund = $this->percakapanRunner();
        $pemberitahuan = app(AgentService::class)->handle($convRefund, 'Barangnya rusak, saya mau refund');
        $this->assertSame('system', $pemberitahuan->sender);
        $this->assertSame(1, Approval::where('conversation_id', $convRefund->id)->where('type', 'refund')->count());
        $this->assertSame(0, Approval::where('conversation_id', $convRefund->id)->where('type', 'agent_reply')->count());
        $this->assertSame(0, Message::where('conversation_id', $convRefund->id)->where('sender', 'agent')->count());
    }

    public function test_jam_kerja_melewati_tengah_malam_dan_pesan_luar_jam_tercatat(): void
    {
        $store = Store::firstOrFail()->load('guardrail');
        $store->update(['agent_open_time' => '22:00', 'agent_close_time' => '02:00']);
        $setelanJam = \App\Support\BatasanNara::dariToko($store);
        $setelanJam['mode_jam'] = 'batas'; $setelanJam['jam_mulai'] = '22:00'; $setelanJam['jam_selesai'] = '02:00';
        $store->guardrail->update(['nara_limits' => $setelanJam]);
        $conv = $this->percakapanRunner();
        $jumlahOrder = Order::where('store_id', $store->id)->count();

        // TestCase membekukan waktu pukul 12.00 WIB, di luar jam 22.00 sampai 02.00.
        $pemberitahuan = app(AgentService::class)->handle($conv, '210rb bisa?');
        $this->assertSame('system', $pemberitahuan->sender);
        $this->assertStringContainsString('22.00 sampai 02.00 WIB', $pemberitahuan->body);
        $this->assertStringContainsString('sudah tercatat', $pemberitahuan->body);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conv->id, 'sender' => 'buyer', 'body' => '210rb bisa?',
        ]);
        $this->assertSame(0, Message::where('conversation_id', $conv->id)->where('sender', 'agent')->count());
        $this->assertSame($jumlahOrder, Order::where('store_id', $store->id)->count());
        $this->assertDatabaseHas('agent_logs', ['action' => 'guard:di_luar_jam_kerja']);

        Carbon::setTestNow(Carbon::today()->setTime(23, 0));
        $balasan = app(AgentService::class)->handle($conv->fresh(), 'Halo kak');
        $this->assertSame('agent', $balasan->sender);

        $store->update(['agent_open_time' => '12:00', 'agent_close_time' => '12:00']);
        $setelanJam['mode_jam'] = 'selalu'; $setelanJam['jam_mulai'] = '12:00'; $setelanJam['jam_selesai'] = '12:00';
        $store->guardrail->update(['nara_limits' => $setelanJam]);
        $this->assertTrue($store->fresh()->agenAktif(Carbon::today()->setTime(3, 0)));
        $this->assertSame('24 jam', $store->fresh()->jamKerjaLabel());
    }

    public function test_pagar_menyimpan_saklar_balasan_dan_jam_kerja(): void
    {
        $this->sebagaiPenjualDemo();
        $this->followingRedirects()->get('/pagar')->assertOk()
            ->assertSee('Persetujuan semua balasan Nara')
            ->assertSee('Selalu aktif 24 jam');
        $this->post('/pagar', [
            'max_discount_percent' => 20,
            'auto_order_limit' => 500000,
            'platform_fee_percent' => 6,
            'min_margin_percent' => 15,
            'tone' => 'ramah',
            'agent_open_time' => '22:00',
            'agent_close_time' => '02:00',
            'allow_orders' => '1',
            'allow_restock_proposals' => '1',
            'reply_approval' => '1',
        ])->assertRedirect();

        $store = Store::firstOrFail();
        $this->assertTrue((bool) $store->guardrail->reply_approval);
        $this->assertSame('22:00', substr((string) $store->agent_open_time, 0, 5));
        $this->assertSame('02:00', substr((string) $store->agent_close_time, 0, 5));
        $setelan = \App\Support\BatasanNara::dariToko($store->load('guardrail'));
        $this->assertSame('batas', $setelan['mode_jam']);
        $this->assertSame('22:00', $setelan['jam_mulai']);
        $this->assertSame('02:00', $setelan['jam_selesai']);
    }

    public function test_balasan_cepat_komplain_dipilih_diedit_lalu_dikirim_pemilik(): void
    {
        $conv = $this->percakapanRunner();
        $conv->update(['status' => 'waiting_human']);
        Approval::create([
            'store_id' => $conv->store_id, 'conversation_id' => $conv->id,
            'type' => 'complaint', 'proposal' => 'Putuskan komplain Rani.',
            'reason' => 'Barang rusak.', 'status' => 'pending',
        ]);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'buyer', 'body' => 'Sepatunya rusak kak']);

        $this->sebagaiPenjualDemo();
        $this->get('/kotak-masuk/' . $conv->id)->assertOk()
            ->assertSee('Balasan cepat komplain')
            ->assertSee('Minta foto atau video')
            ->assertSee('Template tidak terkirim sendiri')
            ->assertSee('data-balasan-cepat', false);
        $this->assertSame(0, Message::where('conversation_id', $conv->id)->where('sender', 'owner')->count());

        $teksEdit = 'Halo Kak Rani, mohon maaf sepatunya rusak. Kirim videonya ya, saya periksa hari ini.';
        $this->post('/kotak-masuk/' . $conv->id . '/balasan-pemilik', ['body' => $teksEdit])
            ->assertRedirect();
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conv->id, 'sender' => 'owner', 'body' => $teksEdit,
        ]);
        $this->assertSame('human', $conv->fresh()->status);
    }
}
