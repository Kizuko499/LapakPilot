<?php
namespace App\Support;
use App\Models\Message;
use App\Models\Order;
/** Deal nego belum checkout lewat 24 jam: batal, stok kembali, harga katalog lagi. Dicek saat halaman dibuka. */
class DealKedaluwarsa {
    public static function cek(?int $userId = null, ?int $conversationId = null): int {
        $q = Order::with(['product', 'store'])->whereIn('status', ['created', 'waiting_approval'])
            ->whereNotNull('deal_expires_at')->whereNull('deal_checkout_at')
            ->where('deal_expires_at', '<=', now());
        if ($userId) $q->where('user_id', $userId);
        if ($conversationId) $q->where('conversation_id', $conversationId);
        $n = 0;
        foreach ($q->get() as $o) {
            $o->update(['status' => 'cancelled']);
            if ($o->product) { $o->product->increment('stock', $o->qty); $o->product->decrement('sold_count', $o->qty); }
            \App\Models\Approval::whereIn('type', ['deal_approval', 'agent_reply'])->where('status', 'pending')
                ->where('conversation_id', $o->conversation_id)->get()
                ->filter(fn ($a) => ($a->payload['order_id'] ?? null) == $o->id)
                ->each(fn ($a) => $a->update(['status' => 'rejected', 'decided_by' => 'Sistem', 'decided_at' => now()]));
            if ($o->conversation_id) Message::create(['conversation_id' => $o->conversation_id, 'sender' => 'system',
                'body' => 'Harga deal pesanan #' . $o->id . ' sudah lewat 24 jam dan belum checkout, jadi dealnya kedaluwarsa, pesanan dibatalkan, stok dikembalikan, dan harganya kembali normal Rp'
                    . number_format($o->product->price ?? 0, 0, ',', '.') . '. Kalau masih mau, kita nego lagi ya, Kak.']);
            $n++;
        }
        return $n;
    }
}
