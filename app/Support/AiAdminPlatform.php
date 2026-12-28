<?php
namespace App\Support;

use App\Models\LaporanModerasi;
use App\Models\PengajuanRefund;
use App\Models\PengaturanPlatform;
use Illuminate\Support\Facades\DB;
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
    public static function agregat(): array
    {
        $atur = PengaturanPlatform::raka();
        $laporan = ['menunggu' => 0, 'per_jenis' => [], 'target_berulang' => 0, 'terlama_hari' => 0, 'risiko_tinggi' => 0, 'pelapor_spam' => 0];
        if (($atur['sertakan_laporan'] ?? true) && LaporanModerasi::siap()) {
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
        }
        $sengketa = ['terbuka' => 0, 'refund_menunggu' => 0, 'menunggu_lebih_3_hari' => 0, 'nominal_total' => 0, 'menua_7_hari' => 0];
        if (($atur['sertakan_sengketa'] ?? true) && Schema::hasTable('refund_requests')) {
            $sengketa['terbuka'] = PengajuanRefund::whereNotNull('sengketa_pada')
                ->whereNull('diputuskan_admin_pada')->count();
            $sengketa['refund_menunggu'] = PengajuanRefund::where('status', 'diajukan')->count();
            $sengketa['menunggu_lebih_3_hari'] = PengajuanRefund::where('status', 'diajukan')
                ->where('created_at', '<', now()->subDays(3))->count();
            $sengketa['nominal_total'] = (int) PengajuanRefund::whereNotNull('sengketa_pada')
                ->whereNull('diputuskan_admin_pada')->sum('nominal');
            $sengketa['menua_7_hari'] = PengajuanRefund::whereNotNull('sengketa_pada')
                ->whereNull('diputuskan_admin_pada')->where('sengketa_pada', '<', now()->subDays(7))->count();
        }
        $pantau = ['sambungan_bermasalah' => 0, 'jurnal_gagal_7_hari' => 0, 'antrean_gagal' => 0];
        if (($atur['sertakan_pantau'] ?? true) && Schema::hasTable('sambungan_toko')) {
            $pantau['sambungan_bermasalah'] = DB::table('sambungan_toko')
                ->whereNotIn('status', ['terhubung', 'aktif'])->count();
        }
        if (($atur['sertakan_pantau'] ?? true) && Schema::hasTable('jurnal_sambungan')) {
            $pantau['jurnal_gagal_7_hari'] = DB::table('jurnal_sambungan')
                ->whereIn('status', ['gagal', 'diblokir', 'error'])
                ->where('created_at', '>=', now()->subDays(7))->count();
        }
        if (($atur['sertakan_pantau'] ?? true) && Schema::hasTable('failed_jobs')) {
            try { $pantau['antrean_gagal'] = DB::table('failed_jobs')->count(); } catch (\Throwable) {}
        }
        return ['laporan' => $laporan, 'sengketa' => $sengketa, 'pantau' => $pantau];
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
    public static function usul(array $a): array
    {
        $hasil = [];
        if ($a['laporan']['menunggu'] > 0) {
            $hasil[] = ['teks' => 'Tinjau ' . $a['laporan']['menunggu'] . ' laporan menunggu, mulai yang paling lama dan target berulang.',
                'url' => '/admin/moderasi', 'label' => 'Buka antrean moderasi'];
        }
        if ($a['sengketa']['terbuka'] > 0 || $a['sengketa']['menunggu_lebih_3_hari'] > 0) {
            $hasil[] = ['teks' => 'Putuskan sengketa terbuka dan refund yang lama menunggu toko.',
                'url' => '/admin/sengketa', 'label' => 'Buka sengketa refund'];
        }
        if ($a['pantau']['sambungan_bermasalah'] > 0 || $a['pantau']['antrean_gagal'] > 0) {
            $hasil[] = ['teks' => 'Periksa sambungan bermasalah dan error antrean sebelum jadi keluhan toko.',
                'url' => '/admin/pantau', 'label' => 'Buka pantau sambungan'];
        }
        if (! $hasil) {
            $hasil[] = ['teks' => 'Tidak ada tindakan mendesak. Pantau berkala dan verifikasi toko baru.',
                'url' => '/admin/toko', 'label' => 'Lihat toko'];
        }
        return $hasil;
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
        $lokal = 'Ada ' . $a['laporan']['menunggu'] . ' laporan menunggu, '
            . $a['sengketa']['terbuka'] . ' sengketa refund terbuka, '
            . $a['sengketa']['refund_menunggu'] . ' refund menunggu toko, dan '
            . $a['pantau']['sambungan_bermasalah'] . ' sambungan perlu perhatian.'
            . ($anomali ? ' Anomali: ' . implode(' ', $anomali) : ' Tidak ada anomali dari aturan server.');
        if (GeminiApi::kunci() === '') {
            return ['teks' => $lokal, 'mesin' => 'lokal'];
        }
        try {
            $res = GeminiApi::http(15)->post(GeminiApi::url(), [
                'contents' => [['parts' => [['text' =>
                    'Kamu AI admin LapakPilot. Ringkas keadaan platform dari agregat anonim ini dalam Bahasa Indonesia, '
                    . 'maksimal 4 kalimat, sebut anomali dan prioritas tindakan. Jangan mengarang angka di luar data. '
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
     * Jawaban chat Raka dari agregat anonim dan lampiran teks admin.
     * Raka tidak pernah mengeksekusi tindakan, hanya mengusulkan.
     */
    public static function jawab(string $pertanyaan, string $lampiranTeks = ''): array
    {
        $atur = PengaturanPlatform::raka();
        if (! ($atur['aktif'] ?? true)) {
            return ['teks' => 'Aku sedang dimatikan di Pengaturan Raka. Aktifkan lagi di halaman AI Admin bila ingin ngobrol.', 'mesin' => 'mati'];
        }
        $a = self::agregat();
        $anomali = self::anomali($a);
        $usul = self::usul($a);
        $p = strtolower($pertanyaan);
        $lokal = null;
        if (preg_match('/laporan|moderasi/', $p)) {
            $lokal = 'Ada **' . $a['laporan']['menunggu'] . ' laporan menunggu**, '
                . $a['laporan']['target_berulang'] . ' target dilaporkan berulang, tertua '
                . $a['laporan']['terlama_hari'] . ' hari. Usulku: tinjau dari yang paling lama di menu Moderasi, '
                . 'tindakan tetap kamu konfirmasi sendiri.';
        } elseif (preg_match('/sengketa|refund|retur/', $p)) {
            $lokal = 'Ada **' . $a['sengketa']['terbuka'] . ' sengketa terbuka** senilai Rp'
                . number_format($a['sengketa']['nominal_total'], 0, ',', '.') . ', dan '
                . $a['sengketa']['refund_menunggu'] . ' refund menunggu toko ('
                . $a['sengketa']['menunggu_lebih_3_hari'] . ' lebih dari 3 hari). '
                . 'Keputusan sengketa tetap manusia di menu Sengketa Refund.';
        } elseif (preg_match('/anomali|aneh|bermasalah|error|sambungan/', $p)) {
            $lokal = $anomali
                ? "Anomali dari aturan server:\n- " . implode("\n- ", $anomali)
                : 'Tidak ada anomali dari aturan server saat ini. Sambungan dan antrean dalam batas wajar.';
        } elseif (preg_match('/tabel|grafik|diagram|kanvas|ekspor|export/', $p)) {
            $lokal = "Ini data agregat anonimnya. Tombol ekspor di bawah jawaban bisa mengunduh tabel CSV, grafik PNG, dan diagram SVG.\n\n"
                . "| Bagian | Jumlah |\n| --- | --- |\n"
                . '| Laporan menunggu | ' . $a['laporan']['menunggu'] . " |\n"
                . '| Sengketa terbuka | ' . $a['sengketa']['terbuka'] . " |\n"
                . '| Refund menunggu | ' . $a['sengketa']['refund_menunggu'] . " |\n"
                . '| Sambungan bermasalah | ' . $a['pantau']['sambungan_bermasalah'] . ' |';
        } elseif (preg_match('/hapus|bekukan|sembunyikan|batasi|eksekusi|jalankan|putuskan/', $p)) {
            $lokal = 'Aku tidak bisa mengeksekusi tindakan. Aku hanya meringkas dan mengusulkan, '
                . 'eksekusi selalu lewat formulir alasan dan konfirmasi manusia di menu terkait. '
                . 'Usul teratas: ' . ($usul[0]['teks'] ?? 'pantau berkala.');
        }
        if ($lampiranTeks !== '') {
            $lokal = ($lokal ? $lokal . "\n\n" : '')
                . 'Lampiran kubaca sebagai teks (' . mb_strlen($lampiranTeks) . ' karakter). '
                . 'Aku tidak menyimpan isinya ke model di luar percakapan ini.';
        }
        if (GeminiApi::kunci() === '') {
            return ['teks' => $lokal ?? self::ringkas($a)['teks'], 'mesin' => 'lokal'];
        }
        try {
            $res = GeminiApi::http(20)->post(GeminiApi::url(), [
                'contents' => [['parts' => [['text' =>
                    'Kamu Raka, AI admin LapakPilot. Jawab Bahasa Indonesia dengan Markdown ringkas. '
                    . 'Hanya dari agregat anonim dan lampiran teks berikut, jangan mengarang angka. '
                    . 'Jangan menyebut nama orang, email, nomor, alamat, harga lantai, atau modal. '
                    . 'Kamu tidak pernah mengeksekusi tindakan, hanya mengusulkan dan mengarahkan ke menu konfirmasi manusia. '
                    . 'Data agregat: ' . json_encode($a) . ' Anomali: ' . json_encode($anomali)
                    . ($lampiranTeks !== '' ? "\nLampiran teks admin:\n" . mb_substr($lampiranTeks, 0, 8000) : '')
                    . "\nPertanyaan admin: " . mb_substr($pertanyaan, 0, 2000),
                ]]]],
            ]);
            if (! $res->ok()) return ['teks' => $lokal ?? self::ringkas($a)['teks'], 'mesin' => 'lokal'];
            $teks = trim((string) $res->json('candidates.0.content.parts.0.text'));
            if ($teks === '') return ['teks' => $lokal ?? self::ringkas($a)['teks'], 'mesin' => 'lokal'];
            return ['teks' => mb_substr($teks, 0, 4000), 'mesin' => 'ai'];
        } catch (\Throwable) {
            return ['teks' => $lokal ?? self::ringkas($a)['teks'], 'mesin' => 'lokal'];
        }
    }
}
