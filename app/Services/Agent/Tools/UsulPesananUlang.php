<?php
namespace App\Services\Agent\Tools;
use App\Models\Approval;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
/**
 * Tool usul_pesanan_ulang. Menilai kecepatan jual 30 hari terakhir dan
 * menyusun usul jumlah pesan ulang. Keputusan akhir tetap pemilik (Antrean Persetujuan).
 */
class UsulPesananUlang {
    /** @return array{created:bool, approval:?Approval, reason:string, qty:int} */
    public function usul(Store $store, Product $p): array {
        // Terjual berarti pesanan sah dibayar sampai selesai. Pesanan batal,
        // menunggu persetujuan, dan belum bayar tidak menaikkan kecepatan jual.
        $terjual30 = Order::where('product_id', $p->id)
            ->whereIn('status', \App\Support\StatusPesanan::OMZET_SAH)
            ->where('created_at', '>=', now()->subDays(30))->sum('qty');
        $perHari = max($terjual30 / 30, 0.1);
        $qty = (int) max(10, (int) ceil($perHari * 14));
        $duplikat = Approval::where('type', 'restock')->where('status', 'pending')
            ->where('payload->product_id', $p->id)->exists();
        if ($duplikat) {
            return ['created' => false, 'approval' => null, 'qty' => $qty,
                'reason' => 'Usul pesan ulang ' . $p->name . ' sudah menunggu keputusan pemilik.'];
        }
        // Bandingkan pemasok (gagasan SourcingFlow): total biaya terkecil untuk jumlah
        // yang dibutuhkan, dengan MOQ tiap pemasok dihormati. Pilihan tetap diputuskan pemilik.
        $kandidat = $store->suppliers()->where('product_id', $p->id)->get()
            ->map(function ($s) use ($qty) {
                $orderQty = max($qty, (int) $s->moq);
                return ['supplier_id' => $s->id, 'name' => $s->name, 'unit_price' => (int) $s->unit_price,
                    'moq' => (int) $s->moq, 'lead_days' => (int) $s->lead_days,
                    'order_qty' => $orderQty, 'total' => $orderQty * (int) $s->unit_price];
            })->sortBy('total')->values();
        $terbaik = $kandidat->first();
        $payload = ['product_id' => $p->id, 'suggested_qty' => $qty, 'sold_30d' => (int) $terjual30];
        $usulKe = 'ke pemasok';
        $alasanPemasok = '';
        if ($terbaik) {
            $payload['supplier_id'] = $terbaik['supplier_id'];
            $payload['order_qty'] = $terbaik['order_qty'];
            $payload['unit_price'] = $terbaik['unit_price'];
            $payload['total_cost'] = $terbaik['total'];
            $payload['alternatives'] = $kandidat->all();
            $usulKe = 'ke ' . $terbaik['name'];
            $alasanPemasok = ' Pemasok termurah untuk kebutuhan ini: ' . $terbaik['name'] . ' (Rp'
                . number_format($terbaik['unit_price'], 0, ',', '.') . '/pcs, MOQ ' . $terbaik['moq']
                . ', kirim ' . $terbaik['lead_days'] . ' hari), total Rp' . number_format($terbaik['total'], 0, ',', '.')
                . ' untuk ' . $terbaik['order_qty'] . ' pcs.';
        }
        $approval = Approval::create([
            'store_id' => $store->id, 'conversation_id' => null, 'type' => 'restock',
            'proposal' => 'Pesan ulang ' . $p->name . ' sebanyak ' . ($terbaik['order_qty'] ?? $qty) . ' pcs ' . $usulKe . '.',
            'reason' => 'Stok tinggal ' . $p->stock . ' pcs dan terjual ' . $terjual30 . ' pcs dalam 30 hari terakhir (sekitar ' . number_format($perHari, 1, ',', '.') . ' pcs per hari). Usul ' . $qty . ' pcs untuk cadangan 14 hari.' . $alasanPemasok,
            'payload' => $payload,
        ]);
        return ['created' => true, 'approval' => $approval, 'qty' => $qty,
            'reason' => 'Usul pesan ulang ' . $p->name . ' ' . $qty . ' pcs dibuat.'];
    }
    /** Semua produk stok kritis yang belum punya usul menggantung. */
    public function sapuStokKritis(Store $store): array {
        $hasil = [];
        foreach ($store->products()->where('is_active', true)->where('stock', '<=', 3)->get() as $p) {
            $r = $this->usul($store, $p);
            if ($r['created']) $hasil[] = $r;
        }
        return $hasil;
    }
}
