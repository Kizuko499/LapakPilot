<?php

namespace App\Support;

use App\Models\PengajuanRefund;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Satu definisi omzet bersih LapakPilot.
 *
 * Hanya pesanan dibayar sampai selesai dengan pembayaran nyata yang
 * dihitung. E-wallet dan Virtual Account masih simulasi demo, jadi
 * dikeluarkan dari omzet dan hanya boleh ditampilkan terpisah berlabel
 * demo. Refund yang sudah selesai manual mengurangi omzet pesanan.
 */
class OmzetSah
{
    public const KETERANGAN = 'Omzet bersih hanya pesanan dibayar sampai selesai dengan pembayaran nyata, dikurangi refund yang sudah selesai. Pembayaran demo e-wallet dan Virtual Account tidak dihitung.';

    public static function metodeDemo(?string $metode): bool
    {
        return str_starts_with((string) $metode, 'ewallet_')
            || str_starts_with((string) $metode, 'va_');
    }

    public static function pesananSah($order): bool
    {
        return StatusPesanan::omzetSah((string) $order->status)
            && ! self::metodeDemo($order->payment_method ?? null);
    }

    /** Saring query pesanan ke definisi omzet bersih. */
    public static function query(Builder $query): Builder
    {
        return $query->whereIn('orders.status', StatusPesanan::OMZET_SAH)
            ->where(function (Builder $q) {
                $q->whereNull('orders.payment_method')
                    ->orWhere(function (Builder $q) {
                        $q->where('orders.payment_method', 'not like', 'ewallet\_%')
                            ->where('orders.payment_method', 'not like', 'va\_%');
                    });
            });
    }

    /** Total omzet bersih dari query pesanan yang sudah dibatasi toko atau periode. */
    public static function totalQuery(Builder $query): int
    {
        $sah = self::query(clone $query);
        if (! Schema::hasTable('refund_requests')) {
            return (int) $sah->sum('orders.final_price');
        }

        return (int) $sah->selectRaw(
            'COALESCE(SUM(orders.final_price - COALESCE((SELECT SUM(refund_requests.nominal) FROM refund_requests WHERE refund_requests.order_id = orders.id AND refund_requests.status = ?), 0)), 0) AS omzet_bersih',
            ['selesai_manual']
        )->value('omzet_bersih');
    }

    /** @return array<int,int> total refund selesai per id pesanan */
    public static function refundSelesai(Collection $orders): array
    {
        $ids = $orders->pluck('id')->filter()->unique()->values();
        if ($ids->isEmpty() || ! Schema::hasTable('refund_requests')) return [];

        return PengajuanRefund::whereIn('order_id', $ids)
            ->where('status', 'selesai_manual')
            ->groupBy('order_id')
            ->selectRaw('order_id, COALESCE(SUM(nominal), 0) AS total')
            ->pluck('total', 'order_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /** Nilai omzet bersih satu pesanan, nol untuk demo atau status belum sah. */
    public static function nilai($order, ?array $refundSelesai = null): int
    {
        if (! self::pesananSah($order)) return 0;
        $refund = $refundSelesai[$order->id] ?? null;
        if ($refund === null && isset($order->refund_selesai_total)) {
            $refund = (int) $order->refund_selesai_total;
        }
        if ($refund === null) {
            $refund = self::refundSelesai(collect([$order]))[$order->id] ?? 0;
        }
        return (int) $order->final_price - (int) $refund;
    }

    /** Pesanan sah dari koleksi, demo dikeluarkan. */
    public static function saring(Collection $orders): Collection
    {
        return $orders->filter(fn ($o) => self::pesananSah($o))->values();
    }

    /** Total omzet bersih koleksi pesanan. */
    public static function total(Collection $orders): int
    {
        $sah = self::saring($orders);
        $refund = self::refundSelesai($sah);
        return (int) $sah->sum(fn ($o) => self::nilai($o, $refund));
    }

    /** Total pembayaran demo terpisah, hanya untuk label demo, bukan omzet. */
    public static function totalDemo(Collection $orders): int
    {
        return (int) $orders
            ->filter(fn ($o) => StatusPesanan::omzetSah((string) $o->status) && self::metodeDemo($o->payment_method ?? null))
            ->sum('final_price');
    }
}
