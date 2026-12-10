<?php

namespace Tests\Feature;

use App\Models\Guardrail;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTokoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function dataDaftar(array $timpa = []): array
    {
        return $timpa + [
            'role' => 'pengusaha',
            'name' => 'Sari Wulandari',
            'email' => 'sari@tokoayu.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'store_name' => 'Toko Ayu',
            'city' => 'Yogyakarta',
        ];
    }

    public function test_daftar_membuat_akun_toko_dan_pagar_bawaan(): void
    {
        $this->post('/daftar', $this->dataDaftar())->assertRedirect('/konsol');
        $user = User::where('email', 'sari@tokoayu.id')->firstOrFail();
        $this->assertSame('Toko Ayu', $user->store->name);
        $pagar = Guardrail::where('store_id', $user->store_id)->firstOrFail();
        $this->assertSame(20, $pagar->max_discount_percent);
        $this->assertSame(500000, $pagar->auto_order_limit);
        $this->assertFalse($pagar->allow_refund_approval);
        // Konsol langsung menampilkan toko baru yang masih kosong, bukan data demo.
        $this->actingAs($user)->get('/konsol')->assertOk()
            ->assertSee('Toko Ayu')
            ->assertDontSee('Rp13.613.000');
        $this->actingAs($user)->get('/pagar')->assertOk()->assertSee('Rp500.000');
    }

    public function test_daftar_ditolak_bila_email_ganda_atau_sandi_pendek(): void
    {
        $this->post('/daftar', $this->dataDaftar());
        auth()->logout();
        $this->post('/daftar', $this->dataDaftar())->assertSessionHasErrors('email');
        $this->post('/daftar', $this->dataDaftar([
            'email' => 'lain@toko.id', 'password' => 'abc', 'password_confirmation' => 'abc',
        ]))->assertSessionHasErrors('password');
        $this->assertSame(1, User::count());
    }

    public function test_masuk_dan_keluar(): void
    {
        $this->post('/daftar', $this->dataDaftar());
        auth()->logout();
        $this->post('/masuk', ['email' => 'sari@tokoayu.id', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/masuk', ['email' => 'sari@tokoayu.id', 'password' => 'rahasia123'])->assertRedirect('/konsol');
        $this->assertAuthenticated();
        $this->post('/keluar')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_pemilik_tidak_melihat_dan_tidak_mengubah_data_toko_lain(): void
    {
        $this->post('/daftar', $this->dataDaftar());
        $user = User::where('email', 'sari@tokoayu.id')->firstOrFail();
        $produkDemo = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $this->actingAs($user)->get('/katalog')->assertOk()->assertDontSee('Sepatu Runner X');
        $this->actingAs($user)->get('/katalog/' . $produkDemo->id . '/ubah')->assertNotFound();
        $this->actingAs($user)->get('/persetujuan')->assertOk();
        $this->actingAs($user)->post('/demo/reset');
        // Reset oleh pemilik toko terdaftar tidak boleh menghapus data demo maupun tokonya.
        $this->assertDatabaseHas('stores', ['name' => 'Toko Ayu']);
        $this->assertDatabaseHas('products', ['name' => 'Sepatu Runner X']);
    }

    public function test_daftar_sebagai_pembeli_tanpa_toko(): void
    {
        $this->post('/daftar', [
            'role' => 'pembeli',
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/');
        $user = User::where('email', 'budi@contoh.id')->firstOrFail();
        $this->assertSame('pembeli', $user->role);
        $this->assertNull($user->store_id);
        $this->assertSame(4, Store::count());
        $this->assertSame('Budi Santoso', session('buyer_name'));
        // Halaman akun mengenali akun pembeli, bukan pemilik.
        $this->actingAs($user)->get('/toko/akun')->assertOk()
            ->assertSee('akun Pembeli')->assertSee('Mulai Belanja');
        // Masuk lagi sebagai pembeli mendarat di etalase, bukan konsol.
        auth()->logout();
        $this->post('/masuk', ['email' => 'budi@contoh.id', 'password' => 'rahasia123'])->assertRedirect('/');
        // Pengusaha tanpa mengisi nama toko tetap ditolak.
        auth()->logout();
        $this->post('/daftar', [
            'role' => 'pengusaha', 'name' => 'X', 'email' => 'x@contoh.id',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('store_name');
    }

    public function test_tamu_tetap_melihat_demo_dan_bagian_pemilik_di_akun(): void
    {
        $this->get('/konsol')->assertOk()->assertSee('KicksHub Semarang')->assertSee('Rp13.613.000');
        $this->get('/masuk')->assertOk()->assertSee('Masuk ke LapakPilot');
        $this->get('/daftar')->assertOk()->assertSee('Daftar akun LapakPilot')->assertSee('Pengusaha')->assertSee('Pembeli');
        $this->get('/toko/akun')->assertOk()->assertSee('Untuk pemilik toko')->assertSee('Daftar Toko');
        $this->assertSame(0, User::count());
        $this->assertSame(4, Store::count());
    }
}
