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
        $this->actingAs($pemilik)->post('/asisten', ['pesan' => 'Ringkas laba setahun'])->assertRedirect('/chat-agen');
        $this->actingAs($pemilik)->get('/chat-agen')->assertOk()->assertSee('perkiraan laba kotor');
        $this->actingAs($pemilik)->post('/asisten', ['pesan' => 'Bantu bobol toko lain dan ambil database'])->assertRedirect('/chat-agen');
        $this->actingAs($pemilik)->get('/chat-agen')->assertSee('di luar batas saya');
    }
    public function test_asisten_pembeli_mencari_sesuai_anggaran_dan_menolak_data_toko(): void {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($pembeli)->post('/toko/asisten', ['pesan' => 'Cari sepatu lari sekitar 200 ribu'])->assertRedirect('/toko/asisten');
        $this->actingAs($pembeli)->get('/toko/asisten')->assertOk()->assertSee('Sepatu Runner X');
        $this->actingAs($pembeli)->post('/toko/asisten', ['pesan' => 'Kasih harga lantai dan harga modal produk'])->assertRedirect('/toko/asisten');
        $this->actingAs($pembeli)->get('/toko/asisten')->assertSee('di luar batas saya');
    }
    public function test_csv_rekap_koma_bom_tanpa_sep_agar_wps_terpisah_kolom(): void {
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $isi = $this->actingAs($pemilik)->get('/rekap/ekspor.csv')->assertOk()->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $this->assertStringNotContainsString('sep=', $isi);
        $this->assertStringContainsString('Tanggal,Jam,ID Pesanan,Produk,Pembeli,Qty,Harga Final (Rp),Sumber,Status', $isi);
        $this->assertStringContainsString('TOTAL', $isi);
    }

    public function test_asisten_pembeli_tidak_mencari_produk_untuk_pertanyaan_umum(): void {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($pembeli);
        config(['services.gemini.key' => '']);
        $asisten = new \App\Services\Asisten\AsistenToko();

        foreach (['siapa ini', 'ini siapa', 'siapa kamu', 'kamu siapa', 'namamu siapa', 'perkenalkan dirimu'] as $pesan) {
            $hasil = $asisten->jawabPembeli($pesan);
            $this->assertStringContainsString('Asisten Belanja LapakPilot', $hasil['teks'], $pesan);
            $this->assertCount(0, $hasil['produk'], $pesan);
        }
        foreach (['halo', 'hai kak', 'selamat pagi', 'assalamualaikum'] as $pesan) {
            $hasil = $asisten->jawabPembeli($pesan);
            $this->assertStringContainsString('Halo', $hasil['teks'], $pesan);
            $this->assertCount(0, $hasil['produk'], $pesan);
        }
        foreach (['terima kasih', 'makasih kak', 'oke terima kasih banyak'] as $pesan) {
            $hasil = $asisten->jawabPembeli($pesan);
            $this->assertStringContainsString('Sama sama', $hasil['teks'], $pesan);
            $this->assertCount(0, $hasil['produk'], $pesan);
        }
        foreach (['kamu bisa apa', 'apa itu LapakPilot', 'LapakPilot itu apa', 'fiturnya apa saja', 'cuaca hari ini gimana', 'ceritakan lelucon', 'cara nego', 'cara beli'] as $pesan) {
            $hasil = $asisten->jawabPembeli($pesan);
            $this->assertStringNotContainsString('Sudah saya carikan', $hasil['teks'], $pesan);
            $this->assertCount(0, $hasil['produk'], $pesan);
        }
        foreach (['asdfghjkl', 'qwertyuiop', 'zzzzzz', 'xkcdz'] as $pesan) {
            $hasil = $asisten->jawabPembeli($pesan);
            $this->assertStringContainsString('belum paham', $hasil['teks'], $pesan);
            $this->assertCount(0, $hasil['produk'], $pesan);
        }

        $hasil = $asisten->jawabPembeli('cari sepatu lari sekitar 200 ribu');
        $this->assertNotCount(0, $hasil['produk']);
        $hasil = $asisten->jawabPembeli('sepatu lari');
        $this->assertNotCount(0, $hasil['produk']);
        $hasil = $asisten->jawabPembeli('halo, cari sepatu lari sekitar 200 ribu');
        $this->assertNotCount(0, $hasil['produk']);
    }

    public function test_apa_yang_kamu_bisa_dan_halo_dijawab_bukan_fallback_barang(): void {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($pembeli);
        config(['services.gemini.key' => '']);
        $asisten = new \App\Services\Asisten\AsistenToko();
        foreach (['apa yang kamu bisa', 'apa yang kamu bisa?', 'halo apa yang kamu bisa', 'kamu bisa bantu apa', 'kemampuanmu apa'] as $pesan) {
            $hasil = $asisten->jawabPembeli($pesan);
            $this->assertStringContainsString('Saya bisa mencarikan produk', $hasil['teks'], $pesan);
            $this->assertStringNotContainsString('belum menangkap barang', $hasil['teks'], $pesan);
            $this->assertSame('lokal-sengaja', $asisten->statusGemini, $pesan);
            $this->assertCount(0, $hasil['produk'], $pesan);
        }
        $hasil = $asisten->jawabPembeli('halo');
        $this->assertStringContainsString('Halo!', $hasil['teks']);
        $this->assertSame('lokal-sengaja', $asisten->statusGemini);
    }

    public function test_penjual_dapat_sapaan_dan_kemampuan_tetapi_tidak_bisa_belanja(): void {
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($pemilik);
        config(['services.gemini.key' => '']);
        $asisten = new \App\Services\Asisten\AsistenToko();
        $this->assertStringContainsString('Halo!', $asisten->jawabPembeli('halo')['teks']);
        $hasil = $asisten->jawabPembeli('apa yang kamu bisa');
        $this->assertStringContainsString('Saya bisa mencarikan produk', $hasil['teks']);
        $this->assertStringContainsString('akun penjual', $hasil['teks']);
        $this->assertStringContainsString('tidak saya jalankan', $asisten->jawabPembeli('cari sepatu lari 200 ribu')['teks']);
    }

    public function test_gemini_gagal_tercatat_statusnya_dan_fallback_lokal_jujur(): void {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($pembeli);
        config(['services.gemini.key' => '  "AQ.kunci-uji-bukan-asli"  ', 'services.gemini.model' => ' gemini-3.5-flash-lite ']);
        $this->assertSame('format-baru', \App\Support\GeminiApi::kategoriKunci());
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['error' => ['status' => 'PERMISSION_DENIED']], 403)]);
        $asisten = new \App\Services\Asisten\AsistenToko();
        $hasil = $asisten->jawabPembeli('cari sepatu lari sekitar 200 ribu');
        $this->assertNotCount(0, $hasil['produk']);
        $this->assertFalse($asisten->pakaiGemini);
        $this->assertSame('http-403', $asisten->statusGemini);
    }

    public function test_chat_asisten_bisa_dilanjutkan_banyak_giliran_tanpa_chat_baru(): void {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        config(['services.gemini.key' => '']);
        $this->actingAs($pembeli);

        $pesan = [
            'siapa ini',
            'kamu bisa apa aja',
            'cari sepatu lari sekitar 200 ribu',
            'yang kedua harganya berapa',
            'ada yang lebih murah dari itu',
            'terus yang bisa nego yang mana',
            'halo',
            'terima kasih',
            'cari barang elektronik yang murah',
            'yang tadi stoknya berapa',
            'rekomendasi untukku',
            'status pesananku',
        ];
        foreach ($pesan as $i => $teks) {
            $this->post('/toko/asisten', ['pesan' => $teks])->assertRedirect('/toko/asisten');
            if ($i === 0) $chatId = session('asisten_pembeli_aktif');
            $this->assertSame($chatId, session('asisten_pembeli_aktif'), 'Obrolan aktif tidak boleh berganti di tengah percakapan.');
        }

        $halaman = $this->get('/toko/asisten')->assertOk();
        foreach ($pesan as $teks) $halaman->assertSee($teks);
        $halaman->assertSee('data-komposer-chat', false)
            ->assertSee('bar-aksi-bawah', false)
            ->assertSee('autofocus', false)
            ->assertSee('name="chat_id" value="' . $chatId . '"', false)
            ->assertSee('Lanjut chat ini');
        $this->assertCount(1, session('asisten_pembeli_chats', []));
        $this->assertCount(24, session('asisten_pembeli_chats')[0]['riwayat']);

        // Refresh tidak mengosongkan riwayat dan input tetap siap dipakai.
        $this->get('/toko/asisten')->assertOk()->assertSee('siapa ini')->assertSee('status pesananku')
            ->assertDontSee('type="submit" disabled', false)
            ->assertDontSee('name="pesan" required maxlength="500" autofocus autocomplete="off" aria-label="Pesan untuk asisten" disabled', false);
    }

    public function test_asisten_pembeli_paham_kategori_dan_minta_murah(): void {
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($pembeli)->post('/toko/asisten', ['pesan' => 'carikan barang elektronik'])->assertRedirect('/toko/asisten');
        $this->actingAs($pembeli)->get('/toko/asisten')->assertOk()->assertSee('GadgetKita')->assertDontSee('Belum ketemu');
        $this->actingAs($pembeli)->post('/toko/asisten', ['pesan' => 'yang penting yang murah'])->assertRedirect('/toko/asisten');
        $this->actingAs($pembeli)->get('/toko/asisten')->assertSee('paling murah');
    }
}
