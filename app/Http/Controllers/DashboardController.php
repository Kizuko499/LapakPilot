<?php
namespace App\Http\Controllers;
use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Order;
use App\Models\Product;
class DashboardController extends Controller {
    public function index() {
        return view('dashboard', [
            'title' => 'Ringkasan',
            'produk' => Product::where('is_active', true)->count(),
            'pesanan' => Order::count(),
            'omzet' => (int) Order::sum('final_price'),
            // Daftar ala menu utama RuteAman: antrean keputusan, pesanan terbaru, stok kritis, aktivitas agen.
            'menunggu' => Approval::with('conversation.product')->where('status', 'pending')->latest()->take(5)->get(),
            'pesananTerbaru' => Order::with('product')->latest()->take(5)->get(),
            'stokKritis' => Product::where('is_active', true)->where('stock', '<=', 3)->orderBy('stock')->take(5)->get(),
            'jejak' => AgentLog::latest()->take(5)->get(),
        ]);
    }
}
