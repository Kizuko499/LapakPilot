<?php
namespace App\Support;

use App\Models\AgentLog;

/**
 * Presenter audit log untuk UI penjual. Nama tool internal tidak pernah
 * ditampilkan, payload context tidak pernah dirender, dan teks alasan atau
 * hasil diredaksi dari harga lantai, modal, token, email, dan nomor telepon.
 */
class JejakAgen {
    private const LABEL = [
        'serahkan_ke_agen' => ['Chat diserahkan ke Nara', 'Nara', '⇄'],
        'ambil_alih_penjual' => ['Chat diambil alih penjual', 'Penjual', '✋'],
        'tool:rapikan_katalog' => ['Katalog dirapikan Nara', 'Nara', '✦'],
        'tool:audit_margin' => ['Margin diperiksa Nara', 'Nara', '◈'],
        'tool:usul_pesanan_ulang' => ['Usulan pesanan ulang dibuat Nara', 'Nara', '↻'],
        'tool:hitung_tawaran' => ['Tawaran dihitung Nara', 'Nara', '◐'],
        'tool:buat_pesanan' => ['Pesanan dibuat Nara', 'Nara', '▣'],
        'tool:cari_produk' => ['Produk dicarikan Nara', 'Nara', '⌕'],
        'tool:eskalasi' => ['Diteruskan ke pemilik untuk keputusan', 'Nara', '⚑'],
        'tool:klarifikasi' => ['Nara meminta klarifikasi', 'Nara', '?'],
        'tool:sapa' => ['Sapaan dibalas Nara', 'Nara', '☺'],
        'tool:cek_ongkir' => ['Ongkir dicek Nara', 'Nara', '➤'],
        'tool:cek_cod' => ['COD dicek Nara', 'Nara', '✓'],
        'approval:approved' => ['Persetujuan pemilik diterima', 'Penjual', '✓'],
        'approval:rejected' => ['Persetujuan pemilik ditolak', 'Penjual', '×'],
        'approval:disetujui' => ['Usulan disetujui pemilik', 'Penjual', '✓'],
        'approval:ditolak' => ['Usulan ditolak pemilik', 'Penjual', '×'],
        'approval:pending' => ['Menunggu keputusan pemilik', 'Sistem', '◷'],
        'approval:pengingat' => ['Pengingat persetujuan dikirim', 'Sistem', '◷'],
        'approval:eskalasi' => ['Persetujuan dieskalasi ke pemilik', 'Sistem', '⚑'],
        'approval:balasan_menunggu' => ['Draf balasan menunggu persetujuan', 'Nara', '◷'],
        'guard:di_luar_jam_kerja' => ['Chat di luar jam kerja ditahan', 'Sistem', '◷'],
        'guard:bujukan_ditolak' => ['Bujukan pembeli ditolak pagar', 'Sistem', '⚑'],
        'drive:nara' => ['Aktivitas Drive lewat Nara', 'Nara', '▣'],
        'nego_lanjutan:pengingat' => ['Pengingat nego lanjutan dikirim', 'Sistem', '◷'],
        'nego_lanjutan:eskalasi' => ['Nego lanjutan dieskalasi ke pemilik', 'Sistem', '⚑'],
        'persetujuan:didelegasikan' => ['Keputusan didelegasikan ke Nara', 'Nara', '✓'],
        'persetujuan:nara_menyiapkan' => ['Nara menyiapkan keputusan pemilik', 'Nara', '✦'],
        'persetujuan:kembali_ke_pemilik' => ['Keputusan kembali ke pemilik', 'Sistem', '⚑'],
        'persetujuan:pengaturan_disimpan' => ['Pengaturan persetujuan agen disimpan', 'Penjual', '⚙'],
        'nara:batasan_disimpan' => ['Batasan Nara disimpan pemilik', 'Penjual', '⚙'],
        'nara:batasan_ditolak' => ['Permintaan ditolak batasan Nara', 'Sistem', '⚑'],
        'kupon_otomatis:dibuat' => ['Kupon otomatis dibuat dalam pagar', 'Nara', '%'],
        'jadwal:rekap_harian' => ['Rekap harian terjadwal dibuat', 'Sistem', '◷'],
        'rencana:langkah' => ['Langkah rencana dijalankan', 'Nara', '☰'],
        'staf:diundang' => ['Staf diundang', 'Penjual', '✉'],
        'staf:diundang_ulang' => ['Undangan staf dibuat ulang', 'Penjual', '✉'],
        'staf:diterima' => ['Undangan staf diterima', 'Staf', '✓'],
        'staf:peran_diubah' => ['Peran staf diubah', 'Penjual', '⚙'],
        'staf:dicabut' => ['Akses staf dicabut', 'Penjual', '⚑'],
        'staf:dihapus' => ['Staf dihapus dari daftar', 'Penjual', '×'],
        'staf:aksi' => ['Staf mengubah data toko', 'Staf', '✎'],
    ];

    public static function label(AgentLog $log): string {
        $aksi = (string) $log->action;
        if (isset(self::LABEL[$aksi])) return self::LABEL[$aksi][0];
        if (str_starts_with($aksi, 'approval:')) return 'Keputusan persetujuan pemilik';
        if (str_starts_with($aksi, 'persetujuan:')) return 'Pengaturan persetujuan diperbarui';
        if (str_starts_with($aksi, 'nego_lanjutan:')) return 'Nego lanjutan diperbarui';
        if (str_starts_with($aksi, 'guard:')) return 'Pagar toko menjaga chat';
        if (str_starts_with($aksi, 'jadwal:')) return 'Tugas terjadwal selesai';
        if (str_starts_with($aksi, 'drive:')) return 'Aktivitas Drive lewat Nara';
        if (str_starts_with($aksi, 'nara:')) return 'Batasan Nara diterapkan';
        if (str_starts_with($aksi, 'staf:')) return 'Aktivitas staf toko';
        if (str_starts_with($aksi, 'tool:')) return 'Nara menjalankan tugas toko';
        return 'Aktivitas toko tercatat';
    }

    public static function aktor(AgentLog $log): string {
        return self::LABEL[(string) $log->action][1] ?? 'Nara';
    }

    public static function ikon(AgentLog $log): string {
        return self::LABEL[(string) $log->action][2] ?? '•';
    }

    /** Redaksi teks bebas sebelum tampil: lantai, modal, token, email, telepon. */
    public static function redaksi(?string $teks): string {
        $t = trim((string) $teks);
        if ($t === '') return '';
        // Nilai sesudah kata sensitif disembunyikan seluruhnya.
        $t = preg_replace('/\b(?:harga lantai|lantai|modal|floor[_ ]?price|cost[_ ]?price|token|api[_ ]?key|password|kata sandi)\b\s*[:=]?\s*(?:rp\s*)?(?:[\d][\d.]*|[A-Za-z0-9_\-]{8,})/iu',
            'data sensitif disembunyikan', $t);
        $t = str_ireplace(['harga lantai efektif', 'harga lantai', 'di bawah lantai', 'melewati lantai', 'berhenti di lantai'],
            ['batas harga pemilik', 'batas harga pemilik', 'di bawah batas harga pemilik', 'melewati batas harga pemilik', 'berhenti di batas harga pemilik'], $t);
        $t = preg_replace('/\b[\w.+-]+@[\w-]+\.[\w.]+\b/u', 'email disembunyikan', $t);
        $t = preg_replace('/(?:\+?62|0)8\d{7,12}\b/u', 'nomor disembunyikan', $t);
        $t = preg_replace('/\b[A-Za-z0-9_\-]{32,}\b/u', 'kode disembunyikan', $t);
        // Nama tool internal yang terselip di teks bebas juga diganti label manusia.
        foreach (self::LABEL as $internal => [$label]) {
            $t = str_ireplace($internal, $label, $t);
        }
        $t = preg_replace('/\btool:[a-z_]+\b/iu', 'tugas Nara', $t);
        $t = preg_replace('/\b(?:approval|persetujuan|nego_lanjutan|jadwal|guard|drive|nara|rencana|kupon_otomatis|staf):[a-z_]+\b/iu', 'aktivitas toko', $t);
        // Keputusan nego mentah jadi bahasa manusia. Harga tawaran balik
        // yang sudah ditawarkan ke pembeli boleh tampil untuk pemilik,
        // harga batas pada eskalasi tidak pernah ikut.
        $t = preg_replace('/\bcounter\s*@\s*(rp[\d.]+)/iu', 'Tawaran balik Nara $1', $t);
        $t = preg_replace('/\baccept\s*@\s*(rp[\d.]+)/iu', 'Deal diterima Nara $1', $t);
        $t = preg_replace('/\bescalate\s*@\s*rp[\d.]+/iu', 'Diteruskan ke pemilik, harga batas disembunyikan', $t);
        $t = preg_replace('/\bcounter\b/iu', 'tawaran balik', $t);
        $t = preg_replace('/\b(?:below_floor|over_limit|deal_approval|agent_reply|coupon_rescue)\b/iu', 'persetujuan pemilik', $t);
        $t = preg_replace('/\b[a-z]+(?:_[a-z]+)+\b/iu', 'aktivitas toko', $t);
        return $t;
    }

    public static function alasan(AgentLog $log): string {
        $t = self::redaksi($log->reason);
        // Alasan nego lama menyebut lantai tanpa angka, samarkan istilahnya.
        return str_ireplace(['harga lantai efektif', 'harga lantai', 'di bawah lantai', 'melewati lantai', 'berhenti di lantai'],
            ['batas harga pemilik', 'batas harga pemilik', 'di bawah batas harga pemilik', 'melewati batas harga pemilik', 'berhenti di batas harga pemilik'], $t);
    }
    public static function hasil(AgentLog $log): string { return self::redaksi($log->result); }

    /** Label manusia untuk aksi jurnal sambungan dan ulasan. */
    public static function labelJurnal(?string $aksi): string {
        $map = [
            'kode_dibuat' => 'Kode dibuat', 'terhubung' => 'Terhubung', 'diputuskan' => 'Diputuskan',
            'uji_kirim' => 'Uji kirim', 'uji_akses' => 'Uji akses', 'akses_drive' => 'Akses Drive',
            'notifikasi' => 'Notifikasi', 'pengaturan' => 'Pengaturan',
            'verifikasi_email' => 'Verifikasi email', 'pilihan_folder' => 'Pilihan folder',
            'oauth' => 'Hubungkan Google', 'keputusan_telegram' => 'Keputusan Telegram',
            'perintah_telegram' => 'Perintah Telegram', 'hubungkan_telegram' => 'Hubungkan bot Telegram', 'hubungkan_email' => 'Hubungkan email SMTP', 'hubungkan_discord' => 'Hubungkan Discord',
            'uji_bot_telegram' => 'Uji bot Telegram', 'menu_telegram' => 'Menu command Telegram', 'jadwal_sambungan' => 'Jadwal sambungan', 'nara_drive' => 'Aktivitas Drive lewat Nara',
            'pengingat_persetujuan' => 'Pengingat persetujuan', 'eskalasi_persetujuan' => 'Eskalasi persetujuan',
            'pengingat_nego_lanjutan' => 'Pengingat nego lanjutan', 'eskalasi_nego_lanjutan' => 'Eskalasi nego lanjutan',
        ];
        $a = trim((string) $aksi);
        if (isset($map[$a])) return $map[$a];
        if ($a === '' || preg_match('/^[a-z0-9_:.-]+$/', $a)) return 'Aktivitas toko tercatat';
        return self::redaksi($a);
    }
}
