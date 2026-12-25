<?php
namespace App\Support;

use App\Models\Store;
use App\Services\Sambungan\DriveNaraService;

class NaraDrive {
    public static function jawab(Store $store, string $pesan): ?array {
        $p = mb_strtolower(trim($pesan));
        $drive = app(DriveNaraService::class);
        $adaLink = str_contains($p, 'drive.google.com') || str_contains($p, 'docs.google.com');
        if (! $adaLink && str_contains($p, 'status sambungan') && preg_match('/telegram|whatsapp|email/', $p)) return null;
        if (! $adaLink && ! preg_match('/\b(drive|folder bersama)\b/', $p)) return null;

        // Konfirmasi eksplisit pemilik, biasanya dari tombol usulan di
        // bawah. Hanya kalimat persetujuan ini yang menyimpan folder.
        if ($adaLink && preg_match('/^setujui,? simpan folder drive bersama ini\b/', $p)) {
            $hasil = $drive->simpanFolder($store, $pesan);
            if (! ($hasil['ok'] ?? false)) return ['teks' => $hasil['pesan'], 'meta' => []];
            $teks = $hasil['pesan'] . "\n\nSekarang bilang ke Nara: **lihat daftar file Drive**, **cari file Drive stok**, **buat dokumen Drive SOP: isi**, atau unggah lampiran lalu tulis **upload lampiran ini ke Drive**.";
            if (! $drive->status($store)['terhubung']) $teks .= "\n\nGoogle belum terhubung. Hubungkan Google sekali di Sambungan, sesudah itu semua operasi folder lewat Nara.";
            return ['teks' => $teks, 'meta' => ['aksi' => [
                ['jenis' => 'pesan', 'label' => 'Lihat daftar file Drive', 'pesan' => 'Lihat daftar file Drive'],
                ['jenis' => 'tautan', 'label' => 'Hubungkan Google sekali', 'url' => '/sambungan'],
            ]]];
        }
        // Tempel link saja belum mengubah data apa pun, jadi usulan dulu.
        if ($adaLink && preg_match('/folder|pakai|gunakan|simpan|ini/', $p)
            && ! preg_match('/pindah|unduh|download|baca|hapus|ubah nama|ganti nama/', $p)) {
            $folderId = DriveNaraService::ekstrakId($pesan);
            if (! $folderId || ! str_contains($p, '/folders/')) {
                return ['teks' => 'Link itu bukan link folder Google Drive. Tempel link folder dari tombol Bagikan Google Drive, nanti saya usulkan untuk disimpan sesudah kamu setujui.', 'meta' => []];
            }
            $link = 'https://drive.google.com/drive/folders/' . $folderId;
            return ['teks' => 'Usulan memakai folder Drive ini sebagai folder bersama toko: ' . $link
                . "\n\nFolder belum disimpan dan folder lama belum diganti sebelum kamu menekan persetujuan di bawah."
                . "\n\nPeringatan, link siapa pun bisa edit berarti siapa pun yang punya link dapat mengubah atau menghapus isi folder. Jangan taruh data sensitif di sana. Operasi Nara sesudah ini dibatasi ke folder ini dan file yang dibuat LapakPilot untuk tokomu.",
                'meta' => ['aksi' => [
                    ['jenis' => 'pesan', 'label' => 'Setujui, simpan folder Drive bersama ini',
                        'pesan' => 'Setujui, simpan folder Drive bersama ini ' . $link],
                    ['jenis' => 'tautan', 'label' => 'Hubungkan Google sekali', 'url' => '/sambungan'],
                ]]];
        }

        if (preg_match('/status|terhubung|folder.*(apa|mana)/', $p)) {
            $s = $drive->status($store);
            return ['teks' => 'Status Drive: ' . ($s['terhubung'] ? '**terhubung**' : '**belum terhubung, hubungkan Google sekali di Sambungan**')
                . '. Folder bersama: ' . ($s['folder_nama'] ?: ($s['folder_id'] ? 'tersimpan' : 'belum disimpan, tempel link folder ke Nara'))
                . ".\n\nPeringatan, link siapa pun bisa edit berisiko karena pemegang link dapat mengubah isi folder. LapakPilot memakai drive.file, jadi file lama orang lain yang belum dibuka lewat LapakPilot tidak otomatis terlihat.",
                'meta' => ['aksi' => [['jenis' => 'tautan', 'label' => 'Buka Sambungan', 'url' => '/sambungan']]]];
        }

        if (preg_match('/(daftar|lihat|list|isi).{0,24}(file|folder|drive)|file.{0,16}drive/', $p)
            && ! preg_match('/cari|unduh|baca|buat|upload|hapus|pindah|nama/', $p)) {
            return self::daftar($drive->daftar($store), 'Daftar file folder Drive bersama');
        }
        if (preg_match('/cari.{0,20}(file|drive)?\s+(.+)$/iu', trim($pesan), $m)) {
            $kata = trim(preg_replace('/\b(di|dalam|folder|drive|bersama)\b/iu', '', $m[2]), " .");
            return self::daftar($drive->daftar($store, $kata), 'Hasil cari file Drive: ' . $kata);
        }

        if (preg_match('/(buat|buatkan|bikin|tulis).{0,24}(dokumen|spreadsheet|presentasi|teks|sheet|slide|docs).{0,20}drive|drive.{0,24}(buat|dokumen|spreadsheet|presentasi|teks)/', $p)) {
            $format = preg_match('/spreadsheet|sheet/', $p) ? 'spreadsheet' : (preg_match('/presentasi|slide/', $p) ? 'presentasi' : (preg_match('/teks/', $p) ? 'teks' : 'dokumen'));
            $nama = 'Dokumen Nara ' . now()->format('d M Y');
            if (preg_match('/(?:bernama|judul|nama)\s+([^:]+?)(?:\s+di\s+drive|:|$)/iu', $pesan, $m)) $nama = trim($m[1]);
            $isi = preg_match('/:\s*(.+)$/su', $pesan, $m) ? trim($m[1]) : self::isiBawaan($format, $store);
            $daftar = $drive->daftar($store, $nama);
            $ganti = null;
            foreach (($daftar['files'] ?? []) as $f) if (mb_strtolower($f['name']) === mb_strtolower($nama)) $ganti = $f['id'];
            return ['teks' => 'Usulan membuat **' . $format . ' ' . $nama . '** di folder Drive bersama.'
                . ($ganti ? ' File nama sama sudah ada, tombol di bawah akan **menimpa** file itu.' : '')
                . "\n\nIsi awal:\n\n" . mb_substr($isi, 0, 1200) . "\n\nBelum dibuat sebelum kamu menekan persetujuan.",
                'meta' => ['aksi' => [['jenis' => 'drive_buat', 'label' => $ganti ? 'Setujui, timpa file Drive' : 'Setujui, buat file Drive',
                    'nama' => $nama, 'isi' => $isi, 'format' => $format, 'file_id' => $ganti]]]];
        }

        if (preg_match('/(ubah|ganti) nama.{0,20}(file|drive)?\s+(.+?)\s+(?:jadi|ke)\s+(.+)$/iu', trim($pesan), $m)) {
            $file = $drive->cariFile($store, trim($m[3]));
            if (! ($file['ok'] ?? false)) return ['teks' => $file['pesan'], 'meta' => []];
            return ['teks' => 'Usulan mengubah nama **' . $file['file']['name'] . '** menjadi **' . trim($m[4]) . '**. Belum diubah sebelum persetujuan.',
                'meta' => ['aksi' => [['jenis' => 'drive_rename', 'label' => 'Setujui, ubah nama file Drive',
                    'file_id' => $file['file']['id'], 'nama' => trim($m[4])]]]];
        }
        if (preg_match('/pindah(?:kan)?\s+(?:file\s+)?(.+?)\s+ke\s+(.+)$/iu', trim($pesan), $m)) {
            $file = $drive->cariFile($store, trim($m[1]));
            if (! ($file['ok'] ?? false)) return ['teks' => $file['pesan'], 'meta' => []];
            $tujuan = DriveNaraService::ekstrakId($m[2]) ?: $drive->status($store)['folder_id'];
            if (! $tujuan) return ['teks' => 'Folder tujuan belum jelas. Tempel link folder tujuan sesudah kata ke.', 'meta' => []];
            if ($tujuan !== $drive->status($store)['folder_id']) {
                $metaTujuan = $drive->metadata($store, $tujuan);
                if (! ($metaTujuan['ok'] ?? false)) return ['teks' => $metaTujuan['pesan'], 'meta' => []];
            }
            return ['teks' => 'Usulan memindahkan **' . $file['file']['name'] . '** ke folder tujuan di dalam folder Drive bersama. Belum dipindah sebelum persetujuan.',
                'meta' => ['aksi' => [['jenis' => 'drive_pindah', 'label' => 'Setujui, pindah file Drive',
                    'file_id' => $file['file']['id'], 'tujuan_id' => $tujuan]]]];
        }
        if (preg_match('/hapus\s+(?:file\s+)?(.+?)(?:\s+di\s+drive)?$/iu', trim($pesan), $m)) {
            $file = $drive->cariFile($store, trim($m[1]));
            if (! ($file['ok'] ?? false)) return ['teks' => $file['pesan'], 'meta' => []];
            return ['teks' => 'Usulan memindahkan **' . $file['file']['name'] . '** ke sampah Google Drive. Belum dihapus sebelum persetujuan.',
                'meta' => ['aksi' => [['jenis' => 'drive_hapus', 'label' => 'Setujui, hapus file Drive',
                    'file_id' => $file['file']['id'], 'nama' => $file['file']['name']]]]];
        }
        if (preg_match('/(unduh|download|baca|buka)\s+(?:file\s+)?(.+?)(?:\s+di\s+drive)?$/iu', trim($pesan), $m)) {
            $file = $drive->cariFile($store, trim($m[2]));
            if (! ($file['ok'] ?? false)) return ['teks' => $file['pesan'], 'meta' => []];
            $f = $file['file'];
            if (preg_match('/baca|buka/', $p)) {
                $unduh = $drive->unduhBytes($store, $f);
                if (! ($unduh['ok'] ?? false)) return ['teks' => $unduh['pesan'], 'meta' => []];
                $tmp = tempnam(sys_get_temp_dir(), 'drive'); file_put_contents($tmp, $unduh['bytes']);
                $teksFile = str_starts_with($unduh['mime'], 'text/') ? $unduh['bytes'] : NaraBerkasBaca::teks($tmp, $unduh['nama']); @unlink($tmp);
                if (trim($teksFile) === '') $teksFile = 'Teks file belum bisa diekstrak aman. Unduh file lewat tombol di bawah.';
                return ['teks' => '**' . $f['name'] . "**\n\n" . mb_substr(trim($teksFile), 0, 4000),
                    'meta' => ['aksi' => [['jenis' => 'tautan', 'label' => 'Unduh file Drive', 'url' => '/nara/drive/' . $f['id'] . '/unduh']]]];
            }
            return ['teks' => 'File **' . $f['name'] . '** siap diunduh lewat tombol di bawah.' . (! empty($f['webViewLink']) ? "\n" . $f['webViewLink'] : ''),
                'meta' => ['aksi' => [['jenis' => 'tautan', 'label' => 'Unduh file Drive', 'url' => '/nara/drive/' . $f['id'] . '/unduh']]]];
        }

        return ['teks' => "Semua Drive lewat Nara. Perintah yang bisa dipakai:\n\n- Tempel link folder bersama, lalu setujui usulannya untuk menyimpan folder.\n- **Lihat daftar file Drive**\n- **Cari file Drive stok**\n- **Baca file Drive SOP** atau **Unduh file Drive SOP**\n- Unggah lampiran lalu tulis **upload lampiran ini ke Drive**\n- **Buat dokumen Drive bernama SOP: isi dokumen**\n- **Buat spreadsheet Drive bernama Stok: Barang,Stok**\n- **Buat presentasi Drive bernama Promo: slide pertama**\n- **Ubah nama file SOP jadi SOP Baru di Drive**\n- **Pindah file SOP ke link subfolder tujuan di dalam folder bersama**\n- **Hapus file SOP di Drive**\n\nUpload, buat atau timpa, ubah nama, pindah, dan hapus selalu menunggu tombol persetujuan. Baca, unduh, ubah nama, pindah, dan hapus hanya untuk file di folder bersama toko atau yang dibuat LapakPilot untuk toko ini. Google cukup dihubungkan sekali di Sambungan.",
            'meta' => []];
    }

    private static function daftar(array $hasil, string $judul): array {
        if (! ($hasil['ok'] ?? false)) return ['teks' => $hasil['pesan'], 'meta' => []];
        $files = $hasil['files'] ?? [];
        if ($files === []) return ['teks' => $judul . ": belum ada file yang bisa dilihat LapakPilot.\n\nBatas drive.file, file lama orang lain di folder bersama tidak otomatis terlihat hanya karena link siapa pun bisa edit. File yang dibuat Nara akan muncul di sini.", 'meta' => []];
        $baris = collect($files)->map(fn ($f) => '- **' . $f['name'] . '**'
            . (! empty($f['size']) ? ' (' . number_format(((int) $f['size']) / 1024, 0, ',', '.') . ' KB)' : '')
            . (! empty($f['webViewLink']) ? "\n  " . $f['webViewLink'] : ''))->implode("\n");
        return ['teks' => '**' . $judul . "**\n\n" . $baris . "\n\nBilang **baca file Drive nama file** atau **unduh file Drive nama file**.",
            'meta' => ['aksi' => collect($files)->take(3)->map(fn ($f) => ['jenis' => 'tautan', 'label' => 'Unduh ' . mb_substr($f['name'], 0, 28), 'url' => '/nara/drive/' . $f['id'] . '/unduh'])->all()]];
    }

    private static function isiBawaan(string $format, Store $store): string {
        return match ($format) {
            'spreadsheet' => "Barang,Stok,Harga\nContoh produk,0,0",
            'presentasi' => "Promo {$store->name}\n\nSlide pembuka\n\nPenutup",
            'teks' => "Catatan {$store->name}\n",
            default => "Dokumen {$store->name}\n\nTulis isi dokumen di sini.\n",
        };
    }
}
