<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Store;
use Illuminate\Http\Request;

class OrderAdminController extends Controller
{
    public const LABEL = [
        'created' => 'Dibuat', 'paid' => 'Dibayar', 'packed' => 'Dikemas',
        'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan',
    ];
    private const ALUR = ['created', 'paid', 'packed', 'shipped', 'done'];

    public function index(Request $request)
    {
        $store = $this->tokoAktif();
        $status = $request->query('status');
        $orders = $store->orders()->with('product')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()->limit(100)->get();
        $hitung = $store->orders()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        return view('pesanan.index', ['store' => $store, 'orders' => $orders,
            'status' => $status, 'hitung' => $hitung, 'label' => self::LABEL, 'alur' => self::ALUR]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $this->pastikanMilikToko($order);
        $data = $request->validate(['status' => ['required', 'in:created,paid,packed,shipped,done,cancelled']]);
        if ($order->status === 'cancelled' || $order->status === 'done') {
            return back()->with('sukses', 'Pesanan #' . $order->id . ' sudah berstatus akhir, tidak diubah.');
        }
        $idx = array_search($order->status, self::ALUR, true);
        $berikut = self::ALUR[$idx + 1] ?? null;
        if ($data['status'] !== 'cancelled' && $data['status'] !== $berikut) {
            return back()->with('sukses', 'Status pesanan #' . $order->id . ' hanya bisa maju satu langkah ke ' . self::LABEL[$berikut] . ' atau dibatalkan.');
        }
        if ($data['status'] === 'cancelled' && $order->product) {
            $order->product->increment('stock', $order->qty);
        }
        $order->update(['status' => $data['status']]);
        return back()->with('sukses', 'Pesanan #' . $order->id . ' sekarang ' . self::LABEL[$data['status']] . '.');
    }
}
