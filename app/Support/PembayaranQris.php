<?php

namespace App\Support;

use App\Models\AgentLog;
use App\Models\Order;
use App\Models\Store;

/**
 * Aturan QRIS manual, refund manual, dan resi kurir manual.
 * Semua nominal dari server. Tidak ada payment gateway dan tidak ada
 * API kurir: verifikasi bukti, pengembalian dana, dan linimasa kirim
 * dikerjakan manusia, sistem hanya mencatat dengan label jujur.
 */
class PembayaranQris
{
    public const LABEL_STATUS_BAYAR = [
        'menunggu_bayar' => 'Menunggu pembayaran QRIS',
        'menunggu_verifikasi' => 'Menunggu verifikasi pembayaran',
        'terverifikasi' => 'Pembayaran terverifikasi toko',
        'ditolak' => 'Bukti bayar ditolak toko',
        'bayar_di_tempat' => 'Bayar di tempat (COD)',
    ];

    /** Kurir yang dikenal beserta pola tautan cek resi resmi kurir. */
    public const KURIR = [
        'JNE' => 'https://www.jne.co.id/id/tracking/trace/%s',
        'J&T Express' => 'https://jet.co.id/track?awb=%s',
        'SiCepat' => 'https://www.sicepat.com/checkAwb?awb=%s',
        'AnterAja' => 'https://anteraja.id/tracking/%s',
        'ID Express' => 'https://idexpress.com/lacak-paket?awb=%s',
        'Ninja Xpress' => 'https://www.ninjaxpress.co/id-id/tracking?id=%s',
        'Pos Indonesia' => 'https://www.posindonesia.co.id/id/tracking/%s',
        'TIKI' => 'https://tiki.id/id/tracking/%s',
        'Wahana' => 'https://www.wahana.com/lacak?awb=%s',
        'Lion Parcel' => 'https://lionparcel.com/track/stt/%s',
        'SPX Express' => 'https://spx.co.id/track?%s',
        'Lainnya' => null,
    ];

    public static function qrisSiap(?Store $store): bool
    {
        return $store !== null
            && (bool) $store->qris_enabled
            && ! empty($store->qris_image_path)
            && trim((string) $store->qris_receiver_name) !== '';
    }

    /** Nominal persis yang wajib dibayar pembeli, selalu dari server. */
    public static function totalBayar(Order $order): int
    {
        if ($order->payment_total !== null) return (int) $order->payment_total;
        return (int) $order->final_price + (int) ($order->shipping_fee ?? 0);
    }

    /**
     * Kode unik 3 digit untuk membedakan transfer antar pesanan toko yang
     * sama dengan nominal dasar sama. Dipilih di dalam transaksi checkout.
     */
    public static function kodeUnikBaru(int $storeId, int $nominalDasar): ?int
    {
        // Nominal total persis tidak boleh kembar antar pesanan QRIS aktif
        // toko yang sama, termasuk lintas nominal dasar. Pemanggil wajib
        // mengunci baris toko di transaksi yang sama.
        $totalTerpakai = Order::where('store_id', $storeId)
            ->where('payment_method', 'qris_manual')
            ->where('status', 'created')
            ->whereNotNull('payment_total')
            ->pluck('payment_total')->map(fn ($t) => (int) $t)->all();
        for ($kode = 101; $kode <= 999; $kode++) {
            if (! in_array($nominalDasar + $kode, $totalTerpakai, true)) return $kode;
        }
        return null;
    }

    public static function labelStatusBayar(Order $order): ?string
    {
        return self::LABEL_STATUS_BAYAR[$order->payment_status] ?? null;
    }

    /** Tautan cek resi di situs kurir, null bila kurir tidak dikenal. */
    public static function tautanResi(?string $kurir, ?string $resi): ?string
    {
        $resi = trim((string) $resi);
        if ($resi === '' || ! isset(self::KURIR[$kurir])) return null;
        $pola = self::KURIR[$kurir];
        return $pola ? sprintf($pola, urlencode($resi)) : null;
    }

    /**
     * Sisa nominal yang masih boleh diajukan refund: yang sudah dibayar
     * dikurangi refund yang sudah disetujui atau selesai manual.
     */
    public static function sisaRefund(Order $order): int
    {
        $sudah = (int) $order->pengajuanRefund()
            ->whereIn('status', ['diajukan', 'disetujui', 'selesai_manual'])
            ->sum('nominal');
        return max(0, self::totalBayar($order) - $sudah);
    }

    /** Boleh mengajukan refund/retur: pesanan sudah dibayar atau selesai. */
    public static function bolehRefund(Order $order): bool
    {
        if (! in_array($order->status, ['paid', 'packed', 'shipped', 'done'], true)) return false;
        if ($order->payment_method === 'qris_manual') {
            return $order->payment_status === 'terverifikasi';
        }
        // E-wallet dan VA masih simulasi demo: tidak ada uang masuk,
        // jadi tidak ada yang boleh direfund.
        if (str_starts_with((string) $order->payment_method, 'ewallet_')
            || str_starts_with((string) $order->payment_method, 'va_')) return false;
        if ($order->payment_method === 'cod') {
            // Uang COD baru diterima toko saat barang tiba dan pesanan selesai.
            return $order->status === 'done';
        }
        return true;
    }

    /**
     * Audit label manusia. Hanya peristiwa dan nominal pesanan ini,
     * tidak pernah harga lantai, modal, token, atau data pembeli lain.
     */
    public static function audit(Order $order, string $aksi, string $labelManusia): void
    {
        AgentLog::create([
            'store_id' => $order->store_id,
            'conversation_id' => $order->conversation_id,
            'action' => $aksi,
            'context' => json_encode(['order_id' => (int) $order->id, 'label' => $labelManusia]),
            'reason' => $labelManusia,
            'result' => 'Tercatat untuk pesanan #' . $order->id . '.',
        ]);
    }
}
