<?php
namespace App\Services\Agent\Tools;
use App\Models\Guardrail;
use App\Models\Product;
/**
 * Satu satunya tempat angka negosiasi diputuskan. Murni kode server:
 * model bahasa TIDAK pernah menerima atau mengubah angka final dari tool ini.
 */
class HitungTawaran {
    /** @return array{decision:string, agent_price:int, effective_min:int, reason:string, proposal:?string} */
    public function hitung(Product $p, Guardrail $g, int $offer, int $round, ?int $lastAgentPrice, int $maksRonde = 3): array {
        $capMin = (int) round($p->price * (100 - $g->max_discount_percent) / 100, -3);
        $effMin = min($p->price, max($p->floor_price ?? $p->price, $capMin));
        if (!$p->negotiable) {
            if ($offer >= $p->price) {
                return ['decision' => 'accept', 'agent_price' => $p->price, 'effective_min' => $p->price,
                    'reason' => 'Produk harga pas dan tawaran mencapai harga katalog.', 'proposal' => null];
            }
            return ['decision' => 'counter', 'agent_price' => $p->price, 'effective_min' => $p->price,
                'reason' => 'Produk harga pas, negosiasi tidak diizinkan pagar.', 'proposal' => null];
        }
        // Counter lama tidak boleh menembus lantai terbaru pemilik.
        $asking = max($lastAgentPrice ?? $p->price, $effMin);
        if ($offer >= $asking) {
            return ['decision' => 'accept', 'agent_price' => $asking, 'effective_min' => $effMin,
                'reason' => 'Tawaran pembeli mencapai harga yang sedang ditawarkan agen.', 'proposal' => null];
        }
        if ($offer >= $effMin) {
            return ['decision' => 'accept', 'agent_price' => $offer, 'effective_min' => $effMin,
                'reason' => 'Tawaran masih di dalam pagar (di atas harga lantai efektif).', 'proposal' => null];
        }
        if ($round <= max(1, $maksRonde)) {
            $counter = max($effMin, (int) round($asking - ($asking - $effMin) * 0.45, -3));
            // Jangan membuka lantai efektif persis bila masih ada ruang turun.
            if ($counter <= $effMin && $asking > $effMin + 1000) $counter = $effMin + 1000;
            return ['decision' => 'counter', 'agent_price' => $counter, 'effective_min' => $effMin,
                'reason' => 'Tawaran di bawah lantai, agen turun satu langkah tetapi tidak melewati lantai.', 'proposal' => null];
        }
        return ['decision' => 'escalate', 'agent_price' => $effMin, 'effective_min' => $effMin,
            'reason' => 'Pembeli menekan di bawah harga lantai pada ronde ke-' . $round . ' melewati batas ' . max(1, $maksRonde) . ' ronde. Agen berhenti di lantai dan meminta keputusan pemilik.',
            'proposal' => 'Setujui harga lantai Rp' . number_format($effMin, 0, ',', '.') . ' + gratis ongkir untuk ' . $p->name . '.'];
    }
}
