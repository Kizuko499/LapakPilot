<?php
namespace Tests\Feature;

use App\Models\LaporanModerasi;
use App\Models\Order;
use App\Models\PengajuanRefund;
use App\Models\PengaturanPlatform;
use App\Models\RakaChat;
use App\Models\RakaChatPesan;
use App\Models\Store;
use App\Models\User;
use App\Support\AiAdminPlatform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminRakaLima30DesTest extends TestCase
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
        $u->name = 'Admin Raka Lima';
        $u->email = 'admin-raka-lima-' . uniqid() . '@lapakpilot.my.id';
        $u->role = 'admin_platform';
        $u->admin_tingkat = 'admin';
        $u->admin_izin = $izin;
        $u->admin_demo_baca = $demo;
        $u->password = bcrypt('kata-sandi-uji-raka-lima');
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

    public function test_riwayat_dan_kutipan_balas_jadi_konteks_chat_yang_sama(): void
    {
        $admin = $this->admin();
        $chat = RakaChat::create(['admin_id' => $admin->id, 'judul' => 'Fokus sengketa']);
        RakaChatPesan::create([
            'raka_chat_id' => $chat->id, 'peran' => 'admin',
            'isi' => 'Fokus kita sengketa yang menua lebih dari tujuh hari.',
        ]);
        $jawaban = RakaChatPesan::create([
            'raka_chat_id' => $chat->id, 'peran' => 'raka',
            'isi' => 'Prioritasnya sengketa terbuka paling lama.',
        ]);
        $chatLain = RakaChat::create(['admin_id' => $admin->id, 'judul' => 'Chat lain']);
        RakaChatPesan::create([
            'raka_chat_id' => $chatLain->id, 'peran' => 'admin',
            'isi' => 'Konteks rahasia chat lain jangan ikut.',
        ]);

        $res = $this->masuk($admin)->postJson('/admin/ai/chat/kirim', [
            'chat_id' => $chat->id,
            'balas_id' => $jawaban->id,
            'pesan' => 'Lanjutkan yang itu, apa prioritasnya?',
        ])->assertOk();

        $res->assertJsonPath('pesan_raka.kutipan', 'Prioritasnya sengketa terbuka paling lama.');
        $isi = (string) $res->json('pesan_raka.isi');
        $this->assertStringContainsString('Fokus kita sengketa yang menua', $isi);
        $this->assertStringContainsString('Prioritasnya sengketa terbuka paling lama', $isi);
        $this->assertStringNotContainsString('Konteks rahasia chat lain', $isi);
        $this->assertNotEmpty($res->json('pesan_raka.usul'));
    }

    public function test_chip_admin_satu_ketuk_dan_jawaban_agregat(): void
    {
        $admin = $this->admin();
        $toko = Store::firstOrFail();
        foreach (range(1, 3) as $i) {
            LaporanModerasi::create([
                'jenis' => 'toko', 'target_id' => $toko->id,
                'alasan' => 'Laporan toko berisiko ' . $i, 'status' => 'menunggu',
            ]);
        }
        $order = Order::firstOrFail();
        PengajuanRefund::create([
            'order_id' => $order->id, 'store_id' => $order->store_id,
            'user_id' => User::where('email', 'pembeli@contoh.id')->firstOrFail()->id,
            'jenis' => 'refund', 'alasan' => 'Sengketa menumpuk uji',
            'nominal' => 25000, 'status' => 'diajukan', 'sengketa_pada' => now()->subDays(8),
        ]);

        $this->masuk($admin)->get('/admin/ai/chat')->assertOk()
            ->assertSee('data-chip="Ringkasan hari ini"', false)
            ->assertSee('data-chip="Sengketa menumpuk"', false)
            ->assertSee('data-chip="Toko berisiko"', false)
            ->assertSee('data-chip="Tren 7 hari"', false)
            ->assertSee('Hapus riwayat')
            ->assertSee('Retensi otomatis 30 hari');

        $hariIni = AiAdminPlatform::jawab('Ringkasan hari ini', '', $admin);
        $this->assertStringContainsString('Ringkasan hari ini', $hariIni['teks']);
        $this->assertStringContainsString('3 laporan baru', $hariIni['teks']);

        $sengketa = AiAdminPlatform::jawab('Sengketa menumpuk', '', $admin);
        $this->assertStringContainsString('sengketa terbuka', $sengketa['teks']);
        $this->assertNotEmpty($sengketa['usul']);
        $this->assertSame('/admin/sengketa', $sengketa['usul'][0]['url']);
        $this->assertSame('Lihat tab terkait', $sengketa['usul'][0]['label']);

        $risiko = AiAdminPlatform::jawab('Toko berisiko', '', $admin);
        $this->assertStringContainsString('1 toko berisiko', $risiko['teks']);
        $this->assertStringNotContainsString($toko->name, $risiko['teks']);

        $tren = AiAdminPlatform::jawab('Tren 7 hari', '', $admin);
        $this->assertStringContainsString('Tren 7 hari', $tren['teks']);
        $this->assertStringContainsString('| Tanggal | Laporan | Sengketa | Gagal sambungan |', $tren['teks']);
        $this->assertSame(7, substr_count($tren['teks'], '| 20'));
    }

    public function test_kartu_usul_tersimpan_dan_izin_tab_ditegakkan(): void
    {
        $terbatas = $this->admin(['ai']);
        $hasil = AiAdminPlatform::jawab('Sengketa menumpuk', '', $terbatas);
        $this->assertStringContainsString('Mati', $hasil['teks']);
        $this->assertSame([], $hasil['usul']);

        $admin = $this->admin();
        $order = Order::firstOrFail();
        PengajuanRefund::create([
            'order_id' => $order->id, 'store_id' => $order->store_id,
            'user_id' => User::where('email', 'pembeli@contoh.id')->firstOrFail()->id,
            'jenis' => 'refund', 'alasan' => 'Kartu usul uji',
            'nominal' => 10000, 'status' => 'diajukan', 'sengketa_pada' => now(),
        ]);
        $res = $this->masuk($admin)->postJson('/admin/ai/chat/kirim', [
            'pesan' => 'Sengketa menumpuk',
        ])->assertOk();
        $res->assertJsonPath('pesan_raka.usul.0.label', 'Lihat tab terkait');
        $res->assertJsonPath('pesan_raka.usul.0.url', '/admin/sengketa');
        $pesan = RakaChatPesan::where('peran', 'raka')->latest('id')->firstOrFail();
        $this->assertSame('/admin/sengketa', $pesan->meta['usul'][0]['url']);
        $this->masuk($admin)->get('/admin/ai/chat?chat=' . $pesan->raka_chat_id)
            ->assertOk()->assertSee('raka-kartu-usul', false)
            ->assertSee('Lihat tab terkait')->assertSee('konfirmasi manusia');
    }

    public function test_retensi_otomatis_dan_tombol_hapus_riwayat(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $lama = RakaChat::create(['admin_id' => $admin->id, 'judul' => 'Chat lama']);
        Storage::disk('local')->put('raka/' . $admin->id . '/lama.txt', 'lama');
        RakaChatPesan::create([
            'raka_chat_id' => $lama->id, 'peran' => 'admin', 'isi' => 'Pesan lama',
            'lampiran_path' => 'raka/' . $admin->id . '/lama.txt',
            'lampiran_nama' => 'lama.txt',
        ]);
        $lama->forceFill(['created_at' => now()->subDays(31), 'updated_at' => now()->subDays(31)])->save();

        $baru = RakaChat::create(['admin_id' => $admin->id, 'judul' => 'Chat baru']);
        Storage::disk('local')->put('raka/' . $admin->id . '/baru.txt', 'baru');
        RakaChatPesan::create([
            'raka_chat_id' => $baru->id, 'peran' => 'admin', 'isi' => 'Pesan baru',
            'lampiran_path' => 'raka/' . $admin->id . '/baru.txt',
            'lampiran_nama' => 'baru.txt',
        ]);

        $this->artisan('lapakpilot:raka-retensi')->assertSuccessful();
        $this->assertDatabaseMissing('raka_chat', ['id' => $lama->id]);
        $this->assertDatabaseHas('raka_chat', ['id' => $baru->id]);
        Storage::disk('local')->assertMissing('raka/' . $admin->id . '/lama.txt');
        Storage::disk('local')->assertExists('raka/' . $admin->id . '/baru.txt');

        $lain = $this->admin();
        $chatLain = RakaChat::create(['admin_id' => $lain->id, 'judul' => 'Punya admin lain']);
        $this->masuk($admin)->postJson('/admin/ai/chat/hapus-riwayat')
            ->assertOk()->assertJsonPath('terhapus', 1);
        $this->assertDatabaseMissing('raka_chat', ['id' => $baru->id]);
        $this->assertDatabaseHas('raka_chat', ['id' => $chatLain->id]);
        Storage::disk('local')->assertMissing('raka/' . $admin->id . '/baru.txt');
    }

    public function test_sumber_agregat_mati_tampil_mati_bukan_nol_dan_demo_hanya_baca(): void
    {
        PengaturanPlatform::simpan('raka', [
            'aktif' => true, 'sertakan_laporan' => false,
            'sertakan_sengketa' => false, 'sertakan_pantau' => false,
            'gaya' => 'singkat',
        ]);
        $admin = $this->admin();
        $this->masuk($admin)->get('/admin/ai/chat')->assertOk()
            ->assertSee('Laporan menunggu</td><td>Mati</td>', false)
            ->assertSee('Sengketa terbuka</td><td>Mati</td>', false)
            ->assertSee('Sambungan bermasalah</td><td>Mati</td>', false)
            ->assertDontSee('Laporan menunggu</td><td>0</td>', false);
        $this->masuk($admin)->get('/admin/ai')->assertOk()
            ->assertSee('Sumber laporan: Mati')
            ->assertSee('Sumber sengketa: Mati')
            ->assertSee('Sumber pantau: Mati');

        $demo = $this->admin(array_keys(User::TAB_ADMIN), true);
        $this->masuk($demo)->get('/admin/ai/chat')->assertOk()
            ->assertDontSee('Hapus riwayat');
        $this->masuk($demo)->postJson('/admin/ai/chat/hapus-riwayat')->assertForbidden();
        $this->masuk($demo)->postJson('/admin/ai/chat/kirim', ['pesan' => 'Ringkasan hari ini'])
            ->assertForbidden();
    }
}
