<?php
namespace Tests\Feature;
use App\Models\Approval;
use App\Models\ApprovalAutoRule;
use App\Models\ApprovalRejectPattern;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\AntreanPersetujuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AntreanPersetujuanTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function penjual(): User { return User::where('role', 'seller')->firstOrFail(); }
    private function produk(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }
    private function buat(array $data): Approval {
        return Approval::create($data + ['store_id' => $this->produk()->store_id,
            'proposal' => 'Usul uji', 'reason' => 'Alasan uji', 'status' => 'pending']);
    }
    private function percakapan(): Conversation {
        $p = $this->produk();
        return Conversation::create(['store_id' => $p->store_id, 'product_id' => $p->id,
            'buyer_name' => 'Pembeli Uji', 'channel' => 'web', 'status' => 'waiting_human']);
    }

    public function test_prioritas_umur_batas_dan_saring_jenis(): void {
        $lama = $this->buat(['type' => 'refund']);
        $lama->forceFill(['created_at' => now()->subHours(30)])->save();
        $baru = $this->buat(['type' => 'catalog']);
        $this->assertSame('Mendesak', AntreanPersetujuan::prioritas($lama->fresh()));
        $this->assertGreaterThan(AntreanPersetujuan::skor($baru), AntreanPersetujuan::skor($lama->fresh()));
        $this->actingAs($this->penjual())->get('/persetujuan?jenis=refund')
            ->assertOk()->assertSee('Refund')->assertSee('Lewat batas');
        $this->actingAs($this->penjual())->get('/persetujuan?prioritas=Mendesak&urut=batas')->assertOk();
        $this->actingAs($this->penjual())->get('/persetujuan/' . $lama->id)->assertOk()->assertSee('Detail persetujuan');
    }

    public function test_edit_syarat_counter_catatan_dan_hasil(): void {
        $p = $this->produk(); $conv = $this->percakapan();
        $a = $this->buat(['type' => 'below_floor', 'conversation_id' => $conv->id,
            'payload' => ['product_id' => $p->id, 'offer' => 100000, 'floor_price' => $p->floor_price, 'last_agent_price' => $p->price]]);
        $stokAwal = $p->stock;
        $this->actingAs($this->penjual())->post('/persetujuan/' . $a->id . '/setujui', [
            'counter_harga' => 250000, 'syarat' => 'berlaku hari ini', 'catatan' => 'catatan rahasia internal',
        ])->assertRedirect('/persetujuan');
        $a->refresh();
        $this->assertSame('approved', $a->status);
        $this->assertSame(250000, (int) $a->counter_price);
        $this->assertStringContainsString('Counter', $a->outcome);
        $this->assertSame($stokAwal, $p->fresh()->stock, 'counter tidak membuat pesanan');
        $pesan = Message::where('conversation_id', $conv->id)->latest('id')->value('body');
        $this->assertStringContainsString('250.000', $pesan);
        $this->assertStringContainsString('berlaku hari ini', $pesan);
        $this->assertStringNotContainsString('catatan rahasia internal', $pesan);
        $this->assertStringNotContainsString(number_format($p->floor_price, 0, ',', '.'), $pesan);
        // Keputusan kedua tidak mengeksekusi lagi.
        $this->actingAs($this->penjual())->post('/persetujuan/' . $a->id . '/setujui');
        $this->assertSame(1, Message::where('conversation_id', $conv->id)->count());
    }

    public function test_edit_harga_dan_qty_sebelum_setujui(): void {
        $p = $this->produk(); $conv = $this->percakapan();
        $a = $this->buat(['type' => 'over_limit', 'conversation_id' => $conv->id,
            'payload' => ['product_id' => $p->id, 'price' => 600000, 'qty' => 1]]);
        $this->actingAs($this->penjual())->post('/persetujuan/' . $a->id . '/setujui', [
            'edit_harga' => 300000, 'edit_qty' => 2,
        ])->assertRedirect('/persetujuan');
        $order = Order::where('conversation_id', $conv->id)->latest('id')->first();
        $this->assertSame(600000, (int) $order->final_price);
        $this->assertSame(2, (int) $order->qty);
        $this->assertSame(300000, (int) $a->fresh()->edited_payload['edit_harga']);
    }

    public function test_alasan_tolak_cepat_pola_dan_simpan_pola(): void {
        $conv = $this->percakapan();
        $pola = ApprovalRejectPattern::create(['store_id' => $this->produk()->store_id,
            'label' => 'Stok terbatas', 'template' => 'Stok sedang terbatas, Kak.', 'active' => true]);
        $a = $this->buat(['type' => 'refund', 'conversation_id' => $conv->id]);
        $this->actingAs($this->penjual())->post('/persetujuan/' . $a->id . '/tolak', ['pola_id' => $pola->id]);
        $this->assertSame('Stok sedang terbatas, Kak.', $a->fresh()->reject_reason);
        $this->assertSame(1, $pola->fresh()->use_count);
        $b = $this->buat(['type' => 'complaint', 'conversation_id' => $conv->id]);
        $this->actingAs($this->penjual())->post('/persetujuan/' . $b->id . '/tolak', [
            'alasan' => 'Perlu bukti foto dulu, Kak.', 'simpan_pola' => 1]);
        $this->assertDatabaseHas('approval_reject_patterns', ['template' => 'Perlu bukti foto dulu, Kak.']);
        $this->actingAs($this->penjual())->get('/persetujuan?hasil=rejected')->assertOk()->assertSee('Riwayat keputusan');
    }

    public function test_bulk_konfirmasi_dan_sensitif_dilewati(): void {
        $katalog = $this->buat(['type' => 'catalog', 'payload' => ['product_id' => $this->produk()->id, 'after' => 'Deskripsi baru terstruktur.']]);
        $refund = $this->buat(['type' => 'refund']);
        $this->actingAs($this->penjual())->post('/persetujuan/bulk', [
            'ids' => [$katalog->id, $refund->id], 'aksi' => 'setujui',
        ])->assertSessionHasErrors('konfirmasi');
        $this->actingAs($this->penjual())->post('/persetujuan/bulk', [
            'ids' => [$katalog->id, $refund->id], 'aksi' => 'setujui', 'konfirmasi' => 1,
        ])->assertSessionHas('sukses');
        $this->assertSame('approved', $katalog->fresh()->status);
        $this->assertSame('bulk', $katalog->fresh()->decided_via);
        $this->assertSame('pending', $refund->fresh()->status, 'bulk setujui tidak menyentuh refund');
        $this->assertSame('Deskripsi baru terstruktur.', $this->produk()->fresh()->description);
    }

    public function test_dampak_dan_konteks_dari_server(): void {
        $p = $this->produk(); $conv = $this->percakapan();
        Order::create(['store_id' => $p->store_id, 'conversation_id' => $conv->id, 'product_id' => $p->id,
            'buyer_name' => 'Pembeli Uji', 'qty' => 1, 'final_price' => 200000, 'source' => 'agent', 'status' => 'created']);
        $a = $this->buat(['type' => 'below_floor', 'conversation_id' => $conv->id,
            'payload' => ['product_id' => $p->id, 'floor_price' => $p->floor_price]]);
        $d = AntreanPersetujuan::dampak($a);
        $this->assertSame((int) $p->floor_price, $d['omzet']);
        $this->assertSame((int) $p->stock - 1, $d['stok_sesudah']);
        $this->assertSame('Tinggi', $d['risiko']);
        $k = AntreanPersetujuan::konteks($a);
        $this->assertSame('Pembeli Uji', $k['pembeli']);
        $this->assertGreaterThanOrEqual(1, $k['riwayat_pembeli']);
        $this->actingAs($this->penjual())->get('/persetujuan')->assertOk()
            ->assertSee('Dampak omzet')->assertSee('Konteks:')->assertSee('Sensitif, wajib manusia');
    }

    public function test_aturan_otomatis_dalam_pagar_sensitif_tetap_manusia(): void {
        $p = $this->produk();
        // Jenis sensitif ditolak saat simpan aturan.
        $this->actingAs($this->penjual())->post('/persetujuan/aturan', [
            'name' => 'Refund otomatis', 'type' => 'refund', 'action' => 'approve', 'max_amount' => 100000,
        ])->assertSessionHasErrors('type');
        $this->actingAs($this->penjual())->post('/persetujuan/aturan', [
            'name' => 'Katalog rapi', 'type' => 'catalog', 'action' => 'approve', 'max_amount' => 500000, 'min_margin_percent' => 0,
        ])->assertSessionHas('sukses');
        $katalog = $this->buat(['type' => 'catalog', 'payload' => ['product_id' => $p->id, 'after' => 'Deskripsi otomatis.']]);
        $refund = $this->buat(['type' => 'refund']);
        // Deal di bawah lantai tidak boleh otomatis walau ada aturan deal.
        ApprovalAutoRule::create(['store_id' => $p->store_id, 'name' => 'Deal aman', 'type' => 'deal_approval',
            'action' => 'approve', 'max_amount' => 500000, 'min_margin_percent' => 0, 'active' => true]);
        $conv = $this->percakapan();
        $order = Order::create(['store_id' => $p->store_id, 'conversation_id' => $conv->id, 'product_id' => $p->id,
            'buyer_name' => 'Pembeli Uji', 'qty' => 1, 'final_price' => 100000, 'source' => 'agent', 'status' => 'waiting_approval']);
        $dealBawah = $this->buat(['type' => 'deal_approval', 'conversation_id' => $conv->id,
            'payload' => ['product_id' => $p->id, 'order_id' => $order->id, 'price' => $p->floor_price - 10000, 'qty' => 1]]);
        $this->actingAs($this->penjual())->post('/persetujuan/aturan/jalankan')->assertSessionHas('sukses');
        $this->assertSame('approved', $katalog->fresh()->status);
        $this->assertSame('otomatis', $katalog->fresh()->decided_via);
        $this->assertSame('pending', $refund->fresh()->status);
        $this->assertSame('pending', $dealBawah->fresh()->status, 'bawah lantai tetap manusia');
        $this->assertSame('waiting_approval', $order->fresh()->status);
    }

    public function test_pengingat_eskalasi_dan_pengaturan(): void {
        $a = $this->buat(['type' => 'complaint']);
        $a->forceFill(['created_at' => now()->subHours(20)])->save();
        $this->actingAs($this->penjual())->get('/persetujuan')->assertOk()->assertSee('Dieskalasi');
        $a->refresh();
        $this->assertNotNull($a->escalated_at);
        $this->assertGreaterThanOrEqual(1, $a->reminder_count);
        $this->assertDatabaseHas('jurnal_sambungan', ['channel' => 'antrean', 'aksi' => 'eskalasi_persetujuan']);
        $this->actingAs($this->penjual())->post('/persetujuan/pengingat', [
            'approval_reminder_hours' => 2, 'approval_escalation_hours' => 6, 'approval_reminders_active' => 1,
        ])->assertSessionHas('sukses');
        $this->actingAs($this->penjual())->post('/persetujuan/pengingat', [
            'approval_reminder_hours' => 6, 'approval_escalation_hours' => 6,
        ])->assertSessionHasErrors('approval_escalation_hours');
    }

    public function test_mode_fokus_dan_scope_toko_lain(): void {
        $a = $this->buat(['type' => 'margin', 'payload' => ['product_id' => $this->produk()->id,
            'old_price' => $this->produk()->price, 'new_price' => $this->produk()->price + 10000]]);
        $this->actingAs($this->penjual())->get('/persetujuan?mode=fokus')->assertOk()
            ->assertSee('Mode fokus')->assertSee('Keyboard: A setujui');
        $tokoLain = Store::where('id', '!=', $this->produk()->store_id)->firstOrFail();
        $asing = Approval::create(['store_id' => $tokoLain->id, 'type' => 'refund',
            'proposal' => 'Milik toko lain', 'reason' => 'Uji', 'status' => 'pending']);
        $this->actingAs($this->penjual())->get('/persetujuan/' . $asing->id)->assertNotFound();
        $this->actingAs($this->penjual())->post('/persetujuan/' . $asing->id . '/setujui')->assertNotFound();
        $this->assertSame('pending', $asing->fresh()->status);
    }

    public function test_edit_balasan_tidak_boleh_memuat_harga_lantai(): void {
        $p = $this->produk(); $conv = $this->percakapan();
        $a = $this->buat(['type' => 'agent_reply', 'conversation_id' => $conv->id,
            'payload' => ['product_id' => $p->id, 'buyer_text' => 'Bisa kurang?', 'body' => 'Bisa, Kak.']]);
        $this->actingAs($this->penjual())->post('/persetujuan/' . $a->id . '/setujui', [
            'edit_body' => 'Harga lantai kami Rp' . number_format($p->floor_price, 0, ',', '.'),
        ])->assertSessionHasErrors('edit_body');
        $this->assertSame('pending', $a->fresh()->status);
    }
}
