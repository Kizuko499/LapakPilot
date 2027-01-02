<?php
namespace App\Support;

use App\Models\NaraUsulanAksi;
use App\Models\Store;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Token usulan aksi Nara sekali pakai.
 *
 * Saat server membuat usulan (meta.aksi), payload lengkap disimpan di server
 * dan klien hanya menerima token acak plus label manusia. Endpoint aksi
 * mengambil payload dari baris usulan ini, bukan dari kiriman klien, jadi
 * payload termasuk file_id Drive tidak bisa diubah dan usulan lama tidak
 * bisa diulang. Token terikat toko, pengguna, jenis aksi, dan hash payload,
 * kedaluwarsa 30 menit, dan diklaim atomik lewat satu UPDATE bersyarat.
 * Token mentah tidak pernah disimpan, hanya hash SHA-256.
 */
class UsulanAksiNara {
    public const MENIT_BERLAKU = 30;
    public const JENIS_UBAH_DATA = ['catatan', 'tugas', 'kupon', 'produk', 'pesanan',
        'drive_folder', 'drive_buat', 'drive_upload', 'drive_rename', 'drive_pindah', 'drive_hapus'];

    public static function tersedia(): bool {
        try { return Schema::hasTable('nara_usulan_aksi'); }
        catch (\Throwable) { return false; }
    }

    /** Hash kanonik payload, urutan kunci tidak memengaruhi hasil. */
    public static function hashPayload(array $payload): string {
        return hash('sha256', json_encode(self::kanonik($payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function kanonik($nilai) {
        if (! is_array($nilai)) return $nilai;
        $daftar = array_is_list($nilai);
        $hasil = [];
        foreach ($nilai as $k => $v) $hasil[$k] = self::kanonik($v);
        if (! $daftar) ksort($hasil);
        return $hasil;
    }

    /**
     * Terbitkan token untuk satu payload usulan server.
     * Mengembalikan token mentah untuk dikirim sekali ke klien, atau null
     * bila tabel belum tersedia atau pengguna tidak diketahui. Gagal tertutup:
     * tanpa token, aksi tidak boleh jalan.
     */
    public static function terbitkan(Store $toko, ?int $userId, array $payload): ?string {
        $jenis = (string) ($payload['jenis'] ?? '');
        if (! $userId || ! in_array($jenis, self::JENIS_UBAH_DATA, true) || ! self::tersedia()) return null;
        // Label hanya untuk tampilan tombol, bukan bagian payload eksekusi.
        unset($payload['label'], $payload['token_usulan']);
        $token = Str::random(48);
        NaraUsulanAksi::create([
            'store_id' => $toko->id,
            'user_id' => $userId,
            'jenis' => $jenis,
            'payload' => $payload,
            'payload_hash' => self::hashPayload($payload),
            'token_hash' => hash('sha256', $token),
            'kedaluwarsa_at' => now()->addMinutes(self::MENIT_BERLAKU),
        ]);
        // Bersihkan usulan lama toko ini sesekali agar tabel tidak menumpuk.
        if (random_int(1, 20) === 1) {
            NaraUsulanAksi::where('store_id', $toko->id)
                ->where('kedaluwarsa_at', '<', now()->subDay())->delete();
        }
        return $token;
    }

    /**
     * Ubah meta.aksi hasil server menjadi bentuk aman untuk klien:
     * aksi ubah data hanya membawa jenis, label, dan token_usulan.
     * Aksi tautan dengan URL tidak aman dibuang, aksi pesan diteruskan.
     */
    public static function terbitkanMeta(Store $toko, ?int $userId, array $meta): array {
        if (empty($meta['aksi']) || ! is_array($meta['aksi'])) return $meta;
        $aksiBaru = [];
        foreach ($meta['aksi'] as $aksi) {
            if (! is_array($aksi)) continue;
            $jenis = (string) ($aksi['jenis'] ?? '');
            if ($jenis === 'tautan') {
                if (UrlAman::boleh($aksi['url'] ?? null)) {
                    $aksiBaru[] = ['jenis' => 'tautan', 'label' => (string) ($aksi['label'] ?? 'Buka'),
                        'url' => trim((string) $aksi['url'])];
                }
                continue;
            }
            if ($jenis === 'pesan') {
                $aksiBaru[] = ['jenis' => 'pesan', 'label' => (string) ($aksi['label'] ?? 'Kirim'),
                    'pesan' => (string) ($aksi['pesan'] ?? '')];
                continue;
            }
            if (! in_array($jenis, self::JENIS_UBAH_DATA, true)) continue;
            // Sudah bertoken, misalnya meta riwayat, jangan diterbitkan ulang.
            if (! empty($aksi['token_usulan'])) {
                $aksiBaru[] = ['jenis' => $jenis, 'label' => (string) ($aksi['label'] ?? 'Setujui'),
                    'token_usulan' => (string) $aksi['token_usulan']];
                continue;
            }
            $token = self::terbitkan($toko, $userId, $aksi);
            if ($token === null) continue; // Gagal tertutup, tombol tidak ditampilkan.
            $aksiBaru[] = ['jenis' => $jenis, 'label' => (string) ($aksi['label'] ?? 'Setujui'),
                'token_usulan' => $token];
        }
        $meta['aksi'] = $aksiBaru;
        return $meta;
    }

    /**
     * Periksa token tanpa memakainya, untuk cek pagar sebelum klaim.
     * @return array{ok:bool,pesan:?string,jenis:?string,payload:?array}
     */
    public static function periksa(?string $token, Store $toko, ?int $userId): array {
        $gagal = fn (string $pesan) => ['ok' => false, 'pesan' => $pesan, 'jenis' => null, 'payload' => null];
        if (! $token || ! self::tersedia()) {
            return $gagal('Usulan ini tidak dikenal lagi. Minta Nara membuat usulan baru, lalu setujui dari tombol barunya.');
        }
        $baris = NaraUsulanAksi::where('token_hash', hash('sha256', $token))->first();
        if (! $baris) {
            return $gagal('Usulan ini tidak dikenal lagi. Minta Nara membuat usulan baru, lalu setujui dari tombol barunya.');
        }
        if ((int) $baris->store_id !== (int) $toko->id || (int) $baris->user_id !== (int) $userId) {
            return $gagal('Usulan ini bukan untuk toko atau akun yang sedang aktif. Minta Nara membuat usulan baru di toko ini.');
        }
        if ($baris->dipakai_at) {
            return $gagal('Usulan ini sudah pernah dipakai, jadi tidak dijalankan lagi. Minta Nara membuat usulan baru bila masih perlu.');
        }
        if (! $baris->kedaluwarsa_at || $baris->kedaluwarsa_at->isPast()) {
            return $gagal('Usulan ini sudah kedaluwarsa sesudah ' . self::MENIT_BERLAKU . ' menit. Minta Nara membuat usulan baru, lalu setujui lagi.');
        }
        $payload = is_array($baris->payload) ? $baris->payload : [];
        if (($payload['jenis'] ?? null) !== $baris->jenis
            || ! hash_equals((string) $baris->payload_hash, self::hashPayload($payload))) {
            return $gagal('Usulan ini berubah dari yang dibuat server, jadi tidak dijalankan. Minta Nara membuat usulan baru.');
        }
        return ['ok' => true, 'pesan' => null, 'jenis' => $baris->jenis, 'payload' => $payload];
    }

    /**
     * Klaim token sekali pakai secara atomik. Dua permintaan bersamaan hanya
     * satu yang menang karena UPDATE mensyaratkan dipakai_at masih kosong.
     * @return array{ok:bool,pesan:?string,jenis:?string,payload:?array}
     */
    public static function klaim(?string $token, Store $toko, ?int $userId): array {
        $periksa = self::periksa($token, $toko, $userId);
        if (! $periksa['ok']) return $periksa;
        $terklaim = NaraUsulanAksi::where('token_hash', hash('sha256', (string) $token))
            ->where('store_id', $toko->id)
            ->where('user_id', $userId)
            ->whereNull('dipakai_at')
            ->where('kedaluwarsa_at', '>', now())
            ->update(['dipakai_at' => now(), 'updated_at' => now()]);
        if ($terklaim !== 1) {
            return ['ok' => false, 'jenis' => null, 'payload' => null,
                'pesan' => 'Usulan ini sudah pernah dipakai, jadi tidak dijalankan lagi. Minta Nara membuat usulan baru bila masih perlu.'];
        }
        return $periksa;
    }
}
