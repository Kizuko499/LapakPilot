<?php

namespace App\Http\Middleware;

use App\Models\IzinStafToko;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penegakan RBAC staf di server untuk semua rute konsol.
 *
 * Pemilik selalu penuh. Staf hanya masuk menu yang diizinkan pemilik,
 * peran Lihat saja tidak bisa mengubah apa pun, dan area sensitif
 * (pagar, batasan Nara, kredensial sambungan, QRIS, kelola staf, backup,
 * impor katalog, Nara agen toko) hanya untuk Admin eksplisit.
 * Rute konsol yang tidak dikenal gagal tertutup untuk staf.
 */
class IzinStaf
{
    /** Segmen pertama rute konsol ke izin menu yang dibutuhkan. */
    private const PETA = [
        'pesanan' => 'pesanan',
        'refund' => 'pesanan',
        'katalog' => 'katalog',
        'kupon' => 'kupon',
        'catatan' => 'catatan',
        'kotak-masuk' => 'kotak',
        'persetujuan' => 'persetujuan',
        'ulasan' => 'ulasan',
        'rekap' => 'rekap',
        'digest' => 'rekap',
        'optimasi' => 'rekap',
        'rekap-optimasi' => 'rekap',
    ];

    /** Label manusia per segmen untuk audit siapa melakukan apa. */
    private const LABEL = [
        'pesanan' => 'pesanan', 'refund' => 'refund', 'katalog' => 'katalog',
        'kupon' => 'kupon', 'catatan' => 'catatan', 'kotak-masuk' => 'kotak masuk',
        'persetujuan' => 'antrean persetujuan', 'nego-lanjutan' => 'nego lanjutan',
        'ulasan' => 'ulasan', 'rekap' => 'rekap', 'optimasi' => 'optimasi',
        'rekap-optimasi' => 'rekap dan optimasi',
        'sambungan' => 'sambungan', 'pengaturan-nara' => 'pengaturan Nara',
        'pagar' => 'pagar toko', 'profil-toko' => 'profil toko dan QRIS',
        'konsol' => 'ringkasan konsol',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->penjual()) {
            return $next($request);
        }
        $staf = $user->keanggotaanStaf();
        if (! $staf) {
            abort(403, 'Akses stafmu untuk toko ini sudah dicabut atau belum aktif. Hubungi pemilik toko.');
        }

        $path = trim($request->path(), '/');
        $segmen = explode('/', $path)[0] ?? '';
        $metodeBaca = in_array($request->method(), ['GET', 'HEAD'], true);

        if ($staf->hanyaLihat() && ! $metodeBaca) {
            abort(403, 'Peran Lihat saja hanya bisa melihat, tidak bisa mengubah data toko.');
        }

        $admin = $staf->admin();
        $butuhAdmin = $this->butuhAdmin($path, $segmen);
        if ($butuhAdmin && ! $admin) {
            abort(403, 'Bagian ini hanya untuk pemilik atau staf Admin. Peranmu ' . $staf->peranLabel() . ' tidak punya akses ke sini.');
        }

        if (! $admin && ! $butuhAdmin) {
            $izin = $this->izinUntuk($path, $segmen, $request);
            if ($izin === null) {
                // Rute konsol tak dikenal: gagal tertutup untuk staf.
                if (! in_array($segmen, ['konsol', 'notifikasi-penjual', 'verifikasi-segar'], true)) {
                    abort(403, 'Bagian konsol ini belum dibuka untuk staf. Hubungi pemilik toko.');
                }
            } elseif (! collect((array) $izin)->contains(fn ($i) => $staf->boleh($i))) {
                $label = collect((array) $izin)->map(fn ($i) => IzinStafToko::IZIN[$i] ?? $i)->implode(' atau ');
                abort(403, 'Peranmu ' . $staf->peranLabel() . ' tidak punya izin ' . $label . ' di toko ini.');
            }
            // Keputusan uang refund dan bukti bayar: manusia Kasir atau Admin.
            if (preg_match('#^(refund/\d+/(putuskan|retur-diterima|selesai-manual)|pesanan/\d+/bukti-bayar/putuskan)$#', $path)
                && IzinStafToko::peranNormal($staf->peran) !== 'kasir') {
                abort(403, 'Keputusan refund dan bukti bayar hanya untuk pemilik, Admin, atau Kasir.');
            }
        }

        $respons = $next($request);

        if (! $metodeBaca && $respons->getStatusCode() < 400) {
            IzinStafToko::audit(
                (int) $user->store_id,
                'aksi',
                $user->name . ' (' . $staf->peranLabel() . ')',
                'Mengubah ' . (self::LABEL[$segmen] ?? 'data toko') . ' di konsol'
            );
        }
        return $respons;
    }

    /** Area yang hanya boleh disentuh pemilik atau Admin eksplisit. */
    private function butuhAdmin(string $path, string $segmen): bool
    {
        if (in_array($segmen, ['pengaturan-nara', 'pagar', 'margin', 'pemasok', 'profil-toko',
            'sambungan', 'statistik-agen', 'asisten', 'chat-agen', 'nara', 'agen', 'rencana', 'demo'], true)) {
            return true;
        }
        if (str_starts_with($path, 'optimasi/staf') || $path === 'optimasi/backup.json'
            || str_starts_with($path, 'optimasi/impor')) {
            return true;
        }
        if ($path === 'katalog/impor' || $path === 'kupon/pagar-agen') {
            return true;
        }
        if (preg_match('#^(persetujuan/(aturan|pola|pengingat)|nego-lanjutan/(aturan|pengaturan))#', $path)) {
            return true;
        }
        return false;
    }

    /** Izin menu untuk rute ini, null bila rute umum konsol. */
    private function izinUntuk(string $path, string $segmen, Request $request): string|array|null
    {
        if ($segmen === 'nego-lanjutan') {
            return str_ends_with($path, '/putuskan') ? 'persetujuan' : ['persetujuan', 'kotak'];
        }
        if ($path === 'optimasi/alamat') {
            return 'pesanan';
        }
        if (str_starts_with($path, 'optimasi/kupon-penyelamat')) {
            return 'kupon';
        }
        if ($path === 'optimasi/sesi/cabut-lain') {
            return null;
        }
        return self::PETA[$segmen] ?? null;
    }
}
