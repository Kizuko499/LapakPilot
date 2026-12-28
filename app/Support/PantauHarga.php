<?php
namespace App\Support;

use App\Models\Kupon;
use App\Models\Order;
use App\Models\PeringatanProduk;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Pantau Harga pembeli.
 *
 * Target hanya dibandingkan dengan harga publik katalog, kupon publik yang
 * memang layak untuk akun ini, dan deal nego milik pembeli sendiri. Harga
 * lantai dan modal tidak pernah dibaca untuk menentukan target atau kabar.
 */
class PantauHarga
{
    public const PERSEN = [5, 10, 15];
    public const MASA_HARI = 30;
    public const MAKS_AKTIF = 50;

    public static function siap(): bool
    {
        try {
            return Schema::hasTable('peringatan_produk')
                && Schema::hasColumn('peringatan_produk', 'harga_target');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function rp(int $n): string
    {
        return 'Rp' . number_format($n, 0, ',', '.');
    }

    public static function targetPersen(int $hargaPublik, int $persen): int
    {
        return max(1, intdiv($hargaPublik * (100 - $persen), 100));
    }

    public static function untukProduk(?User $user, Product $product): ?PeringatanProduk
    {
        if (! $user || ! self::siap()) return null;
        return PeringatanProduk::where('user_id', $user->id)
            ->where('product_id', $product->id)->where('jenis', 'harga')->first();
    }

    public static function daftarAktif(?User $user)
    {
        if (! $user || ! self::siap()) return collect();
        return PeringatanProduk::with(['product.store', 'kupon', 'deal'])
            ->where('user_id', $user->id)->where('jenis', 'harga')->where('aktif', true)
            ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>', now()))
            ->latest('updated_at')->limit(self::MAKS_AKTIF)->get()
            ->filter(fn ($x) => $x->product && $x->product->is_active && ! $x->product->archived_at
                && $x->product->store?->is_active)->values();
    }

    /**
     * Simpan atau ubah satu pantauan. Mengembalikan [pantauan, pesan].
     * Target custom wajib di bawah harga publik saat ini, supaya tidak ada
     * notifikasi palsu dan tidak ada petunjuk soal batas penjual.
     */
    public static function simpan(User $user, Product $product, int $target, ?int $persen = null,
        bool $kabariAplikasi = true, bool $kabariEmail = false, bool $sekaliSaja = true): array
    {
        $product->loadMissing('store');
        if ($user->akunPenjual() || $user->adminPlatform()) {
            throw new \DomainException('Akun penjual hanya pratinjau, Pantau Harga khusus akun pembeli.');
        }
        if ($user->pemilikToko($product->store_id)) {
            PeringatanProduk::where('user_id', $user->id)->where('product_id', $product->id)->delete();
            throw new \DomainException('Produk toko sendiri tidak bisa dipantau sebagai pembeli.');
        }
        if (! $product->is_active || $product->archived_at || ! $product->store?->is_active
            || $product->store?->dibekukan_pada || $product->disembunyikan_admin_pada) {
            throw new \DomainException('Produk ini sedang tidak tersedia untuk dipantau.');
        }
        $hargaPublik = (int) $product->price;
        if ($target < 1000 || $target >= $hargaPublik) {
            throw new \DomainException('Target harus minimal Rp1.000 dan di bawah harga publik sekarang ' . self::rp($hargaPublik) . '.');
        }
        if ($persen !== null && ! in_array($persen, self::PERSEN, true)) {
            throw new \DomainException('Pilihan target tidak dikenal.');
        }
        if (! $kabariAplikasi && ! $kabariEmail) {
            throw new \DomainException('Pilih minimal satu cara kabar, aplikasi atau email.');
        }

        $ada = self::untukProduk($user, $product);
        if (! $ada || ! $ada->aktif) {
            $aktif = PeringatanProduk::where('user_id', $user->id)->where('jenis', 'harga')
                ->where('aktif', true)
                ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>', now()))
                ->count();
            if ($aktif >= self::MAKS_AKTIF) {
                throw new \DomainException('Pantauan aktifmu sudah ' . self::MAKS_AKTIF . '. Berhentikan satu dulu sebelum menambah lagi.');
            }
        }

        $pantau = PeringatanProduk::updateOrCreate(
            ['user_id' => $user->id, 'product_id' => $product->id, 'jenis' => 'harga'],
            [
                'harga_awal' => $hargaPublik,
                'stok_awal' => (int) $product->stock,
                'harga_target' => $target,
                'persen_target' => $persen,
                'aktif' => true,
                'berlaku_sampai' => now()->addDays(self::MASA_HARI),
                'terakhir_dicek_pada' => now(),
                'harga_terakhir_dicek' => $hargaPublik,
                'sumber_terakhir' => 'Harga katalog',
                'kupon_id' => null,
                'deal_order_id' => null,
                'notifikasi_pada' => null,
                'email_pada' => null,
                'kabari_aplikasi' => $kabariAplikasi,
                'kabari_email' => $kabariEmail,
                'sekali_saja' => $sekaliSaja,
            ]
        );

        // Bila kupon publik atau deal sendiri sudah mencapai target, kabar
        // dibuat sekali oleh pemeriksa yang sama dengan jadwal berkala.
        self::cekSatu($pantau->fresh(['product.store', 'user']), true);

        return [$pantau->fresh(['product.store', 'kupon', 'deal']),
            'Pantauan aktif. Kami kabari sekali saat ' . $product->name . ' mencapai ' . self::rp($target)
            . ' atau lebih rendah, berlaku 30 hari.'];
    }

    public static function berhenti(User $user, PeringatanProduk $pantau): void
    {
        if ((int) $pantau->user_id !== (int) $user->id) {
            throw new \DomainException('Pantauan ini bukan milik akunmu.');
        }
        $pantau->update(['aktif' => false]);
    }

    /**
     * Harga publik terbaik untuk satu pcs.
     * Kupon gratis ongkir, beli gratis, dan paket tidak menurunkan harga
     * satu produk, jadi tidak dipakai sebagai pemicu.
     */
    public static function hargaTerbaik(User $user, Product $product): array
    {
        $product->loadMissing('store');
        $terbaik = [
            'harga' => (int) $product->price,
            'sumber' => 'Harga katalog',
            'kupon_id' => null,
            'deal_order_id' => null,
            'url' => '/toko/produk/' . $product->id,
        ];

        if (Schema::hasTable('kupons')) {
            $kupons = Kupon::with(['store', 'product'])->berlaku()
                ->whereIn('jenis', ['persen', 'nominal'])
                ->where(fn ($q) => $q->whereNull('store_id')->orWhere('store_id', $product->store_id))
                ->where(fn ($q) => $q->whereNull('product_id')->orWhere('product_id', $product->id))
                ->latest('id')->limit(100)->get();
            foreach ($kupons as $kupon) {
                $hasil = KuponPromo::evaluasi($kupon, [[
                    'product' => $product, 'qty' => 1, 'total' => (int) $product->price,
                ]], $user->id);
                if (! ($hasil['ok'] ?? false)) continue;
                $harga = max(0, (int) $product->price - (int) ($hasil['alokasi'][$product->id] ?? $hasil['diskon'] ?? 0));
                if ($harga < $terbaik['harga']) {
                    $terbaik = [
                        'harga' => $harga,
                        'sumber' => 'Kupon ' . $kupon->kode,
                        'kupon_id' => $kupon->id,
                        'deal_order_id' => null,
                        'url' => '/toko/kupon?kode=' . urlencode($kupon->kode),
                    ];
                }
            }
        }

        $deal = Order::where('user_id', $user->id)->where('product_id', $product->id)
            ->where('status', 'created')->whereNull('deal_checkout_at')
            ->whereNotNull('deal_expires_at')->where('deal_expires_at', '>', now())
            ->latest('id')->first();
        if ($deal) {
            $hargaDeal = intdiv((int) $deal->final_price, max(1, (int) $deal->qty));
            if ($hargaDeal < $terbaik['harga']) {
                $terbaik = [
                    'harga' => $hargaDeal,
                    'sumber' => 'Deal nego kamu',
                    'kupon_id' => null,
                    'deal_order_id' => $deal->id,
                    'url' => '/toko/pesanan/' . $deal->id . '/checkout',
                ];
            }
        }

        return $terbaik;
    }

    /** Cek satu pantauan dengan kunci baris agar notifikasi tidak dobel. */
    public static function cekSatu(PeringatanProduk $pantau, bool $kirimEmail = true): bool
    {
        if (! self::siap() || $pantau->jenis !== 'harga') return false;

        return DB::transaction(function () use ($pantau, $kirimEmail) {
            $segar = PeringatanProduk::with(['product.store', 'user'])
                ->whereKey($pantau->id)->lockForUpdate()->first();
            if (! $segar || ! $segar->aktif || ! $segar->user || ! $segar->product) return false;
            if ($segar->berlaku_sampai && $segar->berlaku_sampai->isPast()) {
                $segar->update(['aktif' => false, 'terakhir_dicek_pada' => now()]);
                return false;
            }
            $product = $segar->product;
            if (! $product->is_active || $product->archived_at || ! $product->store?->is_active
                || $product->store?->dibekukan_pada || $product->disembunyikan_admin_pada
                || $segar->user->akunPenjual() || $segar->user->pemilikToko($product->store_id)) {
                $segar->update(['aktif' => false, 'terakhir_dicek_pada' => now()]);
                return false;
            }

            if ((int) $product->stock < 1) {
                $segar->forceFill(['terakhir_dicek_pada' => now()])->save();
                return false;
            }
            $terbaik = self::hargaTerbaik($segar->user, $product);
            $target = (int) ($segar->harga_target ?: max(1, (int) $segar->harga_awal - 1));
            $tercapai = $terbaik['harga'] <= $target;
            $sudahDikabari = $segar->notifikasi_pada !== null;

            $segar->forceFill([
                'terakhir_dicek_pada' => now(),
                'harga_terakhir_dicek' => $terbaik['harga'],
                'sumber_terakhir' => $terbaik['sumber'],
                'kupon_id' => $terbaik['kupon_id'],
                'deal_order_id' => $terbaik['deal_order_id'],
            ]);

            if (! $tercapai) {
                // Harga naik lagi sesudah kabar lama: pantauan berulang boleh
                // mengabari lagi nanti, pantauan sekali tetap selesai.
                if (! $segar->sekali_saja) { $segar->notifikasi_pada = null; $segar->email_pada = null; }
                $segar->save();
                return false;
            }
            if ($sudahDikabari) {
                if ($segar->sekali_saja) $segar->aktif = false;
                $segar->save();
                return false;
            }

            $segar->notifikasi_pada = now();
            if ($segar->sekali_saja) $segar->aktif = false;
            $segar->save();

            if ($kirimEmail && $segar->kabari_email && ! $segar->email_pada) {
                self::kirimEmail($segar->fresh(['product.store', 'user']), $terbaik, $target);
            }
            return true;
        });
    }

    /** Pemeriksaan terjadwal, dibatasi per jalan agar anti spam dan ringan. */
    public static function cekSemua(int $batas = 500): array
    {
        $hasil = ['dicek' => 0, 'tercapai' => 0, 'kedaluwarsa' => 0];
        if (! self::siap()) return $hasil;
        $hasil['kedaluwarsa'] = PeringatanProduk::where('jenis', 'harga')->where('aktif', true)
            ->whereNotNull('berlaku_sampai')->where('berlaku_sampai', '<=', now())
            ->update(['aktif' => false]);
        PeringatanProduk::with(['product.store', 'user'])
            ->where('jenis', 'harga')->where('aktif', true)
            ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>', now()))
            ->orderBy('terakhir_dicek_pada')->limit(max(1, min($batas, 1000)))->get()
            ->each(function ($pantau) use (&$hasil) {
                $hasil['dicek']++;
                if (self::cekSatu($pantau)) $hasil['tercapai']++;
            });
        return $hasil;
    }

    private static function kirimEmail(PeringatanProduk $pantau, array $terbaik, int $target): void
    {
        $user = $pantau->user;
        if (! $user?->email) return;
        $pref = is_array($user->preferences) ? $user->preferences : [];
        if (($pref['notif_peringatan_harga'] ?? true) === false) return;
        // Jangan mengaku email terkirim bila mailer masih log atau array.
        $mailer = (string) config('mail.default', 'log');
        if (in_array($mailer, ['log', 'array'], true)) return;
        try {
            $isi = "Halo {$user->name},\n\nHarga {$pantau->product->name} di {$pantau->product->store->name} "
                . "sekarang " . self::rp((int) $terbaik['harga']) . " lewat {$terbaik['sumber']}, "
                . "mencapai targetmu " . self::rp($target) . ".\n\n"
                . "Buka LapakPilot: " . url($terbaik['url']) . "\n\n"
                . "Harga dan stok bisa berubah, cek lagi sebelum checkout.";
            Mail::raw($isi, function ($m) use ($user, $pantau) {
                $m->to($user->email)->subject('Harga turun: ' . $pantau->product->name);
            });
            $pantau->update(['email_pada' => now()]);
        } catch (\Throwable) {
            // Notifikasi aplikasi tetap tercatat, email gagal tidak mengulang spam.
        }
    }
}
