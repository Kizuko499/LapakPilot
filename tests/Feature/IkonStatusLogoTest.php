<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IkonStatusLogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_ikon_status_mengganti_angka_di_kartu_penjual_dan_detail_pembeli(): void
    {
        $this->seed();
        $toko = Store::first();
        $order = Order::where('store_id', $toko->id)->latest()->first();
        $order->update(['status' => 'packed']);

        $this->post('/konsol/login/demo')->assertRedirect('/konsol');
        // Kartu Status Pesanan di Ringkasan: lima ikon, keadaan mengikuti status asli.
        $this->get('/konsol')->assertOk()
            ->assertSee('data-ikon-status="created" data-keadaan-status="lewat"', false)
            ->assertSee('data-ikon-status="paid" data-keadaan-status="lewat"', false)
            ->assertSee('data-ikon-status="packed" data-keadaan-status="aktif"', false)
            ->assertSee('data-ikon-status="shipped" data-keadaan-status="mendatang"', false)
            ->assertSee('data-ikon-status="done" data-keadaan-status="mendatang"', false)
            ->assertSee('aria-label="Logo LapakPilot"', false);
        // Kartu ringkas di daftar Pesanan memakai ikon status saat ini.
        $this->get('/pesanan')->assertOk()
            ->assertSee('data-ikon-status="packed" data-keadaan-status="aktif"', false);
    }

    public function test_ikon_status_di_daftar_dan_detail_pesanan_pembeli(): void
    {
        $this->seed();
        $order = Order::where('buyer_name', 'Rani')->latest()->first();
        $order->update(['status' => 'shipped']);

        $this->post('/toko/masuk/demo')->assertRedirect('/');
        $this->get('/toko/pesanan')->assertOk()
            ->assertSee('data-ikon-status="shipped" data-keadaan-status="aktif"', false);
        $this->get('/toko/pesanan/'.$order->id)->assertOk()
            ->assertSee('data-ikon-status="packed" data-keadaan-status="lewat"', false)
            ->assertSee('data-ikon-status="shipped" data-keadaan-status="aktif"', false)
            ->assertSee('data-ikon-status="done" data-keadaan-status="mendatang"', false);
    }

    public function test_favicon_vektor_warna_palet_tanpa_base64(): void
    {
        $favicon = file_get_contents(public_path('favicon.svg'));
        $this->assertStringContainsString('#1E40AF', $favicon);
        $this->assertStringContainsString('#7DD3FC', $favicon);
        $this->assertStringNotContainsString('base64', $favicon);

        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $ikon = collect($manifest['icons'] ?? [])->keyBy('src');
        foreach (['/icons/icon-192.png' => '192x192', '/icons/icon-512.png' => '512x512',
            '/icons/icon-maskable-192.png' => '192x192', '/icons/icon-maskable-512.png' => '512x512'] as $src => $ukuran) {
            $this->assertSame($ukuran, $ikon[$src]['sizes'] ?? null, $src);
            $this->assertFileExists(public_path(ltrim($src, '/')));
        }
        $this->assertSame('maskable', $ikon['/icons/icon-maskable-512.png']['purpose'] ?? null);

        $logo = file_get_contents(resource_path('views/partials/logo.blade.php'));
        $this->assertStringNotContainsString('base64', $logo);
    }
}
