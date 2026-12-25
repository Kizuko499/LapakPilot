<?php

namespace App\Support;

/**
 * Peta satu menu Rekap dan Optimasi.
 *
 * Tab utama hanya enam. Bab rekap lama tetap utuh sebagai subtab di tab
 * yang relevan, jadi tidak ada fitur yang hilang saat menu digabung.
 * Semua angka rekap tetap dihitung RekapPenjual dari server, tab Tugas
 * Optimasi hanya berisi tindak lanjut, bukan salinan angka rekap.
 */
class RekapOptimasiTab
{
    public const TAB = [
        'ringkasan' => 'Ringkasan',
        'penjualan' => 'Penjualan',
        'produk' => 'Produk',
        'nara' => 'Nara',
        'tugas' => 'Tugas Optimasi',
        'staf' => 'Staf',
    ];

    /** Bab RekapPenjual per tab. Tab tugas dan staf tidak memakai bab. */
    public const BAB_PER_TAB = [
        'ringkasan' => ['keseluruhan'],
        'penjualan' => ['penjualan', 'pesanan', 'pembayaran', 'pelanggan'],
        'produk' => ['produk'],
        'nara' => ['agen', 'nego', 'kupon'],
        'tugas' => [],
        'staf' => [],
    ];

    public static function tabSah(?string $tab): string
    {
        return isset(self::TAB[$tab]) ? $tab : 'ringkasan';
    }

    public static function tabUntukBab(?string $bab): string
    {
        foreach (self::BAB_PER_TAB as $tab => $daftar) {
            if (in_array($bab, $daftar, true)) {
                return $tab;
            }
        }
        return 'ringkasan';
    }

    /** Bab sah untuk tab ini, jatuh ke bab pertama tab bila tidak cocok. */
    public static function babSah(string $tab, ?string $bab): ?string
    {
        $daftar = self::BAB_PER_TAB[$tab] ?? [];
        if ($daftar === []) {
            return null;
        }
        return in_array($bab, $daftar, true) ? $bab : $daftar[0];
    }

    /** Daftar subtab bab berlabel untuk tab ini. */
    public static function babList(string $tab): array
    {
        $hasil = [];
        foreach (self::BAB_PER_TAB[$tab] ?? [] as $bab) {
            $hasil[$bab] = RekapPenjual::BAB[$bab];
        }
        return $hasil;
    }

    public static function url(string $tab, array $query = []): string
    {
        $query = array_filter(['tab' => self::tabSah($tab)] + $query,
            fn ($v) => $v !== null && $v !== '');
        return '/rekap-optimasi?' . http_build_query($query);
    }
}
