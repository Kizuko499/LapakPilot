<?php
namespace Tests\Feature;

use App\Models\AgentLog;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\Agent\AgentService;
use App\Support\BatasanNara;
use App\Support\JejakAgen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatasanNaraProfilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.gemini.key' => null]);
    }

    private function penjual(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    private function pembeli(): User
    {
        return User::where('email', 'pembeli@contoh.id')->firstOrFail();
    }

    private function simpanPreset(string $preset): void
    {
        $this->actingAs($this->penjual())->post('/toko/pengaturan/profil/nara', [
            'preset' => $preset,
            'jam_mulai' => '07:00',
            'jam_selesai' => '23:00',
            'batas_nominal_persetujuan' => 500000,
            'paham_dampak' => 1,
        ])->assertRedirect()->assertSessionHas('sukses');
    }

    public function test_profil_penjual_detail_preset_dan_pratinjau_dampak(): void
    {
        $this->actingAs($this->penjual())->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('Asisten Nara')
            ->assertSee('href="/toko/pengaturan/izin-ai"', false)
            ->assertDontSee('Preset cepat');
        $this->actingAs($this->penjual())->get('/pengaturan-nara?tab=lanjutan')->assertOk()
            ->assertSee('Batasan dan jam aktif Nara')
            ->assertSee('Preset cepat')
            ->assertSee('Aman')->assertSee('Seimbang')->assertSee('Cepat')->assertSee('Mati')->assertSee('Custom')
            ->assertSee('Nego pembeli')->assertSee('Chat Nara penjual')->assertSee('Katalog')
            ->assertSee('Kupon')->assertSee('Catatan')->assertSee('Rekap dan statistik')
            ->assertSee('Sambungan')->assertSee('Google Drive')->assertSee('Suara mic')
            ->assertSee('Bacakan jawaban')->assertSee('Notifikasi Nara')
            ->assertSee('Jam aktif mulai')->assertSee('Batas nominal persetujuan')
            ->assertSee('Pratinjau dampak sebelum simpan');

        $this->simpanPreset('aman');
        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        $setelan = BatasanNara::dariToko($toko);
        $this->assertSame('aman', $setelan['preset']);
        $this->assertFalse($setelan['kemampuan']['drive']);
        $this->assertFalse($setelan['kemampuan']['kupon']);
        $this->assertSame(100000, $setelan['batas_nominal_persetujuan']);
        $this->assertSame(100000, (int) $toko->guardrail->auto_order_limit);
        $this->assertSame('07:00', substr($toko->agent_open_time, 0, 5));
        $this->assertSame('21:00', substr($toko->agent_close_time, 0, 5));

        $log = AgentLog::where('store_id', $toko->id)->where('action', 'nara:batasan_disimpan')->latest('id')->firstOrFail();
        $this->assertSame('Batasan Nara disimpan pemilik', JejakAgen::label($log));
        $this->assertStringNotContainsString('tool:', JejakAgen::label($log));
    }

    public function test_preset_mati_bundaran_status_tampil_dan_server_menolak_chat_aksi_notifikasi(): void
    {
        $this->simpanPreset('mati');
        $this->actingAs($this->penjual())->get('/konsol')->assertOk()
            ->assertSee('Nara mati')
            ->assertSee('id="tombol-agen-status"', false)
            ->assertSee('id="panel-status-nara"', false)
            ->assertSee('Bundaran status ini tetap tampil sebagai penanda')
            ->assertSee('href="/pengaturan-nara?tab=lanjutan"', false)
            ->assertDontSee('id="tombol-agen"', false)
            ->assertDontSee('id="panel-agen"', false);
        $this->actingAs($this->penjual())->postJson('/agen/panel/tanya', ['pesan' => 'Ringkas omzet'])
            ->assertForbidden()->assertJsonPath('batasan_nara', true)
            ->assertSee('Nara sedang mati');
        $this->actingAs($this->penjual())->postJson('/nara/aksi', [
            'jenis' => 'kupon', 'kode' => 'MATI10', 'persen' => 10,
        ])->assertForbidden()->assertJsonPath('batasan_nara', true);
        $this->actingAs($this->penjual())->getJson('/notifikasi-penjual')->assertOk()
            ->assertJsonPath('belum', 0)->assertJsonCount(0, 'item');
        $this->assertDatabaseHas('agent_logs', ['action' => 'nara:batasan_ditolak']);
    }

    public function test_di_luar_jam_aktif_bundaran_status_tetap_tampil_dengan_alasan(): void
    {
        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        $setelan = BatasanNara::dariToko($toko);
        $setelan['aktif'] = true;
        $setelan['kemampuan']['chat'] = true;
        $setelan['mode_jam'] = 'batas';
        $setelan['jam_mulai'] = '07:00';
        $setelan['jam_selesai'] = '23:00';
        $toko->guardrail->update(['nara_limits' => $setelan]);
        $toko->update(['agent_open_time' => '07:00', 'agent_close_time' => '23:00']);
        // Jam screenshot bug: 01.26 WIB, di luar jam aktif bawaan.
        $this->travelTo(now('Asia/Jakarta')->setTime(1, 26));
        $this->actingAs($this->penjual())->get('/konsol')->assertOk()
            ->assertSee('Nara di luar jam aktif')
            ->assertSee('id="tombol-agen-status"', false)
            ->assertSee('Jam aktif 07.00 sampai 23.00 WIB')
            ->assertSee('sekarang 01.26 WIB')
            ->assertSee('Atur jam dan batasan Nara')
            ->assertDontSee('id="panel-agen"', false);
        $this->actingAs($this->penjual())->postJson('/agen/panel/tanya', ['pesan' => 'Halo Nara'])
            ->assertForbidden()->assertSee('di luar jam aktif');
        // Di dalam jam aktif bundaran chat biasa kembali.
        $this->travelTo(now('Asia/Jakarta')->setTime(10, 0));
        $this->actingAs($this->penjual())->get('/konsol')->assertOk()
            ->assertSee('id="tombol-agen"', false)
            ->assertSee('id="panel-agen"', false)
            ->assertDontSee('id="tombol-agen-status"', false);
    }

    public function test_chat_mati_bundaran_status_tetap_tampil(): void
    {
        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        $setelan = BatasanNara::dariToko($toko);
        $setelan['aktif'] = true;
        $setelan['kemampuan']['chat'] = false;
        $setelan['jam_mulai'] = '00:00';
        $setelan['jam_selesai'] = '00:00';
        $toko->guardrail->update(['nara_limits' => $setelan]);
        $this->actingAs($this->penjual())->get('/konsol')->assertOk()
            ->assertSee('Chat Nara mati')
            ->assertSee('id="tombol-agen-status"', false)
            ->assertDontSee('id="panel-agen"', false);
    }

    public function test_saklar_kemampuan_dan_jam_ditegakkan_server(): void
    {
        $kemampuan = array_fill_keys(array_keys(BatasanNara::KEMAMPUAN), 1);
        $kemampuan['kupon'] = 0;
        $kemampuan['drive'] = 0;
        $kemampuan['mic'] = 0;
        $kemampuan['bacakan'] = 0;
        $this->actingAs($this->penjual())->post('/toko/pengaturan/profil/nara', [
            'preset' => 'custom', 'aktif' => 1, 'kemampuan' => $kemampuan,
            'jam_mulai' => '00:00', 'jam_selesai' => '00:00',
            'batas_nominal_persetujuan' => 150000, 'paham_dampak' => 1,
        ])->assertSessionHas('sukses');

        $this->actingAs($this->penjual())->get('/konsol')->assertOk()
            ->assertSee('id="tombol-agen"', false)
            ->assertDontSee('id="mic-panel-agen"', false)
            ->assertSee('[data-nara-baca]', false);
        $this->actingAs($this->penjual())->postJson('/agen/panel/tanya', ['pesan' => 'Buatkan kupon penyelamat'])
            ->assertForbidden()->assertSee('Kupon');
        $this->actingAs($this->penjual())->postJson('/agen/panel/tanya', ['pesan' => 'Lihat folder Google Drive'])
            ->assertForbidden()->assertSee('Google Drive');
        $this->actingAs($this->penjual())->postJson('/agen/panel/tanya', ['pesan' => 'Ringkas omzet bulan ini'])
            ->assertOk();

        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        $setelan = BatasanNara::dariToko($toko);
        $setelan['mode_jam'] = 'batas';
        $setelan['jam_mulai'] = '13:00';
        $setelan['jam_selesai'] = '14:00';
        $toko->guardrail->update(['nara_limits' => $setelan]);
        $toko->update(['agent_open_time' => '13:00', 'agent_close_time' => '14:00']);
        $this->travelTo(now('Asia/Jakarta')->setTime(12, 0));
        $this->actingAs($this->penjual())->postJson('/agen/panel/tanya', ['pesan' => 'Halo Nara'])
            ->assertForbidden()->assertSee('di luar jam aktif');
    }

    public function test_nego_mati_pembeli_manual_dan_nominal_menahan_deal(): void
    {
        $this->simpanPreset('seimbang');
        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        $setelan = BatasanNara::dariToko($toko);
        $setelan['kemampuan']['nego'] = false;
        $setelan['jam_mulai'] = '00:00';
        $setelan['jam_selesai'] = '00:00';
        $toko->guardrail->update(['nara_limits' => $setelan]);
        $toko->update(['agent_open_time' => '00:00', 'agent_close_time' => '00:00']);
        $produk = Product::where('store_id', $toko->id)->where('negotiable', true)->firstOrFail();
        $conv = Conversation::create([
            'store_id' => $toko->id, 'product_id' => $produk->id,
            'buyer_name' => 'Rani', 'status' => 'open',
        ]);
        $balasan = app(AgentService::class)->handle($conv, $produk->name . ' 180 ribu bisa?');
        $this->assertSame('system', $balasan->sender);
        $this->assertStringContainsString('nego lewat Nara sedang dimatikan', $balasan->body);
        $this->assertSame('waiting_human', $conv->fresh()->status);
    }

    public function test_profil_pembeli_master_mati_menyembunyikan_asisten_dan_server_menolak(): void
    {
        $this->actingAs($this->pembeli())->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('Asisten Bila')
            ->assertSee('href="/toko/pengaturan/izin-ai"', false)
            ->assertDontSee('Preset cepat');
        $this->actingAs($this->pembeli())->get('/toko/pengaturan/izin-ai')->assertOk()
            ->assertSee('Izin Asisten AI')->assertSee('Asisten Bila')
            ->assertSee('Suara mic')->assertSee('Bacakan jawaban')->assertSee('Notifikasi Bila')
            ->assertSee('Jam aktif Bila')->assertDontSee('Jam aktif Nara')->assertDontSee('Notifikasi Nara')
            ->assertSee('Cara Bila meminta izin')->assertSee('Simpan Izin Asisten AI');
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/profil/nara', [
            'preset' => 'mati', 'jam_mulai' => '07:00', 'jam_selesai' => '23:00',
            'batas_nominal_persetujuan' => 500000, 'paham_dampak' => 1,
        ])->assertSessionHas('sukses');
        $this->assertFalse($this->pembeli()->fresh()->preferences['nara_aktif']);
        $this->actingAs($this->pembeli())->get('/')->assertOk()->assertDontSee('data-label-bar="Asisten"', false);
        $this->actingAs($this->pembeli())->postJson('/toko/asisten', ['pesan' => 'Cari sepatu'])
            ->assertForbidden()->assertJsonPath('batasan_nara', true);
    }

    public function test_klik_preset_pembeli_langsung_terapkan_semua_ke_server_dan_audit(): void
    {
        // Payload klik preset membawa nilai lama yang basi, server wajib
        // mengganti semuanya dari definisi preset Aman, tanpa centang manual.
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/profil/nara', [
            'preset' => 'aman', 'terapkan_preset' => 1, 'aktif' => 0,
            'kemampuan' => ['mic' => 1, 'bacakan' => 0, 'notifikasi' => 0],
            'mode_jam' => 'selalu', 'jam_mulai' => '00:00', 'jam_selesai' => '00:00',
            'batas_nominal_persetujuan' => 500000,
        ])->assertRedirect()->assertSessionHas('sukses');
        $pref = $this->pembeli()->fresh()->preferences;
        $this->assertSame('aman', $pref['nara_preset']);
        $this->assertTrue($pref['nara_aktif']);
        $this->assertFalse($pref['nara_mic']);
        $this->assertTrue($pref['nara_bacakan']);
        $this->assertTrue($pref['nara_notifikasi']);
        $this->assertSame('batas', $pref['nara_mode_jam']);
        $this->assertSame('07:00', $pref['nara_jam_mulai']);
        $this->assertSame('21:00', $pref['nara_jam_selesai']);
        $this->assertSame(100000, $pref['nara_batas_nominal']);
        $this->assertDatabaseHas('aktivitas_keamanan', ['user_id' => $this->pembeli()->id,
            'jenis' => 'Preset Bila Aman diterapkan, jam 07:00 sampai 21:00, batas nominal Rp100.000']);
        // Simpan manual Custom tetap wajib centang paham dampak.
        $this->actingAs($this->pembeli())->post('/toko/pengaturan/profil/nara', [
            'preset' => 'custom', 'terapkan_preset' => 1, 'aktif' => 1,
            'mode_jam' => 'selalu', 'jam_mulai' => '07:00', 'jam_selesai' => '23:00',
            'batas_nominal_persetujuan' => 500000,
        ])->assertSessionHasErrors('paham_dampak');
    }

    public function test_klik_preset_penjual_langsung_terapkan_semua_ke_server_dan_audit(): void
    {
        $this->actingAs($this->penjual())->post('/toko/pengaturan/profil/nara', [
            'preset' => 'cepat', 'terapkan_preset' => 1, 'aktif' => 0,
            'mode_jam' => 'batas', 'jam_mulai' => '07:00', 'jam_selesai' => '21:00',
            'batas_nominal_persetujuan' => 100000, 'sumber' => 'pengaturan-nara',
        ])->assertRedirect()->assertSessionHas('sukses');
        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        $setelan = BatasanNara::dariToko($toko);
        $this->assertSame('cepat', $setelan['preset']);
        $this->assertTrue($setelan['aktif']);
        $this->assertTrue($setelan['kemampuan']['drive']);
        $this->assertSame('selalu', $setelan['mode_jam']);
        $this->assertSame(500000, $setelan['batas_nominal_persetujuan']);
        $this->assertDatabaseHas('agent_logs', ['store_id' => $toko->id, 'action' => 'nara:batasan_disimpan']);
    }

    public function test_klik_avatar_profil_penjual_ke_profil_bukan_pagar(): void
    {
        // Header konsol, menu kaki sidebar, dan header toko penjual semua ke Profil pengguna.
        $this->actingAs($this->penjual())->get('/konsol')->assertOk()
            ->assertSee('href="/toko/pengaturan/profil" class="hidden shrink-0 sm:block" aria-label="Profil pengguna', false)
            ->assertSee('href="/toko/pengaturan/profil"><span>Profil pengguna</span></a>', false)
            ->assertDontSee('href="/pagar" class="hidden shrink-0 sm:block"', false);
        $this->actingAs($this->penjual())->get('/')->assertOk()
            ->assertSee('aria-label="Profil pengguna', false);
        // Tujuan klik benar halaman profil batasan, bukan Pagar Nara.
        $this->actingAs($this->penjual())->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('Profil pengguna')->assertSee('Batasan Nara ada di tab Pengaturan Nara')
            ->assertDontSee('Siapa yang memutuskan persetujuan?');
    }

    public function test_pengaturan_nara_terpadu_tab_lanjutan_audit_redirect_dan_server_enforce(): void
    {
        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        AgentLog::create([
            'store_id' => $toko->id,
            'action' => 'nara:batasan_ditolak',
            'context' => json_encode(['kemampuan' => 'Kupon']),
            'reason' => 'Batasan Nara dari Profil pengguna diterapkan server.',
            'result' => 'Permintaan Kupon ditolak batasan Nara pemilik.',
        ]);

        $this->actingAs($this->penjual())->get('/pengaturan-nara?tab=lanjutan')->assertOk()
            ->assertSee('id="pengaturan-lanjutan-nara"', false)
            ->assertSee('Batasan dan jam aktif Nara')
            ->assertSee('Pengaturan Nara terpadu')
            ->assertSee('Preset cepat')
            ->assertSee('Nego pembeli')->assertSee('Google Drive')
            ->assertSee('Jam aktif mulai')->assertSee('Batas nominal persetujuan')
            ->assertSee('Pratinjau dampak sebelum simpan')
            ->assertSee('Audit batasan terbaru')
            ->assertSee('Permintaan ditolak batasan Nara')
            ->assertDontSee('nara:batasan_ditolak')
            ->assertSee('name="sumber" value="pengaturan-nara"', false)
            ->assertSee('Simpan pengaturan lanjutan');

        $kemampuan = array_fill_keys(array_keys(BatasanNara::KEMAMPUAN), 1);
        $kemampuan['kupon'] = 0;
        $this->actingAs($this->penjual())->from('/pengaturan-nara?tab=lanjutan')->post('/toko/pengaturan/profil/nara', [
            'preset' => 'custom', 'aktif' => 1, 'kemampuan' => $kemampuan,
            'jam_mulai' => '00:00', 'jam_selesai' => '00:00',
            'batas_nominal_persetujuan' => 125000, 'paham_dampak' => 1, 'sumber' => 'pengaturan-nara',
        ])->assertRedirect('/pengaturan-nara?tab=lanjutan')->assertSessionHas('sukses');

        $setelan = BatasanNara::dariToko($toko->fresh());
        $this->assertFalse($setelan['kemampuan']['kupon']);
        $this->assertSame(125000, $setelan['batas_nominal_persetujuan']);
        $log = AgentLog::where('store_id', $toko->id)->where('action', 'nara:batasan_disimpan')->latest('id')->firstOrFail();
        $this->assertStringContainsString('disimpan pemilik dari Pengaturan Nara terpadu', $log->result);
        $this->actingAs($this->penjual())->postJson('/agen/panel/tanya', ['pesan' => 'Buatkan kupon penyelamat'])
            ->assertForbidden()->assertJsonPath('batasan_nara', true)->assertSee('Kupon');
        $this->actingAs($this->penjual())->get('/toko/pengaturan/profil')->assertOk()
            ->assertSee('Asisten Nara')
            ->assertSee('href="/toko/pengaturan/izin-ai"', false);
        $this->actingAs($this->penjual())->get('/pagar')->assertRedirect('/pengaturan-nara?tab=lanjutan#pagar-harga');
        foreach (['/margin' => 'margin', '/pemasok' => 'pemasok'] as $lama => $tab) {
            $this->actingAs($this->penjual())->get($lama)->assertRedirect('/pengaturan-nara?tab=' . $tab);
        }
        $this->actingAs($this->penjual())->get('/pengaturan-nara?tab=pagar')
            ->assertRedirect('/pengaturan-nara?tab=lanjutan#pagar-harga');
        $this->actingAs($this->penjual())->get('/pengaturan-nara?tab=lanjutan')->assertOk()
            ->assertSee('Pagar harga dan aturan Nara')->assertSee('Harga lantai per produk');
        $this->actingAs($this->penjual())->get('/pengaturan-nara?tab=margin')->assertOk()
            ->assertSee('Audit Margin')->assertSee('Jalankan Audit Margin');
        $this->actingAs($this->penjual())->get('/pengaturan-nara?tab=pemasok')->assertOk()
            ->assertSee('Pemasok')->assertSee('Purchase Order');
    }

    public function test_mode_jam_selalu_batas_dan_ikuti_toko(): void
    {
        $this->actingAs($this->penjual())->get('/pengaturan-nara?tab=lanjutan')->assertOk()
            ->assertSee('Selalu aktif 24 jam')->assertSee('Bisa dipakai terus')
            ->assertSee('Atur batas waktu')->assertSee('Ikuti jam toko');
        $kemampuan = collect(array_keys(BatasanNara::KEMAMPUAN))->mapWithKeys(fn ($k) => [$k => 1])->all();
        $simpan = fn (string $mode, string $mulai, string $selesai) => $this->actingAs($this->penjual())
            ->post('/toko/pengaturan/profil/nara', ['preset' => 'custom', 'aktif' => 1, 'kemampuan' => $kemampuan,
                'mode_jam' => $mode, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai,
                'batas_nominal_persetujuan' => 500000, 'paham_dampak' => 1, 'sumber' => 'pengaturan-nara'])
            ->assertRedirect()->assertSessionHas('sukses');
        $simpan('selalu', '07:00', '23:00');
        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        $this->assertSame('selalu', BatasanNara::dariToko($toko)['mode_jam']);
        $this->assertTrue(BatasanNara::dalamJam(BatasanNara::dariToko($toko), now('Asia/Jakarta')->setTime(1, 35)));
        $this->assertSame('Nara aktif', BatasanNara::status(BatasanNara::dariToko($toko), now('Asia/Jakarta')->setTime(1, 35)));
        $simpan('batas', '07:00', '23:00');
        $toko->refresh()->load('guardrail');
        $this->assertFalse(BatasanNara::dalamJam(BatasanNara::dariToko($toko), now('Asia/Jakarta')->setTime(1, 35)));
        $toko->update(['agent_open_time' => '08:00', 'agent_close_time' => '20:00']);
        $simpan('toko', '07:00', '23:00');
        $toko->refresh()->load('guardrail');
        $setelan = BatasanNara::dariToko($toko);
        $this->assertSame('toko', $setelan['mode_jam']);
        $this->assertSame('08:00', $setelan['jam_mulai']);
        $this->assertSame('20:00', $setelan['jam_selesai']);
    }

    public function test_bundaran_nara_tepat_satu_di_semua_halaman_penjual_dan_mode_selalu_sinkron(): void
    {
        $kemampuan = collect(array_keys(BatasanNara::KEMAMPUAN))->mapWithKeys(fn ($k) => [$k => 1])->all();
        $this->actingAs($this->penjual())->post('/toko/pengaturan/profil/nara', [
            'preset' => 'custom', 'aktif' => 1, 'kemampuan' => $kemampuan,
            'mode_jam' => 'selalu', 'jam_mulai' => '07:00', 'jam_selesai' => '23:00',
            'batas_nominal_persetujuan' => 500000, 'paham_dampak' => 1, 'sumber' => 'pengaturan-nara',
        ])->assertRedirect()->assertSessionHas('sukses');
        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        // Mode selalu menyinkronkan jam toko 24 jam, bukan tertinggal 07-23.
        $this->assertSame('00:00', substr($toko->agent_open_time, 0, 5));
        $this->assertSame('00:00', substr($toko->agent_close_time, 0, 5));
        $this->assertTrue($toko->agenAktif(now('Asia/Jakarta')->setTime(1, 49)));
        $ringkasan = BatasanNara::ringkasan($toko, now('Asia/Jakarta')->setTime(1, 49));
        $this->assertSame('Nara aktif', $ringkasan['status']);
        $this->assertSame('Selalu aktif 24 jam', $ringkasan['label_jam']);
        $this->assertSame('chat', $ringkasan['jenis_bundaran']);

        $this->travelTo(now('Asia/Jakarta')->setTime(1, 49));
        foreach (['/konsol', '/pesanan', '/katalog', '/persetujuan', '/nego-lanjutan', '/ulasan',
            '/rekap-optimasi', '/pengaturan-nara?tab=lanjutan', '/catatan', '/sambungan', '/kotak-masuk',
            '/optimasi', '/', '/cara-pakai', '/toko/pengaturan/profil'] as $url) {
            $html = $this->followingRedirects()->actingAs($this->penjual())->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'data-nara-bundaran-wadah'), $url);
            $this->assertSame(1, substr_count($html, 'data-nara-bundaran="chat"'), $url);
            $this->assertStringNotContainsString('data-nara-bundaran="status"', $html, $url);
            $this->assertStringContainsString('data-nara-status="Nara aktif"', $html, $url);
        }
        $this->actingAs($this->penjual())->get('/konsol')->assertOk()
            ->assertSee('Selalu aktif 24 jam')
            ->assertDontSee('Jam kerja Nara 07:00 sampai 23:00');
    }

    public function test_awal_toko_lama_belum_memilih_selalu_24_jam_dan_pilihan_eksplisit_tidak_ditimpa(): void
    {
        $toko = $this->penjual()->store()->with('guardrail')->firstOrFail();
        $toko->update(['agent_open_time' => '07:00', 'agent_close_time' => '23:00']);
        $toko->guardrail->update(['nara_limits' => null]);
        $toko->refresh()->load('guardrail');
        $diniHari = now('Asia/Jakarta')->setTime(1, 26);

        $setelan = BatasanNara::dariToko($toko);
        $this->assertSame('selalu', $setelan['mode_jam']);
        $this->assertSame('Nara aktif', BatasanNara::status($setelan, $diniHari));
        $this->assertSame('chat', BatasanNara::ringkasan($toko, $diniHari)['jenis_bundaran']);
        $this->assertTrue($toko->agenAktif($diniHari));
        $this->assertSame('24 jam', $toko->jamKerjaLabel());
        $this->travelTo($diniHari);
        $this->actingAs($this->penjual())->get('/konsol')->assertOk()
            ->assertSee('data-nara-bundaran="chat"', false)
            ->assertSee('data-nara-status="Nara aktif"', false)
            ->assertDontSee('data-nara-bundaran="status"', false);
        $html = $this->actingAs($this->penjual())->get('/pengaturan-nara?tab=lanjutan')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/value="selalu" data-batas-mode-jam checked/', $html);

        // Data lama tanpa mode tetapi jam berbeda adalah pilihan eksplisit.
        $lama = BatasanNara::normalisasi(['preset' => 'custom', 'jam_mulai' => '07:00', 'jam_selesai' => '23:00'], $toko);
        $this->assertSame('batas', $lama['mode_jam']);
        $this->assertSame('Nara di luar jam aktif', BatasanNara::status($lama, $diniHari));
        $this->assertSame('selalu', BatasanNara::normalisasi(['preset' => 'seimbang'], $toko)['mode_jam']);
        // Kohor lama Seimbang terkunci 07.00-23.00 diperbaiki ke 24 jam,
        // Custom batas eksplisit di atas tetap dihormati.
        $kohor = BatasanNara::normalisasi(['preset' => 'seimbang', 'mode_jam' => 'batas', 'jam_mulai' => '07:00', 'jam_selesai' => '23:00'], $toko);
        $this->assertSame('selalu', $kohor['mode_jam']);
        $this->assertSame('Nara aktif', BatasanNara::status($kohor, $diniHari));
        $this->assertSame('selalu', BatasanNara::normalisasi(['preset' => 'custom'], $toko)['mode_jam']);

        // Saklar eksplisit mati juga tidak dinyalakan oleh default jam.
        $mati = BatasanNara::bawaan($toko);
        $mati['kemampuan']['chat'] = false;
        $toko->guardrail->update(['nara_limits' => $mati]);
        $toko->refresh()->load('guardrail');
        $this->assertSame('Chat Nara mati', BatasanNara::status(BatasanNara::dariToko($toko), $diniHari));
        $this->assertSame('status', BatasanNara::ringkasan($toko, $diniHari)['jenis_bundaran']);
    }

    public function test_toko_baru_awal_selalu_24_jam(): void
    {
        $this->actingAs($this->pembeli())->post('/buka-toko', [
            'store_name' => 'Toko Awal Dua Empat Jam', 'city' => 'Rembang',
        ])->assertRedirect('/konsol');
        $toko = Store::where('slug', 'toko-awal-dua-empat-jam')->with('guardrail')->firstOrFail();
        $this->assertSame('00:00', substr((string) $toko->agent_open_time, 0, 5));
        $this->assertSame('00:00', substr((string) $toko->agent_close_time, 0, 5));
        $this->assertSame('selalu', BatasanNara::dariToko($toko)['mode_jam']);
        $this->assertTrue($toko->agenAktif(now('Asia/Jakarta')->setTime(1, 26)));
    }

    public function test_simpan_preset_status_dan_bundaran_benar_dini_hari(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(1, 26));
        foreach ([
            'aman' => ['Nara di luar jam aktif', 'status'],
            'seimbang' => ['Nara aktif', 'chat'],
            'cepat' => ['Nara aktif', 'chat'],
            'mati' => ['Nara mati', 'status'],
        ] as $preset => [$status, $bundaran]) {
            $this->simpanPreset($preset);
            $this->actingAs($this->penjual())->get('/konsol')->assertOk()
                ->assertSee('data-nara-status="' . $status . '"', false)
                ->assertSee('data-nara-bundaran="' . $bundaran . '"', false);
        }
    }
}
