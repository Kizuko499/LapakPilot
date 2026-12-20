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
        $this->get('/pesanan')->assertOk()
            ->assertSee('Status Pesanan')
            ->assertSee('Order ID #'.$order->id)
            ->assertSee($order->buyer_name)
            ->assertSee('Dikemas')
            ->assertSee('50%')
            ->assertSee('Pesanan sedang dikemas')
            ->assertSee('Tandai Dikirim');
        $this->get('/konsol')->assertOk()->assertSee('Status Pesanan')->assertSee('Order ID #');
    }
}
