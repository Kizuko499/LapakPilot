<?php
namespace App\Support;

use App\Models\LaporanModerasi;
use App\Models\PengajuanRefund;
use App\Models\PengaturanPlatform;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * AI khusus admin platform.
 *
 * Data yang dikirim ke model hanya agregat anonim: jumlah, kategori,
 * dan rentang nominal. Nama, email, nomor, alamat, harga lantai, dan
 * modal tidak pernah ikut. AI hanya meringkas dan mengusulkan, semua
 * eksekusi tetap lewat formulir konfirmasi manusia yang sudah ada.
 */
class AiAdminPlatform
{
    /** Agregat anonim dari server, satu sumber angka. */
    public static function agregat($pengguna = null): array
    {
        $atur = PengaturanPlatform::raka();
        // Tab AI tidak membuka agregat domain yang tidak diizinkan untuk admin ini.
        $boleh = fn (string $tab) => $pengguna === null || $pengguna->pengelolaUtama() || $pengguna->bolehTabAdmin($tab);
        $laporan = ['menunggu' => 0, 'per_jenis' => [], 'target_berulang' => 0, 'terlama_hari' => 0, 'risiko_tinggi' => 0, 'pelapor_spam' => 0, 'hari_ini' => 0, 'toko_berisiko' => 0];
        if (($atur['sertakan_laporan'] ?? true) && $boleh('moderasi') && LaporanModerasi::siap()) {
            $menunggu = LaporanModerasi::where('status', 'menunggu');
            $laporan['menunggu'] = (clone $menunggu)->count();
            $laporan['per_jenis'] = (clone $menunggu)
                ->selectRaw('jenis, COUNT(*) as jumlah')->groupBy('jenis')
                ->pluck('jumlah', 'jenis')->all();
            $laporan['target_berulang'] = (clone $menunggu)
                ->selectRaw('jenis, target_id, COUNT(*) as jumlah')
                ->groupBy('jenis', 'target_id')->having('jumlah', '>=', 3)->get()->count();
            $terlama = (clone $menunggu)->oldest()->value('created_at');
            $laporan['terlama_hari'] = $terlama ? (int) now()->diffInDays($terlama) : 0;
            $laporan['risiko_tinggi'] = (clone $menunggu)->oldest()->limit(200)->get()
                ->filter(fn ($l) => $l->skorRisiko() >= 70)->count();
            $laporan['pelapor_spam'] = LaporanModerasi::where('created_at', '>=', now()->subDay())
                ->whereNotNull('pelapor_id')->selectRaw('pelapor_id, COUNT(*) as jumlah')
                ->groupBy('pelapor_id')->having('jumlah', '>=', 5)->get()->count();
            $laporan['hari_ini'] = LaporanModerasi::whereDate('created_at', now()->toDateString())->count();
            if ($boleh('toko')) {
                $laporan['toko_berisiko'] = (clone $menunggu)->where('jenis', 'toko')
                    ->selectRaw('target_id, COUNT(*) as jumlah')->groupBy('target_id')
                    ->having('jumlah', '>=', 3)->get()->count();
            }
        }
        $sengketa = ['terbuka' => 0, 'refund_menunggu' => 0, 'menunggu_lebih_3_hari' => 0, 'nominal_total' => 0, 'menua_7_hari' => 0, 'hari_ini' => 0];
        if (($atur['sertakan_sengketa'] ?? true) && $boleh('sengketa') && Schema::hasTable('refund_requests')) {
            $sengketa['terbuka'] = PengajuanRefund::whereNotNull('sengketa_pada')
                ->whereNull('diputuskan_admin_pada')->count();
            $sengketa['refund_menunggu'] = PengajuanRefund::where('status', 'diajukan')->count();
            $sengketa['menunggu_lebih_3_hari'] = PengajuanRefund::where('status', 'diajukan')
                ->where('created_at', '<', now()->subDays(3))->count();
            $sengketa['nominal_total'] = (int) PengajuanRefund::whereNotNull('sengketa_pada')
                ->whereNull('diputuskan_admin_pada')->sum('nominal');
            $sengketa['menua_7_hari'] = PengajuanRefund::whereNotNull('sengketa_pada')
                ->whereNull('diputuskan_admin_pada')->where('sengketa_pada', '<', now()->subDays(7))->count();
            $sengketa['hari_ini'] = PengajuanRefund::whereDate('sengketa_pada', now()->toDateString())->count();
        }
        $pantau = ['sambungan_bermasalah' => 0, 'jurnal_gagal_7_hari' => 0, 'antrean_gagal' => 0, 'gagal_hari_ini' => 0];
        if (($atur['sertakan_pantau'] ?? true) && $boleh('pantau') && Schema::hasTable('sambungan_toko')) {
            $pantau['sambungan_bermasalah'] = DB::table('sambungan_toko')
                ->whereNotIn('status', ['terhubung', 'aktif'])->count();
        }
        if (($atur['sertakan_pantau'] ?? true) && $boleh('pantau') && Schema::hasTable('jurnal_sambungan')) {
            $pantau['jurnal_gagal_7_hari'] = DB::table('jurnal_sambungan')
                ->whereIn('status', ['gagal', 'diblokir', 'error'])
                ->where('created_at', '>=', now()->subDays(7))->count();
            $pantau['gagal_hari_ini'] = DB::table('jurnal_sambungan')
                ->whereIn('status', ['gagal', 'diblokir', 'error'])
                ->whereDate('created_at', now()->toDateString())->count();
        }
        if (($atur['sertakan_pantau'] ?? true) && $boleh('pantau') && Schema::hasTable('failed_jobs')) {
            try { $pantau['antrean_gagal'] = DB::table('failed_jobs')->count(); } catch (\Throwable) {}
        }
        return ['laporan' => $laporan, 'sengketa' => $sengketa, 'pantau' => $pantau, 'disertakan' => [
            'laporan' => (bool) ($atur['sertakan_laporan'] ?? true) && $boleh('moderasi'),
            'sengketa' => (bool) ($atur['sertakan_sengketa'] ?? true) && $boleh('sengketa'),
            'pantau' => (bool) ($atur['sertakan_pantau'] ?? true) && $boleh('pantau'),
            'toko_berisiko' => (bool) ($atur['sertakan_laporan'] ?? true) && $boleh('moderasi') && $boleh('toko'),
        ]];
    }

    /** Anomali dari aturan server, bukan tebakan model. */
    public static function anomali(array $a): array
    {
        $hasil = [];
        if ($a['laporan']['target_berulang'] > 0) {
            $hasil[] = $a['laporan']['target_berulang'] . ' target dilaporkan 3 kali atau lebih dan masih menunggu.';
        }
        if ($a['laporan']['terlama_hari'] >= 3) {
            $hasil[] = 'Laporan tertua sudah menunggu ' . $a['laporan']['terlama_hari'] . ' hari.';
        }
        if ($a['sengketa']['menunggu_lebih_3_hari'] > 0) {
            $hasil[] = $a['sengketa']['menunggu_lebih_3_hari'] . ' refund menunggu keputusan toko lebih dari 3 hari.';
        }
        if ($a['pantau']['jurnal_gagal_7_hari'] >= 10) {
            $hasil[] = 'Kegagalan sambungan ' . $a['pantau']['jurnal_gagal_7_hari'] . ' kali dalam 7 hari, di atas wajar.';
        }
        if (($a['laporan']['risiko_tinggi'] ?? 0) > 0) {
            $hasil[] = $a['laporan']['risiko_tinggi'] . ' laporan berisiko tinggi di antrean prioritas.';
        }
        if (($a['laporan']['pelapor_spam'] ?? 0) > 0) {
            $hasil[] = $a['laporan']['pelapor_spam'] . ' pelapor mengirim 5 laporan atau lebih dalam 24 jam, sinyal spam.';
        }
        if (($a['sengketa']['menua_7_hari'] ?? 0) > 0) {
            $hasil[] = $a['sengketa']['menua_7_hari'] . ' sengketa terbuka menua lebih dari 7 hari.';
        }
        if ($a['pantau']['antrean_gagal'] > 0) {
            $hasil[] = $a['pantau']['antrean_gagal'] . ' proses antrean gagal tercatat.';
        }
        return $hasil;
    }

    /** Usul tindakan, selalu dieksekusi manusia lewat formulir konfirmasi. */
    public static function usul(array $a, $pengguna = null): array
    {
        $hasil = [];
        $disertakan = $a['disertakan'] ?? ['laporan' => true, 'sengketa' => true, 'pantau' => true];
        if (($disertakan['laporan'] ?? false) && $a['laporan']['menunggu'] > 0) {
            $hasil[] = ['teks' => 'Tinjau ' . $a['laporan']['menunggu'] . ' laporan menunggu, mulai yang paling lama dan target berulang.',
                'url' => '/admin/moderasi', 'label' => 'Lihat tab terkait'];
        }
        if (($disertakan['sengketa'] ?? false) && ($a['sengketa']['terbuka'] > 0 || $a['sengketa']['menunggu_lebih_3_hari'] > 0)) {
            $hasil[] = ['teks' => 'Putuskan sengketa terbuka dan refund yang lama menunggu toko.',
                'url' => '/admin/sengketa', 'label' => 'Lihat tab terkait'];
        }
        if (($disertakan['pantau'] ?? false) && ($a['pantau']['sambungan_bermasalah'] > 0 || $a['pantau']['antrean_gagal'] > 0)) {
            $hasil[] = ['teks' => 'Periksa sambungan bermasalah dan error antrean sebelum jadi keluhan toko.',
                'url' => '/admin/pantau', 'label' => 'Lihat tab terkait'];
        }
        if (! $hasil && ($pengguna === null || $pengguna->pengelolaUtama() || $pengguna->bolehTabAdmin('toko'))) {
            $hasil[] = ['teks' => 'Tidak ada tindakan mendesak. Pantau berkala dan verifikasi toko baru.',
                'url' => '/admin/toko', 'label' => 'Lihat tab terkait'];
        }
        return $hasil;
    }

    /** Ambang peringatan milik admin ini, demo tidak pernah menyimpannya. */
    public static function ambang($pengguna = null): array
    {
        $bawaan = ['ambang_sengketa' => 5, 'ambang_moderasi' => 10, 'briefing_aktif' => true];
        if (! $pengguna || ! isset($pengguna->id)) return $bawaan;
        $nilai = PengaturanPlatform::ambil('raka_ambang_' . (int) $pengguna->id, $bawaan);
        return [
            'ambang_sengketa' => max(1, min(10000, (int) ($nilai['ambang_sengketa'] ?? 5))),
            'ambang_moderasi' => max(1, min(10000, (int) ($nilai['ambang_moderasi'] ?? 10))),
            'briefing_aktif' => (bool) ($nilai['briefing_aktif'] ?? true),
        ];
    }

    public static function simpanAmbang($pengguna, array $nilai): array
    {
        $bersih = [
            'ambang_sengketa' => max(1, min(10000, (int) ($nilai['ambang_sengketa'] ?? 5))),
            'ambang_moderasi' => max(1, min(10000, (int) ($nilai['ambang_moderasi'] ?? 10))),
            'briefing_aktif' => (bool) ($nilai['briefing_aktif'] ?? true),
        ];
        PengaturanPlatform::simpan('raka_ambang_' . (int) $pengguna->id, $bersih);
        return $bersih;
    }

    /** Peringatan ambang dari angka server. Raka menandai, tidak mengeksekusi. */
    public static function peringatan(array $a, $pengguna = null): array
    {
        $ambang = self::ambang($pengguna);
        $hasil = [];
        if (($a['disertakan']['sengketa'] ?? false) && $a['sengketa']['terbuka'] >= $ambang['ambang_sengketa']) {
            $hasil[] = $a['sengketa']['terbuka'] . ' sengketa terbuka mencapai ambang ' . $ambang['ambang_sengketa'] . '.';
        }
        if (($a['disertakan']['laporan'] ?? false) && $a['laporan']['menunggu'] >= $ambang['ambang_moderasi']) {
            $hasil[] = $a['laporan']['menunggu'] . ' laporan moderasi menunggu mencapai ambang ' . $ambang['ambang_moderasi'] . '.';
        }
        return $hasil;
    }

    private static function bolehDomain($pengguna, string $domain): bool
    {
        $atur = PengaturanPlatform::raka();
        $tab = ['laporan' => 'moderasi', 'sengketa' => 'sengketa', 'pantau' => 'pantau'][$domain] ?? 'ai';
        $sumber = (bool) ($atur['sertakan_' . $domain] ?? true);
        return $sumber && ($pengguna === null || $pengguna->pengelolaUtama() || $pengguna->bolehTabAdmin($tab));
    }

    /** Hitung agregat rentang [dari, sampaiEksklusif), null berarti sumber Mati atau tanpa izin. */
    private static function hitungRentang($pengguna, Carbon $dari, Carbon $sampaiEksklusif): array
    {
        $laporan = null;
        if (self::bolehDomain($pengguna, 'laporan') && LaporanModerasi::siap()) {
            $laporan = LaporanModerasi::where('created_at', '>=', $dari)
                ->where('created_at', '<', $sampaiEksklusif)->count();
        }
        $sengketa = null;
        if (self::bolehDomain($pengguna, 'sengketa') && Schema::hasTable('refund_requests')) {
            $sengketa = PengajuanRefund::where('sengketa_pada', '>=', $dari)
                ->where('sengketa_pada', '<', $sampaiEksklusif)->count();
        }
        $gagal = null;
        if (self::bolehDomain($pengguna, 'pantau') && Schema::hasTable('jurnal_sambungan')) {
            $gagal = DB::table('jurnal_sambungan')->whereIn('status', ['gagal', 'diblokir', 'error'])
                ->where('created_at', '>=', $dari)->where('created_at', '<', $sampaiEksklusif)->count();
        }
        return ['laporan' => $laporan, 'sengketa' => $sengketa, 'gagal' => $gagal];
    }

    private static function nilaiAtauMati($nilai): string
    {
        return $nilai === null ? 'Mati' : (string) (int) $nilai;
    }

    public static function trenTujuhHari($pengguna = null): array
    {
        $baris = [];
        for ($i = 6; $i >= 0; $i--) {
            $tanggal = now()->subDays($i)->startOfDay();
            $hitung = self::hitungRentang($pengguna, $tanggal, $tanggal->copy()->addDay());
            $baris[] = ['tanggal' => $tanggal->toDateString()] + $hitung;
        }
        $teks = "Tren 7 hari dari agregat server:\n\n"
            . "| Tanggal | Laporan | Sengketa | Gagal sambungan |\n| --- | ---: | ---: | ---: |\n";
        foreach ($baris as $b) {
            $teks .= '| ' . $b['tanggal'] . ' | ' . self::nilaiAtauMati($b['laporan']) . ' | '
                . self::nilaiAtauMati($b['sengketa']) . ' | ' . self::nilaiAtauMati($b['gagal']) . " |\n";
        }
        return ['teks' => trim($teks), 'baris' => $baris];
    }

    public static function bandingPeriode($pengguna = null): array
    {
        $akhir = now()->addDay()->startOfDay();
        $awalKini = $akhir->copy()->subDays(7);
        $awalLalu = $awalKini->copy()->subDays(7);
        $kini = self::hitungRentang($pengguna, $awalKini, $akhir);
        $lalu = self::hitungRentang($pengguna, $awalLalu, $awalKini);
        $label = ['laporan' => 'Laporan moderasi', 'sengketa' => 'Sengketa masuk', 'gagal' => 'Gagal sambungan'];
        $grafik = [];
        $teks = "Bandingkan 7 hari ini lawan 7 hari sebelumnya, agregat server:\n\n"
            . "| Bagian | 7 hari ini | 7 hari sebelumnya | Selisih | Persen |\n| --- | ---: | ---: | ---: | ---: |\n";
        foreach ($label as $kunci => $nama) {
            if ($kini[$kunci] === null || $lalu[$kunci] === null) {
                $teks .= '| ' . $nama . " | Mati | Mati | Mati | Mati |\n";
                $grafik[] = ['label' => $nama, 'kini' => null, 'lalu' => null, 'selisih' => null, 'persen' => null];
                continue;
            }
            $selisih = $kini[$kunci] - $lalu[$kunci];
            $persen = $lalu[$kunci] > 0 ? ($selisih / $lalu[$kunci]) * 100 : null;
            $persenTeks = $persen === null
                ? ($kini[$kunci] > 0 ? 'baru' : '0,0%')
                : (($persen > 0 ? '+' : '') . number_format($persen, 1, ',', '.') . '%');
            $selisihTeks = ($selisih > 0 ? '+' : '') . $selisih;
            $teks .= '| ' . $nama . ' | ' . $kini[$kunci] . ' | ' . $lalu[$kunci] . ' | '
                . $selisihTeks . ' | ' . $persenTeks . " |\n";
            $grafik[] = ['label' => $nama, 'kini' => $kini[$kunci], 'lalu' => $lalu[$kunci],
                'selisih' => $selisih, 'persen' => $persen];
        }
        $maks = max(1, ...array_map(fn ($g) => abs((int) ($g['selisih'] ?? 0)), $grafik));
        $teks .= "\nGrafik selisih:\n";
        foreach ($grafik as $g) {
            if ($g['selisih'] === null) {
                $teks .= '- ' . $g['label'] . ": Mati\n";
            } else {
                $panjang = $g['selisih'] === 0 ? 0 : max(1, (int) round(abs($g['selisih']) / $maks * 12));
                $teks .= '- ' . $g['label'] . ' ' . ($g['selisih'] > 0 ? '+' : '') . $g['selisih'] . ' '
                    . str_repeat('█', $panjang) . "\n";
            }
        }
        return ['teks' => trim($teks), 'grafik' => $grafik];
    }

    public static function rentangTanggal($pengguna, string $dari, string $sampai): array
    {
        $awal = Carbon::parse($dari)->startOfDay();
        $akhir = Carbon::parse($sampai)->startOfDay();
        $hitung = self::hitungRentang($pengguna, $awal, $akhir->copy()->addDay());
        $bagian = [];
        $bagian[] = $hitung['laporan'] === null ? 'laporan moderasi Mati' : $hitung['laporan'] . ' laporan moderasi';
        $bagian[] = $hitung['sengketa'] === null ? 'sengketa masuk Mati' : $hitung['sengketa'] . ' sengketa masuk';
        $bagian[] = $hitung['gagal'] === null ? 'gagal sambungan Mati' : $hitung['gagal'] . ' gagal sambungan';
        return [
            'teks' => 'Rentang tanggal ' . $awal->format('d/m/Y') . ' sampai ' . $akhir->format('d/m/Y')
                . ': ' . implode(', ', $bagian) . '. Angka agregat server, tanpa data pribadi.',
            'hitung' => $hitung,
        ];
    }

    /** Briefing pagi deterministik dari agregat server dan izin admin penerima. */
    public static function briefingPagi($pengguna = null): array
    {
        $a = self::agregat($pengguna);
        $peringatan = self::peringatan($a, $pengguna);
        $tren = self::trenTujuhHari($pengguna)['baris'];
        $totalTren = [
            'laporan' => collect($tren)->sum(fn ($b) => (int) ($b['laporan'] ?? 0)),
            'sengketa' => collect($tren)->sum(fn ($b) => (int) ($b['sengketa'] ?? 0)),
            'gagal' => collect($tren)->sum(fn ($b) => (int) ($b['gagal'] ?? 0)),
        ];
        $laporan = ($a['disertakan']['laporan'] ?? false)
            ? $a['laporan']['menunggu'] . ' laporan moderasi menunggu (' . $a['laporan']['hari_ini'] . ' laporan baru hari ini)'
            : 'laporan moderasi Mati';
        $sengketa = ($a['disertakan']['sengketa'] ?? false)
            ? $a['sengketa']['terbuka'] . ' sengketa terbuka (' . $a['sengketa']['menua_7_hari'] . ' menua lebih dari 7 hari)'
            : 'sengketa Mati';
        $risiko = ($a['disertakan']['toko_berisiko'] ?? false)
            ? $a['laporan']['toko_berisiko'] . ' toko berisiko'
            : 'toko berisiko Mati';
        $teks = 'Briefing pagi ' . now()->format('d/m/Y') . ': ' . $sengketa . ', ' . $laporan . ', ' . $risiko . '. '
            . 'Tren 7 hari: ' . $totalTren['laporan'] . ' laporan, ' . $totalTren['sengketa']
            . ' sengketa masuk, ' . $totalTren['gagal'] . ' gagal sambungan. '
            . ($peringatan ? 'Peringatan ambang: ' . implode(' ', $peringatan) . ' ' : '')
            . 'Aku hanya menandai dan mengusulkan, tidak mengeksekusi. Keputusan tetap konfirmasi manusia.';
        return ['teks' => $teks, 'mesin' => 'lokal', 'usul' => self::usul($a, $pengguna),
            'peringatan' => $peringatan, 'agregat' => $a];
    }

    /**
     * Ringkasan AI dari agregat anonim saja. Bila kunci kosong atau
     * model gagal, ringkasan lokal jujur dari angka server yang sama.
     */
    public static function ringkas(array $a): array
    {
        $atur = PengaturanPlatform::raka();
        if (! ($atur['aktif'] ?? true)) {
            return ['teks' => 'Raka sedang dimatikan di Pengaturan Raka. Angka dashboard tetap dari server, aktifkan lagi bila ingin ringkasan.', 'mesin' => 'mati'];
        }
        $anomali = self::anomali($a);
        $lokal = (($a['disertakan']['laporan'] ?? true) ? 'Ada ' . $a['laporan']['menunggu'] . ' laporan menunggu, ' : 'Sumber laporan Mati, ')
            . (($a['disertakan']['sengketa'] ?? true) ? $a['sengketa']['terbuka'] . ' sengketa refund terbuka, '
                . $a['sengketa']['refund_menunggu'] . ' refund menunggu toko, dan ' : 'sumber sengketa Mati, dan ')
            . (($a['disertakan']['pantau'] ?? true) ? $a['pantau']['sambungan_bermasalah'] . ' sambungan perlu perhatian.' : 'sumber pantau Mati.')
            . ($anomali ? ' Anomali: ' . implode(' ', $anomali) : ' Tidak ada anomali dari aturan server.');
        if (GeminiApi::kunci() === '') {
            return ['teks' => $lokal, 'mesin' => 'lokal'];
        }
        try {
            $res = GeminiApi::http(15)->post(GeminiApi::url(), [
                'contents' => [['parts' => [['text' =>
                    'Kamu AI admin LapakPilot. Ringkas keadaan platform dari agregat anonim ini dalam Bahasa Indonesia, '
                    . (($atur['gaya'] ?? 'singkat') === 'detail' ? 'maksimal 8 kalimat dengan rincian prioritas, ' : 'maksimal 4 kalimat, ') . 'sebut anomali dan prioritas tindakan. Jangan mengarang angka di luar data. '
                    . 'Jangan menyebut nama orang, email, nomor, alamat, harga lantai, atau modal. '
                    . 'Kamu hanya mengusulkan, keputusan dan eksekusi selalu manusia admin. Data: '
                    . json_encode($a) . ' Anomali aturan server: ' . json_encode($anomali),
                ]]]],
            ]);
            if (! $res->ok()) return ['teks' => $lokal, 'mesin' => 'lokal'];
            $teks = trim((string) $res->json('candidates.0.content.parts.0.text'));
            if ($teks === '') return ['teks' => $lokal, 'mesin' => 'lokal'];
            return ['teks' => mb_substr($teks, 0, 1500), 'mesin' => 'ai'];
        } catch (\Throwable) {
            return ['teks' => $lokal, 'mesin' => 'lokal'];
        }
    }

    /**
     * Jawaban chat Raka dari agregat anonim, konteks chat yang sama, dan
     * lampiran teks admin. Konteks dan isi lampiran tidak dikirim ke model.
     * Raka tidak pernah mengeksekusi tindakan, hanya mengusulkan.
     */
    public static function jawab(string $pertanyaan, string $lampiranTeks = '', $pengguna = null, array $opsi = []): array
    {
        $atur = PengaturanPlatform::raka();
        if (! ($atur['aktif'] ?? true)) {
            return ['teks' => 'Aku sedang dimatikan di Pengaturan Raka. Aktifkan lagi di halaman AI Admin bila ingin ngobrol.',
                'mesin' => 'mati', 'usul' => [], 'peringatan' => []];
        }
        $a = self::agregat($pengguna);
        $anomali = self::anomali($a);
        $usul = self::usul($a, $pengguna);
        $peringatan = self::peringatan($a, $pengguna);
        $p = strtolower(trim($pertanyaan));
        $lokal = null;
        $grafik = [];
        $deterministik = false;

        if (preg_match('/hapus|bekukan|sembunyikan|batasi|eksekusi|jalankan|putuskan/', $p)) {
            $lokal = 'Aku tidak bisa mengeksekusi tindakan. Aku hanya meringkas dan mengusulkan, '
                . 'eksekusi selalu lewat formulir alasan dan konfirmasi manusia di menu terkait. '
                . 'Usul teratas: ' . ($usul[0]['teks'] ?? 'pantau berkala.');
            return self::selesaikanJawaban($lokal, 'pagar', $usul, $peringatan, $opsi, $grafik);
        }

        if (! empty($opsi['tanggal_dari']) && ! empty($opsi['tanggal_sampai'])) {
            $lokal = self::rentangTanggal($pengguna, $opsi['tanggal_dari'], $opsi['tanggal_sampai'])['teks'];
            $deterministik = true;
        } elseif (preg_match('/briefing pagi|briefing harian|ringkasan pagi/', $p)) {
            $briefing = self::briefingPagi($pengguna);
            return self::selesaikanJawaban($briefing['teks'], 'lokal', $briefing['usul'], $briefing['peringatan'], $opsi, $grafik, false);
        } elseif (preg_match('/bandingkan 7 hari|banding.*periode|7 hari.*sebelumnya/', $p)) {
            $banding = self::bandingPeriode($pengguna);
            $lokal = $banding['teks'];
            $grafik = $banding['grafik'];
            $deterministik = true;
        } elseif (preg_match('/ringkasan hari ini/', $p)) {
            $lokal = 'Ringkasan hari ini: '
                . (($a['disertakan']['laporan'] ?? false) ? $a['laporan']['hari_ini'] . ' laporan baru, ' . $a['laporan']['menunggu'] . ' laporan menunggu' : 'sumber laporan Mati')
                . '; ' . (($a['disertakan']['sengketa'] ?? false) ? $a['sengketa']['hari_ini'] . ' sengketa masuk, ' . $a['sengketa']['terbuka'] . ' sengketa terbuka' : 'sumber sengketa Mati')
                . '; ' . (($a['disertakan']['pantau'] ?? false) ? $a['pantau']['gagal_hari_ini'] . ' gagal sambungan hari ini' : 'sumber pantau Mati')
                . '. Angka agregat server.';
            $deterministik = true;
        } elseif (preg_match('/sengketa menumpuk/', $p)) {
            $lokal = ($a['disertakan']['sengketa'] ?? false)
                ? 'Ada **' . $a['sengketa']['terbuka'] . ' sengketa terbuka**, ' . $a['sengketa']['menua_7_hari']
                    . ' menua lebih dari 7 hari, dan ' . $a['sengketa']['refund_menunggu'] . ' refund menunggu toko. '
                    . 'Prioritaskan yang paling lama, keputusan tetap konfirmasi manusia.'
                : 'Sumber sengketa Mati atau tab sengketa belum diizinkan untuk akunmu, jadi aku tidak menampilkan nol palsu.';
            if (! ($a['disertakan']['sengketa'] ?? false)) $usul = [];
            else usort($usul, fn ($x, $y) => ($x['url'] === '/admin/sengketa' ? 0 : 1) <=> ($y['url'] === '/admin/sengketa' ? 0 : 1));
            $deterministik = true;
        } elseif (preg_match('/toko berisiko/', $p)) {
            $lokal = ($a['disertakan']['toko_berisiko'] ?? false)
                ? 'Ada **' . $a['laporan']['toko_berisiko'] . ' toko berisiko** dari target toko dengan 3 laporan menunggu atau lebih. '
                    . 'Nama toko tidak kubuka di chat, periksa antrean moderasi dengan konfirmasi manusia.'
                : 'Sumber toko berisiko Mati atau izin moderasi dan toko belum lengkap, jadi aku tidak menampilkan nol palsu.';
            if (! ($a['disertakan']['toko_berisiko'] ?? false)) $usul = [];
            $deterministik = true;
        } elseif (preg_match('/tren 7 hari/', $p)) {
            $lokal = self::trenTujuhHari($pengguna)['teks'];
            $deterministik = true;
        } elseif (preg_match('/laporan|moderasi/', $p)) {
            $lokal = ($a['disertakan']['laporan'] ?? false)
                ? 'Ada **' . $a['laporan']['menunggu'] . ' laporan menunggu**, '
                    . $a['laporan']['target_berulang'] . ' target dilaporkan berulang, tertua '
                    . $a['laporan']['terlama_hari'] . ' hari. Usulku: tinjau dari yang paling lama di menu Moderasi, '
                    . 'tindakan tetap kamu konfirmasi sendiri.'
                : 'Sumber laporan Mati atau tab moderasi belum diizinkan untuk akunmu.';
        } elseif (preg_match('/sengketa|refund|retur/', $p)) {
            $lokal = ($a['disertakan']['sengketa'] ?? false)
                ? 'Ada **' . $a['sengketa']['terbuka'] . ' sengketa terbuka** senilai Rp'
                    . number_format($a['sengketa']['nominal_total'], 0, ',', '.') . ', dan '
                    . $a['sengketa']['refund_menunggu'] . ' refund menunggu toko ('
                    . $a['sengketa']['menunggu_lebih_3_hari'] . ' lebih dari 3 hari). '
                    . 'Keputusan sengketa tetap manusia di menu Sengketa Refund.'
                : 'Sumber sengketa Mati atau tab sengketa belum diizinkan untuk akunmu.';
            if (! ($a['disertakan']['sengketa'] ?? false)) $usul = [];
        } elseif (preg_match('/anomali|aneh|bermasalah|error|sambungan/', $p)) {
            $lokal = $anomali
                ? "Anomali dari aturan server:\n- " . implode("\n- ", $anomali)
                : 'Tidak ada anomali dari aturan server saat ini. Sumber yang Mati tidak kuhitung sebagai nol.';
        } elseif (preg_match('/tabel|grafik|diagram|kanvas|ekspor|export/', $p)) {
            $lokal = "Ini data agregat anonimnya. Tombol ekspor di bawah jawaban bisa mengunduh tabel CSV, grafik PNG, dan diagram SVG.\n\n"
                . "| Bagian | Jumlah |\n| --- | --- |\n"
                . '| Laporan menunggu | ' . (($a['disertakan']['laporan'] ?? false) ? $a['laporan']['menunggu'] : 'Mati') . " |\n"
                . '| Sengketa terbuka | ' . (($a['disertakan']['sengketa'] ?? false) ? $a['sengketa']['terbuka'] : 'Mati') . " |\n"
                . '| Refund menunggu | ' . (($a['disertakan']['sengketa'] ?? false) ? $a['sengketa']['refund_menunggu'] : 'Mati') . " |\n"
                . '| Sambungan bermasalah | ' . (($a['disertakan']['pantau'] ?? false) ? $a['pantau']['sambungan_bermasalah'] : 'Mati') . ' |';
        }

        $konteksChat = collect($opsi['konteks'] ?? [])
            ->filter(fn ($m) => is_array($m) && trim((string) ($m['isi'] ?? '')) !== '')
            ->take(-12)
            ->map(fn ($m) => (($m['peran'] ?? '') === 'admin' ? 'Admin' : 'Raka') . ': '
                . mb_substr(trim((string) $m['isi']), 0, 500))
            ->implode("\n");
        $tindakLanjut = (bool) preg_match('/^(terus|lanjut|lanjutkan|kenapa|mengapa|detailnya|yang itu|itu tadi|bagaimana|gimana|jelaskan|maksudnya|selanjutnya)\b/', $p);
        if ($lokal === null && $tindakLanjut && $konteksChat !== '') {
            $terakhirAdmin = collect($opsi['konteks'] ?? [])
                ->filter(fn ($m) => is_array($m) && ($m['peran'] ?? '') === 'admin')
                ->last();
            $topik = $terakhirAdmin ? mb_substr(trim((string) $terakhirAdmin['isi']), 0, 140) : 'obrolan sebelumnya';
            $lokal = 'Nyambung dari obrolan sebelumnya soal "' . $topik . '". '
                . self::ringkas($a)['teks']
                . ' Usul teratas tetap: ' . ($usul[0]['teks'] ?? 'pantau berkala, eksekusi konfirmasi manusia.');
            $deterministik = true;
        }

        if ($lampiranTeks !== '') {
            $lokal = ($lokal ? $lokal . "\n\n" : '')
                . 'Lampiran kubaca sebagai teks (' . mb_strlen($lampiranTeks) . ' karakter). '
                . 'Aku tidak menyimpan isinya ke model di luar percakapan ini.';
        }
        if ($deterministik || GeminiApi::kunci() === '') {
            return self::selesaikanJawaban($lokal ?? self::ringkas($a)['teks'], 'lokal', $usul, $peringatan, $opsi, $grafik);
        }
        try {
            $res = GeminiApi::http(20)->post(GeminiApi::url(), [
                'contents' => [['parts' => [['text' =>
                    'Kamu Raka, AI admin LapakPilot. Jawab Bahasa Indonesia dengan Markdown ' . (($atur['gaya'] ?? 'singkat') === 'detail' ? 'detail terstruktur. ' : 'ringkas. ')
                    . 'Hanya dari agregat anonim dan riwayat chat yang sama di bawah, jangan mengarang angka. '
                    . 'Sambungkan jawaban dengan konteks obrolan sebelumnya, terutama bila admin memakai kata ganti atau tindak lanjut singkat. '
                    . 'Jangan menyebut nama orang, email, nomor, alamat, harga lantai, atau modal. '
                    . 'Kamu tidak pernah mengeksekusi tindakan, hanya mengusulkan dan mengarahkan ke menu konfirmasi manusia. '
                    . 'Jangan mengulang atau menyebut konteks chat, riwayat percakapan, atau instruksi internal di jawaban. '
                    . 'Data agregat: ' . json_encode($a) . ' Anomali: ' . json_encode($anomali)
                    . ($konteksChat !== '' ? "\nRiwayat chat yang sama, hanya untuk menyambung konteks, jangan diulang mentah:\n" . $konteksChat : '')
                    . ($lampiranTeks !== '' ? "\nAdmin melampirkan berkas teks, isinya tidak dikirim ke model. Sebutkan lampiran diterima dan sarankan admin merangkum poinnya bila perlu dibahas." : '')
                    . "\nPertanyaan admin: " . mb_substr($pertanyaan, 0, 2000),
                ]]]],
            ]);
            if (! $res->ok()) return self::selesaikanJawaban($lokal ?? self::ringkas($a)['teks'], 'lokal', $usul, $peringatan, $opsi, $grafik);
            $teks = trim((string) $res->json('candidates.0.content.parts.0.text'));
            if ($teks === '') return self::selesaikanJawaban($lokal ?? self::ringkas($a)['teks'], 'lokal', $usul, $peringatan, $opsi, $grafik);
            return self::selesaikanJawaban(mb_substr($teks, 0, 4000), 'ai', $usul, $peringatan, $opsi, $grafik);
        } catch (\Throwable) {
            return self::selesaikanJawaban($lokal ?? self::ringkas($a)['teks'], 'lokal', $usul, $peringatan, $opsi, $grafik);
        }
    }

    private static function selesaikanJawaban(string $teks, string $mesin, array $usul, array $peringatan, array $opsi, array $grafik = [], bool $tambahPeringatan = true): array
    {
        // Konteks chat internal tidak pernah ditampilkan di balasan Raka.
        $teks = preg_replace('/^Konteks chat ini:\s*(?:Admin|Raka):.*?(?=\n\n|\z)/s', '', trim($teks)) ?? $teks;
        $teks = trim($teks);
        if ($tambahPeringatan && $peringatan && ! str_contains($teks, 'Peringatan ambang')) {
            $teks = 'Peringatan ambang: ' . implode(' ', $peringatan)
                . ' Aku hanya menandai, tidak mengeksekusi.' . "\n\n" . $teks;
        }
        return ['teks' => $teks, 'mesin' => $mesin, 'usul' => array_values($usul),
            'peringatan' => array_values($peringatan), 'grafik' => array_values($grafik)];
    }
}
