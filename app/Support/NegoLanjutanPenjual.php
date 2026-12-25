<?php
namespace App\Support;

use App\Models\Guardrail;
use App\Models\Kupon;
use App\Models\Message;
use App\Models\NegoLanjutan;
use App\Models\NegoLanjutanAutoRule;
use App\Models\Order;
use App\Services\Agent\IntentStub;
use Carbon\Carbon;

/**
 * Mesin Nego Lanjutan penjual. Semua angka dari server dan data toko
 * sendiri. Harga lantai hanya untuk penjual, tidak pernah masuk pesan
 * pembeli. Keputusan sensitif selalu manusia, aturan otomatis hanya
 * membuka nego yang aman di dalam pagar pemilik.
 */
class NegoLanjutanPenjual {
    public const LABEL = [
        'pending' => 'Menunggu keputusanmu', 'approved' => 'Disetujui, nego dibuka',
        'counter' => 'Counter terkirim', 'rejected' => 'Ditolak', 'expired' => 'Kedaluwarsa',
    ];
    public const BATAS_MANUSIA = 500000;

    public static function rp(int $n): string { return 'Rp' . number_format($n, 0, ',', '.'); }
    public static function label(string $status): string { return self::LABEL[$status] ?? $status; }

    public static function guardrail(NegoLanjutan $n): ?Guardrail {
        return $n->store?->guardrail;
    }

    /** Lantai efektif sama dengan HitungTawaran: lantai produk dan batas diskon pagar. */
    public static function lantaiEfektif(NegoLanjutan $n): int {
        $p = $n->product;
        if (! $p) return (int) $n->harga_terakhir;
        $g = self::guardrail($n);
        $cap = $g ? (int) round($p->price * (100 - (int) $g->max_discount_percent) / 100, -3) : (int) $p->price;
        return max((int) ($p->floor_price ?? $p->price), $cap);
    }

    public static function marginPersen(NegoLanjutan $n, int $harga): ?int {
        $modal = (int) ($n->product?->cost_price ?? 0);
        if ($harga <= 0 || $modal <= 0) return null;
        return (int) round(($harga - $modal) / $harga * 100);
    }

    /** Tawaran pembeli terakhir dari chat asli. Meta eskalasi tidak dipakai. */
    public static function tawaranPembeli(NegoLanjutan $n): ?int {
        if ($n->tawaran_pembeli) return (int) $n->tawaran_pembeli;
        $stub = new IntentStub();
        $pesan = Message::where('conversation_id', $n->conversation_id)->where('sender', 'buyer')
            ->orderByDesc('id')->limit(30)->get();
        foreach ($pesan as $m) {
            $det = $stub->detect($m->body);
            if ($det['type'] === 'negotiate' && $det['offer']) return (int) $det['offer'];
        }
        return null;
    }

    public static function qty(NegoLanjutan $n): int {
        if ((int) ($n->qty ?? 0) > 0) return (int) $n->qty;
        $order = Order::where('conversation_id', $n->conversation_id)->latest('id')->first();
        return max(1, (int) ($order?->qty ?? 1));
    }

    public static function ronde(NegoLanjutan $n): int {
        if ((int) ($n->ronde_saat_pengajuan ?? 0) > 0) return (int) $n->ronde_saat_pengajuan;
        return Message::where('conversation_id', $n->conversation_id)->where('sender', 'agent')->get()
            ->filter(fn ($m) => in_array($m->meta['decision'] ?? null, ['counter', 'accept'], true)
                && isset($m->meta['agent_price']))->count();
    }

    public static function nilai(NegoLanjutan $n): int {
        return (int) $n->harga_terakhir * self::qty($n);
    }

    /** Konteks kartu lengkap dari data toko sendiri. */
    public static function konteks(NegoLanjutan $n): array {
        $p = $n->product;
        $pesananPembeli = Order::where('store_id', $n->store_id)
            ->where(fn ($q) => $q->where('user_id', $n->user_id)
                ->orWhere('conversation_id', $n->conversation_id));
        $pesanTerakhir = Message::where('conversation_id', $n->conversation_id)
            ->where('sender', 'buyer')->latest('id')->value('body');
        $orderBatal = Order::where('conversation_id', $n->conversation_id)
            ->where('status', 'cancelled')->latest('id')->first();
        return [
            'pembeli' => $n->user?->name ?? $n->conversation?->buyer_name ?? 'Pembeli',
            'produk' => $p?->name ?? 'Produk', 'kategori' => $p?->category,
            'harga_katalog' => $p ? (int) $p->price : null,
            'stok' => $p ? (int) $p->stock : null,
            'terjual' => $p ? (int) $p->sold_count : null,
            'bisa_nego' => (bool) ($p?->negotiable),
            'aktif' => (bool) ($p?->is_active),
            'pesanan_pembeli' => (clone $pesananPembeli)->count(),
            'pesanan_selesai' => (clone $pesananPembeli)->where('status', 'done')->count(),
            'total_belanja' => (int) (clone $pesananPembeli)->where('status', '!=', 'cancelled')->sum('final_price'),
            'pesan_terakhir' => $pesanTerakhir ? mb_substr($pesanTerakhir, 0, 220) : null,
            'jumlah_pesan' => Message::where('conversation_id', $n->conversation_id)->count(),
            'order_batal' => $orderBatal,
            'pengajuan_sebelumnya' => NegoLanjutan::where('store_id', $n->store_id)
                ->where('user_id', $n->user_id)->where('id', '!=', $n->id)->count(),
        ];
    }

    /**
     * Rekomendasi agen deterministik dari fakta server, dengan alasan yang
     * bisa diperiksa penjual. Bukan keputusan, penjual tetap memutuskan
     * kecuali aturan otomatis pemilik yang aman di dalam pagar.
     */
    public static function rekomendasi(NegoLanjutan $n): array {
        $k = self::konteks($n);
        $lantai = self::lantaiEfektif($n);
        $harga = (int) $n->harga_terakhir;
        $tawaran = self::tawaranPembeli($n);
        $margin = self::marginPersen($n, $harga);
        $minMargin = (int) (self::guardrail($n)?->min_margin_percent ?? 15);
        $alasan = [];

        if (! $k['aktif'] || ! $k['bisa_nego']) {
            return ['aksi' => 'tolak', 'label' => 'Saran agen: tolak',
                'alasan' => ['Produk sudah tidak aktif atau tidak bisa nego, membuka nego lagi tidak aman.']];
        }
        if (($k['stok'] ?? 0) < self::qty($n)) {
            return ['aksi' => 'tolak', 'label' => 'Saran agen: tolak dulu',
                'alasan' => ['Stok tersisa ' . ($k['stok'] ?? 0) . ' pcs, kurang dari kebutuhan ' . self::qty($n) . ' pcs.']];
        }
        if ($harga < $lantai) {
            $alasan[] = 'Harga terakhir di bawah lantai efektif toko, membuka nego di harga itu menekan margin.';
            $alasan[] = 'Counter di atas lantai lebih aman daripada setuju apa adanya.';
            return ['aksi' => 'counter', 'label' => 'Saran agen: counter', 'alasan' => $alasan];
        }
        $alasan[] = 'Harga terakhir masih di dalam pagar toko.';
        if ($margin !== null) {
            $alasan[] = $margin >= $minMargin
                ? 'Margin di harga terakhir ' . $margin . ' persen, di atas batas pagar ' . $minMargin . ' persen.'
                : 'Margin di harga terakhir ' . $margin . ' persen, di bawah batas pagar ' . $minMargin . ' persen.';
        }
        if ($tawaran) {
            $selisih = $harga - $tawaran;
            if ($tawaran >= $lantai) $alasan[] = 'Tawaran pembeli ' . self::rp($tawaran) . ' sudah di dalam pagar.';
            elseif ($selisih > 0) $alasan[] = 'Selisih tawaran pembeli ke harga terakhir ' . self::rp($selisih) . ', counter tengah bisa menjembatani.';
        } else {
            $alasan[] = 'Pembeli belum menyebut nominal baru, nego dibuka dari harga terakhir.';
        }
        if ($k['pesanan_selesai'] > 0) $alasan[] = 'Pembeli punya ' . $k['pesanan_selesai'] . ' pesanan selesai di toko ini.';
        if (($k['stok'] ?? 0) <= 3) $alasan[] = 'Stok tinggal ' . $k['stok'] . ' pcs, keputusan cepat membantu mengunci penjualan.';
        if (self::nilai($n) > self::BATAS_MANUSIA) $alasan[] = 'Nilai di atas Rp500.000, wajib keputusan manusia.';

        if ($margin !== null && $margin < $minMargin) {
            return ['aksi' => 'counter', 'label' => 'Saran agen: counter margin', 'alasan' => $alasan];
        }
        if ($tawaran && $tawaran < $lantai && $harga - $tawaran > 0) {
            return ['aksi' => 'counter', 'label' => 'Saran agen: counter tengah', 'alasan' => $alasan];
        }
        return ['aksi' => 'setujui', 'label' => 'Saran agen: setujui', 'alasan' => $alasan];
    }

    /**
     * Empat counter sekali klik. Semua harga dihitung server, tidak pernah
     * di bawah lantai efektif. Label lantai dan margin hanya untuk penjual.
     */
    public static function opsiCounter(NegoLanjutan $n): array {
        $lantai = self::lantaiEfektif($n);
        $harga = (int) $n->harga_terakhir;
        $tawaran = self::tawaranPembeli($n);
        $qty = self::qty($n);
        $bulatAtas = fn (int $v) => (int) (ceil(max(0, $v) / 1000) * 1000);

        $tengahMentah = $tawaran && $tawaran < $harga
            ? intdiv($tawaran + $harga, 2)
            : intdiv($lantai + $harga, 2);
        $tengah = max($lantai, min($harga, $bulatAtas($tengahMentah)));

        $minMargin = (int) (self::guardrail($n)?->min_margin_percent ?? 15);
        $modal = (int) ($n->product?->cost_price ?? 0);
        $hargaMargin = $modal > 0 && $minMargin < 100
            ? $bulatAtas((int) ceil($modal / max(0.01, 1 - $minMargin / 100)))
            : $harga;
        $marginHarga = max($lantai, min($harga, $hargaMargin));

        $opsi = [
            'tengah' => ['jenis' => 'tengah', 'label' => 'Counter tengah', 'harga' => $tengah,
                'keterangan' => $tawaran && $tawaran < $harga
                    ? 'Titik tengah tawaran pembeli dan harga terakhir.'
                    : 'Titik tengah lantai efektif dan harga terakhir.',
                'margin' => self::marginPersen($n, $tengah), 'kupon' => null, 'diskon_kupon' => 0],
            'lantai' => ['jenis' => 'lantai', 'label' => 'Counter lantai efektif', 'harga' => $lantai,
                'keterangan' => 'Harga terendah yang masih di dalam pagar. Label lantai tidak dikirim ke pembeli.',
                'margin' => self::marginPersen($n, $lantai), 'kupon' => null, 'diskon_kupon' => 0],
            'margin' => ['jenis' => 'margin', 'label' => 'Counter margin pagar', 'harga' => $marginHarga,
                'keterangan' => 'Harga yang menjaga margin minimum pagar ' . $minMargin . ' persen.',
                'margin' => self::marginPersen($n, $marginHarga), 'kupon' => null, 'diskon_kupon' => 0],
        ];

        // Kupon terbaik yang benar benar berlaku untuk produk ini dan tidak
        // menembus lantai efektif sesudah potongan.
        $kuponTerbaik = null;
        if ($n->product) {
            $item = [['product' => $n->product, 'qty' => $qty, 'total' => $harga * $qty]];
            $pembeliNego = $n->user_id ? \App\Models\User::find($n->user_id) : null;
            $ongkir = $n->store ? \App\Support\OngkirToko::hitung($n->store, $item, $pembeliNego?->city)['fee'] : 0;
            foreach (Kupon::with(['store', 'product'])->where('store_id', $n->store_id)->berlaku()->get() as $kupon) {
                $cek = KuponPromo::evaluasi($kupon, $item, $n->user_id, $ongkir);
                if (! $cek['ok'] || $cek['diskon'] <= 0) continue;
                if ($harga * $qty - $cek['diskon'] < $lantai * $qty) continue;
                if (! $kuponTerbaik || $cek['diskon'] > $kuponTerbaik['diskon']) {
                    $kuponTerbaik = ['kupon' => $kupon, 'diskon' => (int) $cek['diskon']];
                }
            }
        }
        if ($kuponTerbaik) {
            $netPerUnit = intdiv($harga * $qty - $kuponTerbaik['diskon'], $qty);
            $opsi['kupon'] = ['jenis' => 'kupon', 'label' => 'Counter kupon ' . $kuponTerbaik['kupon']->kode,
                'harga' => $harga, 'keterangan' => 'Nego dibuka di harga terakhir, kupon '
                    . $kuponTerbaik['kupon']->kode . ' hemat ' . self::rp($kuponTerbaik['diskon'])
                    . ' diterapkan server saat deal terbentuk. Syarat: ' . $kuponTerbaik['kupon']->syaratTeks() . '.',
                'margin' => self::marginPersen($n, $netPerUnit),
                'kupon' => $kuponTerbaik['kupon'], 'diskon_kupon' => $kuponTerbaik['diskon'],
                'net_per_unit' => $netPerUnit];
        }
        return $opsi;
    }

    public static function batasKeputusan(NegoLanjutan $n): Carbon {
        if ($n->batas_keputusan_at) return $n->batas_keputusan_at->copy();
        $jam = max(1, (int) (self::guardrail($n)?->nego_batas_keputusan_jam ?? 24));
        return $n->created_at->copy()->addHours($jam);
    }

    public static function umurLabel(NegoLanjutan $n): string {
        $menit = (int) $n->created_at->diffInMinutes(now());
        if ($menit < 60) return $menit . ' menit';
        if ($menit < 1440) return intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit';
        return intdiv($menit, 1440) . ' hari ' . intdiv($menit % 1440, 60) . ' jam';
    }

    public static function sisaLabel(?Carbon $batas): string {
        if (! $batas) return 'Tanpa batas';
        $menit = (int) now()->diffInMinutes($batas, false);
        if ($menit < 0) return 'Lewat batas ' . self::durasi(-$menit);
        return 'Sisa ' . self::durasi($menit);
    }
    private static function durasi(int $menit): string {
        if ($menit < 60) return $menit . ' menit';
        if ($menit < 1440) return intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit';
        return intdiv($menit, 1440) . ' hari';
    }

    /** Sensitif wajib manusia: nilai besar, bawah lantai, stok kurang, keluhan. */
    public static function sensitif(NegoLanjutan $n): ?string {
        if (self::nilai($n) > self::BATAS_MANUSIA) return 'Nilai di atas Rp500.000 wajib manusia.';
        if ((int) $n->harga_terakhir < self::lantaiEfektif($n)) return 'Harga terakhir di bawah lantai efektif wajib manusia.';
        $tawaran = self::tawaranPembeli($n);
        if ($tawaran && $tawaran < self::lantaiEfektif($n)) return 'Tawaran pembeli di bawah lantai efektif wajib manusia.';
        if (($n->product?->stock ?? 0) < self::qty($n)) return 'Stok tidak cukup wajib manusia.';
        $pesan = mb_strtolower((string) Message::where('conversation_id', $n->conversation_id)
            ->where('sender', 'buyer')->latest('id')->value('body'));
        if (preg_match('/refund|pengembalian dana|komplain|kecewa|rusak|penipuan/', $pesan)) {
            return 'Chat memuat refund atau komplain wajib manusia.';
        }
        return null;
    }

    /** Pagar aturan otomatis. Null berarti boleh jalan. */
    public static function alasanOtomatisDitolak(NegoLanjutan $n, NegoLanjutanAutoRule $rule): ?string {
        if (! $rule->active) return 'Aturan nonaktif.';
        if ($rule->store_id !== $n->store_id) return 'Aturan milik toko lain.';
        if ($n->status !== 'pending') return 'Pengajuan sudah diputuskan.';
        if (now()->gte(self::batasKeputusan($n))) return 'Pengajuan lewat batas keputusan.';
        if ($sensitif = self::sensitif($n)) return $sensitif;
        $nilai = self::nilai($n);
        if ($nilai > min(self::BATAS_MANUSIA, (int) $rule->max_amount)) return 'Nilai melewati batas aturan atau Rp500.000.';
        $g = self::guardrail($n);
        if ($g && $nilai > (int) $g->auto_order_limit) return 'Nilai melewati batas mandiri pagar toko.';
        $margin = self::marginPersen($n, (int) $n->harga_terakhir);
        $minMargin = max((int) $rule->min_margin_percent, (int) ($g?->min_margin_percent ?? 0));
        if ($margin !== null && $margin < $minMargin) return 'Margin di bawah batas pagar.';
        if (! $n->product?->is_active || ! $n->product?->negotiable) return 'Produk tidak aktif atau tidak bisa nego.';
        return null;
    }

    /**
     * Kedaluwarsa malas yang jujur: pending lewat batas keputusan, dan
     * nego yang sudah dibuka lewat masa berlaku tanpa pesanan penyelamat.
     */
    public static function segarkanKedaluwarsa(NegoLanjutan $n): bool {
        if ($n->status === 'pending' && now()->gte(self::batasKeputusan($n))) {
            $n->update(['status' => 'expired', 'decided_at' => now(),
                'alasan_keputusan' => 'Lewat batas keputusan penjual.']);
            Message::create(['conversation_id' => $n->conversation_id, 'sender' => 'system',
                'body' => 'Pengajuan lanjut nego kedaluwarsa karena belum diputuskan penjual. Kamu bisa mengajukan lagi dari menu Nego Lanjutan bila masih ingin melanjutkan.']);
            return true;
        }
        if (in_array($n->status, ['approved', 'counter'], true) && $n->berlaku_sampai_at
            && now()->gte($n->berlaku_sampai_at)) {
            self::sinkronOmzet($n);
            if (! $n->pesanan_diselamatkan_id) {
                $n->update(['status' => 'expired',
                    'alasan_keputusan' => 'Masa berlaku nego lanjutan habis sebelum deal terbentuk.']);
                Message::create(['conversation_id' => $n->conversation_id, 'sender' => 'system',
                    'body' => 'Masa berlaku lanjut nego sudah habis sebelum deal terbentuk. Ajukan lagi dari menu Nego Lanjutan bila masih ingin melanjutkan ya, Kak.']);
                return true;
            }
        }
        return false;
    }

    /** Omzet diselamatkan hanya dari pesanan nyata sesudah keputusan. */
    public static function sinkronOmzet(NegoLanjutan $n): void {
        if (! in_array($n->status, ['approved', 'counter', 'expired'], true) || ! $n->decided_at) return;
        $order = Order::where('conversation_id', $n->conversation_id)
            ->where('created_at', '>=', $n->decided_at)
            ->where('status', '!=', 'cancelled')->orderBy('id')->first();
        if ($order) {
            if ($n->pesanan_diselamatkan_id !== $order->id || (int) $n->omzet_diselamatkan !== (int) $order->final_price) {
                $n->update(['pesanan_diselamatkan_id' => $order->id,
                    'omzet_diselamatkan' => (int) $order->final_price]);
            }
        } elseif ($n->pesanan_diselamatkan_id || (int) $n->omzet_diselamatkan > 0) {
            $n->update(['pesanan_diselamatkan_id' => null, 'omzet_diselamatkan' => 0]);
        }
    }

    /** Riwayat ringkas satu pengajuan dari kejadian tercatat. */
    public static function riwayat(NegoLanjutan $n): array {
        $k = self::konteks($n);
        $baris = [];
        if ($k['order_batal']) {
            $baris[] = ['waktu' => $k['order_batal']->created_at,
                'teks' => 'Deal sebelumnya batal atau kedaluwarsa, pesanan #' . $k['order_batal']->id
                    . ' senilai ' . self::rp((int) $k['order_batal']->final_price) . '.'];
        }
        $baris[] = ['waktu' => $n->created_at,
            'teks' => 'Pembeli mengajukan lanjut nego dari ' . self::rp((int) $n->harga_terakhir)
                . ', ronde tercatat ' . self::ronde($n) . '.'];
        if ($n->decided_at && $n->status !== 'pending') {
            $via = ($n->keputusan_via ?? 'manual') === 'otomatis' ? 'aturan otomatis pemilik' : 'penjual';
            $teks = self::label($n->status) . ' oleh ' . $via . '.';
            if ($n->counter_harga) $teks .= ' Counter ' . self::rp((int) $n->counter_harga) . '.';
            if ($n->alasan_keputusan) $teks .= ' ' . $n->alasan_keputusan;
            $baris[] = ['waktu' => $n->decided_at, 'teks' => $teks];
        }
        if ($n->pesanan_diselamatkan_id) {
            $baris[] = ['waktu' => $n->pesananDiselamatkan?->created_at,
                'teks' => 'Omzet diselamatkan ' . self::rp((int) $n->omzet_diselamatkan)
                    . ' dari pesanan #' . $n->pesanan_diselamatkan_id . '.'];
        }
        return $baris;
    }

    /** Teks ke pembeli tidak boleh memuat lantai efektif. */
    public static function memuatHargaLantai(NegoLanjutan $n, string $teks): bool {
        $lantai = self::lantaiEfektif($n);
        foreach ([(string) $lantai, number_format($lantai, 0, ',', '.')] as $v) {
            if ($v !== '' && str_contains($teks, $v)) return true;
        }
        return false;
    }
}
