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
        $terjual30 = Order::where('product_id', $p->id)->where('created_at', '>=', now()->subDays(30))->sum('qty');
        $perHari = max($terjual30 / 30, 0.1);
        $qty = (int) max(10, (int) ceil($perHari * 14));
        $duplikat = Approval::where('type', 'restock')->where('status', 'pending')
            ->where('payload->product_id', $p->id)->exists();
        if ($duplikat) {
            return ['created' => false, 'approval' => null, 'qty' => $qty,
                'reason' => 'Usul pesan ulang ' . $p->name . ' sudah menunggu keputusan pemilik.'];
        }
        $approval = Approval::create([
            'store_id' => $store->id, 'conversation_id' => null, 'type' => 'restock',
            'proposal' => 'Pesan ulang ' . $p->name . ' sebanyak ' . $qty . ' pcs ke pemasok.',
            'reason' => 'Stok tinggal ' . $p->stock . ' pcs dan terjual ' . $terjual30 . ' pcs dalam 30 hari terakhir (sekitar ' . number_format($perHari, 1, ',', '.') . ' pcs per hari). Usul ' . $qty . ' pcs untuk cadangan 14 hari.',
            'payload' => ['product_id' => $p->id, 'suggested_qty' => $qty, 'sold_30d' => (int) $terjual30],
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
