<?php
namespace App\Http\Controllers;
use App\Models\Order;
use App\Models\Product;
class DashboardController extends Controller {
    public function index() {
        return view('dashboard', [
            'title' => 'Ringkasan',
            'produk' => Product::where('is_active', true)->count(),
            'pesanan' => Order::count(),
            'omzet' => (int) Order::sum('final_price'),
        ]);
    }
}
