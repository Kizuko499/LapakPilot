<?php
namespace App\Services\Agent\Tools;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;

/**
 * Tool audit_margin (gagasan MarginPilot).
 * Menghitung margin bersih tiap produk sesudah biaya platform, menandai
 * yang di bawah ambang Pagar, lalu menyusun usul harga baru sebagai
 * persetujuan. Harga TIDAK pernah berubah tanpa keputusan pemilik.
 */
class AuditMargin
{
    /** Margin bersih persen untuk satu produk pada harga tertentu. */
    public function marginPersen(Product $p, int $feePersen, ?int $harga = null): float
    {
        $harga ??= $p->price;
        if ($harga <= 0) {
            return 0.0;
        }
        $fee = $harga * $feePersen / 100;
        return ($harga - $fee - $p->cost_price) / $harga * 100;
    }

    /** Harga jual terkecil (kelipatan 500) yang memulihkan margin minimum. */
    public function hargaPemulih(Product $p, int $feePersen, int $minMargin): int
    {
        $penyebut = 1 - $feePersen / 100 - $minMargin / 100;
        if ($penyebut <= 0 || $p->cost_price <= 0) {
            return $p->price;
        }
        return (int) (ceil($p->cost_price / $penyebut / 500) * 500);
    }

    /**
     * Jalankan audit untuk semua produk aktif bermodal.
     * @return array<int, array{product:Product, margin:float, flagged:bool, approval:?Approval}>
     */
    public function audit(Store $store): array
    {
        $g = $store->guardrail;
        $fee = (int) ($g->platform_fee_percent ?? 6);
        $min = (int) ($g->min_margin_percent ?? 15);
        $hasil = [];
        $tertag = 0;
        foreach ($store->products()->where('is_active', true)->where('cost_price', '>', 0)->orderBy('name')->get() as $p) {
            $margin = $this->marginPersen($p, $fee);
            $flagged = $margin < $min;
            $approval = null;
            if ($flagged) {
                $tertag++;
                $baru = $this->hargaPemulih($p, $fee, $min);
                // Terjual berarti pesanan sah dibayar sampai selesai. Pesanan batal,
                // menunggu persetujuan, dan belum bayar tidak menaikkan kecepatan jual.
                $terjual30 = (int) Order::where('product_id', $p->id)
                    ->whereIn('status', \App\Support\StatusPesanan::OMZET_SAH)
                    ->where('created_at', '>=', now()->subDays(30))->sum('qty');
                $duplikat = Approval::where('type', 'margin')->where('status', 'pending')
                    ->where('payload->product_id', $p->id)->exists();
                if (!$duplikat && $baru > $p->price) {
                    $approval = Approval::create([
                        'store_id' => $store->id, 'conversation_id' => null, 'type' => 'margin',
                        'proposal' => 'Naikkan harga ' . $p->name . ' dari Rp' . number_format($p->price, 0, ',', '.')
                            . ' ke Rp' . number_format($baru, 0, ',', '.') . ' agar margin pulih ke ' . $min . '%.',
                        'reason' => 'Margin bersih ' . $p->name . ' hanya ' . number_format($margin, 1, ',', '.')
                            . '% sesudah biaya platform ' . $fee . '% (modal Rp' . number_format($p->cost_price, 0, ',', '.')
                            . '), di bawah ambang ' . $min . '%. Dampak perkiraan: +Rp'
                            . number_format(($baru - $p->price) * max($terjual30, 1), 0, ',', '.')
                            . ' per 30 hari pada kecepatan jual saat ini (' . $terjual30 . ' pcs).',
                        'payload' => ['product_id' => $p->id, 'old_price' => $p->price, 'new_price' => $baru,
                            'margin_now' => round($margin, 1), 'sold_30d' => $terjual30],
                    ]);
                }
            }
            $hasil[] = ['product' => $p, 'margin' => $margin, 'flagged' => $flagged, 'approval' => $approval];
        }
        AgentLog::create([
            'store_id' => $store->id, 'action' => 'tool:audit_margin',
            'context' => json_encode(['fee' => $fee, 'min_margin' => $min]),
            'reason' => 'Audit margin berkala: margin bersih dihitung dari harga jual, modal, dan biaya platform.',
            'result' => count($hasil) . ' produk diaudit, ' . $tertag . ' di bawah ambang.',
        ]);
        return $hasil;
    }
}
