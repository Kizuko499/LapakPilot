<?php
namespace App\Services\Agent\Tools;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
/**
 * Tool buat_pesanan. Satu satunya jalan agen membuat pesanan:
 * memeriksa izin pagar, batas nilai mandiri, dan stok sebelum menulis apa pun.
 */
class BuatPesanan {
    /** @return array{ok:bool, needs_approval:bool, order:?Order, total:int, reason:string} */
    public function buat(Store $store, Conversation $conv, Product $p, int $qty, int $unitPrice, string $source): array {
        $g = $store->guardrail;
        $total = $qty * $unitPrice;
        if (!$g->allow_orders) {
            return ['ok' => false, 'needs_approval' => true, 'order' => null, 'total' => $total,
                'reason' => 'Pagar toko mematikan izin agen membuat pesanan sendiri.'];
        }
        if ($total > $g->auto_order_limit) {
            return ['ok' => false, 'needs_approval' => true, 'order' => null, 'total' => $total,
                'reason' => 'Nilai pesanan Rp' . number_format($total, 0, ',', '.') . ' melewati batas mandiri Rp' . number_format($g->auto_order_limit, 0, ',', '.') . '.'];
        }
        return $this->tulis($store, $conv, $p, $qty, $unitPrice, $source, $total, (! empty($g->deal_approval) || ! empty($g->reply_approval)));
    }
    /** Jalur sesudah pemilik menyetujui di Antrean Persetujuan: batas mandiri tidak lagi menghalangi, stok tetap diperiksa. */
    public function buatDisetujui(Store $store, Conversation $conv, Product $p, int $qty, int $unitPrice, string $source): array {
        return $this->tulis($store, $conv, $p, $qty, $unitPrice, $source, $qty * $unitPrice);
    }
    private function tulis(Store $store, Conversation $conv, Product $p, int $qty, int $unitPrice, string $source, int $total, bool $menungguPersetujuan = false): array {
        if ($p->stock < $qty) {
            return ['ok' => false, 'needs_approval' => false, 'order' => null, 'total' => $total,
                'reason' => 'Stok ' . $p->name . ' tidak cukup (sisa ' . $p->stock . ').'];
        }
        $order = Order::create([
            'store_id' => $store->id, 'user_id' => $conv->user_id, 'conversation_id' => $conv->id, 'product_id' => $p->id,
            'buyer_name' => $conv->buyer_name, 'qty' => $qty, 'final_price' => $total,
            'source' => $source, 'status' => $menungguPersetujuan ? 'waiting_approval' : 'created',
            'deal_expires_at' => now()->addHours(24),
        ]);
        $p->decrement('stock', $qty);
        $p->increment('sold_count', $qty);
        return ['ok' => true, 'needs_approval' => $menungguPersetujuan, 'waiting_approval' => $menungguPersetujuan,
            'order' => $order, 'total' => $total,
            'reason' => $menungguPersetujuan
                ? 'Deal dibuat sebagai pesanan #' . $order->id . ' menunggu persetujuan toko, stok ' . $p->name . ' ditahan ' . $qty . '.'
                : 'Pesanan #' . $order->id . ' dibuat, stok ' . $p->name . ' berkurang ' . $qty . '.'];
    }
}
