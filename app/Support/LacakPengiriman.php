<?php
namespace App\Support;
use App\Models\Order;
use Illuminate\Support\Carbon;

/** Linimasa pengiriman simulasi demo dari status pesanan asli, bukan data kurir. */
class LacakPengiriman {
    public static function buat(Order $o, ?string $kotaPembeli = null): array {
        $samaKota = $kotaPembeli && $o->store && strtolower(trim($kotaPembeli)) === strtolower(trim($o->store->city));
        $minHari = $samaKota ? 1 : 2;
        $maksHari = $samaKota ? 2 : 4;
        $basis = ($o->deal_checkout_at ?? $o->created_at ?? now())->copy();
        $etaAwal = $basis->copy()->addDays($minHari);
        $etaAkhir = $basis->copy()->addDays($maksHari);
        $urutan = ['waiting_approval' => 0, 'created' => 0, 'paid' => 1, 'packed' => 2, 'shipped' => 3, 'done' => 4, 'cancelled' => -1];
        $idx = $urutan[$o->status] ?? 0;
        $langkah = [
            ['Pesanan dibuat', 'Pesanan tercatat di toko.', $o->created_at],
            ['Pembayaran diterima', 'Pembayaran simulasi demo tercatat.', $idx >= 1 ? $o->updated_at : null],
            ['Dikemas penjual', 'Penjual menyiapkan paketmu.', $idx >= 2 ? $o->updated_at : null],
            ['Diserahkan ke pengiriman', 'Paket berangkat dari ' . ($o->store->city ?? 'kota toko') . '.', $idx >= 3 ? $o->updated_at : null],
            ['Tiba di pembeli', 'Paket diterima dan pesanan selesai.', $idx >= 4 ? $o->updated_at : null],
        ];
        $events = [];
        foreach ($langkah as $i => [$judul, $isi, $waktu]) {
            $events[] = ['judul' => $judul, 'isi' => $isi, 'waktu' => $waktu,
                'selesai' => $idx >= 0 && $i < $idx, 'aktif' => $i === $idx,
                'perkiraan' => $i === 4 ? $etaAkhir : null];
        }
        return ['events' => $events, 'samaKota' => $samaKota, 'minHari' => $minHari, 'maksHari' => $maksHari,
            'etaAwal' => $etaAwal, 'etaAkhir' => $etaAkhir,
            'progres' => $idx < 0 ? 0 : (int) round($idx / 4 * 100),
            'label' => 'Simulasi demo, bukan pelacakan kurir sungguhan. Estimasi tiba ' . $minHari . ' sampai ' . $maksHari . ' hari'
                . ($samaKota ? ' karena sama kota.' : ' karena beda kota atau kota tujuan belum diisi.')];
    }
}
