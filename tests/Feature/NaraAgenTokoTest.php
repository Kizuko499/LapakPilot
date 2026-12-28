<?php
namespace Tests\Feature;

use App\Models\AgentLog;
use App\Models\Catatan;
use App\Models\Kupon;
use App\Models\NaraMemori;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Support\JejakAgen;
use App\Support\MarkdownAgen;
use App\Support\NaraDiagram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class NaraAgenTokoTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    private Store $store;

    protected function setUp(): void {
        parent::setUp();
        $this->seed();
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->store = $this->pemilik->store;
        $this->actingAs($this->pemilik);
    }

    public function test_sidebar_tidak_ada_chat_agen_panel_dan_ruang_kerja_satu_nara(): void {
        $this->get('/konsol')->assertOk()
            ->assertSee('Nara, Agen Toko')->assertSee('Perbesar')
            ->assertDontSee('Chat Agen')->assertDontSee('Gemini');
        $this->postJson('/agen/panel/tanya', ['pesan' => 'Ringkasan barang yang ada', 'konteks' => 'Ringkasan'])
            ->assertOk();
        // Daftar chat panel dan ruang kerja penuh sama.
        $panel = $this->getJson('/agen/panel/chats')->assertOk()->json();
        $judul = $panel['chats'][0]['judul'];
        $this->get('/chat-agen')->assertOk()->assertSee('Nara, Agen Toko')
            ->assertSee('Kecilkan ke panel')->assertSee($judul)
            ->assertDontSee('Chat Agen')->assertDontSee('Gemini');
        $this->get('/cara-pakai')->assertOk()->assertSee('Nara, Agen Toko, satu pintu');
    }

    public function test_markdown_aman_tebal_daftar_tabel_tautan_kode(): void {
        $html = MarkdownAgen::render("**Omzet** naik *pelan*\n\n- satu\n- dua\n\n| Barang | Stok |\n| --- | ---: |\n| Sepatu | 3 |\n\n`kode` [tautan](https://contoh.id) <script>alert(1)</script>");
        $this->assertStringContainsString('<strong>Omzet</strong>', $html);
        $this->assertStringContainsString('<em>pelan</em>', $html);
        $this->assertStringContainsString('<li>satu</li>', $html);
        $this->assertStringContainsString('<td>Sepatu</td>', $html);
        $this->assertStringContainsString('<code>kode</code>', $html);
        $this->assertStringContainsString('href="https://contoh.id"', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('**Omzet**', $html);
    }

    public function test_ringkasan_barang_daftar_produk_server_dan_tombol_berkas(): void {
        $hasil = $this->postJson('/agen/panel/tanya', ['pesan' => 'ringkasan barang yang ada', 'konteks' => 'Katalog'])
            ->assertOk()->json();
        $this->assertStringContainsString('Sepatu Runner X', $hasil['teks']);
        $this->assertStringContainsString('| Barang | Stok | Harga | Status |', $hasil['teks']);
        $this->assertStringContainsString('Rp250.000', $hasil['teks']);
        $label = collect($hasil['meta']['aksi'])->pluck('label')->all();
        $this->assertContains('Buat Excel stok', $label);
        $this->assertContains('Buat PDF stok', $label);
        // Produk toko lain tidak bocor.
        $asing = Product::where('store_id', '!=', $this->store->id)->first();
        if ($asing) $this->assertStringNotContainsString($asing->name, $hasil['teks']);
    }

    public function test_flowchart_sop_mindmap_kanvas_dan_unduhan_valid(): void {
        $hasil = $this->postJson('/agen/panel/tanya', [
            'pesan' => 'Buatkan flowchart SOP pengiriman: pesanan masuk, cek pembayaran, kemas paket, kirim ke kurir',
            'konteks' => 'Catatan',
        ])->assertOk()->json();
        $this->assertSame('flowchart', $hasil['meta']['diagram']['jenis']);
        $this->assertStringContainsString('<svg', $hasil['meta']['diagram']['svg']);
        $this->assertStringContainsString('Kemas paket', $hasil['meta']['diagram']['svg']);
        $id = $hasil['pesan_id'];
        $svg = $this->get("/nara/diagram/{$id}/unduh/svg")->assertOk();
        $this->assertStringContainsString('image/svg+xml', $svg->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $svg->getContent());
        $pdf = $this->get("/nara/diagram/{$id}/unduh/pdf")->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString(' re B', $pdf->getContent());
        $png = $this->get("/nara/diagram/{$id}/unduh/png")->assertOk();
        $this->assertStringStartsWith("\x89PNG", $png->getContent());
        // Diagram toko lain tidak bisa diunduh, IDOR.
        $lain = User::where('email', '!=', 'pemilik@berkahsneakers.id')->whereHas('store')->first();
        if ($lain) {
            $this->actingAs($lain);
            $this->get("/nara/diagram/{$id}/unduh/svg")->assertNotFound();
            $this->actingAs($this->pemilik);
        }

        $mind = $this->postJson('/agen/panel/tanya', ['pesan' => 'Mind map promo toko: Promo, Produk, Pembeli, Keuangan'])
            ->assertOk()->json();
        $this->assertSame('mindmap', $mind['meta']['diagram']['jenis']);

        $kanvas = $this->postJson('/agen/panel/tanya', ['pesan' => 'Mode kanvas dokumen SOP toko'])
            ->assertOk()->json();
        $this->assertNotEmpty($kanvas['meta']['kanvas']['isi']);
        $usulanKanvas = $this->postJson('/nara/usulan/kanvas', ['judul' => $kanvas['meta']['kanvas']['judul'],
            'isi' => $kanvas['meta']['kanvas']['isi']])->assertOk()->json();
        $this->postJson('/nara/aksi', ['token_usulan' => $usulanKanvas['token_usulan']])->assertOk();
        $this->assertDatabaseHas('catatans', ['store_id' => $this->store->id, 'judul' => $kanvas['meta']['kanvas']['judul']]);
        $md = $this->post('/nara/kanvas/ekspor', ['judul' => 'Dokumen Uji', 'isi' => "# Halo\nIsi", 'format' => 'md'])->assertOk();
        $this->assertStringContainsString('# Halo', $md->getContent());
    }

    public function test_unggah_csv_memori_tugas_dan_aksi_persetujuan(): void {
        $file = UploadedFile::fake()->createWithContent('stok.csv', "barang,stok\nSepatu,3\nTas,5\n");
        $hasil = $this->postJson('/nara/unggah', ['berkas' => $file, 'konteks' => 'Katalog'])->assertOk()->json();
        $this->assertStringContainsString('Sepatu', $hasil['teks']);
        $this->assertNotEmpty($hasil['meta']['kanvas']);

        $foto = UploadedFile::fake()->image('nota.jpg', 40, 40);
        $hasilFoto = $this->postJson('/nara/unggah', ['berkas' => $foto])->assertOk()->json();
        $this->assertStringContainsString('belum bisa membaca isi foto', $hasilFoto['teks']);

        // Perintah ingat jadi usulan dulu, tersimpan sesudah konfirmasi eksplisit.
        $usulanIngat = $this->postJson('/agen/panel/tanya', ['pesan' => 'Ingat bahwa promo utama toko setiap Jumat'])->assertOk()->json();
        $this->assertDatabaseMissing('nara_memori', ['store_id' => $this->store->id, 'isi' => 'promo utama toko setiap Jumat']);
        $konfirmasiIngat = collect($usulanIngat['meta']['aksi'] ?? [])->firstWhere('jenis', 'pesan');
        $this->assertNotNull($konfirmasiIngat);
        $this->postJson('/agen/panel/tanya', ['pesan' => $konfirmasiIngat['pesan']])->assertOk();
        $this->assertDatabaseHas('nara_memori', ['store_id' => $this->store->id, 'isi' => 'promo utama toko setiap Jumat']);
        $memori = NaraMemori::where('store_id', $this->store->id)->firstOrFail();
        $this->get('/chat-agen')->assertOk()->assertSee('promo utama toko setiap Jumat');
        $this->post('/nara/memori/' . $memori->id . '/hapus')->assertRedirect();
        $this->assertDatabaseMissing('nara_memori', ['id' => $memori->id]);

        $tugas = $this->postJson('/agen/panel/tanya', ['pesan' => 'Buatkan checklist tugas besok jam 9: cek stok, kemas pesanan, balas chat'])
            ->assertOk()->json();
        $this->assertSame('tugas', $tugas['meta']['aksi'][0]['jenis']);
        $this->postJson('/nara/aksi', $tugas['meta']['aksi'][0])->assertOk();
        $catatan = Catatan::where('store_id', $this->store->id)->latest('id')->firstOrFail();
        $this->assertNotEmpty($catatan->tugas);
        $this->assertNotNull($catatan->pengingat_at);

        $kupon = $this->postJson('/agen/panel/tanya', ['pesan' => 'Buatkan kupon 15%'])->assertOk()->json();
        $this->postJson('/nara/aksi', $kupon['meta']['aksi'][0])->assertOk();
        $this->assertDatabaseHas('kupons', ['store_id' => $this->store->id, 'kode' => 'NARA15', 'aktif' => 0]);

        $produk = $this->postJson('/agen/panel/tanya', ['pesan' => 'Buatkan produk Sepatu Baru harga 300 ribu'])->assertOk()->json();
        $this->postJson('/nara/aksi', $produk['meta']['aksi'][0])->assertOk();
        $this->assertDatabaseHas('products', ['store_id' => $this->store->id, 'name' => 'Sepatu Baru', 'is_active' => 0]);
    }

    public function test_jejak_label_manusia_redaksi_dan_idor(): void {
        $log = AgentLog::create(['store_id' => $this->store->id, 'action' => 'serahkan_ke_agen',
            'context' => json_encode(['floor_price' => 200000, 'token' => 'rahasia123456789012345678901234']),
            'reason' => 'Harga lantai Rp200.000 modal 165000 email pembeli@contoh.id hp 081234567890',
            'result' => 'tool:rapikan_katalog selesai']);
        $this->assertSame('Chat diserahkan ke Nara', JejakAgen::label($log));
        $this->assertSame('Chat diambil alih penjual', JejakAgen::label(new AgentLog(['action' => 'ambil_alih_penjual'])));
        $this->assertSame('Katalog dirapikan Nara', JejakAgen::label(new AgentLog(['action' => 'tool:rapikan_katalog'])));
        $redaksi = JejakAgen::alasan($log) . JejakAgen::hasil($log);
        $this->assertStringNotContainsString('200.000', $redaksi);
        $this->assertStringNotContainsString('165000', $redaksi);
        $this->assertStringNotContainsString('pembeli@contoh.id', $redaksi);
        $this->assertStringNotContainsString('081234567890', $redaksi);
        $this->assertStringNotContainsString('tool:', $redaksi);

        $asing = Store::where('id', '!=', $this->store->id)->firstOrFail();
        AgentLog::create(['store_id' => $asing->id, 'action' => 'serahkan_ke_agen',
            'reason' => 'RAHASIA TOKO LAIN', 'result' => 'x']);
        $this->get('/konsol')->assertOk()->assertSee('Chat diserahkan ke Nara')
            ->assertDontSee('serahkan_ke_agen')->assertDontSee('RAHASIA TOKO LAIN')
            ->assertDontSee('rahasia123456789012345678901234');
    }

    public function test_panel_pesanan_terbaru_scroll_dan_ikon_dropdown(): void {
        $this->get('/konsol')->assertOk()
            ->assertSee('panel-pesanan-scroll', false)->assertSee('Pesanan Terbaru')
            ->assertSee('/pesanan?cari=', false);
        $this->assertFileExists(public_path('images/ikon-dropdown/bawah.webp'));
        $this->assertStringContainsString('/images/ikon-dropdown/bawah.webp', \App\Support\IkonDropdownGambar::get('bawah'));
        $diagram = NaraDiagram::buat('timeline promo: hari 1 persiapan, hari 2 katalog, hari 3 promo');
        $this->assertSame('timeline', $diagram['jenis']);
        $this->assertStringStartsWith('%PDF', NaraDiagram::pdf($diagram));
    }

    public function test_reply_reaksi_dan_typo_xlsx(): void {
        $hasil = $this->postJson('/agen/panel/tanya', [
            'pesan' => 'buatin ringkasann hari ini dalam berua xlsx', 'konteks' => 'Ringkasan',
        ])->assertOk()->json();
        $this->assertSame('xlsx', $hasil['berkas']['format']);
        $pesanId = $hasil['pesan_id'];
        $balas = $this->postJson('/agen/panel/tanya', [
            'pesan' => 'Jelaskan lagi ringkasan itu', 'balas_id' => $pesanId,
        ])->assertOk()->json();
        $this->assertNotEmpty($balas['teks']);
        $kamu = \App\Models\AgenChatPesan::where('peran', 'kamu')->latest('id')->firstOrFail();
        $this->assertSame($pesanId, $kamu->balas_id);
        $this->assertStringContainsString('berkas', $kamu->meta['kutipan']['teks']);
        $this->postJson('/nara/pesan/' . $pesanId . '/reaksi', ['emoji' => '👍'])
            ->assertOk()->assertJsonPath('reaksi.0', '👍');
        $this->postJson('/nara/pesan/' . $pesanId . '/reaksi', ['emoji' => '👍'])
            ->assertOk()->assertJsonPath('reaksi', []);
        $this->assertSame('agen', $kamu->meta['kutipan']['peran']);
        $this->get('/chat-agen')->assertOk()->assertSee('Membalas Nara', false)
            ->assertSee('Sedang membalas', false)->assertSee('metaKutipanAktif', false)
            ->assertSee('nara-menu-pesan', false);
    }

    public function test_unggah_pdf_excel_banyak_dan_tolak_berbahaya(): void {
        \Illuminate\Support\Facades\Storage::fake('local');
        $pdfIsi = \App\Support\NaraDiagram::pdf(['judul' => 'SOP Uji', 'langkah' => ['Pesanan masuk', 'Kemas paket']]);
        $pdf = UploadedFile::fake()->createWithContent('sop.pdf', $pdfIsi);
        // XLSX minimal dari berkas agen server.
        $berkas = \App\Support\BerkasAgen::buat($this->store, 'Buatkan Excel stok', 'xlsx', 'panel');
        $xlsxPath = \Illuminate\Support\Facades\Storage::disk('local')->path(
            \App\Models\AgenBerkas::find($berkas['id'])->path);
        $xlsx = new UploadedFile($xlsxPath, 'stok.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $hasil = $this->postJson('/nara/unggah', [
            'berkas' => [$pdf, $xlsx], 'pesan' => 'Ringkas file ini dan buatkan flowchart dari SOP',
        ])->assertOk()->json();
        $this->assertCount(2, $hasil['meta']['lampiran']);
        $this->assertStringContainsString('sop.pdf', $hasil['teks']);
        $lampiranId = $hasil['meta']['lampiran'][0]['id'];
        $this->get('/nara/lampiran/' . $lampiranId . '/unduh')->assertOk();
        $lain = User::where('email', '!=', 'pemilik@berkahsneakers.id')->whereHas('store')->first();
        if ($lain) {
            $this->actingAs($lain);
            $this->get('/nara/lampiran/' . $lampiranId . '/unduh')->assertNotFound();
            $this->actingAs($this->pemilik);
        }
        $jahat = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->postJson('/nara/unggah', ['berkas' => [$jahat]])->assertStatus(422);
        $jahat2 = UploadedFile::fake()->createWithContent('gambar.svg', '<svg onload="alert(1)"></svg>');
        $this->postJson('/nara/unggah', ['berkas' => [$jahat2]])->assertStatus(422);
    }
}
