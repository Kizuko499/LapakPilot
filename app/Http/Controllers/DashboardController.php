<?php
namespace App\Http\Controllers;
use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
class DashboardController extends Controller {
    public function index(Request $request) {
        // Chip filter ala daftar transaksi marketplace: semua, oleh agen, selesai, dibatalkan.
        $filter = (string) $request->query('filter', 'semua');
        $q = Order::with('product')->latest();
        if ($filter === 'agen') {
            $q->where('source', 'agent');
        } elseif ($filter === 'selesai') {
            $q->where('status', 'done');
        } elseif ($filter === 'batal') {
            $q->where('status', 'cancelled');
        } else {
            $filter = 'semua';
        }
        return view('dashboard', [
            'title' => 'Ringkasan',
            'toko' => Store::first(),
            'produk' => Product::where('is_active', true)->count(),
            'pesanan' => Order::count(),
            'omzet' => (int) Order::sum('final_price'),
            // Daftar ala menu utama RuteAman: antrean keputusan, pesanan terbaru, stok kritis, aktivitas agen.
            'menunggu' => Approval::with('conversation.product')->where('status', 'pending')->latest()->take(5)->get(),
            'menungguCount' => Approval::where('status', 'pending')->count(),
            'pesananTerbaru' => $q->take(5)->get(),
            'filter' => $filter,
            'stokKritis' => Product::where('is_active', true)->where('stock', '<=', 3)->orderBy('stock')->take(5)->get(),
            'stokKritisCount' => Product::where('is_active', true)->where('stock', '<=', 3)->count(),
            'jejak' => AgentLog::latest()->take(5)->get(),
        ]);
    }
}
