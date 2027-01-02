<?php
namespace Tests\Feature;
use App\Models\AuditAdminPlatform;
use App\Models\LaporanModerasi;
use App\Models\PengajuanRefund;
use App\Models\PengumumanPlatform;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPlatformTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }

    private function admin(bool $dengan2fa = true): User {
        $admin = new User();
        $admin->name = 'Admin Uji';
        $admin->email = 'admin-uji@lapakpilot.my.id';
        $admin->role = 'admin_platform';
        $admin->admin_tingkat = 'head';
        $admin->password = bcrypt('kata-sandi-admin-uji');
        if ($dengan2fa) {
            $admin->two_factor_secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
            $admin->two_factor_recovery_codes = [hash('sha256', 'ABCDE-FGHIJ')];
            $admin->two_factor_confirmed_at = now();
        }
        $admin->save();
        return $admin;
    }
    private function masukAdmin(User $admin) {
        return $this->actingAs($admin)->withSession(['admin_2fa_terverifikasi' => true, 'admin_2fa_pada' => time()]);
    }

    public function test_tamu_dan_pembeli_tidak_bisa_masuk_admin(): void {
        $this->get('/admin')->assertRedirect('/admin/masuk');
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($rani)->get('/admin')->assertForbidden();
        $penjual = User::where('role', 'seller')->firstOrFail();
        $this->actingAs($penjual)->get('/admin')->assertForbidden();
    }

    public function test_admin_wajib_atur_dan_verifikasi_2fa(): void {
        $belum = $this->admin(false);
        $this->actingAs($belum)->get('/admin')->assertRedirect('/admin/atur-2fa');
        $this->actingAs($belum)->get('/admin/atur-2fa')->assertOk()->assertSee('Atur verifikasi dua langkah');

        $admin = User::where('email', 'admin-uji@lapakpilot.my.id')->firstOrFail();
        $admin->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->actingAs($admin)->get('/admin')->assertRedirect('/admin/verifikasi');
        $kode = Totp::kode('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP');
        $this->actingAs($admin)->post('/admin/verifikasi', ['kode' => $kode])->assertRedirect('/admin');
        $this->masukAdmin($admin)->get('/admin')->assertOk()->assertSee('Admin Platform');
    }

    public function test_moderasi_produk_toko_pengguna_berkonfirmasi_dan_audit(): void {
        $admin = $this->admin();
        $produk = Product::publik()->firstOrFail();
        $toko = $produk->store;
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();

        // Tanpa konfirmasi ditolak.
        $this->masukAdmin($admin)->post('/admin/produk/' . $produk->id . '/sembunyikan', ['alasan' => 'Foto menyesatkan'])
            ->assertSessionHasErrors('konfirmasi');
        $this->assertNull($produk->fresh()->disembunyikan_admin_pada);

        $this->masukAdmin($admin)->post('/admin/produk/' . $produk->id . '/sembunyikan', [
            'alasan' => 'Foto menyesatkan pembeli', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->assertNotNull($produk->fresh()->disembunyikan_admin_pada);
        $this->assertFalse(Product::publik()->whereKey($produk->id)->exists());

        $this->masukAdmin($admin)->post('/admin/toko/' . $toko->id . '/verifikasi', [
            'alasan' => 'Dokumen toko diperiksa', 'konfirmasi' => '1',
        ]);
        $this->assertNotNull($toko->fresh()->terverifikasi_pada);

        $this->masukAdmin($admin)->post('/admin/toko/' . $toko->id . '/bekukan', [
            'alasan' => 'Banyak laporan terbukti', 'konfirmasi' => '1',
        ]);
        $this->assertNotNull($toko->fresh()->dibekukan_pada);
        $this->assertFalse($toko->fresh()->is_active);

        $this->masukAdmin($admin)->post('/admin/pengguna/' . $rani->id . '/batasi', [
            'alasan' => 'Spam berulang terbukti', 'konfirmasi' => '1',
        ]);
        $this->assertTrue($rani->fresh()->dibatasi());
        $this->post('/toko/masuk', ['identitas' => 'pembeli@contoh.id', 'password' => 'password'])
            ->assertSessionHasErrors('identitas');

        $this->assertGreaterThanOrEqual(4, AuditAdminPlatform::count());
    }

    public function test_laporan_pembeli_masuk_antrean_dan_selesai_sesudah_tindakan(): void {
        $admin = $this->admin();
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $produk = Product::publik()->firstOrFail();
        $this->actingAs($rani)->post('/toko/laporan-moderasi', [
            'jenis' => 'produk', 'target_id' => $produk->id,
            'alasan' => 'Foto tidak sesuai barang asli', 'keterangan' => 'Warna berbeda jauh',
        ])->assertSessionHas('sukses');
        $laporan = LaporanModerasi::firstOrFail();
        $this->assertSame('menunggu', $laporan->status);
        // Laporan dobel tidak menggandakan antrean.
        $this->actingAs($rani)->post('/toko/laporan-moderasi', [
            'jenis' => 'produk', 'target_id' => $produk->id, 'alasan' => 'Foto tidak sesuai barang asli',
        ]);
        $this->assertSame(1, LaporanModerasi::count());

        $this->masukAdmin($admin)->get('/admin/moderasi')->assertOk()->assertSee($produk->name);
        $this->masukAdmin($admin)->post('/admin/produk/' . $produk->id . '/sembunyikan', [
            'alasan' => 'Laporan terbukti benar', 'konfirmasi' => '1',
        ]);
        $this->assertSame('selesai', $laporan->fresh()->status);
    }

    public function test_sengketa_refund_pengumuman_kelola_admin_ekspor_audit(): void {
        $admin = $this->admin();
        $refund = PengajuanRefund::first();
        if ($refund) {
            $this->masukAdmin($admin)->post('/admin/sengketa/' . $refund->id . '/tandai', [
                'alasan' => 'Pembeli dan toko tidak sepakat', 'konfirmasi' => '1',
            ]);
            $this->assertNotNull($refund->fresh()->sengketa_pada);
            $this->masukAdmin($admin)->post('/admin/sengketa/' . $refund->id . '/putuskan', [
                'keputusan' => 'pembeli', 'alasan' => 'Bukti pembeli kuat', 'konfirmasi' => '1',
            ]);
            $this->assertSame('disetujui', $refund->fresh()->status);
            $this->assertNotNull($refund->fresh()->diputuskan_admin_pada);
        }

        $this->masukAdmin($admin)->post('/admin/pengumuman', [
            'judul' => 'Pemeliharaan terjadwal', 'isi' => 'Malam ini pukul 23.00 WIB.',
            'sasaran' => 'semua', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->assertTrue(PengumumanPlatform::where('judul', 'Pemeliharaan terjadwal')->exists());

        $this->masukAdmin($admin)->post('/admin/kelola-admin', [
            'name' => 'Admin Kedua', 'email' => 'admin-kedua@lapakpilot.my.id',
            'password' => 'kata-sandi-admin-kedua', 'password_confirmation' => 'kata-sandi-admin-kedua',
            'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $kedua = User::where('email', 'admin-kedua@lapakpilot.my.id')->firstOrFail();
        $this->assertTrue($kedua->adminPlatform());
        $this->assertNull($kedua->two_factor_confirmed_at);

        $this->masukAdmin($admin)->post('/admin/kelola-admin/' . $admin->id . '/nonaktifkan', [
            'alasan' => 'Uji diri sendiri', 'konfirmasi' => '1',
        ])->assertSessionHas('gagal');
        $this->assertTrue($admin->fresh()->adminPlatform());

        $this->masukAdmin($admin)->get('/admin/pantau')->assertOk()->assertSee('Sambungan dan error');
        $ekspor = $this->masukAdmin($admin)->get('/admin/audit/ekspor.csv');
        $ekspor->assertOk();
        $this->assertStringContainsString('text/csv', (string) $ekspor->headers->get('Content-Type'));
    }

    public function test_drawer_hp_hamburger_bukan_chip(): void {
        $admin = $this->admin();
        $this->masukAdmin($admin)->get('/admin')->assertOk()
            ->assertSee('data-buka-drawer', false)
            ->assertSee('hamburger', false)
            ->assertSee('latar-drawer', false)
            ->assertSee('translateX(-105%)', false);
    }

    public function test_ai_admin_hanya_agregat_anonim_dan_usul(): void {
        $admin = $this->admin();
        $agregat = \App\Support\AiAdminPlatform::agregat();
        $json = json_encode($agregat);
        $this->assertStringNotContainsString('@', $json);
        $this->assertStringNotContainsString('Rani', $json);
        $this->masukAdmin($admin)->get('/admin/ai')->assertOk()
            ->assertSee('AI admin khusus')->assertSee('Usul tindakan')
            ->assertSee('tidak pernah mengeksekusi');
        $this->masukAdmin($admin)->post('/admin/ai/ringkas')->assertRedirect('/admin/ai');
        $this->assertTrue(AuditAdminPlatform::where('aksi', 'like', '%ringkasan AI admin%')->exists());
    }

    public function test_raka_chat_pengaturan_lampiran_dan_maskot(): void {
        $admin = $this->admin();
        $this->masukAdmin($admin)->get('/admin/ai')->assertOk()
            ->assertSee('Profil Raka')->assertSee('Pengaturan Raka')
            ->assertSee('/images/raka/raka-bundaran.jpg', false)
            ->assertSee('/images/raka/raka-bundaran.gif', false);
        $this->masukAdmin($admin)->post('/admin/ai/pengaturan', [
            'aktif' => '1', 'sertakan_laporan' => '1', 'gaya' => 'detail', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->assertSame('detail', \App\Models\PengaturanPlatform::raka()['gaya']);
        $berkas = \Illuminate\Http\UploadedFile::fake()->createWithContent('catatan.txt', 'laporan naik');
        $this->masukAdmin($admin)->post('/admin/ai/chat/kirim', [
            'pesan' => 'Ringkas laporan menunggu', 'lampiran' => $berkas,
        ])->assertRedirect();
        $chat = \App\Models\RakaChat::where('admin_id', $admin->id)->firstOrFail();
        $this->assertSame(2, $chat->pesan()->count());
        $pertama = $chat->pesan()->first();
        $this->masukAdmin($admin)->post('/admin/ai/chat/kirim', [
            'chat_id' => $chat->id, 'balas_id' => $pertama->id, 'pesan' => 'Lanjut sengketa menua',
        ]);
        $this->assertNotNull(\App\Models\RakaChatPesan::where('balas_id', $pertama->id)->value('kutipan'));
        $this->masukAdmin($admin)->get('/admin/ai/chat?chat=' . $chat->id)->assertOk()
            ->assertSee('Chat baru')->assertSee('Kanvas agregat')->assertSee('Unduh tabel CSV');
        $this->masukAdmin($admin)->get('/admin/ai/chat/lampiran/' . $pertama->id)->assertOk();
        $lain = new User();
        $lain->name = 'Admin Lain'; $lain->email = 'admin-lain@lapakpilot.my.id';
        $lain->role = 'admin_platform'; $lain->admin_tingkat = 'admin';
        $lain->admin_izin = ['ringkasan', 'ai']; $lain->password = bcrypt('kata-sandi-admin-lain');
        $lain->two_factor_secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $lain->two_factor_recovery_codes = [hash('sha256', 'KLMNO-PQRST')];
        $lain->two_factor_confirmed_at = now(); $lain->save();
        $this->masukAdmin($lain)->get('/admin/ai/chat/lampiran/' . $pertama->id)->assertNotFound();
        // Admin biasa terbatas izin tab server, Pengelola Utama penuh.
        $this->masukAdmin($lain)->get('/admin')->assertOk();
        $this->masukAdmin($lain)->get('/admin/sistem')->assertForbidden();
        $this->masukAdmin($lain)->get('/admin/kelola-admin')->assertForbidden();
        $this->masukAdmin($lain)->post('/admin/ai/pengaturan', ['gaya' => 'singkat', 'konfirmasi' => '1'])->assertForbidden();
        $this->assertTrue($admin->fresh()->pengelolaUtama());
        $this->masukAdmin($admin)->post('/admin/kelola-admin/' . $lain->id . '/akses', [
            'tingkat' => 'admin', 'izin' => ['ringkasan', 'sistem'], 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->masukAdmin($lain->fresh())->get('/admin/sistem')->assertOk();
        $this->masukAdmin($admin)->post('/admin/kelola-admin', [
            'name' => 'Admin Terbatas', 'email' => 'admin-terbatas@lapakpilot.my.id',
            'password' => 'kata-sandi-terbatas', 'password_confirmation' => 'kata-sandi-terbatas',
            'tingkat' => 'admin', 'izin' => ['moderasi'], 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $terbatas = User::where('email', 'admin-terbatas@lapakpilot.my.id')->firstOrFail();
        $this->assertSame(['moderasi'], $terbatas->izinAdmin());
        $this->assertSame('Admin', $terbatas->tingkatAdminLabel());
    }

    public function test_skor_risiko_spam_kata_terlarang_dan_sistem(): void {
        $admin = $this->admin();
        $pelapor = User::create(['name' => 'Pelapor Uji', 'email' => 'pelapor@uji.id', 'password' => bcrypt('rahasia-uji'), 'role' => 'pembeli']);
        for ($i = 0; $i < 5; $i++) {
            LaporanModerasi::create(['pelapor_id' => $pelapor->id, 'jenis' => 'produk', 'target_id' => 999,
                'alasan' => 'Penipuan judi online', 'keterangan' => 'sama persis', 'status' => 'menunggu']);
        }
        $laporan = LaporanModerasi::firstOrFail();
        $this->assertGreaterThanOrEqual(45, $laporan->skorRisiko());
        $this->assertNotEmpty($laporan->sinyalSpam());
        $this->masukAdmin($admin)->post('/admin/sistem/kata-terlarang', [
            'daftar' => "judi online\npenipuan", 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->assertContains('judi online', \App\Models\PengaturanPlatform::kataTerlarang());
        $this->masukAdmin($admin)->get('/admin/moderasi')->assertOk()
            ->assertSee('Antrean prioritas')->assertSee('Risiko')->assertSee('Spam / duplikat');
        $this->masukAdmin($admin)->get('/admin/sistem')->assertOk()
            ->assertSee('Kesehatan sistem')->assertSee('Antrean gagal')
            ->assertSee('Backup database')->assertSee('Mode pemeliharaan')->assertSee('Kata terlarang');
        $this->masukAdmin($admin)->get('/admin/sengketa')->assertOk()->assertSee('Sengketa lebih dari 7 hari');
    }

    public function test_tiga_cara_tambah_admin_preset_sementara_cabut(): void {
        $admin = $this->admin();
        // Cara 1 tautan sekali pakai
        $this->masukAdmin($admin)->post('/admin/kelola-admin/undangan-tautan', [
            'email' => 'undangan@lapakpilot.my.id', 'tingkat' => 'admin', 'preset' => 'sengketa',
            'masa_hari' => 30, 'berlaku_jam' => 48, 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $undangan = \App\Models\UndanganAdmin::where('email', 'undangan@lapakpilot.my.id')->firstOrFail();
        $this->assertTrue($undangan->masihBerlaku());
        // token asli tidak disimpan, buat undangan uji langsung untuk terima
        $token = 'token-uji-undangan-admin';
        $undangan->update(['kode_hash' => hash('sha256', $token)]);
        $this->get('/admin/undangan/' . $token)->assertOk()->assertSee('Terima undangan admin');
        $this->post('/admin/terima-undangan', [
            'token' => $token, 'name' => 'Admin Undangan', 'email' => 'undangan@lapakpilot.my.id',
            'password' => 'kata-sandi-undangan', 'password_confirmation' => 'kata-sandi-undangan',
        ])->assertRedirect('/admin/masuk');
        $baru = User::where('email', 'undangan@lapakpilot.my.id')->firstOrFail();
        $this->assertTrue($baru->adminPlatform());
        $this->assertSame(['ringkasan', 'sengketa', 'laporan'], $baru->izinAdmin());
        $this->assertNotNull($baru->admin_akses_sampai);
        $this->assertNull($baru->two_factor_confirmed_at);
        $this->post('/admin/terima-undangan', [
            'token' => $token, 'name' => 'Lagi', 'email' => 'undangan@lapakpilot.my.id',
            'password' => 'kata-sandi-undangan', 'password_confirmation' => 'kata-sandi-undangan',
        ])->assertSessionHasErrors('kode');
        // Cara 2 pilih akun terdaftar
        $pembeli = User::create(['name' => 'Pembeli Calon Admin', 'email' => 'calon-admin@contoh.id',
            'password' => bcrypt('kata-sandi-calon'), 'role' => 'buyer']);
        $this->masukAdmin($admin)->post('/admin/kelola-admin/pilih-akun', [
            'user_id' => $pembeli->id, 'tingkat' => 'admin', 'preset' => 'pantau', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->assertSame(['ringkasan', 'pantau', 'sistem', 'audit'], $pembeli->fresh()->izinAdmin());
        // Cara 3 kode manual + cabut
        $this->masukAdmin($admin)->post('/admin/kelola-admin/undangan-kode', [
            'tingkat' => 'admin', 'preset' => 'moderator', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $kodeUndangan = \App\Models\UndanganAdmin::where('cara', 'kode')->latest()->firstOrFail();
        $this->masukAdmin($admin)->post('/admin/kelola-admin/undangan/' . $kodeUndangan->id . '/cabut', [
            'alasan' => 'Salah kirim kode', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->assertSame('Dicabut', $kodeUndangan->fresh()->statusLabel());
        $this->get('/admin/kode-undangan')->assertOk()->assertSee('Tukar kode undangan admin');
        // Akses sementara kedaluwarsa ditolak server
        $baru->forceFill(['admin_akses_sampai' => now()->subDay(),
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
        $this->masukAdmin($baru->fresh())->get('/admin')->assertForbidden();
        $this->assertTrue(AuditAdminPlatform::where('aksi', 'like', '%undangan admin%')->exists());
    }

    public function test_operasional_banding_kupon_dua_admin_api_bahasa_simulasi(): void {
        $admin = $this->admin();
        $toko = Store::firstOrFail();
        $toko->update(['is_active' => false, 'dibekukan_pada' => now(), 'alasan_beku' => 'uji']);
        $pemilik = User::where('store_id', $toko->id)->firstOrFail();
        $this->actingAs($pemilik)->post('/banding', [
            'target' => 'toko:' . $toko->id, 'alasan' => 'Sudah memperbaiki semua pelanggaran toko kami.',
        ])->assertSessionHas('sukses');
        $banding = \App\Models\BandingModerasi::firstOrFail();
        $this->masukAdmin($admin)->get('/admin/operasional')->assertOk()
            ->assertSee('Operasional platform')->assertSee('Analitik 14 hari')
            ->assertSee('Simulasi dampak')->assertSee('Log keamanan');
        $this->masukAdmin($admin)->post('/admin/operasional/simulasi', [
            'aksi' => 'bekukan_toko', 'target_id' => $toko->id,
        ])->assertSessionHas('simulasi');
        $this->masukAdmin($admin)->post('/admin/operasional/banding/' . $banding->id . '/putuskan', [
            'keputusan' => 'terima', 'alasan' => 'Bukti perbaikan cukup', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->assertNull($toko->fresh()->dibekukan_pada);
        // Kupon platform
        $this->masukAdmin($admin)->post('/admin/operasional/kupon-platform', [
            'kode' => 'PILOT10', 'jenis' => 'persen', 'nilai' => 10, 'min_belanja' => 0,
            'kuota_total' => 100, 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $kupon = \App\Models\Kupon::where('kode', 'PILOT10')->firstOrFail();
        $this->assertNull($kupon->store_id);
        $produk = Product::where('is_active', true)->whereColumn('price', '>', 'floor_price')->whereColumn('price', '>', 'cost_price')->firstOrFail();
        $cek = \App\Support\KuponPromo::evaluasi($kupon, [['product' => $produk, 'qty' => 1, 'total' => $produk->price]], null);
        $this->assertTrue($cek['ok']);
        // Kategori, template, pantau, catatan, penugasan SLA
        $produk->update(['category' => 'Kategori Lama']);
        $this->masukAdmin($admin)->post('/admin/operasional/kategori', [
            'dari' => 'Kategori Lama', 'ke' => 'Kategori Baru', 'konfirmasi' => '1',
        ]);
        $this->assertSame('Kategori Baru', $produk->fresh()->category);
        $this->masukAdmin($admin)->post('/admin/operasional/pantau', [
            'jenis' => 'toko', 'target_id' => $toko->id, 'catatan' => 'Pantau mingguan', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->masukAdmin($admin)->post('/admin/operasional/catatan', [
            'jenis' => 'toko', 'target_id' => $toko->id, 'isi' => 'Catatan rahasia admin',
        ])->assertSessionHas('sukses');
        // Dua admin
        $kedua = new User();
        $kedua->name = 'Admin Kedua Uji'; $kedua->email = 'admin-kedua-uji@lapakpilot.my.id';
        $kedua->role = 'admin_platform'; $kedua->admin_tingkat = 'admin';
        $kedua->admin_izin = ['ringkasan', 'operasional', 'moderasi', 'toko'];
        $kedua->password = bcrypt('kata-sandi-kedua-uji');
        $kedua->two_factor_secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $kedua->two_factor_recovery_codes = [hash('sha256', 'UVWXY-Z1234')];
        $kedua->two_factor_confirmed_at = now(); $kedua->save();
        $this->masukAdmin($admin)->post('/admin/operasional/dua-admin', ['aktif' => '1', 'konfirmasi' => '1']);
        $this->masukAdmin($admin)->post('/admin/toko/' . $toko->id . '/bekukan', [
            'alasan' => 'Pelanggaran berulang terbukti', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->assertNull($toko->fresh()->dibekukan_pada);
        $minta = \App\Models\PersetujuanDuaAdmin::where('status', 'menunggu')->firstOrFail();
        $this->masukAdmin($admin)->post('/admin/operasional/persetujuan/' . $minta->id . '/putuskan', [
            'keputusan' => 'setujui', 'alasan' => 'Setuju sendiri', 'konfirmasi' => '1',
        ])->assertSessionHas('gagal');
        $this->masukAdmin($kedua)->post('/admin/operasional/persetujuan/' . $minta->id . '/putuskan', [
            'keputusan' => 'setujui', 'alasan' => 'Bukti sudah kutinjau', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
        $this->assertNotNull($toko->fresh()->dibekukan_pada);
        // API admin + bahasa + audit realtime
        $this->masukAdmin($admin)->post('/admin/operasional/api-token', ['konfirmasi' => '1'])->assertSessionHas('sukses');
        $token = 'token-api-uji-admin';
        $admin->forceFill(['admin_api_token_hash' => hash('sha256', $token), 'admin_api_token_kedaluwarsa_pada' => now()->addDays(30)])->save();
        $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/admin/v1/ringkasan')->assertOk()->assertJson(['ok' => true]);
        $this->withHeader('Authorization', 'Bearer salah')->getJson('/api/admin/v1/ringkasan')->assertUnauthorized();
        $this->withHeader('Authorization', 'Bearer ' . $token)->postJson('/api/admin/v1/simulasi', [
            'aksi' => 'bekukan_toko', 'target_id' => $toko->id,
        ])->assertOk()->assertJson(['ok' => true]);
        $this->masukAdmin($admin)->post('/admin/bahasa/en')->assertRedirect();
        $this->masukAdmin($admin)->withSession(['admin_2fa_terverifikasi' => true, 'admin_2fa_pada' => time(), 'admin_bahasa' => 'en'])
            ->get('/admin')->assertOk()->assertSee('Overview');
        $this->masukAdmin($admin)->getJson('/admin/audit/terbaru?sesudah=0')->assertOk()->assertJsonStructure(['baris']);
        // Webhook aman + ekspor terjadwal
        $this->masukAdmin($admin)->post('/admin/operasional/webhook', [
            'url' => 'http://localhost/hook', 'konfirmasi' => '1',
        ])->assertSessionHas('gagal');
        $this->masukAdmin($admin)->post('/admin/operasional/ekspor-terjadwal', [
            'aktif' => '1', 'hari' => 1, 'jam' => '07:00', 'email' => 'admin@lapakpilot.my.id', 'konfirmasi' => '1',
        ])->assertSessionHas('sukses');
    }

    public function test_penampil_database_read_only_khusus_pengelola_utama_dan_tersamar(): void {
        $admin = $this->admin();
        $this->masukAdmin($admin)->get('/admin/database')->assertOk()
            ->assertSee('Database')->assertSee('users')->assertSee('baris');
        $rani = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->masukAdmin($admin)->get('/admin/database/users?q=' . urlencode($rani->email))->assertOk()
            ->assertSee('Struktur tabel')->assertSee($rani->email)
            ->assertSee('••••••••', false)->assertDontSee($rani->password, false);
        $this->assertTrue(AuditAdminPlatform::where('aksi', 'like', 'Melihat tabel database users')->exists());
        $this->masukAdmin($admin)->get('/admin/database/tabel_tidak_ada')->assertNotFound();
        $this->masukAdmin($admin)->post('/admin/database/users')->assertStatus(405);

        $biasa = new User();
        $biasa->name = 'Admin Biasa Database'; $biasa->email = 'admin-biasa-database@lapakpilot.my.id';
        $biasa->role = 'admin_platform'; $biasa->admin_tingkat = 'admin';
        $biasa->admin_izin = ['ringkasan', 'sistem', 'audit'];
        $biasa->password = bcrypt('kata-sandi-biasa-database');
        $biasa->two_factor_secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $biasa->two_factor_recovery_codes = [hash('sha256', 'KLMNO-PQRST')];
        $biasa->two_factor_confirmed_at = now(); $biasa->save();
        $this->masukAdmin($biasa)->get('/admin/database')->assertForbidden();
        $this->masukAdmin($biasa)->get('/admin/database/users')->assertForbidden();
        $this->masukAdmin($biasa)->get('/admin')->assertOk()->assertDontSee('/admin/database', false);
    }

    public function test_admin_biasa_dan_head_tidak_bisa_mengubah_akses_head_atau_dirinya(): void {
        $head = $this->admin();
        $head->forceFill(['admin_tingkat' => 'head'])->save();
        $biasa = new User();
        $biasa->name = 'Admin Biasa Uji'; $biasa->email = 'biasa-uji@lapakpilot.my.id';
        $biasa->role = 'admin_platform'; $biasa->admin_tingkat = 'admin';
        $biasa->admin_izin = ['ringkasan', 'pengguna', 'sistem', 'operasional'];
        $biasa->password = bcrypt('kata-sandi-biasa-uji');
        $biasa->two_factor_secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $biasa->two_factor_recovery_codes = [hash('sha256', 'PQRST-UVWXY')];
        $biasa->two_factor_confirmed_at = now(); $biasa->save();

        // Admin biasa: ubah Head, ubah dirinya, nonaktifkan, reset 2FA, tambah admin, semua 403.
        foreach ([
            ['/admin/kelola-admin/' . $head->id . '/akses', ['tingkat' => 'admin', 'izin' => ['ringkasan'], 'konfirmasi' => '1']],
            ['/admin/kelola-admin/' . $biasa->id . '/akses', ['tingkat' => 'head', 'konfirmasi' => '1']],
            ['/admin/kelola-admin/' . $head->id . '/nonaktifkan', ['alasan' => 'Uji kunci akses', 'konfirmasi' => '1']],
            ['/admin/kelola-admin/' . $head->id . '/reset-2fa', ['alasan' => 'Uji kunci akses', 'konfirmasi' => '1']],
            ['/admin/kelola-admin', ['name' => 'X', 'email' => 'x-uji@lapakpilot.my.id', 'password' => 'kata-sandi-x-uji', 'password_confirmation' => 'kata-sandi-x-uji', 'tingkat' => 'head', 'konfirmasi' => '1']],
        ] as [$url, $data]) {
            $this->masukAdmin($biasa)->post($url, $data)->assertForbidden();
        }
        $this->assertTrue($head->fresh()->pengelolaUtama());
        $this->assertSame('admin', $biasa->fresh()->admin_tingkat);

        // Head tidak bisa mengubah aksesnya sendiri, walau tetap head.
        $this->masukAdmin($head)->post('/admin/kelola-admin/' . $head->id . '/akses', [
            'tingkat' => 'head', 'izin' => ['ringkasan'], 'masa_hari' => 7, 'konfirmasi' => '1',
        ])->assertSessionHas('gagal');
        $this->assertNull($head->fresh()->admin_akses_sampai);
        $this->masukAdmin($head)->post('/admin/kelola-admin/' . $head->id . '/reset-2fa', [
            'alasan' => 'Uji kunci diri', 'konfirmasi' => '1',
        ])->assertSessionHas('gagal');
        $this->assertNotNull($head->fresh()->two_factor_confirmed_at);

        // Menu Pengguna tidak bisa menyentuh akun admin.
        $this->masukAdmin($biasa)->post('/admin/pengguna/' . $head->id . '/buka', [
            'alasan' => 'Uji kunci pengguna', 'konfirmasi' => '1',
        ])->assertSessionHas('gagal');

        // Halaman operasional tidak 500 dan kolom petugas tersedia.
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('laporan_moderasi', 'ditugaskan_ke'));
        $this->masukAdmin($head)->get('/admin/operasional')->assertOk()->assertSee('Analitik 14 hari');
        $this->masukAdmin($head)->get('/admin/sistem')->assertOk()->assertSee('Disk bebas')
            ->assertDontSee('8.589.934.592');
        $this->masukAdmin($head)->get('/admin/kelola-admin')->assertOk()
            ->assertSee('Detail akses admin')->assertSee('terkunci dan tidak bisa kamu ubah sendiri');
        foreach (['/admin/toko' => 'Detail toko', '/admin/pengguna' => 'Detail pengguna',
                  '/admin/produk' => 'Detail produk', '/admin/sengketa' => 'Sengketa refund dan retur',
                  '/admin/pengumuman' => 'Buat pengumuman', '/admin/pantau' => 'Sambungan dan error',
                  '/admin/ai' => 'Profil Raka'] as $url => $teks) {
            $this->masukAdmin($head)->get($url)->assertOk()->assertSee($teks);
        }
    }
}
