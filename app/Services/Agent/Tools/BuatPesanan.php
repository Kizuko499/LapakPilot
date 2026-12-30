<?php
namespace App\Services\Agent\Tools;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
/**
 * Tool buat_pesanan. Satu satunya jalan agen membuat pesanan:
 * memeriksa izin pagar, batas nilai mandiri, dan stok sebelum menulis apa pun.
 * Stok dicek ulang pada baris terkunci di dalam transaksi, jadi dua deal
 * bersamaan tidak bisa membuat stok minus.
 */
class BuatPesanan {
    /** @return array{ok:bool, needs_approval:bool, order:?Order, total:int, reason:string} */
    public function buat(Store $store, Conversation $conv, Product $p, int $qty, int $unitPrice, string $source, ?array $kuponData = null): array {
        $g = $store->guardrail;
        $diskonKupon = max(0, min($qty * $unitPrice, (int) ($kuponData['diskon'] ?? 0)));
        $total = $qty * $unitPrice - $diskonKupon;
        if (! $g) {
            return ['ok' => false, 'needs_approval' => true, 'order' => null, 'total' => $total,
                'reason' => 'Pagar toko belum diatur, pesanan menunggu persetujuan pemilik.'];
        }
        if (!$g->allow_orders) {
            return ['ok' => false, 'needs_approval' => true, 'order' => null, 'total' => $total,
                'reason' => 'Pagar toko mematikan izin agen membuat pesanan sendiri.'];
        }
        $batasNominal = \App\Support\BatasanNara::dariToko($store)['batas_nominal_persetujuan'];
        $batasMandiri = min((int) $g->auto_order_limit, $batasNominal);
        if ($total > $batasMandiri) {
            return ['ok' => false, 'needs_approval' => true, 'order' => null, 'total' => $total,
                'reason' => 'Nilai pesanan Rp' . number_format($total, 0, ',', '.') . ' melewati batas nominal persetujuan Rp' . number_format($batasMandiri, 0, ',', '.') . '.'];
        }
        return $this->tulis($store, $conv, $p, $qty, $unitPrice, $source, $total, (! empty($g->deal_approval) || ! empty($g->reply_approval)), $kuponData);
    }
    /** Jalur sesudah pemilik menyetujui di Antrean Persetujuan: batas mandiri tidak lagi menghalangi, stok tetap diperiksa. */
    public function buatDisetujui(Store $store, Conversation $conv, Product $p, int $qty, int $unitPrice, string $source): array {
        return $this->tulis($store, $conv, $p, $qty, $unitPrice, $source, $qty * $unitPrice);
    }
    private function tulis(Store $store, Conversation $conv, Product $p, int $qty, int $unitPrice, string $source, int $total, bool $menungguPersetujuan = false, ?array $kuponData = null): array {
        return DB::transaction(function () use ($store, $conv, $p, $qty, $unitPrice, $source, $total, $menungguPersetujuan, $kuponData) {
            $produk = Product::whereKey($p->id)->where('store_id', $store->id)->lockForUpdate()->first();
            $dealAktif = Order::where('conversation_id', $conv->id)->where('product_id', $p->id)
                ->whereIn('status', ['created', 'waiting_approval'])->whereNull('deal_checkout_at')
                ->where(fn ($q) => $q->whereNull('deal_expires_at')->orWhere('deal_expires_at', '>', now()))
                ->lockForUpdate()->first();
            if ($dealAktif && (int) $dealAktif->qty === $qty && (int) $dealAktif->final_price === $total) {
                return ['ok' => true, 'needs_approval' => $dealAktif->status === 'waiting_approval',
                    'waiting_approval' => $dealAktif->status === 'waiting_approval', 'order' => $dealAktif,
                    'total' => (int) $dealAktif->final_price,
                    'reason' => 'Deal aktif #' . $dealAktif->id . ' sudah ada di chat ini, tidak dibuat dobel.'];
            }
            if ($dealAktif) {
                // Kesepakatan baru beda qty atau harga: deal lama batal,
                // stok dan kuota kembali, lalu deal baru dibuat di bawah.
                $dealAktif->update(['status' => 'cancelled']);
                \App\Support\KuponPromo::pulihkanKuota($dealAktif);
                if ($produk) {
                    $produk->increment('stock', $dealAktif->qty);
                    $produk->decrement('sold_count', min($dealAktif->qty, max(0, $produk->sold_count)));
                    $produk->refresh();
                }
            }
            if (! $produk || ! $produk->is_active || $produk->archived_at || ! $store->is_active || $produk->stock < $qty) {
                $sisa = $produk->stock ?? 0;
                return ['ok' => false, 'needs_approval' => false, 'order' => null, 'total' => $total,
                    'reason' => 'Stok ' . $p->name . ' tidak cukup (sisa ' . $sisa . ').'];
            }
            $kupon = $kuponData['kupon'] ?? null;
            $diskonKupon = $kupon ? max(0, min($qty * $unitPrice, (int) ($kuponData['diskon'] ?? 0))) : 0;
            if ($kupon && $diskonKupon > 0) {
                // Kunci dan cek ulang kupon di transaksi: aktif, masa
                // berlaku, kuota per pembeli. Balapan dua chat tidak bisa
                // melewati kuota per pembeli.
                $kuponSegar = \App\Models\Kupon::whereKey($kupon->id)->where('store_id', $store->id)
                    ->lockForUpdate()->first();
                $masihSah = $kuponSegar && $kuponSegar->aktif && ! $kuponSegar->kedaluwarsa()
                    && ! $kuponSegar->belumMulai()
                    && (($kuponSegar->kuota_per_pembeli ?? null) === null
                        || \App\Support\KuponPromo::pakaiOleh($kuponSegar, $conv->user_id) < (int) $kuponSegar->kuota_per_pembeli);
                if (! $masihSah) {
                    $kupon = null; $diskonKupon = 0; $total = $qty * $unitPrice;
                }
            }
            if ($kupon && $diskonKupon > 0) {
                // Kuota kupon counter dikonsumsi sekali saat deal terbentuk.
                $naik = \App\Models\Kupon::whereKey($kupon->id)->where('store_id', $store->id)
                    ->when($kupon->kuota_total !== null, fn ($q) => $q->where('terpakai_count', '<', $kupon->kuota_total))
                    ->increment('terpakai_count');
                if ($naik !== 1) { $kupon = null; $diskonKupon = 0; $total = $qty * $unitPrice; }
            }
            $order = Order::create([
                'store_id' => $store->id, 'user_id' => $conv->user_id, 'conversation_id' => $conv->id, 'product_id' => $produk->id,
                'buyer_name' => $conv->buyer_name, 'qty' => $qty, 'final_price' => $total,
                'source' => $source, 'status' => $menungguPersetujuan ? 'waiting_approval' : 'created',
                'deal_expires_at' => now()->addHours(24),
                'kupon_id' => $kupon?->id, 'kupon_kode' => $kupon?->kode, 'diskon_kupon' => $diskonKupon,
            ]);
            if ($kupon && $diskonKupon > 0) {
                \App\Models\KuponEvent::catat($kupon, 'pakai', $conv->user_id, $diskonKupon, $total, $order->id);
            }
            $produk->decrement('stock', $qty);
            $produk->increment('sold_count', $qty);
            return ['ok' => true, 'needs_approval' => $menungguPersetujuan, 'waiting_approval' => $menungguPersetujuan,
                'order' => $order, 'total' => $total,
                'reason' => $menungguPersetujuan
                    ? 'Deal dibuat sebagai pesanan #' . $order->id . ' menunggu persetujuan toko, stok ' . $produk->name . ' ditahan ' . $qty . '.'
                    : 'Pesanan #' . $order->id . ' dibuat, stok ' . $produk->name . ' berkurang ' . $qty . '.'];
        });
    }
}
