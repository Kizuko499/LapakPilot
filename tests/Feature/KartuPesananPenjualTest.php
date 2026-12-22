<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KartuPesananPenjualTest extends TestCase
{
    use RefreshDatabase;

    public function test_kartu_status_pesanan_penjual_tampil_di_pesanan_dan_ringkasan(): void
    {
        $this->seed();
        $toko = Store::first();
        $order = Order::where('store_id', $toko->id)->latest()->first();
        $order->update(['status' => 'packed']);

        $this->post('/konsol/login/demo')->assertRedirect('/konsol');
        // Halaman Pesanan memakai kartu ringkas satu baris info penting,
        // linimasa penuh hanya di detail geser kanan dan Ringkasan.
        $this->get('/pesanan')->assertOk()
            ->assertSee('#'.$order->id)
            ->assertSee($order->buyer_name)
            ->assertSee('Dikemas')
            ->assertSee('50%')
            ->assertSee('Tandai Dikirim')
            ->assertSee('Detail pesanan #'.$order->id);
        $this->get('/pesanan/'.$order->id.'/detail')->assertOk()
            ->assertSee('Linimasa status pesanan');
        $this->get('/konsol')->assertOk()->assertSee('Status Pesanan')->assertSee('Order ID #');
    }
}
