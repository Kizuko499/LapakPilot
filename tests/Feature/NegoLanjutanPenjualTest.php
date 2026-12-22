<?php
namespace Tests\Feature;
use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Conversation;
use App\Models\JurnalSambungan;
use App\Models\Kupon;
use App\Models\Message;
use App\Models\NegoLanjutan;
use App\Models\NegoLanjutanAutoRule;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NegoLanjutanPenjualTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pembeli(): User { return User::where('email', 'pembeli@contoh.id')->firstOrFail(); }
    private function pemilik(): User { return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail(); }
    private function runner(): Product { return Product::where('name', 'Sepatu Runner X')->firstOrFail(); }

    /** Chat nego gagal lalu pembeli mengajukan lanjut nego. */
    private function ajukan(int $tawaran = 180000, int $hargaTerakhir = 215000, int $qty = 1): NegoLanjutan {
        $p = $this->runner();
        $conv = Conversation::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'product_id' => $p->id, 'buyer_name' => 'Rani', 'status' => 'agent']);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'buyer',
            'body' => number_format($tawaran, 0, ',', '.') . ' bisa?']);
        Message::create(['conversation_id' => $conv->id, 'sender' => 'agent',
            'body' => 'Dari saya ' . number_format($hargaTerakhir, 0, ',', '.'),
            'meta' => ['decision' => 'counter', 'agent_price' => $hargaTerakhir]]);
        Order::create(['store_id' => $p->store_id, 'user_id' => $this->pembeli()->id,
            'conversation_id' => $conv->id, 'product_id' => $p->id, 'buyer_name' => 'Rani',
            'qty' => $qty, 'final_price' => $hargaTerakhir * $qty, 'source' => 'agent', 'status' => 'cancelled']);
        $this->actingAs($this->pembeli())->post('/toko/nego-lanjutan/' . $conv->id . '/ajukan')
            ->assertRedirect('/toko/nego-lanjutan');
        return NegoLanjutan::where('conversation_id', $conv->id)->firstOrFail();
    }

    public function test_kosong_hidup_contoh_tombol_dan_statistik(): void {
        $this->actingAs($this->pemilik())->get('/nego-lanjutan')->assertOk()
            ->assertSee('Belum ada pengajuan pada saringan ini')
            ->assertSee('1. Chat gagal')->assertSee('2. Pembeli mengajukan')->assertSee('3. Kamu memutuskan')
            ->assertSee('Lihat chat di Kotak Masuk')->assertSee('/kotak-masuk', false)
            ->assertSee('Atur pagar nego')->assertSee('Omzet diselamatkan')
            ->assertSee('Aturan otomatis di dalam pagar')
            ->assertSee('Batas ronde, waktu, dan pengingat');
    }

    public function test_kartu_lengkap_rekomendasi_counter_dan_lantai_hanya_penjual(): void {
        Kupon::create(['store_id' => $this->runner()->store_id, 'kode' => 'LANJUT5',
            'jenis' => 'persen', 'persen' => 5, 'aktif' => true, 'status' => 'aktif']);
        $n = $this->ajukan(180000, 215000);
        $this->assertSame(180000, $n->tawaran_pembeli);
        $this->assertNotNull($n->batas_keputusan_at);
        $this->actingAs($this->pemilik())->get('/nego-lanjutan')->assertOk()
            ->assertSee('Sepatu Runner X')->assertSee('Rp250.000')->assertSee('Rp215.000')
            ->assertSee('Rp180.000')->assertSee('Lantai efektif, khusus penjual')->assertSee('Rp200.000')
            ->assertSee('Margin harga terakhir')->assertSee('Stok dan terjual')
            ->assertSee('Saran agen: counter tengah')
            ->assertSee('Selisih tawaran pembeli ke harga terakhir Rp35.000')
            ->assertSee('Counter tengah')->assertSee('Counter lantai efektif')
            ->assertSee('Counter margin pagar')->assertSee('Counter kupon LANJUT5')
            ->assertSee('Riwayat ringkas')->assertSee('Lihat chat gagal')
            ->assertSee('Tawaran pembeli di bawah lantai efektif wajib manusia');
        // Pembeli tidak pernah melihat lantai.
        $this->actingAs($this->pembeli())->get('/toko/nego-lanjutan')->assertOk()
            ->assertSee('Menunggu persetujuan penjual')
            ->assertDontSee('Rp200.000')->assertDontSee('lantai efektif');
    }

    public function test_counter_tengah_sekali_klik_lalu_deal_jadi_omzet_diselamatkan(): void {
        $n = $this->ajukan(210000, 230000);
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/' . $n->id . '/putuskan',
            ['keputusan' => 'counter_tengah'])->assertRedirect()->assertSessionHas('sukses');
        $n->refresh();
        $this->assertSame('counter', $n->status);
        $this->assertSame(220000, $n->counter_harga);
        $this->assertNotNull($n->berlaku_sampai_at);
        $pesan = Message::where('conversation_id', $n->conversation_id)->latest('id')->first();
        $this->assertStringContainsString('Rp220.000', $pesan->body);
        $this->assertStringNotContainsStringIgnoringCase('lantai', $pesan->body);
        $this->actingAs($this->pembeli())->get('/toko/notifikasi')->assertOk()
            ->assertSee('Counter lanjut nego dari penjual');
        $this->actingAs($this->pembeli())->post('/toko/chat/' . $n->conversation_id . '/pesan',
            ['body' => 'deal'])->assertRedirect();
        $order = Order::where('conversation_id', $n->conversation_id)->where('status', '!=', 'cancelled')->firstOrFail();
        $this->assertSame(220000, (int) $order->final_price);
        $this->assertSame(220000, (int) $n->fresh()->omzet_diselamatkan);
        $this->actingAs($this->pemilik())->get('/nego-lanjutan?status=counter')->assertOk()
            ->assertSee('Omzet diselamatkan Rp220.000')->assertSee('100%');
    }

    public function test_counter_kupon_diterapkan_server_saat_deal(): void {
        $kupon = Kupon::create(['store_id' => $this->runner()->store_id, 'kode' => 'LANJUT5',
            'jenis' => 'persen', 'persen' => 5, 'aktif' => true, 'status' => 'aktif']);
        $n = $this->ajukan(180000, 215000);
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/' . $n->id . '/putuskan',
            ['keputusan' => 'counter_kupon'])->assertSessionHas('sukses');
        $n->refresh();
        $this->assertSame($kupon->id, $n->counter_kupon_id);
        $this->assertSame(10750, (int) $n->counter_diskon_kupon);
        $this->actingAs($this->pembeli())->post('/toko/chat/' . $n->conversation_id . '/pesan',
            ['body' => 'deal']);
        $order = Order::where('conversation_id', $n->conversation_id)->where('status', '!=', 'cancelled')->firstOrFail();
        $this->assertSame(204250, (int) $order->final_price);
        $this->assertSame('LANJUT5', $order->kupon_kode);
        $this->assertSame(10750, (int) $order->diskon_kupon);
        $this->assertSame(1, (int) $kupon->fresh()->terpakai_count);
        $this->assertSame(204250, (int) $n->fresh()->omzet_diselamatkan);
    }

    public function test_batas_ronde_ditegakkan_agen(): void {
        $n = $this->ajukan(180000, 215000);
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/' . $n->id . '/putuskan',
            ['keputusan' => 'setuju']);
        for ($i = 0; $i < 4; $i++) {
            $this->actingAs($this->pembeli())->post('/toko/chat/' . $n->conversation_id . '/pesan',
                ['body' => '180.000 bisa?']);
        }
        $terakhir = Message::where('conversation_id', $n->conversation_id)->latest('id')->first();
        $this->assertStringContainsString('Batas 3 ronde', $terakhir->body);
        $this->assertTrue(Approval::where('conversation_id', $n->conversation_id)
            ->where('type', 'below_floor')->exists());
    }

    public function test_batas_waktu_pending_dan_terbuka_kedaluwarsa(): void {
        $n = $this->ajukan();
        $n->update(['batas_keputusan_at' => now()->subHour()]);
        $this->actingAs($this->pemilik())->get('/nego-lanjutan?status=expired')->assertOk()
            ->assertSee('Kedaluwarsa');
        $this->assertSame('expired', $n->fresh()->status);
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/' . $n->id . '/putuskan',
            ['keputusan' => 'setuju'])->assertSessionHas('gagal');

        $m = $this->ajukan(210000, 215000);
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/' . $m->id . '/putuskan',
            ['keputusan' => 'setuju']);
        $m->update(['berlaku_sampai_at' => now()->subMinute()]);
        $this->actingAs($this->pembeli())->post('/toko/chat/' . $m->conversation_id . '/pesan',
            ['body' => '210.000 deal']);
        $this->assertSame('expired', $m->fresh()->status);
        $terakhir = Message::where('conversation_id', $m->conversation_id)->latest('id')->first();
        $this->assertStringContainsString('kedaluwarsa', $terakhir->body);
    }

    public function test_aturan_otomatis_hanya_aman_dalam_pagar(): void {
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/aturan', [
            'name' => 'Buka nego aman', 'action' => 'setujui',
            'max_amount' => 500000, 'min_margin_percent' => 15,
        ])->assertSessionHas('sukses');
        // Aman: tawaran dan harga terakhir di dalam lantai, margin cukup.
        $aman = $this->ajukan(210000, 215000);
        $this->assertSame('approved', $aman->fresh()->status);
        $this->assertSame('otomatis', $aman->fresh()->keputusan_via);
        // Sensitif bawah lantai tetap manusia walau aturan aktif.
        $sensitif = $this->ajukan(180000, 215000);
        $this->assertSame('pending', $sensitif->fresh()->status);
        // Nilai di atas Rp500.000 tetap manusia.
        $besar = $this->ajukan(210000, 215000, 3);
        $this->assertSame('pending', $besar->fresh()->status);
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/aturan/jalankan')
            ->assertSessionHas('sukses');
        $this->assertSame('pending', $sensitif->fresh()->status);
        $this->assertSame('pending', $besar->fresh()->status);
        $this->assertSame(1, (int) NegoLanjutanAutoRule::firstOrFail()->run_count);
        // Batas aturan di atas Rp500.000 ditolak validasi.
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/aturan', [
            'name' => 'Terlalu besar', 'action' => 'setujui', 'max_amount' => 900000,
        ])->assertSessionHasErrors('max_amount');
    }

    public function test_pengingat_dan_eskalasi_tercatat_jujur(): void {
        $n = $this->ajukan(180000, 215000);
        $n->forceFill(['created_at' => now()->subHours(13), 'batas_keputusan_at' => now()->addDay()])->save();
        $this->actingAs($this->pemilik())->get('/nego-lanjutan')->assertOk()
            ->assertSee('dieskalasi ke pemilik');
        $this->assertNotNull($n->fresh()->escalated_at);
        $this->assertTrue(AgentLog::where('action', 'nego_lanjutan:eskalasi')->exists());
        $jurnal = JurnalSambungan::where('aksi', 'eskalasi_nego_lanjutan')->firstOrFail();
        $this->assertStringContainsString('tidak diklaim terkirim', $jurnal->pesan);
    }

    public function test_saring_status_riwayat_dan_tolak_aman(): void {
        $ditolak = $this->ajukan(180000, 215000);
        // Alasan yang memuat lantai ditolak server.
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/' . $ditolak->id . '/putuskan', [
            'keputusan' => 'tolak', 'alasan' => 'Lantai kami Rp200.000',
        ])->assertSessionHasErrors('alasan');
        $this->assertSame('pending', $ditolak->fresh()->status);
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/' . $ditolak->id . '/putuskan', [
            'keputusan' => 'tolak', 'alasan' => 'Stok sedang terbatas.',
            'catatan' => 'Catatan rahasia internal',
        ])->assertSessionHas('sukses');
        $this->actingAs($this->pemilik())->get('/nego-lanjutan?status=rejected')->assertOk()
            ->assertSee('Ditolak')->assertSee('Riwayat ringkas')
            ->assertSee('Catatan rahasia internal');
        $this->actingAs($this->pemilik())->get('/nego-lanjutan?status=pending')->assertOk()
            ->assertSee('Belum ada pengajuan pada saringan ini');
        $pesanPembeli = Message::where('conversation_id', $ditolak->conversation_id)->latest('id')->first();
        $this->assertStringContainsString('Stok sedang terbatas', $pesanPembeli->body);
        $this->assertStringNotContainsString('rahasia', $pesanPembeli->body);
        $this->actingAs($this->pembeli())->get('/toko/nego-lanjutan')->assertOk()
            ->assertSee('Ditolak penjual')->assertDontSee('Catatan rahasia internal');
    }

    public function test_pengaturan_batas_dan_toko_lain_tidak_bisa(): void {
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/pengaturan', [
            'nego_maks_ronde' => 2, 'nego_batas_keputusan_jam' => 12, 'nego_berlaku_jam' => 48,
            'nego_reminder_hours' => 2, 'nego_escalation_hours' => 6, 'nego_reminders_active' => 1,
        ])->assertSessionHas('sukses');
        $g = $this->runner()->store->guardrail->fresh();
        $this->assertSame(2, (int) $g->nego_maks_ronde);
        $this->assertSame(48, (int) $g->nego_berlaku_jam);
        $this->actingAs($this->pemilik())->post('/nego-lanjutan/pengaturan', [
            'nego_maks_ronde' => 2, 'nego_batas_keputusan_jam' => 12, 'nego_berlaku_jam' => 48,
            'nego_reminder_hours' => 6, 'nego_escalation_hours' => 6,
        ])->assertSessionHasErrors('nego_escalation_hours');

        $n = $this->ajukan(180000, 215000);
        $pemilikLain = User::where('role', 'seller')->where('id', '!=', $this->pemilik()->id)->first();
        if ($pemilikLain && $pemilikLain->store_id) {
            $this->actingAs($pemilikLain)->post('/nego-lanjutan/' . $n->id . '/putuskan',
                ['keputusan' => 'setuju'])->assertNotFound();
            $this->assertSame('pending', $n->fresh()->status);
        }
    }
}
