<?php
namespace App\Services\Sambungan;

use App\Models\AgentLog;
use App\Models\SambunganToko;
use App\Models\Store;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Drive lewat Nara, scope hanya drive.file.
 *
 * Batas folder ditegakkan server, bukan hanya scope Google: baca, unduh,
 * ubah nama, pindah, hapus, dan menimpa hanya boleh untuk file yang berada
 * di folder bersama tersimpan toko ini (termasuk subfoldernya) atau file
 * yang dibuat LapakPilot untuk toko ini dan tercatat per toko. file_id di
 * luar itu ditolak walaupun token Google bisa melihatnya. Folder tujuan
 * pindah juga harus folder bersama itu atau subfoldernya.
 */
class DriveNaraService {
    public const MAKS_UNDUH = 10 * 1024 * 1024;
    private const FIELDS = 'id,name,mimeType,size,quotaBytesUsed,modifiedTime,webViewLink,parents,isAppAuthorized';

    public function __construct(private SambunganService $sambungan) {}

    public function koneksi(Store $store): SambunganToko {
        return $this->sambungan->satu($store, 'drive');
    }

    public static function ekstrakId(string $teks): ?string {
        if (preg_match('~(?:drive\.google\.com/(?:drive/(?:u/\d+/)?folders/|file/d/|open\?id=)|docs\.google\.com/(?:document|spreadsheets|presentation)/d/)([A-Za-z0-9_-]{10,})~', $teks, $m)) return $m[1];
        if (preg_match('/[?&]id=([A-Za-z0-9_-]{10,})/', $teks, $m)) return $m[1];
        return null;
    }

    /** Hanya dipanggil sesudah konfirmasi eksplisit pemilik di chat. */
    public function simpanFolder(Store $store, string $link): array {
        $id = self::ekstrakId($link);
        if (! $id || (str_contains($link, 'drive.google.com') && ! str_contains($link, '/folders/'))) {
            return ['ok' => false, 'pesan' => 'Link folder Google Drive tidak dikenali. Tempel link folder dari tombol Bagikan Google Drive, bukan link file.'];
        }
        $s = $this->koneksi($store);
        $pengaturan = $s->pengaturan ?? [];
        $pengaturan['drive_folder_link'] = 'https://drive.google.com/drive/folders/' . $id;
        $pengaturan['drive_folder_bersama'] = true;
        $s->update(['lingkup' => 'folder', 'folder_id' => $id, 'pengaturan' => $pengaturan]);
        $nama = null;
        if ($s->status === 'terhubung') {
            $meta = $this->metadata($store, $id);
            if (($meta['ok'] ?? false) && ! empty($meta['file']['name'])) {
                $nama = $meta['file']['name'];
                $s->update(['folder_nama' => $nama]);
            }
        }
        $this->audit($store, $s, 'Folder Drive bersama disimpan sesudah persetujuan pemilik', 'Folder bersama ' . ($nama ?: $id) . ' disimpan untuk toko.');
        return ['ok' => true, 'folder_id' => $id, 'nama' => $nama,
            'pesan' => 'Folder Drive bersama tersimpan' . ($nama ? ': **' . $nama . '**' : '') . '. Peringatan, link siapa pun bisa edit berarti siapa pun yang punya link dapat mengubah atau menghapus isi folder. Jangan taruh data sensitif di sana.'];
    }

    public function status(Store $store): array {
        $s = $this->koneksi($store);
        return ['terhubung' => $s->status === 'terhubung', 'folder_id' => $s->folder_id,
            'folder_nama' => $s->folder_nama, 'link' => ($s->pengaturan ?? [])['drive_folder_link'] ?? null];
    }

    private function token(Store $store): ?string {
        $s = $this->koneksi($store);
        if ($s->status !== 'terhubung') return null;
        $token = $s->tokenDrive() ?? [];
        if (! empty($token['access_token']) && (empty($token['expires_at']) || $token['expires_at'] > time() + 60)) return $token['access_token'];
        $kredensial = $this->sambungan->kredensialDrive($s);
        if (empty($token['refresh_token']) || empty($kredensial['client_id'])) return $token['access_token'] ?? null;
        try {
            $res = Http::timeout(10)->asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id' => $kredensial['client_id'],
                'client_secret' => $kredensial['client_secret'],
                'refresh_token' => $token['refresh_token'], 'grant_type' => 'refresh_token',
            ]);
            if (! $res->successful() || ! $res->json('access_token')) return null;
            $token['access_token'] = $res->json('access_token');
            $token['expires_at'] = time() + (int) ($res->json('expires_in') ?: 3600);
            $s->update(['token_encrypted' => Crypt::encryptString(json_encode($token))]);
            return $token['access_token'];
        } catch (\Throwable) { return null; }
    }

    private function gagal(string $aksi = 'mengakses Drive'): array {
        return ['ok' => false, 'pesan' => 'Google Drive belum bisa ' . $aksi . '. Hubungkan Google sekali di Sambungan, lalu tempel link folder ke Nara. Batas drive.file: LapakPilot hanya melihat berkas yang dibuat LapakPilot atau dibuka lewat LapakPilot, file lama orang lain di folder bersama tidak otomatis terlihat hanya karena link editor.'];
    }

    private function ditolakLuarFolder(): array {
        return ['ok' => false, 'pesan' => 'File itu di luar folder Drive bersama toko ini dan bukan file yang dibuat LapakPilot untuk toko ini, jadi tidak dibuka, diubah, dipindah, atau dihapus lewat Nara. Pindahkan file ke folder bersama toko dulu bila memang untuk toko.'];
    }

    /** ID file yang dibuat LapakPilot untuk toko ini, tercatat per toko. */
    private function fileDibuatToko(SambunganToko $s): array {
        $ids = ($s->pengaturan ?? [])['drive_file_ids'] ?? [];
        return is_array($ids) ? array_values(array_filter($ids, 'is_string')) : [];
    }

    private function catatFileDibuat(SambunganToko $s, ?string $fileId): void {
        if (! $fileId) return;
        $pengaturan = $s->fresh()->pengaturan ?? [];
        $ids = $this->fileDibuatToko($s);
        if (! in_array($fileId, $ids, true)) $ids[] = $fileId;
        $pengaturan['drive_file_ids'] = array_slice($ids, -500);
        $s->update(['pengaturan' => $pengaturan]);
    }

    /** Metadata mentah dari Google, tanpa cek folder. Hanya untuk internal. */
    private function metadataMentah(Store $store, string $fileId): array {
        $token = $this->token($store); if (! $token) return $this->gagal('membaca metadata file');
        if (! preg_match('/^[A-Za-z0-9_-]{10,200}$/', $fileId)) return $this->gagal('membaca file itu');
        try {
            $res = Http::timeout(15)->withToken($token)->get('https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId), [
                'fields' => self::FIELDS, 'supportsAllDrives' => 'true',
            ]);
            if (! $res->successful() || ! is_array($res->json())) return $this->gagal('membaca file itu');
            return ['ok' => true, 'file' => $res->json()];
        } catch (\Throwable) { return $this->gagal('membaca file itu'); }
    }

    /**
     * File boleh diakses bila folder bersama itu sendiri, tercatat dibuat
     * LapakPilot untuk toko ini, atau berada di folder bersama maupun
     * subfoldernya (rantai parent ditelusuri terbatas, gagal tertutup).
     */
    private function diizinkan(Store $store, array $file): bool {
        $s = $this->koneksi($store);
        $folderId = $s->folder_id;
        $id = (string) ($file['id'] ?? '');
        if ($id === '') return false;
        if ($folderId && $id === $folderId) return true;
        $dibuat = $this->fileDibuatToko($s);
        if (in_array($id, $dibuat, true)) return true;
        if (! $folderId) return false;
        $antre = array_values(array_filter((array) ($file['parents'] ?? []), 'is_string'));
        $dilihat = [];
        $fetch = 0;
        while ($antre !== [] && $fetch < 10) {
            $parent = array_shift($antre);
            if ($parent === $folderId || in_array($parent, $dibuat, true)) return true;
            if (isset($dilihat[$parent])) continue;
            $dilihat[$parent] = true;
            $fetch++;
            $meta = $this->metadataMentah($store, $parent);
            if (! ($meta['ok'] ?? false)) continue;
            foreach ((array) ($meta['file']['parents'] ?? []) as $kakek) {
                if (is_string($kakek) && ! isset($dilihat[$kakek])) $antre[] = $kakek;
            }
        }
        return false;
    }

    public function daftar(Store $store, ?string $cari = null, ?string $folderId = null): array {
        $s = $this->koneksi($store);
        if (! $s->folder_id) return ['ok' => false, 'pesan' => 'Folder Drive belum disimpan. Tempel link folder bersama ke Nara dulu, lalu setujui penyimpanannya.'];
        $folderId = $folderId ?: $s->folder_id;
        if ($folderId !== $s->folder_id) {
            // Daftar subfolder hanya bila subfolder itu di dalam folder bersama.
            $meta = $this->metadata($store, $folderId);
            if (! ($meta['ok'] ?? false)) return $meta;
        }
        $token = $this->token($store); if (! $token) return $this->gagal('melihat daftar file');
        $q = "'" . str_replace("'", "\\'", $folderId) . "' in parents and trashed = false";
        if ($cari) $q .= " and name contains '" . str_replace("'", "\\'", $cari) . "'";
        try {
            $res = Http::timeout(15)->withToken($token)->get('https://www.googleapis.com/drive/v3/files', [
                'q' => $q, 'pageSize' => 50, 'orderBy' => 'modifiedTime desc',
                'fields' => 'files(' . self::FIELDS . ')',
                'supportsAllDrives' => 'true', 'includeItemsFromAllDrives' => 'true',
            ]);
            if (! $res->successful()) return $this->gagal('melihat daftar file');
            // Saring lagi di server, hasil query Google tidak dipercaya penuh.
            $files = array_values(array_filter($res->json('files') ?? [],
                fn ($f) => is_array($f) && $this->diizinkan($store, $f)));
            $this->audit($store, $s, $cari ? 'Nara mencari file Drive' : 'Nara melihat daftar file Drive', count($files) . ' file ditampilkan ke pemilik.');
            return ['ok' => true, 'files' => $files];
        } catch (\Throwable) { return $this->gagal('melihat daftar file'); }
    }

    public function metadata(Store $store, string $fileId): array {
        $meta = $this->metadataMentah($store, $fileId);
        if (! ($meta['ok'] ?? false)) return $meta;
        if (! $this->diizinkan($store, $meta['file'])) {
            $this->audit($store, $this->koneksi($store), 'Nara menolak file Drive di luar folder bersama', 'Permintaan file di luar folder bersama toko ditolak server.');
            return $this->ditolakLuarFolder();
        }
        return $meta;
    }

    public function cariFile(Store $store, string $namaAtauId): array {
        $id = self::ekstrakId($namaAtauId);
        if ($id) return $this->metadata($store, $id);
        $hasil = $this->daftar($store, trim($namaAtauId));
        if (! ($hasil['ok'] ?? false)) return $hasil;
        $files = $hasil['files'];
        $persis = array_values(array_filter($files, fn ($f) => mb_strtolower($f['name']) === mb_strtolower(trim($namaAtauId))));
        if (count($persis) === 1) return ['ok' => true, 'file' => $persis[0]];
        if (count($files) === 1) return ['ok' => true, 'file' => $files[0]];
        if ($files === []) return ['ok' => false, 'pesan' => 'File tidak ditemukan di folder bersama yang bisa diakses LapakPilot. File lama orang lain mungkin belum dibuka lewat LapakPilot, jadi tidak terlihat oleh scope drive.file.'];
        return ['ok' => false, 'files' => $files, 'pesan' => 'Ada beberapa file cocok. Sebut nama persis atau tempel link file-nya.'];
    }

    public function unduhBytes(Store $store, array $file): array {
        // Metadata segar dicek dulu: folder dan ukuran, sebelum isi diunduh.
        // Array file dari pemanggil tidak dipercaya.
        $meta = $this->metadata($store, (string) ($file['id'] ?? ''));
        if (! ($meta['ok'] ?? false)) return $meta;
        $file = $meta['file'];
        $ukuran = $file['size'] ?? $file['quotaBytesUsed'] ?? null;
        if ($ukuran !== null && (int) $ukuran > self::MAKS_UNDUH) {
            return ['ok' => false, 'pesan' => 'File lebih dari 10 MB, buka langsung lewat link Google Drive. Isi file tidak diunduh ke server.'];
        }
        $token = $this->token($store); if (! $token) return $this->gagal('mengunduh file');
        $mime = $file['mimeType'] ?? '';
        $export = [
            'application/vnd.google-apps.document' => ['text/plain', '.txt'],
            'application/vnd.google-apps.spreadsheet' => ['text/csv', '.csv'],
            'application/vnd.google-apps.presentation' => ['application/pdf', '.pdf'],
        ];
        $tmp = tempnam(sys_get_temp_dir(), 'driveunduh');
        $terlaluBesar = false;
        try {
            // Isi ditulis ke berkas sementara dan dibatalkan melewati 10 MB,
            // tidak dimuat seluruhnya ke memori sebelum dicek.
            $req = Http::timeout(20)->withToken($token)->withOptions([
                'sink' => $tmp,
                'progress' => function ($total, $terunduh) use (&$terlaluBesar) {
                    if ($terunduh > self::MAKS_UNDUH) {
                        $terlaluBesar = true;
                        throw new \RuntimeException('unduhan Drive melewati 10 MB');
                    }
                },
            ]);
            if (isset($export[$mime])) {
                [$mimeUnduh, $ext] = $export[$mime];
                $res = $req->get('https://www.googleapis.com/drive/v3/files/' . rawurlencode($file['id']) . '/export', ['mimeType' => $mimeUnduh]);
                $nama = preg_replace('/\.[^.]+$/', '', $file['name']) . $ext;
            } else {
                $res = $req->get('https://www.googleapis.com/drive/v3/files/' . rawurlencode($file['id']), ['alt' => 'media', 'supportsAllDrives' => 'true']);
                $mimeUnduh = $mime ?: 'application/octet-stream'; $nama = $file['name'];
            }
            if (! $res->successful()) return $this->gagal('mengunduh file itu');
            $bytes = is_file($tmp) ? (string) file_get_contents($tmp) : '';
            if ($bytes === '' && $res->body() !== '') $bytes = $res->body();
            if (strlen($bytes) > self::MAKS_UNDUH) {
                return ['ok' => false, 'pesan' => 'File lebih dari 10 MB, buka langsung lewat link Google Drive.'];
            }
            $this->audit($store, $this->koneksi($store), 'Nara mengunduh file Drive', 'File ' . $file['name'] . ' diunduh pemilik lewat Nara.');
            return ['ok' => true, 'bytes' => $bytes, 'nama' => $nama, 'mime' => $mimeUnduh];
        } catch (\Throwable) {
            if ($terlaluBesar) return ['ok' => false, 'pesan' => 'File lebih dari 10 MB, buka langsung lewat link Google Drive. Unduhan dihentikan sebelum selesai.'];
            return $this->gagal('mengunduh file itu');
        } finally {
            if (is_string($tmp) && is_file($tmp)) @unlink($tmp);
        }
    }

    public function buatAtauUpload(Store $store, string $nama, string $isi, string $mime, ?string $gantiId = null): array {
        $s = $this->koneksi($store); $token = $this->token($store);
        if (! $token || ! $s->folder_id) return $this->gagal('mengupload file');
        if (strlen($isi) > self::MAKS_UNDUH) {
            return ['ok' => false, 'pesan' => 'Isi file lebih dari 10 MB, tidak diupload lewat Nara. Kecilkan file dulu.'];
        }
        if ($gantiId) {
            // Menimpa hanya file di folder bersama atau buatan LapakPilot toko ini.
            $meta = $this->metadata($store, $gantiId);
            if (! ($meta['ok'] ?? false)) return $meta;
        }
        $boundary = 'lapakpilot' . bin2hex(random_bytes(8));
        $metadata = $gantiId ? ['name' => $nama] : ['name' => $nama, 'parents' => [$s->folder_id]];
        if (str_starts_with($mime, 'application/vnd.google-apps.')) $metadata['mimeType'] = $mime;
        $body = "--{$boundary}\r\nContent-Type: application/json; charset=UTF-8\r\n\r\n" . json_encode($metadata)
            . "\r\n--{$boundary}\r\nContent-Type: " . $this->mimeUpload($mime) . "\r\n\r\n" . $isi . "\r\n--{$boundary}--";
        $url = 'https://www.googleapis.com/upload/drive/v3/files' . ($gantiId ? '/' . rawurlencode($gantiId) : '')
            . '?uploadType=multipart&supportsAllDrives=true&fields=id,name,mimeType,webViewLink,parents';
        try {
            $req = Http::timeout(30)->withToken($token)->withBody($body, 'multipart/related; boundary=' . $boundary);
            $res = $gantiId ? $req->patch($url) : $req->post($url);
            if (! $res->successful()) return ['ok' => false, 'pesan' => 'Upload ke folder bersama ditolak Google. Folder lama yang bukan dibuat LapakPilot mungkin belum dibuka lewat LapakPilot, jadi drive.file belum mengizinkan menulis ke sana. Buat folder dari Nara atau buka folder dan file lewat LapakPilot dulu.'];
            $file = $res->json();
            $this->catatFileDibuat($s, is_array($file) ? ($file['id'] ?? null) : null);
            $this->audit($store, $s, $gantiId ? 'Nara menimpa file Drive sesudah persetujuan' : 'Nara membuat file Drive sesudah persetujuan', 'File ' . $nama . ' tersimpan di folder bersama.');
            return ['ok' => true, 'file' => $file, 'pesan' => 'File **' . $nama . '** tersimpan di folder Drive bersama.' . (! empty($file['webViewLink']) ? "\n" . $file['webViewLink'] : '')];
        } catch (\Throwable) { return $this->gagal('mengupload file'); }
    }

    private function mimeUpload(string $mime): string {
        return match ($mime) {
            'application/vnd.google-apps.document' => 'text/plain',
            'application/vnd.google-apps.spreadsheet' => 'text/csv',
            'application/vnd.google-apps.presentation' => 'text/plain',
            default => $mime,
        };
    }

    public function ubahNama(Store $store, string $fileId, string $namaBaru): array {
        return $this->patch($store, $fileId, ['name' => $namaBaru], 'Nara mengubah nama file Drive sesudah persetujuan', 'Nama file diubah menjadi ' . $namaBaru . '.');
    }
    public function hapus(Store $store, string $fileId, string $nama): array {
        return $this->patch($store, $fileId, ['trashed' => true], 'Nara memindahkan file Drive ke sampah sesudah persetujuan', 'File ' . $nama . ' dipindahkan ke sampah Drive.');
    }
    public function pindah(Store $store, array $file, string $tujuanId): array {
        // Sumber dan tujuan sama sama dicek segar: sumber di folder bersama
        // atau buatan LapakPilot toko ini, tujuan folder bersama itu atau
        // subfoldernya. Pindah keluar folder bersama ditolak.
        $meta = $this->metadata($store, (string) ($file['id'] ?? ''));
        if (! ($meta['ok'] ?? false)) return $meta;
        $file = $meta['file'];
        $tujuan = $this->metadata($store, $tujuanId);
        if (! ($tujuan['ok'] ?? false)) return $tujuan;
        if (($tujuan['file']['mimeType'] ?? '') !== 'application/vnd.google-apps.folder'
            && $tujuanId !== $this->koneksi($store)->folder_id) {
            return ['ok' => false, 'pesan' => 'Folder tujuan bukan folder di dalam folder Drive bersama toko ini, file tidak dipindahkan.'];
        }
        $token = $this->token($store); if (! $token) return $this->gagal('memindahkan file');
        $lama = implode(',', array_filter((array) ($file['parents'] ?? []), 'is_string'));
        try {
            $res = Http::timeout(15)->withToken($token)->patch('https://www.googleapis.com/drive/v3/files/' . rawurlencode($file['id'])
                . '?addParents=' . rawurlencode($tujuanId) . ($lama ? '&removeParents=' . rawurlencode($lama) : '') . '&supportsAllDrives=true&fields=id,name,parents,webViewLink', []);
            if (! $res->successful()) return $this->gagal('memindahkan file itu');
            $this->audit($store, $this->koneksi($store), 'Nara memindahkan file Drive sesudah persetujuan', 'File ' . $file['name'] . ' dipindahkan di dalam folder bersama.');
            return ['ok' => true, 'file' => $res->json(), 'pesan' => 'File **' . $file['name'] . '** sudah dipindahkan.'];
        } catch (\Throwable) { return $this->gagal('memindahkan file itu'); }
    }
    private function patch(Store $store, string $fileId, array $data, string $label, string $detail): array {
        $meta = $this->metadata($store, $fileId);
        if (! ($meta['ok'] ?? false)) return $meta;
        $token = $this->token($store); if (! $token) return $this->gagal('mengubah file');
        try {
            $res = Http::timeout(15)->withToken($token)->patch('https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId) . '?supportsAllDrives=true&fields=id,name,mimeType,webViewLink,parents', $data);
            if (! $res->successful()) return $this->gagal('mengubah file itu');
            $this->audit($store, $this->koneksi($store), $label, $detail);
            return ['ok' => true, 'file' => $res->json(), 'pesan' => $detail];
        } catch (\Throwable) { return $this->gagal('mengubah file itu'); }
    }

    public function audit(Store $store, SambunganToko $s, string $label, string $detail): void {
        AgentLog::create(['store_id' => $store->id, 'action' => 'drive:nara',
            'context' => json_encode(['label' => $label]), 'reason' => $label, 'result' => $detail]);
        $this->sambungan->jurnal($s, 'nara_drive', 'ok', $label . '. ' . $detail);
    }
}
