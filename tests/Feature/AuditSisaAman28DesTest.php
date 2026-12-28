<?php
namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Conversation;
use App\Models\DailyRecap;
use App\Models\Order;
use App\Models\PengajuanRefund;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\Agent\AgentService;
use App\Services\Agent\Tools\UsulPesananUlang;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sisa audit yang aman diperbaiki tanpa mengubah visual:
 * konteks nego sesudah deal batal, stok retur, kecepatan jual restock,
 * dan finalisasi rekap harian sesudah jam 21.00.
 */
class AuditSisaAman28DesTest extends TestCase
{
    use RefreshDatabase;

    private Store $toko;
    private Product $sepatu;
    private User $penjual;
    private User $pembeli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->penjual = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->toko = Store::findOrFail($this->penjual->store_id);
        $this->sepatu = Product::where('store_id', $this->toko->id)
            ->where('name', 'Sepatu Runner X')->firstOrFail();
    }

    private function convNego(): Conversation
    {
        return Conversation::create([
            'store_id' => $this->toko->id, 'user_id' => $this->pembeli->id,
            'buyer_name' => $this->pembeli->name, 'product_id' => $this->sepatu->id,
            'status' => 'agent',
        ]);
    }

    /** Deal terbentuk lalu batal: nego berikutnya mulai lagi dari katalog ronde 1. */
    public function test_konteks_nego_reset_sesudah_deal_batal(): void
    {
        $conv = $this->convNego();
        $svc = app(AgentService::class);
        $svc->handle($conv, '180rb bisa?');
        $svc->handle($conv->fresh(), '190rb ya');
        $svc->handle($conv->fresh(), '195rb deh');
        $deal = $svc->handle($conv->fresh(), '210rb deal');
        $order = Order::where('conversation_id', $conv->id)->latest('id')->firstOrFail();
        $this->assertSame('created', $order->status, $deal->body);

        // Pembeli membatalkan deal sebelum checkout.
        $order->update(['status' => 'cancelled']);
        $eskalasiSebelum = Approval::where('type', 'below_floor')->count();

        // Tawaran di bawah lantai yang sama harus dijawab counter ronde 1
        // dari harga katalog, bukan langsung eskalasi karena ronde lama.
        $balasan = $svc->handle($conv->fresh(), '180rb bisa?');
        $this->assertStringContainsString('228.000', $balasan->body);
        $this->assertSame($eskalasiSebelum, Approval::where('type', 'below_floor')->count());
    }

    /** Kata deal sesudah deal batal tidak menghidupkan harga deal lama. */
    public function test_deal_sesudah_batal_tidak_memakai_harga_lama(): void
    {
        $conv = $this->convNego();
        $svc = app(AgentService::class);
        $svc->handle($conv, '210rb deal');
        $order = Order::where('conversation_id', $conv->id)->latest('id')->firstOrFail();
        $this->assertSame(210000, (int) $order->final_price);
        $order->update(['status' => 'cancelled']);

        $svc->handle($conv->fresh(), 'deal');
        $baru = Order::where('conversation_id', $conv->id)->latest('id')->firstOrFail();
        $this->assertNotSame($order->id, $baru->id);
        $this->assertSame((int) $this->sepatu->price, (int) $baru->final_price);
    }

    /** Barang retur diterima toko: stok kembali sekali, sold_count turun. */
    public function test_retur_diterima_mengembalikan_stok_sekali(): void
    {
        $this->sepatu->update(['stock' => 10, 'sold_count' => 5]);
        $order = Order::create([
            'store_id' => $this->toko->id, 'user_id' => $this->pembeli->id,
            'product_id' => $this->sepatu->id, 'buyer_name' => $this->pembeli->name,
            'qty' => 2, 'final_price' => 500000, 'source' => 'web', 'status' => 'done',
            'payment_method' => 'qris_manual', 'payment_status' => 'terverifikasi',
        ]);
        $pengajuan = PengajuanRefund::create([
            'order_id' => $order->id, 'store_id' => $this->toko->id,
            'user_id' => $this->pembeli->id, 'jenis' => 'retur',
            'alasan' => 'Ukuran tidak pas, barang dikembalikan utuh.',
            'nominal' => 500000, 'status' => 'disetujui',
            'retur_kurir' => 'SiCepat', 'retur_resi' => 'RETURUJI1',
        ]);

        $this->actingAs($this->penjual)
            ->post('/refund/' . $pengajuan->id . '/retur-diterima')
            ->assertSessionHas('sukses');
        $this->sepatu->refresh();
        $this->assertSame(12, (int) $this->sepatu->stock);
        $this->assertSame(3, (int) $this->sepatu->sold_count);

        // Klik ulang ditolak dan stok tidak bertambah lagi.
        $this->post('/refund/' . $pengajuan->id . '/retur-diterima')->assertForbidden();
        $this->assertSame(12, (int) $this->sepatu->fresh()->stock);

        // Pengajuan retur kedua untuk pesanan yang sama tidak mengembalikan
        // stok barang yang sama dua kali.
        $kedua = PengajuanRefund::create([
            'order_id' => $order->id, 'store_id' => $this->toko->id,
            'user_id' => $this->pembeli->id, 'jenis' => 'retur',
            'alasan' => 'Pengajuan susulan untuk barang yang sama.',
            'nominal' => 100000, 'status' => 'disetujui',
            'retur_kurir' => 'SiCepat', 'retur_resi' => 'RETURUJI2',
        ]);
        $this->post('/refund/' . $kedua->id . '/retur-diterima')->assertSessionHas('sukses');
        $this->assertSame(12, (int) $this->sepatu->fresh()->stock);
        $this->assertSame(3, (int) $this->sepatu->fresh()->sold_count);
    }

    /** Kecepatan jual usul restock hanya pesanan sah, bukan batal atau belum bayar. */
    public function test_usul_restock_tidak_menghitung_pesanan_batal(): void
    {
        $produk = Product::create([
            'store_id' => $this->toko->id, 'name' => 'Produk Uji Restock',
            'price' => 250000, 'floor_price' => 200000, 'stock' => 2,
            'negotiable' => true, 'is_active' => true,
        ]);
        foreach ([['done', 30], ['cancelled', 90], ['created', 60], ['waiting_approval', 30]] as [$status, $qty]) {
            Order::create([
                'store_id' => $this->toko->id, 'product_id' => $produk->id,
                'buyer_name' => 'Uji', 'qty' => $qty, 'final_price' => $qty * 250000,
                'source' => 'web', 'status' => $status,
            ]);
        }

        $hasil = app(UsulPesananUlang::class)->usul($this->toko, $produk->fresh());
        $this->assertTrue($hasil['created']);
        $this->assertSame(30, (int) $hasil['approval']->payload['sold_30d']);
        // 30 pcs per 30 hari = 1 per hari, cadangan 14 hari = 14 pcs.
        $this->assertSame(14, (int) $hasil['qty']);
    }

    /** Pesanan sesudah 21.00 masuk rekap lewat finalisasi kemarin. */
    public function test_finalisasi_rekap_kemarin_menangkap_pesanan_malam(): void
    {
        $toko = Store::create(['name' => 'Toko Uji Rekap', 'slug' => 'toko-uji-rekap-audit']);
        $kemarinMalam = now()->subDay()->setTime(22, 30);
        $order = Order::create([
            'store_id' => $toko->id, 'product_id' => $this->sepatu->id,
            'buyer_name' => 'Uji Malam', 'qty' => 1, 'final_price' => 250000,
            'source' => 'agent', 'status' => 'paid', 'payment_method' => 'qris_manual',
        ]);
        $order->forceFill(['created_at' => $kemarinMalam, 'updated_at' => $kemarinMalam])->saveQuietly();

        // Rekap jam 21.00 kemarin belum melihat pesanan ini.
        DailyRecap::create([
            'store_id' => $toko->id, 'date' => $kemarinMalam->toDateString(),
            'orders_count' => 0, 'revenue' => 0, 'agent_handled_percent' => 0,
            'escalations_count' => 0, 'suggestion' => 'Hari ini 0 pesanan.',
        ]);

        $this->artisan('lapakpilot:rekap-harian', ['--finalisasi-kemarin' => true])
            ->assertSuccessful();

        $rekap = DailyRecap::where('store_id', $toko->id)
            ->whereDate('date', $kemarinMalam->toDateString())->firstOrFail();
        $this->assertSame(1, (int) $rekap->orders_count);
        $this->assertSame(250000, (int) $rekap->revenue);
        $this->assertSame(100, (int) $rekap->agent_handled_percent);
        // Finalisasi tidak membuat usul restock atau notifikasi baru.
        $this->assertSame(0, Approval::where('type', 'restock')
            ->where('store_id', $toko->id)->count());
    }
}
