<?php
namespace App\Support;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
/** Deal nego belum checkout lewat 24 jam: batal, stok kembali, harga katalog lagi. Dicek saat halaman dibuka. */
class DealKedaluwarsa {
    public static function cek(?int $userId = null, ?int $conversationId = null): int {
        $q = Order::whereIn('status', ['created', 'waiting_approval'])
            ->whereNotNull('deal_expires_at')->whereNull('deal_checkout_at')
            ->where('deal_expires_at', '<=', now());
        if ($userId) $q->where('user_id', $userId);
        if ($conversationId) $q->where('conversation_id', $conversationId);
        $n = 0;
        foreach ($q->pluck('id') as $orderId) {
            // Klaim atomik per pesanan: dua halaman dibuka bersamaan hanya
            // satu yang membatalkan dan mengembalikan stok.
            $batal = DB::transaction(function () use ($orderId) {
                $o = Order::whereKey($orderId)->lockForUpdate()->first();
                if (! $o || ! in_array($o->status, ['created', 'waiting_approval'], true)
                    || $o->deal_checkout_at || ! $o->deal_expires_at || $o->deal_expires_at->isFuture()) {
                    return null;
                }
                $o->update(['status' => 'cancelled']);
                \App\Support\KuponPromo::pulihkanKuota($o);
                $produk = $o->product_id ? Product::whereKey($o->product_id)->lockForUpdate()->first() : null;
                if ($produk) {
                    $produk->increment('stock', $o->qty);
                    $produk->decrement('sold_count', min($o->qty, max(0, $produk->sold_count)));
                    $o->setRelation('product', $produk);
                }
                return $o;
            });
            if (! $batal) continue;
            \App\Models\Approval::whereIn('type', ['deal_approval', 'agent_reply'])->where('status', 'pending')
                ->where('conversation_id', $batal->conversation_id)->get()
                ->filter(fn ($a) => ($a->payload['order_id'] ?? null) == $batal->id)
                ->each(fn ($a) => $a->update(['status' => 'rejected', 'decided_by' => 'Sistem', 'decided_at' => now()]));
            if ($batal->conversation_id) Message::create(['conversation_id' => $batal->conversation_id, 'sender' => 'system',
                'body' => 'Harga deal pesanan #' . $batal->id . ' sudah lewat 24 jam dan belum checkout, jadi dealnya kedaluwarsa, pesanan dibatalkan, stok dikembalikan, dan harganya kembali normal Rp'
                    . number_format($batal->product->price ?? 0, 0, ',', '.') . '. Kalau masih mau, kita nego lagi ya, Kak.']);
            $n++;
        }
        // QRIS manual belum dibayar atau bukti ditolak lewat 24 jam sejak
        // checkout: batal, stok dan kuota kembali, kode unik bebas lagi.
        $qris = Order::where('status', 'created')->where('payment_method', 'qris_manual')
            ->whereIn('payment_status', ['menunggu_bayar', 'ditolak'])
            ->whereNotNull('deal_checkout_at')
            ->where('deal_checkout_at', '<=', now()->subHours(24));
        if ($userId) $qris->where('user_id', $userId);
        if ($conversationId) $qris->where('conversation_id', $conversationId);
        foreach ($qris->pluck('id') as $orderId) {
            $batal = DB::transaction(function () use ($orderId) {
                $o = Order::whereKey($orderId)->lockForUpdate()->first();
                if (! $o || $o->status !== 'created' || $o->payment_method !== 'qris_manual'
                    || ! in_array($o->payment_status, ['menunggu_bayar', 'ditolak'], true)
                    || ! $o->deal_checkout_at || $o->deal_checkout_at->gt(now()->subHours(24))) {
                    return null;
                }
                $o->update(['status' => 'cancelled']);
                \App\Support\KuponPromo::pulihkanKuota($o);
                $produk = $o->product_id ? Product::whereKey($o->product_id)->lockForUpdate()->first() : null;
                if ($produk) {
                    $produk->increment('stock', $o->qty);
                    $produk->decrement('sold_count', min($o->qty, max(0, $produk->sold_count)));
                }
                return $o;
            });
            if ($batal) $n++;
        }
        return $n;
    }
}
