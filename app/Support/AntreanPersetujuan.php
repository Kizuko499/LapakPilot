<?php
namespace App\Support;

use App\Models\Approval;
use App\Models\ApprovalAutoRule;
use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;

/**
 * Hitungan Antrean Persetujuan. Semua angka dari server dan data toko
 * sendiri. Harga lantai hanya untuk penjual, tidak pernah masuk pesan
 * pembeli. Jenis sensitif selalu keputusan manusia.
 */
class AntreanPersetujuan {
    public const LABEL = [
        'below_floor' => 'Di bawah harga lantai', 'over_limit' => 'Pesanan besar',
        'refund' => 'Refund', 'complaint' => 'Komplain',
        'restock' => 'Pesanan ulang stok', 'margin' => 'Audit margin',
        'catalog' => 'Rapikan katalog', 'deal_approval' => 'Persetujuan deal',
        'agent_reply' => 'Balasan Nara',
    ];
    /** Tidak pernah boleh diputuskan aturan otomatis atau bulk setujui. */
    public const SENSITIF = ['below_floor', 'over_limit', 'refund', 'complaint'];
    /** Jenis yang boleh masuk aturan otomatis, tetap di dalam pagar. */
    public const BOLEH_OTOMATIS = ['margin', 'catalog', 'restock', 'deal_approval'];
    public const BATAS_MANUSIA = 500000;
    private const SLA_JAM = [
        'refund' => 24, 'complaint' => 24, 'below_floor' => 12, 'over_limit' => 12,
        'deal_approval' => 12, 'agent_reply' => 6, 'restock' => 48, 'margin' => 72, 'catalog' => 72,
    ];
    private const BOBOT = [
        'refund' => 50, 'complaint' => 50, 'below_floor' => 40, 'over_limit' => 35,
        'deal_approval' => 30, 'agent_reply' => 20, 'restock' => 15, 'margin' => 10, 'catalog' => 5,
    ];
    public const ALASAN_CEPAT = [
        'Stok sedang terbatas, belum bisa di harga itu.',
        'Harga itu di bawah batas yang ditetapkan toko.',
        'Promo sedang tidak berlaku untuk produk ini.',
        'Perlu cek dulu ke gudang, silakan coba lagi nanti.',
        'Syarat pengembalian belum terpenuhi untuk pesanan ini.',
        'Usul belum sesuai kebutuhan toko saat ini.',
    ];

    public static function label(string $type): string { return self::LABEL[$type] ?? $type; }
    public static function sensitif(Approval $a): bool {
        if (in_array($a->type, self::SENSITIF, true)) return true;
        return self::nilai($a) > self::BATAS_MANUSIA;
    }

    /** Produk payload hanya sah bila milik toko approval ini. */
    public static function produk(Approval $a): ?Product {
        $id = ($a->payload ?? [])['product_id'] ?? $a->conversation?->product_id;
        if (! $id) return null;
        return Product::where('store_id', $a->store_id)->find($id);
    }
    /** Pesanan payload hanya sah bila milik toko approval ini. */
    public static function pesanan(Approval $a): ?Order {
        $id = ($a->payload ?? [])['order_id'] ?? null;
        if (! $id) return null;
        return Order::with('product')->where('store_id', $a->store_id)->find($id);
    }

    /** Harga satuan yang akan berlaku bila disetujui, dari payload server. */
    public static function hargaSatuan(Approval $a): int {
        $p = $a->payload ?? [];
        return (int) match ($a->type) {
            'below_floor' => $p['floor_price'] ?? $p['offer'] ?? 0,
            'over_limit', 'deal_approval' => $p['price'] ?? 0,
            'margin' => $p['new_price'] ?? 0,
            'restock' => $p['unit_price'] ?? 0,
            default => 0,
        };
    }
    /**
     * Lantai efektif produk: tertinggi dari harga lantai, modal, dan
     * batas diskon pagar toko. Produk harga pas lantainya harga katalog.
     * Sama dengan dasar HitungTawaran, ditambah modal agar keputusan
     * staf tidak pernah menjual di bawah modal.
     */
    public static function lantaiEfektif(?Product $produk, $store = null): int {
        if (! $produk) return 0;
        if (! $produk->negotiable) return (int) $produk->price;
        $guardrail = $store?->guardrail ?? $produk->store?->guardrail;
        $cap = $guardrail
            ? (int) round((int) $produk->price * (100 - (int) $guardrail->max_discount_percent) / 100, -3)
            : (int) $produk->price;
        return max((int) ($produk->floor_price ?? $produk->price), (int) ($produk->cost_price ?? 0), $cap);
    }

    /** Harga satuan yang benar benar berlaku dari opsi keputusan ini. */
    public static function hargaBerlaku(Approval $a, array $opsi = []): int {
        if ((int) ($opsi['counter_harga'] ?? 0) > 0) return (int) $opsi['counter_harga'];
        if ((int) ($opsi['edit_harga'] ?? 0) > 0) return (int) $opsi['edit_harga'];
        return self::hargaSatuan($a);
    }

    /** Jenis keputusan yang menetapkan harga jual ke pembeli. */
    public static function jenisHarga(string $type): bool {
        return in_array($type, ['below_floor', 'over_limit', 'deal_approval', 'margin'], true);
    }

    public static function qty(Approval $a): int {
        $p = $a->payload ?? [];
        return max(1, (int) ($p['qty'] ?? $p['order_qty'] ?? $p['suggested_qty'] ?? 1));
    }
    /** Nilai uang keputusan. Refund dan komplain memakai nilai pesanan terkait bila ada. */
    public static function nilai(Approval $a): int {
        $p = $a->payload ?? [];
        if ($a->type === 'restock') return (int) ($p['total_cost'] ?? self::hargaSatuan($a) * self::qty($a));
        if (in_array($a->type, ['refund', 'complaint', 'agent_reply'], true)) {
            $order = self::pesanan($a);
            return $order ? (int) $order->final_price : 0;
        }
        return self::hargaSatuan($a) * self::qty($a);
    }

    public static function batasWaktu(Approval $a): Carbon {
        if ($a->deadline_at) return $a->deadline_at->copy();
        $order = self::pesanan($a);
        if ($order?->deal_expires_at) return $order->deal_expires_at->copy();
        $jam = self::SLA_JAM[$a->type] ?? 24;
        return $a->created_at->copy()->addHours($jam);
    }
    public static function umurJam(Approval $a): float {
        return max(0, $a->created_at->diffInMinutes(now()) / 60);
    }
    public static function umurLabel(Approval $a): string {
        $menit = (int) $a->created_at->diffInMinutes(now());
        if ($menit < 60) return $menit . ' menit';
        if ($menit < 1440) return intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit';
        return intdiv($menit, 1440) . ' hari ' . intdiv($menit % 1440, 60) . ' jam';
    }
    public static function sisaLabel(Approval $a): string {
        $batas = self::batasWaktu($a);
        $menit = (int) now()->diffInMinutes($batas, false);
        if ($menit < 0) return 'Lewat batas ' . self::durasi(-$menit);
        return 'Sisa ' . self::durasi($menit);
    }
    private static function durasi(int $menit): string {
        if ($menit < 60) return $menit . ' menit';
        if ($menit < 1440) return intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit';
        return intdiv($menit, 1440) . ' hari';
    }

    /** Skor prioritas 0 sampai 100 lebih, dari jenis, umur, batas, nilai. */
    public static function skor(Approval $a): int {
        $skor = self::BOBOT[$a->type] ?? 10;
        $skor += (int) min(40, self::umurJam($a) * 2);
        $sisaJam = now()->diffInMinutes(self::batasWaktu($a), false) / 60;
        if ($sisaJam < 0) $skor += 50;
        elseif ($sisaJam < 2) $skor += 30;
        elseif ($sisaJam < 6) $skor += 15;
        if (self::nilai($a) > self::BATAS_MANUSIA) $skor += 20;
        if ($a->escalated_at) $skor += 15;
        return $skor;
    }
    public static function prioritas(Approval $a): string {
        $s = self::skor($a);
        return $s >= 80 ? 'Mendesak' : ($s >= 55 ? 'Tinggi' : ($s >= 30 ? 'Sedang' : 'Rendah'));
    }

    /**
     * Dampak bila disetujui, dihitung server: omzet, margin, stok sesudah,
     * hemat pembeli, dan risiko. Harga lantai hanya tampil ke penjual.
     */
    public static function dampak(Approval $a): array {
        $produk = self::produk($a);
        $harga = self::hargaSatuan($a);
        $qty = self::qty($a);
        $nilai = self::nilai($a);
        $modal = $produk ? (int) $produk->cost_price : 0;
        $omzet = in_array($a->type, ['restock', 'refund', 'complaint', 'catalog', 'agent_reply'], true) ? 0 : $nilai;
        $marginRp = 0; $marginPersen = null;
        if ($harga > 0 && $modal > 0 && $a->type !== 'restock') {
            $marginRp = ($harga - $modal) * $qty;
            $marginPersen = (int) round(($harga - $modal) / $harga * 100);
        }
        if ($a->type === 'restock' && $produk && $harga > 0) {
            $marginRp = ((int) $produk->price - $harga) * $qty;
            $marginPersen = (int) round(((int) $produk->price - $harga) / max(1, (int) $produk->price) * 100);
        }
        $stokSesudah = null;
        if ($produk) {
            $stokSesudah = $a->type === 'restock'
                ? (int) $produk->stock + $qty
                : (in_array($a->type, ['below_floor', 'over_limit'], true) ? (int) $produk->stock - $qty : (int) $produk->stock);
        }
        $hemat = 0;
        if ($produk && $harga > 0 && $a->type !== 'restock' && $a->type !== 'margin') {
            $hemat = max(0, ((int) $produk->price - $harga) * $qty);
        }
        $risiko = 'Rendah'; $alasanRisiko = 'Di dalam pagar toko.';
        if ($a->type === 'refund') { $risiko = 'Tinggi'; $alasanRisiko = 'Dana keluar, wajib manusia.'; }
        elseif ($a->type === 'complaint') { $risiko = 'Tinggi'; $alasanRisiko = 'Komplain pembeli, wajib manusia.'; }
        elseif ($a->type === 'below_floor') { $risiko = 'Tinggi'; $alasanRisiko = 'Di bawah harga lantai, margin tertekan.'; }
        elseif ($nilai > self::BATAS_MANUSIA) { $risiko = 'Tinggi'; $alasanRisiko = 'Nilai di atas Rp500.000, wajib manusia.'; }
        elseif ($produk && $stokSesudah !== null && $stokSesudah < 0) { $risiko = 'Tinggi'; $alasanRisiko = 'Stok tidak cukup untuk jumlah ini.'; }
        elseif ($marginPersen !== null && $marginPersen < 10) { $risiko = 'Sedang'; $alasanRisiko = 'Margin tipis di bawah 10%.'; }
        elseif ($a->type === 'restock') { $risiko = 'Sedang'; $alasanRisiko = 'Modal keluar ke pemasok.'; }
        return [
            'omzet' => $omzet, 'nilai' => $nilai, 'harga_satuan' => $harga, 'qty' => $qty,
            'margin_rp' => $marginRp, 'margin_persen' => $marginPersen,
            'stok_sekarang' => $produk ? (int) $produk->stock : null, 'stok_sesudah' => $stokSesudah,
            'hemat_pembeli' => $hemat, 'risiko' => $risiko, 'alasan_risiko' => $alasanRisiko,
            'harga_normal' => $produk ? (int) $produk->price : null,
            'harga_lantai' => $produk ? (int) $produk->floor_price : null,
            'modal' => $modal ?: null,
        ];
    }

    /** Konteks pembeli dan produk dari data toko sendiri. */
    public static function konteks(Approval $a): array {
        $conv = $a->conversation;
        $produk = self::produk($a);
        $order = self::pesanan($a);
        $riwayatPembeli = null; $totalBelanja = null; $pesanTerakhir = null;
        if ($conv) {
            $q = Order::where('store_id', $a->store_id)
                ->where(fn ($w) => $w->where('conversation_id', $conv->id)
                    ->orWhere(fn ($x) => $conv->user_id ? $x->where('user_id', $conv->user_id) : $x->whereRaw('1=0')));
            $riwayatPembeli = (clone $q)->count();
            $totalBelanja = (int) (clone $q)->sum('final_price');
            $pesanTerakhir = $conv->messages()->where('sender', 'buyer')->latest('id')->value('body');
        }
        return [
            'pembeli' => $conv?->buyer_name, 'produk' => $produk?->name,
            'produk_id' => $produk?->id, 'kategori' => $produk?->category,
            'stok' => $produk ? (int) $produk->stock : null,
            'terjual' => $produk ? (int) $produk->sold_count : null,
            'pesanan_id' => $order?->id, 'pesanan_status' => $order?->status,
            'riwayat_pembeli' => $riwayatPembeli, 'total_belanja' => $totalBelanja,
            'pesan_terakhir' => $pesanTerakhir ? mb_substr($pesanTerakhir, 0, 200) : null,
        ];
    }

    /**
     * Pagar aturan otomatis. Mengembalikan alasan penolakan, atau null bila
     * boleh jalan. Sensitif, bawah lantai, dan di atas Rp500.000 selalu
     * manusia, apa pun isi aturannya.
     */
    public static function alasanOtomatisDitolak(Approval $a, ApprovalAutoRule $rule): ?string {
        if (! $rule->active) return 'Aturan nonaktif.';
        if ($rule->store_id !== $a->store_id) return 'Aturan milik toko lain.';
        if ($rule->type !== $a->type) return 'Jenis tidak cocok dengan aturan.';
        if (! in_array($a->type, self::BOLEH_OTOMATIS, true)) return 'Jenis sensitif wajib keputusan manusia.';
        if (self::sensitif($a)) return 'Nilai atau jenis sensitif wajib keputusan manusia.';
        $nilai = self::nilai($a);
        if ($nilai > self::BATAS_MANUSIA) return 'Nilai di atas Rp500.000 wajib manusia.';
        if ($nilai > (int) $rule->max_amount) return 'Nilai melewati batas aturan.';
        $produk = self::produk($a);
        $harga = self::hargaSatuan($a);
        if ($produk && $harga > 0 && in_array($a->type, ['deal_approval', 'margin'], true)
            && $harga < self::lantaiEfektif($produk, $a->store)) {
            return 'Harga di bawah harga lantai wajib manusia.';
        }
        $dampak = self::dampak($a);
        $minMargin = max((int) $rule->min_margin_percent, (int) ($a->store?->guardrail?->min_margin_percent ?? 0));
        if ($dampak['margin_persen'] !== null && $dampak['margin_persen'] < $minMargin) {
            return 'Margin di bawah batas pagar.';
        }
        if ($a->type === 'restock' && $produk && $harga >= (int) $produk->price) {
            return 'Harga pemasok tidak di bawah harga jual.';
        }
        return null;
    }

    /** Teks ke pembeli tidak boleh memuat harga lantai produk terkait. */
    public static function memuatHargaLantai(Approval $a, string $teks): bool {
        $produk = self::produk($a);
        if (! $produk || ! $produk->floor_price) return false;
        $lantai = (int) $produk->floor_price;
        $varian = [(string) $lantai, number_format($lantai, 0, ',', '.'), number_format($lantai, 0, '.', ',')];
        // Batas angka wajib: lantai 50000 tidak boleh memblokir teks 150000,
        // tetapi varian ringkas seperti 50rb, 50 ribu, dan Rp50.000 tetap tertangkap.
        if ($lantai % 1000 === 0) {
            $ribu = intdiv($lantai, 1000);
            $varian[] = $ribu . 'rb';
            $varian[] = $ribu . ' rb';
            $varian[] = $ribu . 'ribu';
            $varian[] = $ribu . ' ribu';
        }
        foreach (array_unique($varian) as $v) {
            if ($v !== '' && preg_match('/(?<![0-9.,])' . preg_quote($v, '/') . '(?![0-9])/i', $teks)) return true;
        }
        return false;
    }
}
