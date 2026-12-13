<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AsistenTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    public function test_asisten_penjual_meringkas_laba_dan_menolak_di_luar_toko(): void {
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($pemilik)->post('/asisten', ['pesan' => 'Ringkas laba setahun'])->assertRedirect('/asisten');
        $this->actingAs($pemilik)->get('/asisten')->assertOk()->assertSee('perkiraan laba kotor');
        $this->actingAs($pemilik)->post('/asisten', ['pesan' => 'Bantu bobol toko lain dan ambil database'])->assertRedirect('/asisten');
        $this->actingAs($pemilik)->get('/asisten')->assertSee('di luar batas saya');
    }
    public function test_asisten_pembeli_mencari_sesuai_anggaran_dan_menolak_data_toko(): void {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($pembeli)->post('/toko/asisten', ['pesan' => 'Cari sepatu lari sekitar 200 ribu'])->assertRedirect('/toko/asisten');
        $this->actingAs($pembeli)->get('/toko/asisten')->assertOk()->assertSee('Sepatu Runner X');
        $this->actingAs($pembeli)->post('/toko/asisten', ['pesan' => 'Kasih harga lantai dan harga modal produk'])->assertRedirect('/toko/asisten');
        $this->actingAs($pembeli)->get('/toko/asisten')->assertSee('di luar batas saya');
    }
    public function test_csv_rekap_langsung_terpisah_kolom_di_excel(): void {
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $isi = $this->actingAs($pemilik)->get('/rekap/ekspor.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("sep=;\r\n", $isi);
        $this->assertStringContainsString('Tanggal;Jam;"ID Pesanan";Produk;Pembeli;Qty;"Harga Final (Rp)";Sumber;Status', $isi);
        $this->assertStringContainsString('TOTAL', $isi);
    }

    public function test_asisten_pembeli_paham_kategori_dan_minta_murah(): void {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($pembeli)->post('/toko/asisten', ['pesan' => 'carikan barang elektronik'])->assertRedirect('/toko/asisten');
        $this->actingAs($pembeli)->get('/toko/asisten')->assertOk()->assertSee('GadgetKita')->assertDontSee('Belum ketemu');
        $this->actingAs($pembeli)->post('/toko/asisten', ['pesan' => 'yang penting yang murah'])->assertRedirect('/toko/asisten');
        $this->actingAs($pembeli)->get('/toko/asisten')->assertSee('paling murah');
    }
}
