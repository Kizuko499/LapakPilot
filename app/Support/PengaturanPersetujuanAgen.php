<?php
namespace App\Support;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Guardrail;
use App\Services\Persetujuan\KeputusanPersetujuan;

/**
 * Delegasi keputusan persetujuan dari pemilik ke Nara atau aturan otomatis.
 * Pagar keras server selalu menang: refund dan komplain tidak pernah
 * disetujui atau ditolak otomatis, tawaran di bawah lantai tidak pernah
 * disetujui pada harga tawaran itu, dan nilai di atas Rp500.000 selalu
 * kembali ke manusia. Harga lantai dan modal tidak masuk pesan pembeli.
 */
class PengaturanPersetujuanAgen {
    public const MODES = [
        'ask' => 'Tanya saya dulu',
        'nara' => 'Nara putuskan dalam batas saya',
        'auto' => 'Setujui otomatis dalam batas',
        'reject' => 'Tolak otomatis di luar batas',
    ];
    public const JENIS = [
        'below_floor' => ['Nego di bawah batas harga', 'Nara hanya boleh counter atau setuju pada batas harga pemilik, tidak pernah pada tawaran di bawahnya.'],
        'over_limit' => ['Pesanan besar', 'Pesanan di atas batas mandiri hanya dilepas bila totalnya masuk batas delegasi dan tidak melewati Rp500.000.'],
        'refund' => ['Refund', 'Terkunci manusia. Nara menyiapkan ringkasan, pemilik yang memutuskan setuju atau tolak.'],
        'complaint' => ['Komplain', 'Nara menyiapkan ringkasan dan rekomendasi, keputusan akhir tetap pemilik.'],
        'coupon_rescue' => ['Kupon penyelamat', 'Kupon hanya aktif bila persen dan pagar kupon pemilik terpenuhi.'],
        'catalog' => ['Perubahan katalog', 'Deskripsi hasil rapian hanya diterapkan bila isinya aman dan produk milik toko ini.'],
    ];
    public const PRESET = [
        'aman' => ['label' => 'Aman', 'modes' => ['below_floor'=>'ask','over_limit'=>'ask','refund'=>'ask','complaint'=>'ask','coupon_rescue'=>'ask','catalog'=>'ask']],
        'seimbang' => ['label' => 'Seimbang', 'modes' => ['below_floor'=>'nara','over_limit'=>'nara','refund'=>'ask','complaint'=>'nara','coupon_rescue'=>'nara','catalog'=>'nara']],
        'cepat' => ['label' => 'Cepat', 'modes' => ['below_floor'=>'auto','over_limit'=>'auto','refund'=>'ask','complaint'=>'nara','coupon_rescue'=>'auto','catalog'=>'auto']],
    ];

    public static function bawaan(): array {
        return ['modes' => self::PRESET['aman']['modes'],
            'limits' => array_fill_keys(array_keys(self::JENIS), AntreanPersetujuan::BATAS_MANUSIA)];
    }
    public static function dariGuardrail(?Guardrail $g): array {
        $b = self::bawaan();
        return self::normalisasi(is_array($g?->approval_modes) ? $g->approval_modes : $b['modes'],
            is_array($g?->approval_limits) ? $g->approval_limits : $b['limits']);
    }
    public static function normalisasi(array $modes, array $limits): array {
        $outModes = []; $outLimits = [];
        foreach (self::JENIS as $jenis => $_) {
            $mode = (string) ($modes[$jenis] ?? 'ask');
            if (! isset(self::MODES[$mode])) $mode = 'ask';
            // Pagar keras, pilihan berbahaya diturunkan sebelum disimpan.
            if ($jenis === 'refund' && in_array($mode, ['auto','reject'], true)) $mode = 'ask';
            if ($jenis === 'complaint' && in_array($mode, ['auto','reject'], true)) $mode = 'nara';
            $outModes[$jenis] = $mode;
            $outLimits[$jenis] = max(0, min(AntreanPersetujuan::BATAS_MANUSIA, (int) ($limits[$jenis] ?? AntreanPersetujuan::BATAS_MANUSIA)));
        }
        return ['modes' => $outModes, 'limits' => $outLimits];
    }
    public static function dampak(array $setelan): array {
        $setelan = self::normalisasi($setelan['modes'] ?? [], $setelan['limits'] ?? []);
        $hasil = [];
        foreach (self::JENIS as $jenis => [$label, $catatan]) {
            $mode = $setelan['modes'][$jenis]; $batas = $setelan['limits'][$jenis];
            $teks = match (true) {
                $jenis === 'refund' => 'Selalu masuk antrean pemilik. Nara hanya merangkum.',
                $jenis === 'complaint' && $mode === 'nara' => 'Nara merangkum dan memberi rekomendasi, pemilik memutuskan.',
                $mode === 'ask' => 'Selalu masuk Antrean Persetujuan pemilik.',
                $mode === 'reject' => 'Ditolak sopan tanpa menunggu pemilik, tetap tercatat di audit.',
                $jenis === 'below_floor' && $mode === 'nara' => 'Nara counter pada batas harga pemilik sampai Rp' . number_format($batas, 0, ',', '.') . ', tidak pernah di bawahnya.',
                $jenis === 'below_floor' => 'Deal dibuat pada batas harga pemilik sampai Rp' . number_format($batas, 0, ',', '.') . ', tidak pernah di bawahnya.',
                $jenis === 'coupon_rescue' => 'Kupon penyelamat aktif sendiri hanya di dalam pagar kupon pemilik.',
                $jenis === 'catalog' => 'Rapian katalog diterapkan sendiri sesudah cek keamanan isi.',
                default => 'Diputuskan sendiri sampai Rp' . number_format($batas, 0, ',', '.') . '. Di atas itu kembali ke pemilik.',
            };
            $hasil[] = ['jenis' => $jenis, 'label' => $label, 'mode' => $mode,
                'mode_label' => self::MODES[$mode], 'batas' => $batas, 'teks' => $teks, 'catatan' => $catatan];
        }
        return $hasil;
    }

    /** Terapkan delegasi pada approval yang baru dibuat. */
    public static function terapkan(Approval $approval): array {
        $approval->loadMissing('store.guardrail', 'conversation');
        $jenis = $approval->type === 'catalog' ? 'catalog' : $approval->type;
        if (! isset(self::JENIS[$jenis])) return ['status' => $approval->status, 'didelegasikan' => false];
        $setelan = self::dariGuardrail($approval->store?->guardrail);
        $mode = $setelan['modes'][$jenis]; $batas = $setelan['limits'][$jenis];
        $batasanNara = BatasanNara::dariToko($approval->store);
        $batas = min($batas, $batasanNara['batas_nominal_persetujuan']);
        $kemampuanBatas = match ($jenis) {
            'below_floor', 'over_limit' => 'nego',
            'coupon_rescue' => 'kupon',
            'catalog' => 'katalog',
            default => 'chat',
        };
        if (! BatasanNara::boleh($approval->store, $kemampuanBatas)) {
            BatasanNara::audit($approval->store, 'nara:batasan_ditolak',
                'Delegasi ' . self::JENIS[$jenis][0] . ' ditahan batasan Nara, keputusan kembali ke pemilik.',
                ['kemampuan' => BatasanNara::label($kemampuanBatas)]);
            return ['status' => 'pending', 'didelegasikan' => false, 'mode' => $mode, 'alasan' => 'batasan Nara'];
        }
        $nilai = AntreanPersetujuan::nilai($approval);
        if ($jenis === 'below_floor') $nilai = (int) (($approval->payload['floor_price'] ?? 0) * max(1, (int) ($approval->payload['qty'] ?? 1)));

        if (in_array($jenis, ['refund','complaint'], true)) {
            if ($mode === 'nara') {
                $rekomendasi = $jenis === 'refund'
                    ? 'Rekomendasi Nara: periksa bukti pembayaran dan status pesanan, lalu pemilik memutuskan refund.'
                    : 'Rekomendasi Nara: baca kronologi pembeli, siapkan pengganti atau solusi, lalu pemilik memutuskan.';
                if (! str_contains((string) $approval->reason, 'Rekomendasi Nara:')) {
                    $approval->update(['reason' => trim($approval->reason . ' ' . $rekomendasi)]);
                }
                self::log($approval, 'persetujuan:nara_menyiapkan', 'Nara menyiapkan ringkasan ' . self::JENIS[$jenis][0] . ', keputusan akhir tetap pemilik.');
            }
            return ['status' => 'pending', 'didelegasikan' => $mode === 'nara', 'mode' => $mode];
        }
        if ($mode === 'ask') return ['status' => 'pending', 'didelegasikan' => false, 'mode' => $mode];
        if ($nilai > $batas || $nilai > AntreanPersetujuan::BATAS_MANUSIA) {
            self::log($approval, 'persetujuan:kembali_ke_pemilik', 'Nilai keputusan melewati batas delegasi, kembali ke pemilik.');
            return ['status' => 'pending', 'didelegasikan' => false, 'mode' => $mode, 'alasan' => 'melewati batas'];
        }
        $keputusan = app(KeputusanPersetujuan::class);
        $via = $mode === 'nara' ? 'nara' : 'otomatis';
        $oleh = $mode === 'nara' ? 'Nara' : 'Aturan otomatis pemilik';
        $opsi = ['via' => $via, 'diputuskan_oleh' => $oleh, 'delegasi_terverifikasi' => true,
            'catatan' => 'Diputuskan sesuai Pengaturan Nara pemilik dalam batas server.'];
        if ($mode === 'reject') {
            $hasil = $keputusan->tolak($approval, $opsi + ['alasan' => 'Di luar batas yang ditetapkan pemilik.']);
        } elseif ($jenis === 'below_floor') {
            $lantai = (int) ($approval->payload['floor_price'] ?? 0);
            $produk = AntreanPersetujuan::produk($approval);
            if (! $produk || $lantai <= 0 || $lantai < (int) $produk->floor_price) {
                return ['status' => 'pending', 'didelegasikan' => false, 'mode' => $mode];
            }
            $hasil = $mode === 'nara'
                ? $keputusan->setujui($approval, $opsi + ['counter_harga' => $lantai])
                : $keputusan->setujui($approval, $opsi + ['edit_harga' => $lantai, 'edit_qty' => max(1, (int) ($approval->payload['qty'] ?? 1))]);
        } elseif ($jenis === 'catalog') {
            $isi = (string) ($approval->payload['after'] ?? '');
            if ($isi === '' || preg_match('/harga\s+lantai|harga\s+modal|\bmodal\b|floor[_ ]?price|cost[_ ]?price/i', $isi)) {
                return ['status' => 'pending', 'didelegasikan' => false, 'mode' => $mode];
            }
            $hasil = $keputusan->setujui($approval, $opsi);
        } else {
            $hasil = $keputusan->setujui($approval, $opsi);
        }
        $approval->refresh();
        if (($hasil['ok'] ?? false)) {
            self::log($approval, 'persetujuan:didelegasikan', self::JENIS[$jenis][0] . ' diputuskan ' . $oleh . ' dalam batas pemilik.');
        }
        return ['status' => $approval->status, 'didelegasikan' => (bool) ($hasil['ok'] ?? false),
            'mode' => $mode, 'pesan' => $hasil['pesan'] ?? null];
    }
    private static function log(Approval $a, string $aksi, string $hasil): void {
        AgentLog::create(['store_id' => $a->store_id, 'conversation_id' => $a->conversation_id,
            'action' => $aksi, 'context' => json_encode(['approval_id' => $a->id, 'type' => $a->type]),
            'reason' => 'Pengaturan Nara pemilik diterapkan dengan pagar server.', 'result' => $hasil]);
    }
}
