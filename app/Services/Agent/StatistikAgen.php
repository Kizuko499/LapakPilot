<?php

namespace App\Services\Agent;

use App\Models\Approval;
use App\Models\Order;
use App\Models\Store;

/**
 * Statistik agen dari data transaksi dan antrean toko sendiri.
 *
 * Nego berhasil adalah pesanan agen atau pesanan chat yang sudah lanjut
 * (bukan menunggu persetujuan dan bukan batal) dengan harga nego di bawah
 * total katalog. Diskon kupon ditambahkan kembali ke harga final supaya
 * hemat yang dihitung hanya hemat negosiasi, bukan promo kupon.
 */
class StatistikAgen
{
    public function untukToko(Store $store): array
    {
        $pesananNego = Order::with('product')
            ->where('store_id', $store->id)
            ->whereIn('status', ['created', 'paid', 'packed', 'shipped', 'done'])
            ->where(function ($query) {
                $query->where('source', 'agent')->orWhereNotNull('conversation_id');
            })
            ->latest()
            ->get()
            ->map(function (Order $order) {
                $totalKatalog = (int) (($order->product?->price ?? 0) * max(1, (int) $order->qty));
                $hargaNego = (int) $order->final_price + (int) ($order->diskon_kupon ?? 0);
                $hemat = max(0, $totalKatalog - $hargaNego);

                return [
                    'order' => $order,
                    'total_katalog' => $totalKatalog,
                    'harga_nego' => $hargaNego,
                    'hemat' => $hemat,
                    'diskon_persen' => $totalKatalog > 0 ? ($hemat / $totalKatalog) * 100 : 0.0,
                ];
            })
            ->filter(fn (array $baris) => $baris['hemat'] > 0)
            ->values();

        $jenisEskalasi = ['below_floor', 'over_limit', 'deal_approval', 'refund', 'complaint'];
        $eskalasi = Approval::where('store_id', $store->id)
            ->whereIn('type', $jenisEskalasi)
            ->count();
        $eskalasiMenunggu = Approval::where('store_id', $store->id)
            ->whereIn('type', $jenisEskalasi)
            ->where('status', 'pending')
            ->count();

        return [
            'nego_berhasil' => $pesananNego->count(),
            'rata_rata_diskon_persen' => $pesananNego->isEmpty()
                ? 0.0
                : round((float) $pesananNego->avg('diskon_persen'), 1),
            'eskalasi' => $eskalasi,
            'eskalasi_menunggu' => $eskalasiMenunggu,
            'hemat_pembeli' => (int) $pesananNego->sum('hemat'),
            'pesanan_nego_terbaru' => $pesananNego->take(8),
        ];
    }
}
