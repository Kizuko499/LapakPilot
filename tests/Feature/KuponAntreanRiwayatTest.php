<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Kupon;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KuponAntreanRiwayatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function pemilik(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    public function test_kupon_pemicu_nara_dan_target_pengikut(): void
    {
        $pemilik = $this->pemilik();
        // 5 persen bersih dari peringatan margin katalog demo, kupon pemicu
        // aktif. Persen yang menembus harga lantai lahir sebagai draf.
        $this->actingAs($pemilik)->post('/kupon/pagar-agen', [
            'kupon_otomatis' => 1, 'kupon_otomatis_maks_persen' => 5,
            'kupon_otomatis_min_belanja' => 0, 'kupon_otomatis_kuota' => 50,
            'kupon_otomatis_hari' => 7,
            'pemicu' => ['pengikut', 'promo_kilat', 'keranjang_ditinggalkan'],
        ])->assertRedirect();

        $pengikut = Kupon::where('sumber', 'agen')->where('target', 'pengikut')->first();
        $this->assertNotNull($pengikut, 'kupon pemicu pengikut dibuat');
        $this->assertSame(1, $pengikut->kuota_per_pembeli);
        $kilat = Kupon::where('sumber', 'agen')->where('catatan_pagar', 'like', '%Promo kilat%')->first();
        $this->assertNotNull($kilat);
        $this->assertTrue($kilat->berlaku_sampai->lte(now()->addHours(4)), 'promo kilat kedaluwarsa sekitar 3 jam');

        $store = Store::findOrFail($pemilik->store_id);
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $produk = Product::where('store_id', $store->id)->firstOrFail();
        $items = [['product' => $produk, 'qty' => 1, 'total' => $produk->price]];

        $tanpaIkut = \App\Support\KuponPromo::evaluasi($pengikut, $items, $pembeli->id);
        $this->assertFalse($tanpaIkut['ok'], 'bukan pengikut ditolak server');

        \DB::table('toko_diikuti')->insert([
            'user_id' => $pembeli->id, 'store_id' => $store->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $ikut = \App\Support\KuponPromo::evaluasi($pengikut->fresh(), $items, $pembeli->id);
        $this->assertTrue($ikut['ok'], 'pengikut boleh memakai kupon pengikut');
        $this->assertGreaterThan(0, $ikut['diskon']);
    }

    public function test_antrean_kartu_kecil_popup_dan_riwayat_ringkas_ekspor(): void
    {
        $pemilik = $this->pemilik();
        $store = Store::findOrFail($pemilik->store_id);
        Approval::create([
            'store_id' => $store->id, 'type' => 'refund', 'proposal' => 'Refund pesanan rusak',
            'reason' => 'Barang rusak', 'payload' => ['amount' => 50000], 'status' => 'pending',
        ]);
        Approval::create([
            'store_id' => $store->id, 'type' => 'katalog', 'proposal' => 'Rapikan deskripsi',
            'reason' => 'Deskripsi kosong', 'payload' => [], 'status' => 'approved',
            'decided_by' => 'pemilik', 'decided_at' => now(), 'outcome' => 'Deskripsi terbit',
        ]);

        $html = $this->actingAs($pemilik)->get('/persetujuan')->assertOk()->getContent();
        foreach (['antrean-grid', 'antrean-kecil', 'latar-detail-antrean', 'Detail',
                  'Riwayat Keputusan', 'data-riwayat-baris', 'riwayat-cari', 'Omzet diselamatkan',
                  'Diajukan', 'Diputuskan disetujui', '/persetujuan/riwayat/ekspor.xlsx'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->actingAs($pemilik)->get('/persetujuan/riwayat/ekspor.xlsx')->assertOk();
        $pdf = $this->actingAs($pemilik)->get('/persetujuan/riwayat/ekspor.pdf')->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }
}
