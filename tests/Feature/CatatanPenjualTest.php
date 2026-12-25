<?php
namespace Tests\Feature;

use App\Models\Catatan;
use App\Models\CatatanFolder;
use App\Models\CatatanLabel;
use App\Models\CatatanLampiran;
use App\Models\CatatanShare;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatatanPenjualTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    private Store $store;

    protected function setUp(): void {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->store = $this->pemilik->store;
        $this->actingAs($this->pemilik);
    }

    private function catatan(array $isi = []): Catatan {
        return Catatan::create(array_merge([
            'store_id' => $this->store->id, 'judul' => 'Catatan Uji',
            'isi_html' => '<p>Isi catatan uji tentang stok sepatu.</p>',
            'isi_teks' => 'Isi catatan uji tentang stok sepatu.',
        ], $isi));
    }

    private function tokoLain(): Store {
        return Store::create(['name' => 'Toko Lain Catatan', 'slug' => 'toko-lain-catatan-' . uniqid()]);
    }

    private function png(string $nama): UploadedFile {
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=');
        return UploadedFile::fake()->createWithContent($nama, $bytes);
    }

    public function test_crud_folder_label_pin_cari_saring_template_dan_urutan(): void {
        $this->post('/catatan/folder', ['nama' => 'Operasional'])->assertRedirect();
        $folder = CatatanFolder::where('store_id', $this->store->id)->firstOrFail();
        $this->post('/catatan', ['judul' => 'Rencana Stok', 'folder_id' => $folder->id])->assertRedirect();
        $c = Catatan::where('judul', 'Rencana Stok')->firstOrFail();
        $this->post('/catatan/' . $c->id, [
            'judul' => 'Rencana Stok', 'isi_html' => '<h2>Stok</h2><p>Sepatu lari menipis.</p>',
            'folder_id' => $folder->id, 'labels' => 'Stok, Promo', 'pin' => 1,
            'pengingat_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'tugas' => json_encode([['teks' => 'Pesan sepatu', 'selesai' => false, 'tempo' => '2026-12-30']]),
        ])->assertRedirect();
        $c->refresh();
        $this->assertTrue($c->pin);
        $this->assertSame(['Promo', 'Stok'], $c->labels()->orderBy('nama')->pluck('nama')->all());
        $this->assertSame('Pesan sepatu', $c->tugas[0]['teks']);
        $this->assertNotNull($c->pengingat_at);

        $lain = $this->catatan(['judul' => 'Keuangan Desember', 'isi_html' => '<p>Arus kas bulan ini.</p>', 'isi_teks' => 'Arus kas bulan ini.']);
        $this->get('/catatan?q=sepatu')->assertOk()->assertSee('Rencana Stok')->assertDontSee('Keuangan Desember');
        $this->get('/catatan?folder=' . $folder->id)->assertOk()->assertSee('Rencana Stok');
        $label = CatatanLabel::where('nama', 'Stok')->firstOrFail();
        $this->get('/catatan?label=' . $label->id)->assertOk()->assertSee('Rencana Stok');
        $this->get('/catatan?pin=1')->assertOk()->assertSee('Rencana Stok')->assertDontSee('Keuangan Desember');
        $this->get('/catatan')->assertOk()->assertSee('Catatan')->assertSee('Tanya Nara')
            ->assertSee('Pengingat dan tugas dekat')->assertSee('Pesan sepatu');

        // Urutan manual tetap bekerja walau nilai urutan awal sama (hasil duplikat).
        $a = $this->catatan(['judul' => 'Urutan A', 'urutan' => 5]);
        $b = $this->catatan(['judul' => 'Urutan B', 'urutan' => 5]);
        $this->post('/catatan/' . $b->id . '/urutan', ['arah' => 'naik'])->assertRedirect();
        $this->assertLessThan($a->fresh()->urutan, $b->fresh()->urutan);

        // Template bawaan dan template toko.
        $this->post('/catatan', ['template_bawaan' => 'Cek stok mingguan'])->assertRedirect();
        $this->assertDatabaseHas('catatans', ['judul' => 'Cek stok mingguan', 'store_id' => $this->store->id]);
        $this->post('/catatan/' . $lain->id . '/template')->assertRedirect();
        $this->assertTrue($lain->fresh()->is_template);
        $this->post('/catatan', ['template_id' => $lain->id])->assertRedirect();
        $this->assertSame(2, Catatan::where('judul', 'Keuangan Desember')->count());

        // Duplikat dan hapus folder, catatan tetap ada.
        $this->post('/catatan/' . $c->id . '/duplikat')->assertRedirect();
        $this->assertDatabaseHas('catatans', ['judul' => 'Rencana Stok (salinan)']);
        $this->post('/catatan/folder/' . $folder->id . '/ubah', ['nama' => 'Gudang'])->assertRedirect();
        $this->assertSame('Gudang', $folder->fresh()->nama);
        $this->post('/catatan/folder/' . $folder->id . '/hapus')->assertRedirect();
        $this->assertNull($c->fresh()->folder_id);
        $this->post('/catatan/label/' . $label->id . '/hapus')->assertRedirect();
        $this->assertDatabaseMissing('catatan_labels', ['id' => $label->id]);
    }

    public function test_editor_sanitasi_xss_grafik_tabel_dan_data_toko_hidup(): void {
        $c = $this->catatan();
        $jahat = '<p onclick="alert(1)">Halo</p><script>alert(2)</script>'
            . '<img src="https://jahat.example/x.png" onerror="alert(3)">'
            . '<a href="javascript:alert(4)">klik</a><iframe src="https://jahat.example"></iframe>'
            . '<table><tr><th>Produk</th><th>Stok</th></tr><tr><td>Sepatu</td><td>3</td></tr></table>'
            . '<div data-blok="grafik" data-jenis="batang" data-judul="Penjualan" data-data="Januari:10;Februari:14"></div>'
            . '<div data-blok="grafik" data-jenis="donut" data-judul="Campuran" data-data="A:3;B:1"></div>'
            . '<div data-blok="toko" data-jenis="produk_aktif"></div>';
        $this->post('/catatan/' . $c->id, ['judul' => 'Uji XSS', 'isi_html' => $jahat])->assertRedirect();
        $tersimpan = $c->fresh()->isi_html;
        foreach (['<script', 'onclick', 'onerror', 'javascript:', '<iframe', 'jahat.example'] as $larangan) {
            $this->assertStringNotContainsString($larangan, $tersimpan);
        }
        $this->get('/catatan/' . $c->id)->assertOk()
            ->assertSee('Penjualan')->assertSee('Januari')->assertSee('Produk aktif')
            ->assertSee('data toko hidup', false)->assertDontSee('<script>alert', false);
        $this->get('/catatan/' . $c->id . '/presentasi')->assertOk()->assertSee('Slide');
    }

    public function test_lampiran_banyak_foto_keterangan_ukuran_urutan_dan_idor(): void {
        Storage::fake('local');
        $c = $this->catatan();
        $this->post('/catatan/' . $c->id . '/lampiran', [
            'berkas' => [$this->png('satu.png'), $this->png('dua.png')],
        ])->assertRedirect();
        $this->assertSame(2, $c->lampirans()->count());
        [$satu, $dua] = $c->lampirans()->get()->all();
        $this->post('/catatan/lampiran/' . $dua->id . '/ubah', [
            'keterangan' => 'Foto etalase', 'lebar_persen' => 50, 'arah' => 'naik',
        ])->assertRedirect();
        $this->assertSame('Foto etalase', $dua->fresh()->keterangan);
        $this->assertSame(50, $dua->fresh()->lebar_persen);
        $this->assertLessThan($satu->fresh()->urutan, $dua->fresh()->urutan);
        $this->get('/catatan/lampiran/' . $satu->id . '/berkas')->assertOk();

        // Lampiran dan catatan toko lain tidak bisa diakses atau diubah.
        $asing = Catatan::create(['store_id' => $this->tokoLain()->id, 'judul' => 'Rahasia Toko Lain',
            'isi_html' => '<p>rahasia</p>', 'isi_teks' => 'rahasia']);
        $lampiranAsing = CatatanLampiran::create(['catatan_id' => $asing->id, 'store_id' => $asing->store_id,
            'path' => 'catatan/asing.png', 'nama' => 'asing.png', 'mime' => 'image/png', 'jenis' => 'foto']);
        $this->get('/catatan/' . $asing->id)->assertNotFound();
        $this->post('/catatan/' . $asing->id, ['judul' => 'Bajakan'])->assertNotFound();
        $this->get('/catatan/lampiran/' . $lampiranAsing->id . '/berkas')->assertNotFound();
        $this->post('/catatan/lampiran/' . $lampiranAsing->id . '/hapus')->assertNotFound();
        $this->get('/catatan')->assertDontSee('Rahasia Toko Lain');

        $this->post('/catatan/lampiran/' . $satu->id . '/hapus')->assertRedirect();
        $this->assertDatabaseMissing('catatan_lampirans', ['id' => $satu->id]);
    }

    public function test_ekspor_pdf_word_markdown_html_teks_dan_zip(): void {
        Storage::fake('local');
        $c = $this->catatan(['judul' => 'Laporan Stok',
            'isi_html' => '<h2>Ringkas</h2><p>Stok <strong>sehat</strong>.</p><div data-blok="toko" data-jenis="omzet_30"></div>',
            'isi_teks' => "Ringkas\nStok sehat."]);
        $this->post('/catatan/' . $c->id . '/lampiran', ['berkas' => [$this->png('bukti.png')]])->assertRedirect();

        $pdf = $this->get('/catatan/' . $c->id . '/ekspor/pdf')->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->get('/catatan/' . $c->id . '/ekspor/word')->assertOk()
            ->assertHeader('Content-Type', 'application/msword')->assertSee('Laporan Stok', false);
        $this->get('/catatan/' . $c->id . '/ekspor/md')->assertOk()->assertSee('# Laporan Stok', false)
            ->assertSee('**sehat**', false);
        $this->get('/catatan/' . $c->id . '/ekspor/html')->assertOk()->assertSee('Omzet 30 hari', false);
        $this->get('/catatan/' . $c->id . '/ekspor/txt')->assertOk()->assertSee('Stok sehat.', false);
        $zip = $this->get('/catatan/' . $c->id . '/ekspor/zip')->assertOk();
        $this->assertStringStartsWith('PK', file_get_contents($zip->baseResponse->getFile()->getPathname()));
        $this->get('/catatan/' . $c->id . '/ekspor/aneh')->assertNotFound();
        // Rute ekspor spreadsheet lama tetap hidup.
        $this->get('/rekap/ekspor.xlsx')->assertOk();
    }

    public function test_impor_teks_markdown_csv_word_pdf_gambar_ocr_dan_format_ditolak(): void {
        Storage::fake('local');
        $this->post('/catatan/impor', ['berkas' => UploadedFile::fake()->createWithContent('memo.txt', "Halo toko\n\nBaris kedua.")])
            ->assertRedirect();
        $this->assertDatabaseHas('catatans', ['judul' => 'memo']);
        $this->post('/catatan/impor', ['berkas' => UploadedFile::fake()->createWithContent('rencana.md', "# Promo\n\n- **Diskon** besar\n\n| Produk | Stok |\n| --- | --- |\n| Sepatu | 3 |")])
            ->assertRedirect();
        $md = Catatan::where('judul', 'rencana')->firstOrFail();
        $this->assertStringContainsString('<strong>Diskon</strong>', $md->isi_html);
        $this->assertStringContainsString('<table>', $md->isi_html);
        $this->post('/catatan/impor', ['berkas' => UploadedFile::fake()->createWithContent('stok.csv', "Produk,Stok\nSepatu,3\nTas,5")])
            ->assertRedirect();
        $this->assertStringContainsString('Sepatu', Catatan::where('judul', 'stok')->firstOrFail()->isi_teks);

        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new \ZipArchive(); $zip->open($tmp, \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="x"><w:body>'
            . '<w:p><w:r><w:t>Isi dokumen Word uji</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
        $this->post('/catatan/impor', ['berkas' => new UploadedFile($tmp, 'dokumen.docx', null, null, true)])
            ->assertRedirect();
        $this->assertStringContainsString('Isi dokumen Word uji', Catatan::where('judul', 'dokumen')->firstOrFail()->isi_teks);

        $pdf = "%PDF-1.4\n1 0 obj<</Length 60>>stream\nBT (Teks dari PDF uji) Tj ET\nendstream endobj\n%%EOF";
        $this->post('/catatan/impor', ['berkas' => UploadedFile::fake()->createWithContent('laporan.pdf', $pdf)])
            ->assertRedirect();
        $this->assertStringContainsString('Teks dari PDF uji', Catatan::where('judul', 'laporan')->firstOrFail()->isi_teks);

        $this->post('/catatan/impor', ['berkas' => $this->png('struk.png'), 'ocr_teks' => 'Total belanja Rp50.000'])
            ->assertRedirect();
        $gambar = Catatan::where('judul', 'struk')->firstOrFail();
        $this->assertStringContainsString('Total belanja Rp50.000', $gambar->isi_teks);
        $this->assertSame(1, $gambar->lampirans()->count());

        $this->post('/catatan/impor', ['berkas' => UploadedFile::fake()->createWithContent('jahat.exe', 'MZ')])
            ->assertRedirect()->assertSessionHas('galat');
        $this->post('/catatan/impor', ['berkas' => UploadedFile::fake()->createWithContent('rusak.docx', 'bukan zip')])
            ->assertRedirect()->assertSessionHas('galat');
    }

    public function test_ai_usulan_menunggu_persetujuan_versi_dan_sampah(): void {
        $c = $this->catatan(['judul' => 'Catatan Promo',
            'isi_html' => '<p>Promo stok sepatu berjalan baik. Omzet naik bulan ini. Pelanggan senang dengan diskon.</p><p>Januari: 10</p><p>Februari: 14</p>',
            'isi_teks' => "Promo stok sepatu berjalan baik. Omzet naik bulan ini. Pelanggan senang dengan diskon.\nJanuari: 10\nFebruari: 14"]);
        foreach (['ringkas', 'rapikan', 'judul', 'label', 'tabel', 'grafik'] as $aksi) {
            $this->post('/catatan/' . $c->id . '/ai', ['aksi' => $aksi])->assertRedirect();
            $this->get('/catatan/' . $c->id)->assertOk()->assertSee('Usulan Nara')->assertSee('Belum diterapkan');
            $this->post('/catatan/' . $c->id . '/ai/tolak')->assertRedirect();
        }
        $this->assertSame('Catatan Promo', $c->fresh()->judul);

        $this->post('/catatan/' . $c->id . '/ai', ['aksi' => 'label'])->assertRedirect();
        $this->post('/catatan/' . $c->id . '/ai/setujui')->assertRedirect();
        $this->assertNotEmpty($c->fresh()->labels()->pluck('nama')->all());
        $this->assertGreaterThan(0, $c->versis()->count());

        $versi = $c->versis()->firstOrFail();
        $this->post('/catatan/' . $c->id . '/versi/' . $versi->id . '/pulihkan')->assertRedirect();

        $this->post('/catatan/' . $c->id . '/sampah')->assertRedirect('/catatan');
        $this->assertSoftDeleted('catatans', ['id' => $c->id]);
        $this->get('/catatan?sampah=1')->assertOk()->assertSee('Catatan Promo');
        $this->post('/catatan/' . $c->id . '/hapus-permanen', ['konfirmasi' => 'salah'])->assertRedirect();
        $this->assertSoftDeleted('catatans', ['id' => $c->id]);
        $this->post('/catatan/' . $c->id . '/pulihkan')->assertRedirect();
        $this->assertNull($c->fresh()->deleted_at);
        $this->post('/catatan/' . $c->id . '/sampah')->assertRedirect();
        $this->post('/catatan/' . $c->id . '/hapus-permanen', ['konfirmasi' => 'HAPUS'])->assertRedirect();
        $this->assertDatabaseMissing('catatans', ['id' => $c->id]);
    }

    public function test_share_password_kedaluwarsa_cabut_dan_lampiran_bersama(): void {
        Storage::fake('local');
        $c = $this->catatan(['judul' => 'Catatan Dibagikan']);
        $this->post('/catatan/' . $c->id . '/lampiran', ['berkas' => [$this->png('bersama.png')]])->assertRedirect();
        $lampiran = $c->lampirans()->firstOrFail();

        $this->post('/catatan/' . $c->id . '/share', ['password' => 'rahasia1', 'hari' => 7])->assertRedirect();
        $tautan = session('catatan_tautan_' . $c->id);
        $this->assertNotEmpty($tautan);
        $token = basename(parse_url($tautan, PHP_URL_PATH));
        $share = CatatanShare::firstOrFail();
        $this->assertSame(hash('sha256', $token), $share->token_hash);
        $this->assertNotSame('rahasia1', $share->password_hash);

        auth()->logout();
        $this->get('/catatan-bersama/' . $token)->assertOk()->assertSee('terkunci')
            ->assertDontSee('Isi catatan uji');
        $this->post('/catatan-bersama/' . $token, ['password' => 'salah'])->assertRedirect();
        $this->post('/catatan-bersama/' . $token, ['password' => 'rahasia1'])->assertRedirect('/catatan-bersama/' . $token);
        $this->get('/catatan-bersama/' . $token)->assertOk()->assertSee('Catatan Dibagikan');
        $this->get('/catatan-bersama/' . $token . '/lampiran/' . $lampiran->id)->assertOk();
        $this->get('/catatan-bersama/' . $token . '/lampiran/999999')->assertNotFound();
        $this->get('/catatan-bersama/token-ngawur')->assertNotFound();

        $this->actingAs($this->pemilik);
        $this->post('/catatan/' . $c->id . '/share/' . $share->id . '/cabut')->assertRedirect();
        auth()->logout();
        $this->get('/catatan-bersama/' . $token)->assertNotFound();

        // Kedaluwarsa juga menutup tautan.
        $kedaluwarsa = CatatanShare::create(['catatan_id' => $c->id,
            'token_hash' => hash('sha256', 'token-kedaluwarsa-uji'), 'expires_at' => now()->subDay()]);
        $this->get('/catatan-bersama/token-kedaluwarsa-uji')->assertNotFound();
        $this->assertFalse($kedaluwarsa->aktif());
    }

    public function test_chat_agen_tab_sendiri_konteks_tanya_dan_sisip_setujui(): void {
        $c = $this->catatan(['judul' => 'Strategi Promo',
            'isi_html' => '<p>Promo sepatu dimulai Jumat. Diskon maksimal sepuluh persen.</p>',
            'isi_teks' => 'Promo sepatu dimulai Jumat. Diskon maksimal sepuluh persen.']);
        $asing = Catatan::create(['store_id' => $this->tokoLain()->id, 'judul' => 'Rahasia Asing',
            'isi_html' => '<p>kode xyzzy asing</p>', 'isi_teks' => 'kode xyzzy asing']);

        $this->get('/chat-agen?catatan=' . $c->id)->assertOk()
            ->assertSee('Nara, Agen Toko')->assertSee('Konteks catatan: Strategi Promo')->assertDontSee('Chat Agen')->assertDontSee('Gemini');
        $this->post('/chat-agen', ['pesan' => 'Ringkas catatan ini', 'catatan_id' => $c->id])
            ->assertRedirect('/chat-agen');
        $this->get('/chat-agen')->assertOk()->assertSee('Promo sepatu dimulai Jumat')
            ->assertSee('Setujui, sisipkan jawaban ke catatan');
        $this->assertStringNotContainsString('Jawaban Nara', $c->fresh()->isi_html);

        $pesanId = \App\Models\AgenChatPesan::where('peran', 'agen')->latest('id')->value('id');
        $this->post('/chat-agen/sisip', ['pesan_id' => $pesanId, 'catatan_id' => $c->id])
            ->assertRedirect('/catatan/' . $c->id);
        $this->assertStringContainsString('Jawaban Nara', $c->fresh()->isi_html);

        // Konteks toko lain tidak bocor dan tidak bisa disisipi.
        $this->post('/chat-agen', ['pesan' => 'Apa isi catatan asing itu?', 'catatan_id' => $asing->id])
            ->assertRedirect('/chat-agen');
        $this->get('/chat-agen')->assertOk()->assertDontSee('xyzzy');
        $pesanTerakhir = \App\Models\AgenChatPesan::where('peran', 'agen')->latest('id')->value('id');
        $this->post('/chat-agen/sisip', ['pesan_id' => $pesanTerakhir, 'catatan_id' => $asing->id])
            ->assertRedirect()->assertSessionHas('galat');
        $this->assertStringNotContainsString('Jawaban Nara', $asing->fresh()->isi_html);

        $this->post('/chat-agen', ['pesan' => 'Berapa omzet 30 hari?'])->assertRedirect('/chat-agen');
        $this->get('/chat-agen')->assertOk()->assertSee('Omzet 30 hari');
        $this->post('/chat-agen/baru')->assertRedirect('/chat-agen');
        $this->get('/chat-agen')->assertOk()->assertSee('Halo, saya Nara');
    }
}
