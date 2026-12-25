<?php
namespace App\Http\Controllers;
use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Services\Agent\StatistikAgen;
use Illuminate\Http\Request;
class DashboardController extends Controller {
    public function index(Request $request) {
        // Chip filter ala daftar transaksi marketplace: semua, oleh agen, selesai, dibatalkan.
        $filter = (string) $request->query('filter', 'semua');
        $toko = $this->tokoAktif();
        $q = Order::with('product')->where('store_id', $toko->id)->latest();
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
            'toko' => $toko,
            'produk' => Product::where('store_id', $toko->id)->where('is_active', true)->count(),
            'pesanan' => Order::where('store_id', $toko->id)->count(),
            'omzet' => (int) Order::where('store_id', $toko->id)->whereIn('status', \App\Support\StatusPesanan::OMZET_SAH)->sum('final_price'),
            // Daftar ala menu utama RuteAman: antrean keputusan, pesanan terbaru, stok kritis, aktivitas agen.
            'menunggu' => Approval::with('conversation.product')->where('store_id', $toko->id)->where('status', 'pending')->latest()->take(5)->get(),
            'menungguCount' => Approval::where('store_id', $toko->id)->where('status', 'pending')->count(),
            'pesananTerbaru' => $q->take(5)->get(),
            'pesananPanel' => Order::with('product')->where('store_id', $toko->id)->latest('id')->take(20)->get(),
            'filter' => $filter,
            'stokKritis' => Product::where('store_id', $toko->id)->where('is_active', true)->where('stock', '<=', 3)->orderBy('stock')->take(5)->get(),
            'stokKritisCount' => Product::where('store_id', $toko->id)->where('is_active', true)->where('stock', '<=', 3)->count(),
            'jejak' => AgentLog::where('store_id', $toko->id)->latest()->take(5)->get(),
            'statistikAgen' => app(StatistikAgen::class)->untukToko($toko),
            'agenAktif' => \App\Support\BatasanNara::ringkasan($toko)['boleh_chat'],
            'statusNara' => \App\Support\BatasanNara::ringkasan($toko)['status'],
            'labelJamNara' => \App\Support\BatasanNara::ringkasan($toko)['label_jam'],
        ]);
    }
}
