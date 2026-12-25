<?php

namespace Tests\Feature;

use App\Models\AgentLog;
use App\Models\IzinStafToko;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Staf RBAC nyata: undangan sekali pakai kedaluwarsa hash tersimpan,
 * staf masuk akun sendiri ke toko itu saja, izin per menu ditegakkan
 * server, area sensitif hanya Admin eksplisit, cabut akses seketika,
 * audit label manusia siapa melakukan.
 */
class StafRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function pemilik(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    /** Undang lewat HTTP sebagai pemilik, kembalikan token mentah dari tautan sekali tampil. */
    private function undang(string $email, string $peran, array $izin = []): string
    {
        $respons = $this->actingAs($this->pemilik())
            ->post('/optimasi/staf', ['email' => $email, 'peran' => $peran, 'izin' => $izin]);
        $respons->assertRedirect();
        $tautan = session('undangan_staf');
        $this->assertNotEmpty($tautan, 'tautan undangan harus ditampilkan sekali ke pengundang');
        return basename(parse_url($tautan, PHP_URL_PATH));
    }

    private function terima(string $token, string $nama = 'Staf Uji'): User
    {
        $this->post('/keluar');
        $this->get('/staf/undangan/' . $token)->assertOk()->assertSee('Undangan staf');
        $this->post('/staf/undangan/' . $token, [
            'name' => $nama, 'password' => 'rahasia12345', 'password_confirmation' => 'rahasia12345',
        ])->assertRedirect('/konsol');
        return User::where('role', 'staff')->latest('id')->firstOrFail();
    }

    private function buatStaf(string $email, string $peran, array $izin = []): User
    {
        return $this->terima($this->undang($email, $peran, $izin));
    }

    public function test_undangan_hash_tersimpan_sekali_pakai_dan_kedaluwarsa(): void
    {
        $token = $this->undang('kasir@contoh.id', 'kasir');
        $baris = IzinStafToko::where('email', 'kasir@contoh.id')->firstOrFail();
        $this->assertSame(hash('sha256', $token), $baris->token_hash);
        $this->assertStringNotContainsString($token, json_encode($baris->getAttributes()));
        $this->assertTrue($baris->token_kedaluwarsa_at->isFuture());
        $this->assertNull($baris->user_id);
        $this->assertStringContainsString('Menunggu diterima', $baris->statusLabel());

        $staf = $this->terima($token);
        $this->assertSame('staff', $staf->role);
        $this->assertSame($this->pemilik()->store_id, $staf->store_id);
        $baris->refresh();
        $this->assertSame($staf->id, $baris->user_id);
        $this->assertNull($baris->token_hash);
        $this->assertSame('Aktif', $baris->statusLabel());

        // Token yang sama tidak bisa dipakai kedua kali.
        $this->post('/keluar');
        $this->get('/staf/undangan/' . $token)->assertOk()->assertSee('Undangan tidak berlaku');

        // Undangan kedaluwarsa ditolak dan bisa dikirim ulang.
        $token2 = $this->undang('telat@contoh.id', 'chat');
        IzinStafToko::where('email', 'telat@contoh.id')
            ->update(['token_kedaluwarsa_at' => now()->subHour()]);
        $this->post('/keluar');
        $this->get('/staf/undangan/' . $token2)->assertOk()->assertSee('Undangan tidak berlaku');
        $baris2 = IzinStafToko::where('email', 'telat@contoh.id')->firstOrFail();
        $this->assertStringContainsString('kedaluwarsa', $baris2->statusLabel());
        $this->actingAs($this->pemilik())
            ->post('/optimasi/staf/' . $baris2->id . '/kirim-ulang')->assertRedirect();
        $tokenBaru = basename(parse_url(session('undangan_staf'), PHP_URL_PATH));
        $this->assertNotSame($token2, $tokenBaru);
        $this->terima($tokenBaru, 'Staf Telat');
    }

    public function test_matriks_peran_ditegakkan_server(): void
    {
        $kasir = $this->buatStaf('kasir@contoh.id', 'kasir');
        $this->actingAs($kasir)->get('/konsol')->assertOk();
        $this->actingAs($kasir)->get('/pesanan')->assertOk();
        $this->actingAs($kasir)->get('/kotak-masuk')->assertOk();
        $this->actingAs($kasir)->get('/persetujuan')->assertOk();
        $this->actingAs($kasir)->get('/katalog')->assertForbidden();
        $this->actingAs($kasir)->get('/kupon')->assertForbidden();
        $this->actingAs($kasir)->get('/catatan')->assertForbidden();
        $this->actingAs($kasir)->get('/rekap')->assertForbidden();
        $this->actingAs($kasir)->get('/optimasi')->assertForbidden();

        $katalog = $this->buatStaf('katalog@contoh.id', 'katalog');
        $this->actingAs($katalog)->get('/katalog')->assertOk();
        $this->actingAs($katalog)->get('/kupon')->assertOk();
        $this->actingAs($katalog)->get('/catatan')->assertOk();
        $this->actingAs($katalog)->get('/pesanan')->assertForbidden();
        $this->actingAs($katalog)->get('/kotak-masuk')->assertForbidden();

        $chat = $this->buatStaf('chat@contoh.id', 'chat');
        $this->actingAs($chat)->get('/kotak-masuk')->assertOk();
        $this->actingAs($chat)->get('/pesanan')->assertForbidden();
        $this->actingAs($chat)->get('/persetujuan')->assertForbidden();

        $lihat = $this->buatStaf('lihat@contoh.id', 'lihat');
        $this->actingAs($lihat)->get('/pesanan')->assertOk();
        $this->actingAs($lihat)->get('/katalog')->assertOk();
        $this->actingAs($lihat)->get('/rekap-optimasi?tab=ringkasan')->assertOk();
        $produk = Product::where('store_id', $lihat->store_id)->firstOrFail();
        $this->actingAs($lihat)->post('/katalog/' . $produk->id . '/inline',
            ['field' => 'stock', 'value' => 99])->assertForbidden();
        $this->actingAs($lihat)->post('/catatan', ['judul' => 'Coba'])->assertForbidden();
        $this->actingAs($lihat)->get('/sambungan')->assertForbidden();
        $this->actingAs($lihat)->get('/pengaturan-nara')->assertForbidden();
    }

    public function test_area_sensitif_hanya_admin_eksplisit(): void
    {
        $kasir = $this->buatStaf('kasir@contoh.id', 'kasir',
            ['pesanan', 'katalog', 'kupon', 'catatan', 'kotak', 'persetujuan', 'ulasan', 'rekap', 'sambungan', 'pengaturan']);
        foreach (['/pengaturan-nara', '/pagar', '/sambungan', '/margin', '/statistik-agen', '/chat-agen'] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
        }
        $this->actingAs($kasir)->post('/pagar', [])->assertForbidden();
        $this->actingAs($kasir)->post('/profil-toko/qris', [])->assertForbidden();
        $this->actingAs($kasir)->post('/sambungan/whatsapp', [])->assertForbidden();
        $this->actingAs($kasir)->post('/optimasi/staf', ['email' => 'x@contoh.id', 'peran' => 'kasir'])->assertForbidden();
        $this->actingAs($kasir)->get('/optimasi/backup.json')->assertForbidden();
        $this->actingAs($kasir)->post('/demo/reset')->assertForbidden();
        $this->actingAs($kasir)->post('/nara/aksi', [])->assertForbidden();

        $admin = $this->buatStaf('admin@contoh.id', 'admin');
        $this->actingAs($admin)->get('/pengaturan-nara')->assertOk();
        $this->actingAs($admin)->get('/sambungan')->assertOk();
        $this->actingAs($admin)->get('/rekap-optimasi?tab=staf')->assertOk()->assertSee('Staf toko dan izin akses');
        // Admin bisa mengundang staf lain, pemilik tetap penuh.
        $this->actingAs($admin)->post('/optimasi/staf',
            ['email' => 'bawahan@contoh.id', 'peran' => 'lihat'])->assertRedirect();
        $this->assertNotEmpty(session('undangan_staf'));
        $this->actingAs($this->pemilik())->get('/pengaturan-nara')->assertOk();
        $this->actingAs($this->pemilik())->get('/rekap-optimasi?tab=staf')->assertOk()
            ->assertSee('Staf toko dan izin akses')->assertSee('admin@contoh.id');
    }

    public function test_lantai_modal_tidak_tampil_ke_staf_katalog(): void
    {
        $produk = Product::where('store_id', $this->pemilik()->store_id)
            ->whereNotNull('floor_price')->firstOrFail();
        $lantai = (string) $produk->floor_price;
        $katalog = $this->buatStaf('katalog@contoh.id', 'katalog');
        $this->actingAs($katalog)->get('/katalog')->assertOk()
            ->assertDontSee('data-inline="floor_price"', false);
        $this->actingAs($katalog)->get('/katalog/' . $produk->id . '/ubah')->assertOk()
            ->assertDontSee('name="floor_price"', false)
            ->assertDontSee('name="cost_price"', false);
        $this->actingAs($katalog)->postJson('/katalog/' . $produk->id . '/inline',
            ['field' => 'floor_price', 'value' => 1000])->assertForbidden();
        $ekspor = $this->actingAs($katalog)->get('/katalog/ekspor.csv')->assertOk()->getContent();
        $this->assertStringNotContainsString($lantai, $ekspor);
        // Ubah harga di bawah batas aman ditolak tanpa membuka angkanya.
        $this->actingAs($katalog)->postJson('/katalog/' . $produk->id . '/inline',
            ['field' => 'price', 'value' => 1000])->assertStatus(422)
            ->assertDontSee($lantai);
        $this->assertSame((int) $lantai, (int) $produk->fresh()->floor_price);
    }

    public function test_idor_toko_lain_ditolak_dan_pembeli_tidak_berubah(): void
    {
        $kasir = $this->buatStaf('kasir@contoh.id', 'kasir');
        $pesananLain = Order::where('store_id', '!=', $kasir->store_id)->first();
        if ($pesananLain) {
            $this->actingAs($kasir)->get('/pesanan/' . $pesananLain->id . '/detail')
                ->assertNotFound();
            $this->actingAs($kasir)->post('/pesanan/' . $pesananLain->id . '/status',
                ['status' => 'packed'])->assertNotFound();
        }
        $produkLain = Product::where('store_id', '!=', $kasir->store_id)->firstOrFail();
        $katalog = $this->buatStaf('katalog@contoh.id', 'katalog');
        $this->actingAs($katalog)->get('/katalog/' . $produkLain->id . '/ubah')->assertNotFound();

        // Staf bukan pembeli: aksi belanja ditolak, pembeli demo tetap bisa belanja.
        $this->actingAs($kasir)->get('/toko/keranjang')->assertRedirect('/konsol');
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $this->actingAs($pembeli)->get('/toko/keranjang')->assertOk();
        $this->actingAs($pembeli)->get('/konsol')->assertRedirect('/konsol/login');
    }

    public function test_cabut_akses_seketika_dan_audit_label_manusia(): void
    {
        $kasir = $this->buatStaf('kasir@contoh.id', 'kasir');
        $this->actingAs($kasir)->get('/pesanan')->assertOk();
        // Aksi staf tercatat dengan nama dan peran manusia.
        $pesanan = Order::where('store_id', $kasir->store_id)->first();
        if ($pesanan) {
            $this->actingAs($kasir)->post('/pesanan/' . $pesanan->id . '/catatan',
                ['catatan' => 'Dicek kasir'])->assertRedirect();
            $log = AgentLog::where('action', 'staf:aksi')->latest('id')->first();
            $this->assertNotNull($log);
            $this->assertStringContainsString('Staf Uji', $log->reason);
            $this->assertStringContainsString('Kasir', $log->reason);
            $this->assertSame('Staf mengubah data toko', \App\Support\JejakAgen::label($log));
        }
        $baris = IzinStafToko::where('email', 'kasir@contoh.id')->firstOrFail();
        $this->actingAs($this->pemilik())
            ->post('/optimasi/staf/' . $baris->id . '/cabut')->assertRedirect();
        $this->actingAs($kasir->fresh())->get('/konsol')->assertRedirect('/konsol/login');
        $this->actingAs($kasir->fresh())->get('/pesanan')->assertRedirect('/konsol/login');
        // Login ulang staf yang dicabut ditolak di pintu konsol.
        $this->post('/keluar');
        $this->post('/konsol/login', ['email' => 'kasir@contoh.id', 'password' => 'rahasia12345'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(AgentLog::where('action', 'staf:dicabut')->exists());
        $this->assertTrue(AgentLog::where('action', 'staf:diundang')->exists());
        $this->assertTrue(AgentLog::where('action', 'staf:diterima')->exists());
    }

    public function test_staf_login_sendiri_dan_email_pemilik_tidak_bisa_diundang(): void
    {
        $this->actingAs($this->pemilik())->post('/optimasi/staf',
            ['email' => $this->pemilik()->email, 'peran' => 'admin'])
            ->assertSessionHas('gagal');
        $kasir = $this->buatStaf('kasir@contoh.id', 'kasir');
        $this->post('/keluar');
        $this->post('/konsol/login', ['email' => 'kasir@contoh.id', 'password' => 'rahasia12345'])
            ->assertRedirect('/konsol');
        $this->get('/konsol')->assertOk()->assertSee('Staf Kasir dan Pesanan');
        $this->assertTrue(Hash::check('rahasia12345', $kasir->fresh()->password));
    }
}
