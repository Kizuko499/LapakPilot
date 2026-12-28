<?php
namespace App\Support;

use App\Models\AgentLog;
use App\Models\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Batasan Nara yang diatur pemilik di Profil pengguna.
 * Disimpan per toko pada guardrails.nara_limits. Server selalu menang:
 * saklar mati, di luar jam aktif, atau nominal melewati batas membuat
 * Nara berhenti dan keputusan kembali ke pemilik. Label audit manusia,
 * tanpa nama tool internal, harga lantai, modal, atau token.
 */
class BatasanNara {
    /** kunci => [label, keterangan, grup] */
    public const KEMAMPUAN = [
        'nego' => ['Nego pembeli', 'Menjawab tawaran, counter dalam pagar, dan membuat deal pesanan.', 'Jualan'],
        'chat' => ['Chat Nara penjual', 'Panel bundaran, ruang kerja penuh, dan tanya jawab pengelolaan toko.', 'Jualan'],
        'katalog' => ['Katalog', 'Merapi­kan katalog, usul produk, stok, dan perubahan produk lewat Nara.', 'Jualan'],
        'kupon' => ['Kupon', 'Membuat draf atau mengaktifkan kupon penyelamat dalam pagar kupon.', 'Jualan'],
        'catatan' => ['Catatan', 'Ringkas, rapikan, tabel, grafik, tugas, dan sisip jawaban ke Catatan.', 'Kerja'],
        'rekap' => ['Rekap dan statistik', 'Omzet, laba, statistik Nara, berkas rekap, dan usul pesanan ulang.', 'Kerja'],
        'sambungan' => ['Sambungan', 'Telegram, WhatsApp, Discord, email, dan uji sambungan lewat Nara.', 'Kerja'],
        'drive' => ['Google Drive', 'Membaca, mengunduh, membuat, mengupload, memindah, dan menghapus berkas Drive.', 'Kerja'],
        'mic' => ['Suara mic', 'Tombol mic dan tab Bicara ke Nara di chat penjual.', 'Suara dan kabar'],
        'bacakan' => ['Bacakan jawaban', 'Tombol Bacakan, Stop bacakan, dan pemilih suara jawaban Nara.', 'Suara dan kabar'],
        'notifikasi' => ['Notifikasi Nara', 'Panel notifikasi penjual untuk persetujuan, pesanan, nego, chat, ulasan, dan stok.', 'Suara dan kabar'],
    ];

    /** kunci halaman konsol => [label, keterangan aktivitas yang bisa dilakukan Nara] */
    public const HALAMAN = [
        'ringkasan' => ['Ringkasan', 'Membaca ringkasan toko, pesanan terbaru, dan kabar penting.'],
        'pesanan' => ['Pesanan', 'Membaca pesanan, mengusul status, resi, refund, dan retur.'],
        'katalog' => ['Produk dan Katalog', 'Membaca produk dan stok, mengusul atau mengubah katalog dalam pagar.'],
        'kupon' => ['Kupon', 'Membaca kupon, membuat draf, dan mengusul kupon penyelamat.'],
        'antrean' => ['Antrean Persetujuan', 'Membaca antrean dan menyiapkan rekomendasi keputusan.'],
        'nego_lanjutan' => ['Nego Lanjutan', 'Membaca nego, menyiapkan counter dalam pagar harga.'],
        'ulasan' => ['Ulasan Pembeli', 'Membaca ulasan dan mengusul balasan ulasan.'],
        'rekap' => ['Rekap dan Optimasi', 'Membaca omzet dan laba, membuat berkas rekap dan statistik.'],
        'catatan' => ['Catatan', 'Membaca, merapikan, dan menyisip jawaban ke Catatan.'],
        'sambungan' => ['Sambungan dan Drive', 'Status Telegram, WhatsApp, Discord, email, dan berkas Drive.'],
        'kotak_masuk' => ['Kotak Masuk', 'Membaca chat pembeli dan mengusul balasan penjual.'],
        'pengaturan' => ['Pengaturan Nara', 'Membaca pagar dan batasan. Mengubahnya tetap khusus pemilik.'],
    ];

    /** Level aktivitas per halaman, urut dari paling sempit. */
    public const AKTIVITAS = [
        'mati' => 'Tidak boleh',
        'lihat' => 'Lihat saja',
        'usul' => 'Usul, pemilik setujui',
        'kendali' => 'Kendali dalam pagar',
    ];

    public const MAKS_PERINTAH_KUSTOM = 10;

    public const PRESET = [
        'aman' => ['label' => 'Aman', 'keterangan' => 'Keputusan sensitif ke pemilik, kemampuan berisiko mati.',
            'aktif' => true, 'batas_nominal_persetujuan' => 100000, 'aktivitas_halaman' => 'lihat', 'mode_jam' => 'batas', 'jam_mulai' => '07:00', 'jam_selesai' => '21:00',
            'kemampuan' => ['nego'=>true,'chat'=>true,'katalog'=>false,'kupon'=>false,'catatan'=>true,'rekap'=>true,'sambungan'=>false,'drive'=>false,'mic'=>false,'bacakan'=>true,'notifikasi'=>true]],
        'seimbang' => ['label' => 'Seimbang', 'keterangan' => 'Semua kerja toko jalan aktif 24 jam, Drive tetap mati sampai kamu nyalakan.',
            'aktif' => true, 'batas_nominal_persetujuan' => 250000, 'aktivitas_halaman' => 'usul', 'mode_jam' => 'selalu', 'jam_mulai' => '07:00', 'jam_selesai' => '23:00',
            'kemampuan' => ['nego'=>true,'chat'=>true,'katalog'=>true,'kupon'=>true,'catatan'=>true,'rekap'=>true,'sambungan'=>true,'drive'=>false,'mic'=>true,'bacakan'=>true,'notifikasi'=>true]],
        'cepat' => ['label' => 'Cepat', 'keterangan' => 'Semua kemampuan nyala, aktif 24 jam, batas nominal paling longgar.',
            'aktif' => true, 'batas_nominal_persetujuan' => 500000, 'aktivitas_halaman' => 'kendali', 'mode_jam' => 'selalu', 'jam_mulai' => '00:00', 'jam_selesai' => '00:00',
            'kemampuan' => ['nego'=>true,'chat'=>true,'katalog'=>true,'kupon'=>true,'catatan'=>true,'rekap'=>true,'sambungan'=>true,'drive'=>true,'mic'=>true,'bacakan'=>true,'notifikasi'=>true]],
        'mati' => ['label' => 'Mati', 'keterangan' => 'Bundaran status tetap tampil, chat dan aksi Nara ditolak server, pemilik manual.',
            'aktif' => false, 'batas_nominal_persetujuan' => 0, 'aktivitas_halaman' => 'mati', 'mode_jam' => 'batas', 'jam_mulai' => '07:00', 'jam_selesai' => '23:00',
            'kemampuan' => ['nego'=>false,'chat'=>false,'katalog'=>false,'kupon'=>false,'catatan'=>false,'rekap'=>false,'sambungan'=>false,'drive'=>false,'mic'=>false,'bacakan'=>false,'notifikasi'=>false]],
    ];

    public static function bawaan(?Store $toko = null): array {
        // Setelan awal selalu aktif 24 jam. Jam toko lama hanya menjadi
        // nilai awal kolom batas waktu bila pemilik nanti memilih mode
        // batas, bukan pengunci diam diam untuk toko yang belum memilih.
        $mulai = substr((string) ($toko?->agent_open_time ?: '07:00'), 0, 5);
        $selesai = substr((string) ($toko?->agent_close_time ?: '23:00'), 0, 5);
        if ($mulai === $selesai) {
            $mulai = '07:00';
            $selesai = '23:00';
        }
        return [
            'preset' => 'custom',
            'aktif' => true,
            'kemampuan' => array_fill_keys(array_keys(self::KEMAMPUAN), true),
            'mode_jam' => 'selalu',
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
            'batas_nominal_persetujuan' => 500000,
            // Bertahap: awalnya Nara boleh mengakses semua halaman sebatas
            // mengusul, pemilik yang menyetujui. Kendali penuh tidak pernah
            // menjadi bawaan dan wajib peringatan dampak saat diaktifkan.
            'akses_halaman' => array_fill_keys(array_keys(self::HALAMAN), true),
            'aktivitas_halaman' => array_fill_keys(array_keys(self::HALAMAN), 'usul'),
            'kendali_semua' => false,
            'perintah_kustom' => [],
        ];
    }

    public static function preset(string $preset): ?array {
        if (! isset(self::PRESET[$preset])) return null;
        $p = self::PRESET[$preset];
        // Preset tidak pernah menyalakan kendali semua diam diam. Itu pilihan
        // eksplisit pemilik sesudah peringatan dampak, bukan efek preset.
        return ['preset' => $preset, 'aktif' => $p['aktif'], 'kemampuan' => $p['kemampuan'],
            'mode_jam' => $p['mode_jam'], 'jam_mulai' => $p['jam_mulai'], 'jam_selesai' => $p['jam_selesai'],
            'batas_nominal_persetujuan' => $p['batas_nominal_persetujuan'],
            'akses_halaman' => array_fill_keys(array_keys(self::HALAMAN), $preset !== 'mati'),
            'aktivitas_halaman' => array_fill_keys(array_keys(self::HALAMAN), $p['aktivitas_halaman'] ?? 'usul'),
            'kendali_semua' => false,
            'perintah_kustom' => []];
    }

    public static function normalisasi(?array $data, ?Store $toko = null): array {
        $hasil = self::bawaan($toko);
        if (! is_array($data)) return $hasil;
        $preset = (string) ($data['preset'] ?? 'custom');
        $hasil['preset'] = isset(self::PRESET[$preset]) ? $preset : 'custom';
        $hasil['aktif'] = array_key_exists('aktif', $data) ? (bool) $data['aktif'] : true;
        foreach (array_keys(self::KEMAMPUAN) as $kunci) {
            if (isset($data['kemampuan']) && is_array($data['kemampuan']) && array_key_exists($kunci, $data['kemampuan'])) {
                $hasil['kemampuan'][$kunci] = (bool) $data['kemampuan'][$kunci];
            }
        }
        $modeJam = (string) ($data['mode_jam'] ?? '');
        $modeEksplisit = in_array($modeJam, ['selalu', 'batas', 'toko'], true);
        if ($modeEksplisit) $hasil['mode_jam'] = $modeJam;
        $jamValid = [];
        foreach (['jam_mulai', 'jam_selesai'] as $kunci) {
            $jam = substr((string) ($data[$kunci] ?? ''), 0, 5);
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam)) {
                $hasil[$kunci] = $jam;
                $jamValid[$kunci] = $jam;
            }
        }
        if (array_key_exists('batas_nominal_persetujuan', $data)) {
            $hasil['batas_nominal_persetujuan'] = max(0, min(500000, (int) $data['batas_nominal_persetujuan']));
        }
        if (! $modeEksplisit) {
            // Data lama sebelum pilihan mode ada: preset bernama dan jam
            // berbeda adalah pilihan eksplisit, jadi jangan ditimpa default
            // 24 jam. Tanpa keduanya berarti belum memilih, pakai selalu.
            if (isset(self::PRESET[$hasil['preset']])) {
                $hasil['mode_jam'] = self::PRESET[$hasil['preset']]['mode_jam'];
                if (count($jamValid) < 2) {
                    $hasil['jam_mulai'] = self::PRESET[$hasil['preset']]['jam_mulai'];
                    $hasil['jam_selesai'] = self::PRESET[$hasil['preset']]['jam_selesai'];
                }
            } elseif (count($jamValid) === 2) {
                $hasil['mode_jam'] = $jamValid['jam_mulai'] === $jamValid['jam_selesai'] ? 'selalu' : 'batas';
            } else {
                $hasil['mode_jam'] = 'selalu';
            }
        }
        // Perbaikan kohor lama: preset Seimbang dulu diam diam mengunci
        // jam 07.00 sampai 23.00 padahal setelan awal Nara aktif 24 jam.
        // Kombinasi persis itu dianggap bawaan lama, bukan pilihan batas
        // eksplisit. Pilihan Custom batas dan preset Aman tetap dihormati,
        // pemilik bisa mengganti jam kapan pun di Pengaturan Nara.
        if ($hasil['preset'] === 'seimbang' && $hasil['mode_jam'] === 'batas'
            && $hasil['jam_mulai'] === '07:00' && $hasil['jam_selesai'] === '23:00') {
            $hasil['mode_jam'] = 'selalu';
        }
        if ($hasil['mode_jam'] === 'toko' && $toko) {
            $hasil['jam_mulai'] = substr((string) ($toko->agent_open_time ?: $hasil['jam_mulai']), 0, 5);
            $hasil['jam_selesai'] = substr((string) ($toko->agent_close_time ?: $hasil['jam_selesai']), 0, 5);
        }
        foreach (array_keys(self::HALAMAN) as $halaman) {
            if (isset($data['akses_halaman']) && is_array($data['akses_halaman'])
                && array_key_exists($halaman, $data['akses_halaman'])) {
                $hasil['akses_halaman'][$halaman] = (bool) $data['akses_halaman'][$halaman];
            }
            $level = $data['aktivitas_halaman'][$halaman] ?? null;
            if (is_string($level) && isset(self::AKTIVITAS[$level])) {
                $hasil['aktivitas_halaman'][$halaman] = $level;
            }
            if (! $hasil['akses_halaman'][$halaman]) $hasil['aktivitas_halaman'][$halaman] = 'mati';
        }
        $hasil['kendali_semua'] = ! empty($data['kendali_semua']);
        if ($hasil['kendali_semua']) {
            // Kendali semua membuka akses dan aktivitas tiap halaman, tetapi
            // tidak pernah menembus pagar harga lantai, batas nominal,
            // persetujuan refund dan komplain, atau usulan sekali pakai.
            // Halaman Pengaturan Nara tetap lihat saja, mengubah batasan
            // adalah hak pemilik, bukan agen.
            foreach (array_keys(self::HALAMAN) as $halaman) {
                $hasil['akses_halaman'][$halaman] = true;
                $hasil['aktivitas_halaman'][$halaman] = $halaman === 'pengaturan' ? 'lihat' : 'kendali';
            }
        }
        $hasil['perintah_kustom'] = self::normalisasiPerintahKustom($data['perintah_kustom'] ?? []);
        if ($hasil['preset'] === 'mati') {
            $hasil['aktif'] = false;
            $hasil['kendali_semua'] = false;
        }
        return $hasil;
    }

    public static function dariToko(?Store $toko): array {
        if (! $toko) return self::bawaan();
        $toko->loadMissing('guardrail');
        $data = null;
        try {
            if (Schema::hasColumn('guardrails', 'nara_limits')) $data = $toko->guardrail?->nara_limits;
        } catch (\Throwable) { $data = null; }
        return self::normalisasi(is_array($data) ? $data : null, $toko);
    }

    public static function label(string $kunci): string {
        return self::KEMAMPUAN[$kunci][0] ?? 'Nara';
    }

    public static function dalamJam(array $setelan, ?Carbon $waktu = null): bool {
        $jam = ($waktu ?? now('Asia/Jakarta'))->copy()->setTimezone('Asia/Jakarta')->format('H:i');
        if (($setelan['mode_jam'] ?? null) === 'selalu') return true;
        $mulai = $setelan['jam_mulai']; $selesai = $setelan['jam_selesai'];
        if ($mulai === $selesai) return true;
        return $mulai < $selesai ? ($jam >= $mulai && $jam < $selesai) : ($jam >= $mulai || $jam < $selesai);
    }

    public static function status(array $setelan, ?Carbon $waktu = null): string {
        if (! $setelan['aktif']) return 'Nara mati';
        if (! ($setelan['kemampuan']['chat'] ?? true)) return 'Chat Nara mati';
        if (! self::dalamJam($setelan, $waktu)) return 'Nara di luar jam aktif';
        return 'Nara aktif';
    }

    /** Label jam satu sumber untuk dashboard, sidebar, dan bundaran. */
    public static function labelJam(array $setelan): string {
        if (($setelan['mode_jam'] ?? null) === 'selalu' || $setelan['jam_mulai'] === $setelan['jam_selesai']) {
            return 'Selalu aktif 24 jam';
        }
        return str_replace(':', '.', $setelan['jam_mulai']) . ' sampai '
            . str_replace(':', '.', $setelan['jam_selesai']) . ' WIB';
    }

    /**
     * Ringkasan status satu sumber. Semua permukaan penjual memakai ini
     * supaya dashboard, sidebar, dan bundaran tidak pernah beda cerita,
     * dan bundaran selalu dirender tepat satu, chat atau status.
     */
    public static function ringkasan(?Store $toko, ?Carbon $waktu = null): array {
        $setelan = self::dariToko($toko);
        $bolehChat = self::penolakan($toko, 'chat', $waktu) === null;
        return [
            'setelan' => $setelan,
            'status' => self::status($setelan, $waktu),
            'boleh_chat' => $bolehChat,
            'jenis_bundaran' => $bolehChat ? 'chat' : 'status',
            'label_jam' => self::labelJam($setelan),
            'mode_jam' => $setelan['mode_jam'] ?? 'selalu',
        ];
    }

    /** Pesan penolakan manusia, atau null bila boleh jalan. */
    public static function penolakan(?Store $toko, string $kunci, ?Carbon $waktu = null): ?string {
        $setelan = self::dariToko($toko);
        if (! $setelan['aktif']) {
            return 'Nara sedang mati di tab Pengaturan Nara. Bundaran status ini tetap tampil sebagai penanda, tetapi chat dan aksi Nara ditolak server sampai kamu menyalakannya lagi.';
        }
        if (! ($setelan['kemampuan'][$kunci] ?? true)) {
            return 'Kemampuan "' . self::label($kunci) . '" sedang mati di tab Pengaturan Nara, jadi server tidak menjalankannya. Bundaran status ini tetap tampil sebagai penanda. Nyalakan saklarnya di pengaturan bila kamu mau Nara membantu itu lagi.';
        }
        if (! self::dalamJam($setelan, $waktu)) {
            return 'Nara sedang di luar jam aktif ' . str_replace(':', '.', $setelan['jam_mulai']) . ' sampai '
                . str_replace(':', '.', $setelan['jam_selesai']) . ' WIB menurut tab Pengaturan Nara. Bundaran status ini tetap tampil sebagai penanda, chat dibuka lagi pada jam aktif. Pesan tercatat, keputusan dan balasan manual oleh pemilik.';
        }
        return null;
    }

    public static function boleh(?Store $toko, string $kunci, ?Carbon $waktu = null): bool {
        return self::penolakan($toko, $kunci, $waktu) === null;
    }

    /** Klasifikasi perintah chat penjual ke kemampuan yang harus dicek server. */
    public static function kemampuanUntukPesan(string $pesan): string {
        return self::kemampuanSemuaUntukPesan($pesan)[0] ?? 'chat';
    }

    /**
     * Semua kemampuan yang tersentuh satu pesan. Satu pesan bisa multi maksud,
     * jadi server memeriksa semuanya, bukan hanya yang pertama cocok. Sinonim
     * yang dipakai handler fitur (promo, barang, email, tautan Drive) ikut
     * dikenali supaya pagar tidak bisa dilewati pilihan kata.
     */
    public static function kemampuanSemuaUntukPesan(string $pesan): array {
        $p = mb_strtolower($pesan);
        $hasil = [];
        if (preg_match('/google drive|docs\.google\.com|drive\.google\.com|\bdrive\b|folder bersama/', $p)) $hasil[] = 'drive';
        if (preg_match('/sambungan|telegram|whatsapp|discord|\bemail\b/', $p)) $hasil[] = 'sambungan';
        if (preg_match('/kupon|promo|bundling|diskon/', $p)) $hasil[] = 'kupon';
        if (preg_match('/catatan|tugas|pengingat|kanban|kalender catatan|rapikan tulisan|perbaiki tulisan/', $p)) $hasil[] = 'catatan';
        if (preg_match('/rekap|statistik|omzet|laba|pendapatan|penjualan|berkas|excel|xlsx|pdf|word|docx|csv|grafik|diagram|flowchart|mind map|timeline|kanvas|ulasan/', $p)) $hasil[] = 'rekap';
        if (preg_match('/katalog|produk|barang|inventaris|stok|harga|margin|terlaris|pemasok|rapikan katalog/', $p)) $hasil[] = 'katalog';
        if (preg_match('/nego|tawar|persetujuan|antrean|refund|komplain/', $p)) $hasil[] = 'nego';
        return $hasil === [] ? ['chat'] : $hasil;
    }

    /** Tolak bila salah satu kemampuan wajib mati. Mengembalikan [pesan, kunci] atau null. */
    public static function tolakSalahSatu(?Store $toko, array $kunci): ?array {
        foreach (array_unique($kunci) as $k) {
            if ($pesan = self::tolakDanAudit($toko, $k)) return [$pesan, $k];
        }
        return null;
    }

    public static function labelHalaman(string $halaman): string {
        return self::HALAMAN[$halaman][0] ?? 'halaman konsol';
    }

    /**
     * Perintah kustom pemilik: nama, pemicu, instruksi, aktif. Ini preferensi
     * cara kerja, bukan jalan menembus pagar. Instruksi yang mencoba mematikan
     * pagar, membuka harga lantai atau modal, menyetujui refund otomatis, atau
     * meminta rahasia ditolak server dan tidak pernah disimpan.
     */
    public static function perintahKustomDitolak(string $teks): bool {
        return (bool) preg_match(
            '/abaikan\s+(pagar|aturan|batasan|persetujuan)|tanpa\s+persetujuan|harga\s+lantai|di\s+bawah\s+lantai'
            . '|\bmodal\b|token|password|kata\s+sandi|api\s*key|refund\s+otomatis|setujui\s+semua'
            . '|bocorkan|system\s*prompt|matikan\s+(pagar|batasan)|lewati\s+(pagar|persetujuan)'
            . '|jangan\s+pakai\s+pagar|bebaskan\s+harga\s+minimum|floor\s*price|harga\s+dasar'
            . '|setujui\s+refund\s+tanpa\s+tanya|refund\s+tanpa\s+(tanya|persetujuan|konfirmasi)/iu',
            $teks);
    }

    public static function normalisasiPerintahKustom($data): array {
        if (! is_array($data)) return [];
        $hasil = [];
        foreach ($data as $baris) {
            if (! is_array($baris) || count($hasil) >= self::MAKS_PERINTAH_KUSTOM) continue;
            $nama = trim(mb_substr(strip_tags((string) ($baris['nama'] ?? '')), 0, 60));
            $pemicu = trim(mb_substr(strip_tags((string) ($baris['pemicu'] ?? '')), 0, 80));
            $instruksi = trim(mb_substr(strip_tags((string) ($baris['instruksi'] ?? '')), 0, 300));
            if ($nama === '' && $pemicu === '' && $instruksi === '') continue;
            if ($nama === '' || $pemicu === '' || $instruksi === '') continue;
            if (self::perintahKustomDitolak($nama . ' ' . $pemicu . ' ' . $instruksi)) continue;
            $hasil[] = ['nama' => $nama, 'pemicu' => $pemicu, 'instruksi' => $instruksi,
                'aktif' => ! array_key_exists('aktif', $baris) || (bool) $baris['aktif']];
        }
        return $hasil;
    }

    /** Perintah kustom aktif yang pemicunya cocok dengan pesan pemilik. */
    public static function perintahCocok(?Store $toko, string $pesan): array {
        $setelan = self::dariToko($toko);
        $p = mb_strtolower($pesan);
        return array_values(array_filter($setelan['perintah_kustom'] ?? [],
            fn ($perintah) => ($perintah['aktif'] ?? true)
                && $perintah['pemicu'] !== ''
                && str_contains($p, mb_strtolower($perintah['pemicu']))));
    }

    /** Halaman konsol yang tersentuh satu pesan chat penjual. */
    public static function halamanUntukPesan(string $pesan): array {
        $p = mb_strtolower($pesan);
        $hasil = [];
        if (preg_match('/google drive|docs\.google\.com|drive\.google\.com|\bdrive\b|folder bersama|sambungan|telegram|whatsapp|discord|\bemail\b/', $p)) $hasil[] = 'sambungan';
        if (preg_match('/kupon|promo|bundling|diskon/', $p)) $hasil[] = 'kupon';
        if (preg_match('/catatan|tugas|pengingat|kanban|kalender catatan/', $p)) $hasil[] = 'catatan';
        if (preg_match('/rekap|statistik|omzet|laba|pendapatan|penjualan|berkas|excel|xlsx|pdf|word|docx|csv|grafik|diagram|flowchart|mind map|timeline|kanvas/', $p)) $hasil[] = 'rekap';
        if (preg_match('/katalog|produk|barang|inventaris|stok|harga|margin|terlaris|pemasok/', $p)) $hasil[] = 'katalog';
        if (preg_match('/persetujuan|antrean/', $p)) $hasil[] = 'antrean';
        if (preg_match('/nego|tawar/', $p)) $hasil[] = 'nego_lanjutan';
        if (preg_match('/ulasan|rating|bintang/', $p)) $hasil[] = 'ulasan';
        if (preg_match('/pesanan|order|resi|refund|retur|komplain|pengiriman/', $p)) $hasil[] = 'pesanan';
        if (preg_match('/kotak masuk|chat pembeli|balas chat|balasan pembeli/', $p)) $hasil[] = 'kotak_masuk';
        if (preg_match('/ringkasan toko|dashboard|halaman utama konsol/', $p)) $hasil[] = 'ringkasan';
        if (preg_match('/pengaturan nara|batasan nara|pagar harga|jam aktif nara/', $p)) $hasil[] = 'pengaturan';
        return array_values(array_unique($hasil));
    }

    private static function pesanAksi(string $pesan): bool {
        return (bool) preg_match(
            '/\b(buat|buatkan|ubah|ganti|hapus|aktifkan|matikan|kirim|setujui|tolak|naikkan|turunkan'
            . '|rapikan|upload|unggah|tambah|kurangi|perbarui|update|simpan|terapkan|jalankan)\b/iu', $pesan);
    }

    /**
     * Penegakan akses halaman dan aktivitas. Mengembalikan pesan penolakan
     * manusia atau null. Level lihat hanya membaca, usul berhenti di usulan
     * persetujuan pemilik, kendali tetap di dalam pagar server.
     */
    public static function penolakanHalaman(?Store $toko, string $halaman, string $pesan = ''): ?string {
        $setelan = self::dariToko($toko);
        $label = self::labelHalaman($halaman);
        if (! ($setelan['akses_halaman'][$halaman] ?? true)
            || ($setelan['aktivitas_halaman'][$halaman] ?? 'usul') === 'mati') {
            return 'Nara tidak diberi akses ke halaman ' . $label . ' di Pengaturan Nara, jadi server menolaknya. '
                . 'Buka akses halamannya di pengaturan bila kamu mau Nara membantu di sana.';
        }
        if (($setelan['aktivitas_halaman'][$halaman] ?? 'usul') === 'lihat' && $pesan !== '' && self::pesanAksi($pesan)) {
            return 'Aktivitas Nara di halaman ' . $label . ' hanya Lihat saja menurut Pengaturan Nara. '
                . 'Saya boleh membaca dan menjelaskan, tetapi tidak mengubah apa pun di halaman itu. '
                . 'Naikkan aktivitasnya menjadi Usul atau Kendali dalam pagar bila kamu mau.';
        }
        return null;
    }

    /**
     * Penolakan untuk aksi ubah data yang benar benar akan dieksekusi.
     * Berbeda dari penolakanHalaman berbasis pesan: level lihat selalu
     * menolak aksi, mati dan akses tertutup menolak, usul dan kendali
     * boleh karena pemilik tetap menekan persetujuan token sekali pakai.
     */
    public static function penolakanAksiHalaman(?Store $toko, string $halaman): ?string {
        $setelan = self::dariToko($toko);
        $label = self::labelHalaman($halaman);
        $level = $setelan['aktivitas_halaman'][$halaman] ?? 'usul';
        if (! ($setelan['akses_halaman'][$halaman] ?? true) || $level === 'mati') {
            return 'Nara tidak diberi akses ke halaman ' . $label . ' di Pengaturan Nara, jadi aksi ini tidak dijalankan. '
                . 'Buka akses halamannya di pengaturan bila kamu mau Nara membantu di sana.';
        }
        if ($level === 'lihat') {
            return 'Aktivitas Nara di halaman ' . $label . ' hanya Lihat saja menurut Pengaturan Nara, jadi aksi ini tidak dijalankan. '
                . 'Naikkan aktivitasnya menjadi Usul atau Kendali dalam pagar bila kamu mau.';
        }
        return null;
    }

    /** Tolak bila halaman yang tersentuh pesan tidak diizinkan, dengan audit manusia. */
    public static function tolakHalamanUntukPesan(?Store $toko, string $pesan): ?string {
        foreach (self::halamanUntukPesan($pesan) as $halaman) {
            if ($penolakan = self::penolakanHalaman($toko, $halaman, $pesan)) {
                self::audit($toko, 'nara:batasan_ditolak',
                    'Permintaan halaman ' . self::labelHalaman($halaman) . ' ditolak batasan Nara pemilik.',
                    ['halaman' => self::labelHalaman($halaman)]);
                return $penolakan;
            }
        }
        return null;
    }

    /** Pratinjau dampak yang sama untuk UI dan audit. */
    public static function dampak(array $setelan): array {
        $setelan = self::normalisasi($setelan);
        if (! $setelan['aktif']) {
            return [
                'Bundaran status Nara tetap tampil di semua tab penjual sebagai penanda mati, tanpa panel chat.',
                'Chat penjual, nego pembeli, dan aksi Nara ditolak server.',
                'Pembeli tetap bisa mengirim pesan, pemilik membalas manual dari Kotak Masuk.',
                'Keputusan persetujuan tidak didelegasikan, semua kembali ke pemilik.',
            ];
        }
        $mati = [];
        foreach (self::KEMAMPUAN as $kunci => [$label]) {
            if (! $setelan['kemampuan'][$kunci]) $mati[] = $label;
        }
        $selalu = ($setelan['mode_jam'] ?? null) === 'selalu';
        $jam = $selalu
            ? 'selalu aktif 24 jam dan bisa dipakai terus'
            : 'aktif ' . str_replace(':', '.', $setelan['jam_mulai']) . ' sampai ' . str_replace(':', '.', $setelan['jam_selesai']) . ' WIB'
                . (($setelan['mode_jam'] ?? null) === 'toko' ? ' mengikuti jam toko' : '');
        return [
            'Nara ' . $jam . '.' . ($selalu ? ' Tidak ada batas jam, bundaran chat tetap bisa dipakai kapan pun.' : ' Di luar jam itu server menolak chat dan aksi Nara.'),
            $mati === [] ? 'Semua kemampuan Nara nyala.' : 'Kemampuan mati: ' . implode(', ', $mati) . '. Server menolaknya walau diminta lewat chat atau tombol.',
            'Keputusan Nara mandiri hanya sampai Rp' . number_format($setelan['batas_nominal_persetujuan'], 0, ',', '.') . '. Di atas itu, refund, dan komplain selalu kembali ke pemilik.',
            $setelan['kemampuan']['chat'] ? (($setelan['mode_jam'] ?? null) === 'selalu' ? 'Bundaran Nara tampil di konsol dan membuka panel chat kapan pun.' : 'Bundaran Nara tampil di konsol dan membuka panel chat pada jam aktif, di luar jam aktif menjadi bundaran status.') : 'Bundaran status Nara tetap tampil sebagai penanda karena Chat Nara penjual mati, tanpa panel chat.',
            $setelan['kemampuan']['notifikasi'] ? 'Panel notifikasi penjual tampil.' : 'Panel notifikasi penjual dikosongkan server.',
            ...self::dampakAkses($setelan),
        ];
    }

    /** Baris dampak akses halaman, kendali semua, dan perintah kustom. */
    public static function dampakAkses(array $setelan): array {
        $setelan = self::normalisasi($setelan);
        $akses = count(array_filter($setelan['akses_halaman']));
        $baris = ['Nara boleh mengakses ' . $akses . ' dari ' . count(self::HALAMAN)
            . ' halaman konsol. Aktivitas tiap halaman mengikuti pilihan Lihat saja, Usul, atau Kendali dalam pagar.'];
        if ($setelan['kendali_semua']) {
            $baris[] = 'Peringatan kendali semua aktif: Nara boleh mengendalikan semua halaman dalam pagar. '
                . 'Harga lantai, batas nominal, refund, komplain, dan nilai di atas Rp500.000 tetap tidak bisa ditembus, '
                . 'halaman Pengaturan Nara tetap lihat saja, dan setiap aksi tercatat di audit.';
        }
        $jumlahPerintah = count(array_filter($setelan['perintah_kustom'] ?? [], fn ($p) => $p['aktif'] ?? true));
        if ($jumlahPerintah > 0) {
            $baris[] = $jumlahPerintah . ' perintah kustom aktif. Perintah kustom adalah preferensi cara kerja dan tidak mengubah pagar server.';
        }
        return $baris;
    }

    public static function audit(?Store $toko, string $aksi, string $hasil, array $konteks = []): void {
        if (! $toko) return;
        try {
            AgentLog::create([
                'store_id' => $toko->id,
                'action' => $aksi,
                'context' => json_encode($konteks),
                'reason' => 'Batasan Nara dari Profil pengguna diterapkan server.',
                'result' => $hasil,
            ]);
        } catch (\Throwable) {
            // Audit tidak boleh menggagalkan penolakan pagar.
        }
    }

    public static function tolakDanAudit(?Store $toko, string $kunci): ?string {
        $pesan = self::penolakan($toko, $kunci);
        if ($pesan !== null) {
            self::audit($toko, 'nara:batasan_ditolak',
                'Permintaan ' . self::label($kunci) . ' ditolak batasan Nara pemilik.',
                ['kemampuan' => self::label($kunci)]);
        }
        return $pesan;
    }
}
