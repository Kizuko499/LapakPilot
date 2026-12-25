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
        $semuaPesananAgen = Order::with('product')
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
            ->values();

        $pesananNego = $semuaPesananAgen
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

        $totalKatalogNego = (int) $pesananNego->sum('total_katalog');
        $hematPembeli = (int) $pesananNego->sum('hemat');

        return [
            'nego_berhasil' => $pesananNego->count(),
            'total_pesanan_agen' => $semuaPesananAgen->count(),
            'nego_berhasil_persen' => $semuaPesananAgen->isEmpty()
                ? 0.0
                : round(($pesananNego->count() / $semuaPesananAgen->count()) * 100, 1),
            'rata_rata_diskon_persen' => $pesananNego->isEmpty()
                ? 0.0
                : round((float) $pesananNego->avg('diskon_persen'), 1),
            'eskalasi' => $eskalasi,
            'eskalasi_menunggu' => $eskalasiMenunggu,
            'eskalasi_menunggu_persen' => $eskalasi > 0
                ? round(($eskalasiMenunggu / $eskalasi) * 100, 1)
                : 0.0,
            'hemat_pembeli' => $hematPembeli,
            'total_katalog_nego' => $totalKatalogNego,
            'hemat_pembeli_persen' => $totalKatalogNego > 0
                ? round(($hematPembeli / $totalKatalogNego) * 100, 1)
                : 0.0,
            'pesanan_nego_terbaru' => $pesananNego->take(8),
        ];
    }
}
