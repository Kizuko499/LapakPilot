<?php
namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Penjaga worker WhatsApp tertaut di hosting yang hanya menyediakan
 * worker queue permanen. Scheduler mengirim job ini tiap menit.
 * Diagnosis aman disimpan di cache agar panel penjual jujur bila
 * Node, dependency, atau proses anak tidak bisa jalan di runtime.
 */
class MulaiWhatsappTautWorker implements ShouldQueue {
    use Queueable;

    public int $tries = 1;
    public int $timeout = 30;

    public function handle(): void {
        if (PHP_OS_FAMILY === 'Windows') return;
        $script = base_path('worker/whatsapp-taut.mjs');
        $baileys = is_dir(base_path('node_modules/@whiskeysockets/baileys'));
        $node = $this->binari(['node', '/usr/local/bin/node', '/usr/bin/node']);
        $npm = $this->binari(['npm', '/usr/local/bin/npm', '/usr/bin/npm']);
        $diagnosis = [
            'waktu' => now()->toIso8601String(),
            'script' => is_file($script),
            'baileys' => $baileys,
            'node' => (bool) $node,
            'npm' => (bool) $npm,
            'tahap' => 'cek',
            'pid' => null,
            'pesan' => null,
        ];
        if (! $diagnosis['script']) {
            $this->simpan($diagnosis, 'script_hilang', 'Berkas worker WhatsApp tidak ada di server.');
            return;
        }
        if ($this->prosesJalan()) {
            $this->simpan($diagnosis, 'jalan', 'Worker WhatsApp terdeteksi berjalan.');
            return;
        }
        if (! $node) {
            $this->simpan($diagnosis, 'node_hilang', 'Node tidak tersedia di runtime queue server.');
            return;
        }

        $logDir = storage_path('logs');
        if (! is_dir($logDir)) @mkdir($logDir, 0775, true);
        $log = $logDir . '/whatsapp-taut.log';
        $env = 'APP_KEY=' . escapeshellarg((string) config('app.key'))
            . ' APP_URL=' . escapeshellarg((string) config('app.url'))
            . ' WHATSAPP_TAUT_BASE_URL=' . escapeshellarg((string) config('app.url'));
        $jalanWorker = 'env ' . $env . ' ' . escapeshellarg($node) . ' worker/whatsapp-taut.mjs';

        if (! $baileys) {
            if (! $npm) {
                $this->simpan($diagnosis, 'dependency_hilang', 'Dependency worker tidak ikut runtime dan npm tidak tersedia untuk memasangnya.');
                return;
            }
            if (! Cache::add('whatsapp_taut_worker_pasang', now()->toIso8601String(), now()->addMinutes(10))) {
                $this->simpan($diagnosis, 'memasang_dependency', 'Dependency worker sedang dipasang di server.');
                return;
            }
            // Runtime Kosting bisa membuang node_modules sesudah build aset.
            // Pasang hanya dependency produksi lalu nyalakan worker, semua
            // di proses lepas agar queue Laravel tidak tertahan.
            $isi = 'cd ' . escapeshellarg(base_path())
                . ' && ' . escapeshellarg($npm) . ' ci --omit=dev --ignore-scripts --no-audit --no-fund'
                . ' && exec ' . $jalanWorker;
            $pid = $this->lepas($isi, $log);
            $diagnosis['pid'] = $pid;
            $this->simpan($diagnosis, 'memasang_dependency', 'Dependency worker dipasang lalu worker dinyalakan di server.');
            return;
        }

        $pid = $this->lepas('cd ' . escapeshellarg(base_path()) . ' && exec ' . $jalanWorker, $log);
        $diagnosis['pid'] = $pid;
        if ($pid) {
            usleep(1200000);
            if ($this->pidHidup($pid) || $this->prosesJalan()) {
                $this->simpan($diagnosis, 'dinyalakan', 'Worker WhatsApp dinyalakan di server.');
                return;
            }
        }
        $diagnosis['log'] = $this->ekorLog($log);
        $this->simpan($diagnosis, 'gagal_start', 'Worker WhatsApp gagal menyala di server. Diagnosis aman tercatat untuk penjual.');
    }

    private function binari(array $kandidat): ?string {
        foreach ($kandidat as $nama) {
            if (str_contains($nama, '/')) {
                if (is_executable($nama)) return $nama;
                continue;
            }
            $hasil = [];
            $kode = 1;
            @exec('command -v ' . escapeshellarg($nama) . ' 2>/dev/null', $hasil, $kode);
            if ($kode === 0 && ! empty($hasil[0]) && is_executable(trim($hasil[0]))) return trim($hasil[0]);
        }
        return null;
    }

    private function prosesJalan(): bool {
        $hasil = [];
        $kode = 1;
        @exec('pgrep -f ' . escapeshellarg('[w]orker/whatsapp-taut.mjs') . ' 2>/dev/null', $hasil, $kode);
        return $kode === 0 && $hasil !== [];
    }

    private function pidHidup(int $pid): bool {
        if ($pid <= 0) return false;
        if (function_exists('posix_kill')) return @posix_kill($pid, 0);
        $hasil = [];
        $kode = 1;
        @exec('kill -0 ' . $pid . ' 2>/dev/null', $hasil, $kode);
        return $kode === 0;
    }

    private function lepas(string $isi, string $log): ?int {
        $bungkus = 'sh -c ' . escapeshellarg($isi);
        foreach (['setsid nohup ', 'nohup ', ''] as $awal) {
            $hasil = [];
            $kode = 1;
            @exec($awal . $bungkus . ' >> ' . escapeshellarg($log) . ' 2>&1 < /dev/null & echo $!', $hasil, $kode);
            $pid = isset($hasil[0]) ? (int) trim($hasil[0]) : 0;
            if ($kode === 0 && $pid > 0) return $pid;
        }
        return null;
    }

    private function ekorLog(string $log): ?string {
        if (! is_file($log)) return null;
        $isi = @file_get_contents($log, false, null, max(0, filesize($log) - 1200));
        if (! is_string($isi) || trim($isi) === '') return null;
        $isi = preg_replace('/(APP_KEY|token|secret|password|qr|auth)[^\s]*/i', '$1=[disembunyikan]', $isi);
        return mb_substr(trim((string) $isi), -500);
    }

    private function simpan(array $diagnosis, string $tahap, string $pesan): void {
        $diagnosis['tahap'] = $tahap;
        $diagnosis['pesan'] = $pesan;
        Cache::put('whatsapp_taut_worker_diagnosis', $diagnosis, now()->addMinutes(10));
        Log::info('Diagnosis worker WhatsApp tertaut', [
            'tahap' => $tahap,
            'script' => $diagnosis['script'],
            'baileys' => $diagnosis['baileys'],
            'node' => $diagnosis['node'],
            'npm' => $diagnosis['npm'],
            'pid' => $diagnosis['pid'],
        ]);
    }
}
