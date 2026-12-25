<?php
namespace Tests\Feature;
use App\Models\SambunganToko;
use App\Models\User;
use App\Support\NaraFitur;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class NaraDriveTest extends TestCase {
    use RefreshDatabase;
    private User $pemilik;
    protected function setUp(): void {
        parent::setUp(); $this->seed(DatabaseSeeder::class);
        $this->pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($this->pemilik)->get('/sambungan')->assertOk();
        SambunganToko::where('channel', 'drive')->update([
            'status' => 'terhubung', 'lingkup' => 'folder', 'folder_id' => 'folderbersama123',
            'folder_nama' => 'Folder Bersama',
            'token_encrypted' => Crypt::encryptString(json_encode(['access_token' => 'token-uji', 'expires_at' => time() + 3600])),
        ]);
        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, '/upload/drive/v3/files')) {
                return Http::response(['id' => 'filebaru123', 'name' => 'SOP', 'webViewLink' => 'https://drive.google.com/file/d/filebaru123/view'], 200);
            }
            if ($request->method() === 'PATCH') {
                return Http::response(['id' => 'fileSOP12345', 'name' => 'SOP Baru', 'parents' => ['folderbersama123']], 200);
            }
            if (str_contains($url, 'alt=media')) return Http::response('Isi SOP toko', 200, ['Content-Type' => 'text/plain']);
            if (preg_match('#/files/foldertujuan123#', $url)) {
                return Http::response(['id' => 'foldertujuan123', 'name' => 'Arsip', 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => ['folderbersama123']], 200);
            }
            if (preg_match('#/files/fileSOP12345#', $url)) {
                return Http::response(['id' => 'fileSOP12345', 'name' => 'SOP', 'mimeType' => 'text/plain', 'parents' => ['folderbersama123'], 'webViewLink' => 'https://drive.google.com/file/d/fileSOP12345/view'], 200);
            }
            if (str_contains($url, '/drive/v3/files')) {
                return Http::response(['files' => [[
                    'id' => 'fileSOP12345', 'name' => 'SOP', 'mimeType' => 'text/plain', 'size' => 12,
                    'parents' => ['folderbersama123'], 'webViewLink' => 'https://drive.google.com/file/d/fileSOP12345/view',
                ]]], 200);
            }
            return Http::response([], 200);
        });
    }
    public function test_tempel_link_folder_list_cari_baca_unduh_lewat_nara(): void {
        $store = $this->pemilik->store;
        // Tempel link hanya usulan, folder lama belum diganti.
        $hasil = NaraFitur::jawab($store, 'Pakai folder Drive ini https://drive.google.com/drive/folders/folderbaru456789?usp=sharing');
        $this->assertStringContainsString('siapa pun bisa edit', $hasil['teks']);
        $this->assertStringContainsString('belum disimpan', $hasil['teks']);
        $this->assertDatabaseHas('sambungan_toko', ['channel' => 'drive', 'folder_id' => 'folderbersama123']);
        $konfirmasi = collect($hasil['meta']['aksi'])->firstWhere('jenis', 'pesan');
        $this->assertNotNull($konfirmasi);
        $tersimpan = NaraFitur::jawab($store, $konfirmasi['pesan']);
        $this->assertStringContainsString('tersimpan', $tersimpan['teks']);
        $this->assertDatabaseHas('sambungan_toko', ['channel' => 'drive', 'folder_id' => 'folderbaru456789']);
        SambunganToko::where('channel', 'drive')->update(['folder_id' => 'folderbersama123']);
        $this->assertStringContainsString('SOP', NaraFitur::jawab($store, 'Lihat daftar file Drive')['teks']);
        $this->assertStringContainsString('SOP', NaraFitur::jawab($store, 'Cari file Drive SOP')['teks']);
        $this->assertStringContainsString('Isi SOP toko', NaraFitur::jawab($store, 'Baca file Drive SOP')['teks']);
        $unduh = NaraFitur::jawab($store, 'Unduh file Drive SOP');
        $this->assertSame('/nara/drive/fileSOP12345/unduh', $unduh['meta']['aksi'][0]['url']);
        $this->get('/nara/drive/fileSOP12345/unduh')->assertOk()->assertSee('Isi SOP toko');
        $this->assertDatabaseHas('agent_logs', ['action' => 'drive:nara']);
    }
    public function test_buat_rename_pindah_hapus_wajib_persetujuan(): void {
        $store = $this->pemilik->store;
        foreach ([
            'Buat dokumen Drive bernama SOP Baru: Isi dokumen',
            'Buat spreadsheet Drive bernama Stok: Barang,Stok',
            'Buat presentasi Drive bernama Promo: Slide satu',
            'Buat teks Drive bernama Catatan: Halo',
        ] as $perintah) {
            $hasil = NaraFitur::jawab($store, $perintah);
            $this->assertSame('drive_buat', $hasil['meta']['aksi'][0]['jenis']);
            $sebelum = Http::recorded(fn ($r) => str_contains($r->url(), '/upload/drive/v3/files'))->count();
            $this->postJson('/nara/aksi', $hasil['meta']['aksi'][0])->assertOk();
            $this->assertSame($sebelum + 1, Http::recorded(fn ($r) => str_contains($r->url(), '/upload/drive/v3/files'))->count());
        }
        $rename = NaraFitur::jawab($store, 'Ubah nama file SOP jadi SOP Baru di Drive');
        $this->assertSame('drive_rename', $rename['meta']['aksi'][0]['jenis']);
        $this->postJson('/nara/aksi', $rename['meta']['aksi'][0])->assertOk();
        $pindah = NaraFitur::jawab($store, 'Pindah file SOP ke https://drive.google.com/drive/folders/foldertujuan123');
        $this->assertSame('drive_pindah', $pindah['meta']['aksi'][0]['jenis']);
        $this->postJson('/nara/aksi', $pindah['meta']['aksi'][0])->assertOk();
        $hapus = NaraFitur::jawab($store, 'Hapus file SOP di Drive');
        $this->assertSame('drive_hapus', $hapus['meta']['aksi'][0]['jenis']);
        $this->postJson('/nara/aksi', $hapus['meta']['aksi'][0])->assertOk();
        Http::assertSent(fn ($r) => $r->method() === 'PATCH' && ($r['trashed'] ?? false) === true);
    }
    public function test_upload_lampiran_chat_wajib_persetujuan(): void {
        Storage::fake('local');
        $res = $this->post('/nara/unggah', [
            'berkas' => [UploadedFile::fake()->createWithContent('stok.csv', "Barang,Stok\nSepatu,3")],
            'pesan' => 'Upload lampiran ini ke Drive',
        ])->assertOk();
        $aksi = collect($res->json('meta.aksi'))->firstWhere('jenis', 'drive_upload');
        $this->assertNotNull($aksi);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/upload/drive/v3/files'));
        $this->postJson('/nara/aksi', $aksi)->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), '/upload/drive/v3/files'));
    }
    public function test_ui_sambungan_hanya_status_hubungkan_google_sekali(): void {
        $this->get('/sambungan')->assertOk()
            ->assertSee('Hubungkan ulang Google')->assertSee('semua lewat chat Nara')
            ->assertSee('link siapa pun bisa edit berisiko')
            ->assertDontSee('Simpan folder tujuan')->assertDontSee('ID folder Drive, opsional');
    }
}
