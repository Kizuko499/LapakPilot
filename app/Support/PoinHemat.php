<?php
namespace App\Support;
use App\Models\Kupon;
use App\Models\Order;
use App\Models\PoinPenukaran;

/**
 * Poin hemat nego yang jujur: poin hanya lahir dari pesanan selesai yang
 * memakai kupon aktif toko peserta, dan penukaran hanya memilih kupon aktif
 * yang sudah dibuat toko. Tidak ada diskon baru yang dikarang sistem.
 */
class PoinHemat {
    public const POIN_TUKAR = 10;
    public static function ringkasan(int $userId): array {
        $selesai = Order::with('product')->where('user_id', $userId)->where('status', 'done')
            ->whereNotNull('kupon_kode')->where('diskon_kupon', '>', 0)->get();
        $hemat = (int) $selesai->sum(fn ($o) => $o->product
            ? max(0, $o->product->price * $o->qty - $o->final_price) : 0);
        $diperoleh = intdiv($hemat, 10000);
        $ditukar = (int) PoinPenukaran::where('user_id', $userId)->sum('poin');
        $kuponPeserta = Kupon::with('store')->where('aktif', true)->orderByDesc('persen')->get();
        return ['hemat' => $hemat, 'diperoleh' => $diperoleh, 'ditukar' => $ditukar,
            'saldo' => max(0, $diperoleh - $ditukar), 'kuponPeserta' => $kuponPeserta,
            'pesananKupon' => $selesai->count()];
    }
}
