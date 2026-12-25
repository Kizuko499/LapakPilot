<?php
namespace Tests\Feature;
use App\Models\AgentLog;
use App\Models\JurnalSambungan;
use App\Models\User;
use App\Support\JejakAgen;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLabelManusiaTest extends TestCase
{
    use RefreshDatabase;
    private User $pemilik;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    public function test_label_audit_internal_jadi_manusia_dan_counter_tersamar(): void
    {
        $harap = [
            'tool:audit_margin' => 'Margin diperiksa Nara',
            'jadwal:rekap_harian' => 'Rekap harian terjadwal dibuat',
            'tool:hitung_tawaran' => 'Tawaran dihitung Nara',
            'approval:pengingat' => 'Pengingat persetujuan dikirim',
            'ambil_alih_penjual' => 'Chat diambil alih penjual',
            'guard:bujukan_ditolak' => 'Bujukan pembeli ditolak pagar',
            'drive:nara' => 'Aktivitas Drive lewat Nara',
        ];
        foreach ($harap as $aksi => $label) {
            $this->assertSame($label, JejakAgen::label(new AgentLog(['action' => $aksi])));
        }
        $this->assertSame('Tawaran balik Nara Rp228.000', JejakAgen::redaksi('counter @ Rp228.000'));
        $eskalasi = JejakAgen::redaksi('escalate @ Rp200.000');
        $this->assertStringNotContainsString('200.000', $eskalasi);
        $sensitif = JejakAgen::redaksi('Harga lantai Rp200.000 modal 165000 token abcdefghijklmnopqrstuvwxyz123456');
        foreach (['200.000', '165000', 'abcdefghijklmnopqrstuvwxyz123456', 'Harga lantai', 'modal', 'token'] as $bocor) {
            $this->assertStringNotContainsString($bocor, $sensitif);
        }
    }

    public function test_tabel_rekap_dan_ekspor_tidak_menampilkan_label_internal(): void
    {
        $storeId = $this->pemilik->store_id;
        AgentLog::where('store_id', $storeId)->delete();
        foreach ([
            ['tool:audit_margin', '8 produk diaudit, 2 di bawah ambang.', 'Pemeriksaan margin berkala.'],
            ['jadwal:rekap_harian', 'Hari ini 0 pesanan agen sendiri.', 'Rekap harian terjadwal.'],
            ['tool:hitung_tawaran', 'counter @ Rp228.000', 'Tawaran di bawah lantai, agen turun tetapi tidak melewati lantai.'],
            ['approval:pengingat', 'Pengingat antrean menunggu pemilik.', 'Umur antrean melewati ambang.'],
            ['ambil_alih_penjual', 'Agen berhenti, penjual membalas manual.', 'Penjual mengambil alih chat.'],
        ] as [$aksi, $hasil, $alasan]) {
            AgentLog::create(['store_id' => $storeId, 'action' => $aksi,
                'result' => $hasil, 'reason' => $alasan]);
        }

        $res = $this->actingAs($this->pemilik)->get('/rekap-optimasi?tab=nara&bab=agen&rentang=30')->assertOk()
            ->assertSee('Margin diperiksa Nara')->assertSee('Rekap harian terjadwal dibuat')
            ->assertSee('Tawaran dihitung Nara')->assertSee('Tawaran balik Nara Rp228.000')
            ->assertSee('Pengingat persetujuan dikirim')->assertSee('Chat diambil alih penjual');
        foreach (['tool:audit_margin', 'jadwal:rekap_harian', 'tool:hitung_tawaran',
                  'approval:pengingat', 'ambil_alih_penjual', 'counter @', 'harga lantai'] as $internal) {
            $res->assertDontSee($internal);
        }

        $csv = $this->get('/rekap/ekspor.csv?bab=agen&rentang=30')->assertOk()->getContent();
        $this->assertStringContainsString('Margin diperiksa Nara', $csv);
        $this->assertStringContainsString('Tawaran balik Nara Rp228.000', $csv);
        foreach (['tool:', 'jadwal:', 'approval:', 'ambil_alih_penjual', 'counter @'] as $internal) {
            $this->assertStringNotContainsString($internal, $csv);
        }
    }

    public function test_jurnal_sambungan_label_manusia_dan_pesan_tersamar(): void
    {
        JurnalSambungan::create(['store_id' => $this->pemilik->store_id, 'channel' => 'antrean',
            'aksi' => 'pengingat_persetujuan', 'status' => 'tercatat',
            'pesan' => 'Pengingat antrean menunggu pemilik, token abcdefghijklmnopqrstuvwxyz123456 tidak boleh tampil.']);
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk()
            ->assertSee('Antrean Persetujuan')->assertSee('Pengingat persetujuan')
            ->assertDontSee('pengingat_persetujuan')
            ->assertDontSee('abcdefghijklmnopqrstuvwxyz123456');
    }
}
