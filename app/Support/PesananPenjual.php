<?php

namespace App\Support;

use App\Models\Alamat;
use App\Models\Order;

/**
 * Presenter halaman Pesanan penjual: label, peringatan, umur, alamat, hemat.
 * Semua angka dari server, harga lantai tidak pernah ikut ditampilkan.
 */
class PesananPenjual
{
    public const SUMBER = [
        'agent' => 'Agen AI',
        'human' => 'Checkout langsung',
    ];

    public const METODE = [
        'cod' => 'COD, bayar di tempat',
        'qris_manual' => 'QRIS manual, diverifikasi toko',
        'ewallet_gopay' => 'E-Wallet GoPay',
        'ewallet_ovo' => 'E-Wallet OVO',
        'ewallet_dana' => 'E-Wallet DANA',
        'ewallet_shopeepay' => 'E-Wallet ShopeePay',
        'ewallet_linkaja' => 'E-Wallet LinkAja',
        'va_bca' => 'Virtual Account BCA',
        'va_mandiri' => 'Virtual Account Mandiri',
        'va_bri' => 'Virtual Account BRI',
        'va_bni' => 'Virtual Account BNI',
        'va_bsi' => 'Virtual Account BSI',
        'va_permata' => 'Virtual Account Permata',
    ];

    public static function labelSumber(Order $o): string
    {
        if ($o->source === 'agent') {
            return $o->conversation_id ? 'Agen AI, hasil nego' : 'Agen AI';
        }
        if ($o->source === 'nara_manual') return 'Pesanan manual Nara, disetujui pemilik';
        return 'Checkout langsung';
    }

    public static function labelMetode(?string $metode): string
    {
        return $metode ? (self::METODE[$metode] ?? $metode) : 'Belum tercatat';
    }

    /** Hemat pembeli terhadap harga normal produk saat ini, tidak pernah negatif. */
    public static function hemat(Order $o): int
    {
        if (! $o->product || $o->status === 'cancelled') return 0;
        return max(0, (int) $o->product->price * (int) $o->qty - (int) $o->final_price);
    }

    /** Umur pesanan ringkas, mis. "2 jam", "3 hari". */
    public static function umur(Order $o): string
    {
        return $o->created_at->diffForHumans(null, true);
    }

    /**
     * Peringatan yang perlu tindakan penjual.
     * @return array<int, array{jenis:string, teks:string}>
     */
    public static function peringatan(Order $o): array
    {
        $hasil = [];
        $sejakStatus = $o->status_diubah_pada ?? $o->updated_at ?? $o->created_at;
        $jamDiStatus = $sejakStatus ? $sejakStatus->diffInHours(now()) : 0;

        if (in_array($o->status, ['waiting_approval', 'created', 'paid', 'packed'], true) && $jamDiStatus >= 24) {
            $hasil[] = ['jenis' => 'macet', 'teks' => 'Macet di status ini ' . $sejakStatus->diffForHumans(null, true) . ', perlu diproses'];
        }
        if ($o->status === 'shipped' && $jamDiStatus >= 72) {
            $hasil[] = ['jenis' => 'macet', 'teks' => 'Sudah dikirim ' . $sejakStatus->diffForHumans(null, true) . ', cek kabar kurir dan pembeli'];
        }
        if (in_array($o->status, ['waiting_approval', 'created'], true) && ! $o->deal_checkout_at && $o->deal_expires_at) {
            if ($o->deal_expires_at->isPast()) {
                $hasil[] = ['jenis' => 'deal', 'teks' => 'Deal sudah lewat batas checkout, harga normal berlaku lagi'];
            } elseif (now()->diffInHours($o->deal_expires_at) <= 6) {
                $hasil[] = ['jenis' => 'deal', 'teks' => 'Deal kedaluwarsa ' . $o->deal_expires_at->diffForHumans() . ', ingatkan pembeli checkout'];
            }
        }
        if (! in_array($o->status, ['done', 'cancelled'], true) && $o->product) {
            if ((int) $o->product->stock <= 0) {
                $hasil[] = ['jenis' => 'stok', 'teks' => 'Stok produk habis, siapkan pesanan ulang'];
            } elseif ((int) $o->product->stock <= 3) {
                $hasil[] = ['jenis' => 'stok', 'teks' => 'Stok produk tinggal ' . (int) $o->product->stock . ' pcs'];
            }
        }
        return $hasil;
    }

    /**
     * Alamat kirim terbaik yang tercatat, beserta asal datanya yang jujur.
     * @return array{teks:?string, asal:string, telepon:?string, kota:?string}
     */
    public static function alamat(Order $o): array
    {
        $telepon = $o->user?->phone;
        if ($o->shipping_address) {
            return ['teks' => $o->shipping_address, 'asal' => 'Snapshot alamat saat checkout',
                'telepon' => $telepon, 'kota' => $o->user?->city];
        }
        if ($o->user_id) {
            $utama = Alamat::where('user_id', $o->user_id)->orderByDesc('utama')->first();
            if ($utama) {
                return ['teks' => $utama->alamat . ', ' . $utama->kota,
                    'asal' => 'Alamat tersimpan pembeli, snapshot checkout pesanan lama belum tercatat',
                    'telepon' => $telepon, 'kota' => $utama->kota];
            }
        }
        if ($o->user?->address) {
            return ['teks' => $o->user->address,
                'asal' => 'Alamat profil pembeli, snapshot checkout pesanan lama belum tercatat',
                'telepon' => $telepon, 'kota' => $o->user->city];
        }
        return ['teks' => null, 'asal' => 'Alamat belum tercatat, tanyakan ke pembeli lewat chat',
            'telepon' => $telepon, 'kota' => $o->user?->city];
    }

    /** Aksi utama berikutnya per status, null bila status akhir atau menunggu persetujuan. */
    public static function aksiUtama(Order $o): ?array
    {
        if ($o->payment_method === 'qris_manual' && $o->status === 'created'
            && $o->payment_status !== 'terverifikasi') return null;
        $idx = StatusPesanan::indeks($o->status);
        if ($idx < 0) return null;
        $berikut = StatusPesanan::ALUR[$idx + 1] ?? null;
        if (! $berikut) return null;
        $label = [
            'paid' => $o->payment_method === 'cod' ? 'Konfirmasi COD' : 'Tandai Dibayar',
            'packed' => 'Mulai Kemas',
            'shipped' => 'Tandai Dikirim',
            'done' => 'Tandai Selesai',
        ][$berikut] ?? 'Majukan status';
        return ['status' => $berikut, 'label' => $label];
    }
}
