<?php
namespace Tests\Feature;

use App\Models\LaporanModerasi;
use App\Models\Order;
use App\Models\PengajuanRefund;
use App\Models\RakaChat;
use App\Models\RakaChatPesan;
use App\Models\Store;
use App\Models\User;
use App\Support\AiAdminPlatform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminRakaSepuluh30DesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(array $izin = ['ai', 'moderasi', 'sengketa', 'pantau', 'toko'], bool $demo = false): User
    {
        $u = new User();
        $u->name = 'Admin Raka Sepuluh';
        $u->email = 'admin-raka-sepuluh-' . uniqid() . '@lapakpilot.my.id';
        $u->role = 'admin_platform';
        $u->admin_tingkat = 'admin';
        $u->admin_izin = $izin;
        $u->admin_demo_baca = $demo;
        $u->password = bcrypt('kata-sandi-uji-raka-sepuluh');
        $u->two_factor_secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $u->two_factor_confirmed_at = now();
        $u->save();
        return $u;
    }

    private function masuk(User $u)
    {
        return $this->actingAs($u)->withSession([
            'admin_2fa_terverifikasi' => true,
            'admin_2fa_pada' => time(),
        ]);
    }

    private function buatSengketa(int $hariLalu = 0): PengajuanRefund
    {
        $order = Order::firstOrFail();
        return PengajuanRefund::create([
            'order_id' => $order->id, 'store_id' => $order->store_id,
            'user_id' => User::where('email', 'pembeli@contoh.id')->firstOrFail()->id,
            'jenis' => 'refund', 'alasan' => 'Uji Raka sepuluh',
            'nominal' => 10000, 'status' => 'diajukan',
            'sengketa_pada' => now()->subDays($hariLalu),
        ]);
    }

    private function buatLaporan(int $hariLalu = 0, ?int $targetId = null): LaporanModerasi
    {
        $laporan = LaporanModerasi::create([
            'jenis' => 'toko', 'target_id' => $targetId ?? Store::firstOrFail()->id,
            'alasan' => 'Uji Raka sepuluh', 'status' => 'menunggu',
        ]);
        if ($hariLalu > 0) {
            $laporan->forceFill([
                'created_at' => now()->subDays($hariLalu),
                'updated_at' => now()->subDays($hariLalu),
            ])->save();
        }
        return $laporan;
    }

    public function test_briefing_pagi_otomatis_idempoten_dan_agregat_anonim(): void
    {
        $admin = $this->admin();
        $demo = $this->admin(array_keys(User::TAB_ADMIN), true);
        foreach (range(1, 3) as $i) $this->buatLaporan();
        $this->buatSengketa(8);

        $briefing = AiAdminPlatform::briefingPagi($admin);
        $this->assertStringContainsString('Briefing pagi', $briefing['teks']);
        $this->assertStringContainsString('sengketa terbuka', $briefing['teks']);
        $this->assertStringContainsString('laporan moderasi menunggu', $briefing['teks']);
        $this->assertStringContainsString('1 toko berisiko', $briefing['teks']);
        $this->assertStringContainsString('Tren 7 hari', $briefing['teks']);
        $this->assertStringNotContainsString(Store::firstOrFail()->name, $briefing['teks']);
        $this->assertNotEmpty($briefing['usul']);

        $this->artisan('lapakpilot:raka-briefing-pagi')->assertSuccessful();
        $this->artisan('lapakpilot:raka-briefing-pagi')->assertSuccessful();
        $this->assertSame(1, RakaChat::where('admin_id', $admin->id)
            ->where('judul', 'like', 'Briefing pagi%')->count());
        $this->assertSame(0, RakaChat::where('admin_id', $demo->id)->count());
    }

    public function test_bandingkan_tujuh_hari_dengan_grafik_selisih_persen_server(): void
    {
        $admin = $this->admin();
        foreach (range(1, 4) as $i) $this->buatLaporan(1);
        foreach (range(1, 2) as $i) $this->buatLaporan(8);
        $this->buatSengketa(1);
        $this->buatSengketa(2);
        $this->buatSengketa(9);
        $toko = Store::firstOrFail();
        foreach ([1, 8, 9] as $hari) {
            DB::table('jurnal_sambungan')->insert([
                'store_id' => $toko->id, 'channel' => 'telegram', 'aksi' => 'uji',
                'status' => 'gagal', 'created_at' => now()->subDays($hari),
                'updated_at' => now()->subDays($hari),
            ]);
        }

        $hasil = AiAdminPlatform::jawab('Bandingkan 7 hari ini lawan 7 hari sebelumnya', '', $admin);
        $this->assertStringContainsString('Bandingkan 7 hari', $hasil['teks']);
        $this->assertStringContainsString('| Laporan moderasi | 4 | 2 | +2 | +100,0% |', $hasil['teks']);
        $this->assertStringContainsString('| Sengketa masuk | 2 | 1 | +1 | +100,0% |', $hasil['teks']);
        $this->assertStringContainsString('| Gagal sambungan | 1 | 2 | -1 | -50,0% |', $hasil['teks']);
        $this->assertStringContainsString('Grafik selisih', $hasil['teks']);
        $this->assertNotEmpty($hasil['grafik']);
    }

    public function test_tanya_rentang_tanggal_roda_scroll_dan_validasi_server(): void
    {
        $admin = $this->admin();
        $this->buatLaporan(2);
        $this->buatLaporan(10);
        $this->buatSengketa(2);
        $dari = now()->subDays(3)->toDateString();
        $sampai = now()->toDateString();

        $this->masuk($admin)->get('/admin/ai/chat')->assertOk()
            ->assertSee('name="tanggal_dari"', false)
            ->assertSee('name="tanggal_sampai"', false)
            ->assertSee('data-roda-tanggal', false)
            ->assertSee('lp-roda', false);

        $res = $this->masuk($admin)->postJson('/admin/ai/chat/kirim', [
            'pesan' => 'Rentang tanggal',
            'tanggal_dari' => $dari,
            'tanggal_sampai' => $sampai,
        ])->assertOk();
        $isi = (string) $res->json('pesan_raka.isi');
        $this->assertStringContainsString('Rentang tanggal', $isi);
        $this->assertStringContainsString('1 laporan moderasi', $isi);
        $this->assertStringContainsString('1 sengketa masuk', $isi);

        $this->masuk($admin)->postJson('/admin/ai/chat/kirim', [
            'pesan' => 'Rentang tanggal',
            'tanggal_dari' => $sampai,
            'tanggal_sampai' => $dari,
        ])->assertUnprocessable();
    }

    public function test_pin_jawaban_dan_ekspor_pdf_csv_tanpa_data_pribadi(): void
    {
        $admin = $this->admin();
        $chat = RakaChat::create(['admin_id' => $admin->id, 'judul' => 'Pin uji']);
        $pesan = RakaChatPesan::create([
            'raka_chat_id' => $chat->id, 'peran' => 'raka',
            'isi' => 'Prioritas agregat anonim. Hubungi admin@example.com atau 081234567890 bila perlu.',
            'meta' => ['mesin' => 'lokal'],
        ]);

        $this->masuk($admin)->postJson('/admin/ai/chat/pin/' . $pesan->id)
            ->assertOk()->assertJsonPath('pin', true);
        $this->assertTrue((bool) ($pesan->fresh()->meta['pin'] ?? false));

        $csv = $this->masuk($admin)->get('/admin/ai/chat/ekspor?format=csv&chat=' . $chat->id)
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $isiCsv = $csv->getContent();
        $this->assertStringContainsString('Briefing pagi', $isiCsv);
        $this->assertStringContainsString('Prioritas agregat anonim', $isiCsv);
        $this->assertStringNotContainsString('admin@example.com', $isiCsv);
        $this->assertStringNotContainsString('081234567890', $isiCsv);

        $pdf = $this->masuk($admin)->get('/admin/ai/chat/ekspor?format=pdf&chat=' . $chat->id)
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $lain = $this->admin();
        $this->masuk($lain)->postJson('/admin/ai/chat/pin/' . $pesan->id)->assertNotFound();
    }

    public function test_ambang_peringatan_diatur_admin_dan_demo_tidak_bisa_ubah_pin_hapus(): void
    {
        $admin = $this->admin();
        $this->buatSengketa();
        $this->buatLaporan();

        $this->masuk($admin)->postJson('/admin/ai/chat/ambang', [
            'ambang_sengketa' => 1,
            'ambang_moderasi' => 1,
            'briefing_aktif' => true,
        ])->assertOk()->assertJsonPath('ambang.ambang_sengketa', 1);

        $hasil = AiAdminPlatform::jawab('Ringkasan hari ini', '', $admin);
        $this->assertStringContainsString('Peringatan ambang', $hasil['teks']);
        $this->assertStringContainsString('sengketa terbuka mencapai ambang 1', $hasil['teks']);
        $this->assertStringContainsString('laporan moderasi menunggu mencapai ambang 1', $hasil['teks']);
        $this->assertNotEmpty($hasil['peringatan']);
        $this->assertStringContainsString('tidak mengeksekusi', $hasil['teks']);

        $demo = $this->admin(array_keys(User::TAB_ADMIN), true);
        $chatDemo = RakaChat::create(['admin_id' => $demo->id, 'judul' => 'Demo']);
        $pesanDemo = RakaChatPesan::create([
            'raka_chat_id' => $chatDemo->id, 'peran' => 'raka', 'isi' => 'Jawaban demo',
        ]);
        $this->masuk($demo)->get('/admin/ai/chat')->assertOk()
            ->assertDontSee('Hapus riwayat')
            ->assertDontSee('Simpan ambang');
        $this->masuk($demo)->postJson('/admin/ai/chat/ambang', [
            'ambang_sengketa' => 1, 'ambang_moderasi' => 1,
        ])->assertForbidden();
        $this->masuk($demo)->postJson('/admin/ai/chat/pin/' . $pesanDemo->id)->assertForbidden();
        $this->masuk($demo)->postJson('/admin/ai/chat/hapus-riwayat')->assertForbidden();
    }

    public function test_ui_raka_modern_minimalist_navy_dan_panel_sepuluh_fitur(): void
    {
        $admin = $this->admin();
        $this->masuk($admin)->get('/admin/ai/chat')->assertOk()
            ->assertSee('raka-modern', false)
            ->assertSee('Briefing pagi')
            ->assertSee('Bandingkan 7 hari')
            ->assertSee('Rentang tanggal')
            ->assertSee('Jawaban dipin')
            ->assertSee('Ekspor PDF')
            ->assertSee('Ekspor CSV')
            ->assertSee('Ambang peringatan')
            ->assertSee('Retensi otomatis 30 hari')
            ->assertSee('linear-gradient(135deg,#172554', false);
    }
}
