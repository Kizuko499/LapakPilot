<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\Order;
use App\Models\Store;
use App\Models\WeeklyDigest;
use Illuminate\Support\Carbon;

/**
 * Menyusun digest mingguan pemilik dari data nyata toko:
 * pesanan dan omzet 7 hari, porsi kerja agen, eskalasi, dan sisa antrean.
 */
class DigestService
{
    public function buat(Store $store, ?Carbon $hariAcuan = null): WeeklyDigest
    {
        $acuan = $hariAcuan ?? now();
        $mulai = $acuan->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $akhir = $mulai->copy()->addDays(7);

        $orders = Order::where('store_id', $store->id)
            ->where('created_at', '>=', $mulai)->where('created_at', '<', $akhir)->get();
        $omzet = (int) $orders->whereIn('status', \App\Support\StatusPesanan::OMZET_SAH)->sum('final_price');
        $olehAgen = $orders->where('source', 'agent')->count();
        $eskalasi = Approval::where('store_id', $store->id)
            ->where('created_at', '>=', $mulai)->where('created_at', '<', $akhir)->count();
        $menunggu = Approval::where('store_id', $store->id)->where('status', 'pending')->count();
        $terlaris = $orders->groupBy('product_id')->map->count()->sortDesc();
        $namaTerlaris = null;
        if ($terlaris->isNotEmpty()) {
            $namaTerlaris = \App\Models\Product::find($terlaris->keys()->first())?->name;
        }

        $rp = fn (int $n) => 'Rp' . number_format($n, 0, ',', '.');
        $ringkasan = "Minggu {$mulai->translatedFormat('d M')} sampai {$akhir->copy()->subDay()->translatedFormat('d M Y')}, "
            . "{$store->name} mencatat {$orders->count()} pesanan dengan omzet sah {$rp($omzet)}. "
            . ($orders->count() > 0
                ? "Agen membuat {$olehAgen} pesanan sendiri di dalam pagar, dan {$eskalasi} hal naik ke persetujuanmu. "
                : 'Belum ada pesanan minggu ini. ')
            . ($namaTerlaris ? "Produk terlaris: {$namaTerlaris}. " : '')
            . ($menunggu > 0
                ? "Masih ada {$menunggu} keputusan menunggu di Antrean Persetujuan."
                : 'Antrean Persetujuan bersih, tidak ada yang menunggu keputusanmu.');

        return WeeklyDigest::updateOrCreate(
            ['store_id' => $store->id, 'week_start' => $mulai->toDateString()],
            [
                'orders_count' => $orders->count(), 'revenue' => $omzet,
                'agent_orders' => $olehAgen, 'escalations' => $eskalasi,
                'pending_approvals' => $menunggu, 'top_product' => $namaTerlaris,
                'summary' => $ringkasan,
            ]
        );
    }
}
