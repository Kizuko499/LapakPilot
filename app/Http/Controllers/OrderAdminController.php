<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Store;
use Illuminate\Http\Request;

class OrderAdminController extends Controller
{
    public const LABEL = \App\Support\StatusPesanan::LABEL;
    private const ALUR = \App\Support\StatusPesanan::ALUR;

    public function index(Request $request)
    {
        $store = $this->tokoAktif();
        $status = $request->query('status');
        $orders = $store->orders()->with('product')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()->paginate(10)->withQueryString();
        $hitung = $store->orders()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        return view('pesanan.index', ['title' => 'Pesanan', 'store' => $store, 'orders' => $orders,
            'status' => $status, 'hitung' => $hitung, 'label' => self::LABEL, 'alur' => self::ALUR]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $this->pastikanMilikToko($order);
        $data = $request->validate(['status' => ['required', 'in:created,paid,packed,shipped,done,cancelled']]);
        // Kunci baris dan cek ulang alur di dalam transaksi: klik ganda
        // batal tidak mengembalikan stok dan sold_count dua kali.
        $hasil = \Illuminate\Support\Facades\DB::transaction(function () use ($order, $data) {
            $o = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $o || $o->status === 'cancelled' || $o->status === 'done') return 'akhir';
            $idx = array_search($o->status, self::ALUR, true);
            $berikut = self::ALUR[$idx + 1] ?? null;
            if ($data['status'] !== 'cancelled' && $data['status'] !== $berikut) return $berikut;
            if ($data['status'] === 'cancelled' && $o->product_id) {
                $produk = \App\Models\Product::whereKey($o->product_id)->lockForUpdate()->first();
                if ($produk) {
                    $produk->increment('stock', $o->qty);
                    $produk->decrement('sold_count', min($o->qty, max(0, $produk->sold_count)));
                }
            }
            $o->update(['status' => $data['status']]);
            return 'ok';
        });
        if ($hasil === 'akhir') {
            return back()->with('sukses', 'Pesanan #' . $order->id . ' sudah berstatus akhir, tidak diubah.');
        }
        if ($hasil !== 'ok') {
            return back()->with('sukses', 'Status pesanan #' . $order->id . ' hanya bisa maju satu langkah ke ' . self::LABEL[$hasil] . ' atau dibatalkan.');
        }
        return back()->with('sukses', 'Pesanan #' . $order->id . ' sekarang ' . self::LABEL[$data['status']] . '.');
    }
}
