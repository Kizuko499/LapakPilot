<?php

namespace App\Http\Controllers;

use App\Models\AuditAdminPlatform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penampil database read-only khusus Pengelola Utama.
 * Tidak ada SQL bebas dan tidak ada jalur ubah atau hapus data dari sini.
 */
class AdminDatabaseController extends Controller
{
    private function pastikanPengelolaUtama(Request $request): void
    {
        if (! $request->user()?->pengelolaUtama()) {
            abort(403, 'Penampil database hanya untuk Pengelola Utama.');
        }
    }

    /** Nama tabel nyata dari skema, satu satunya sumber whitelist. */
    private function daftarTabel(): array
    {
        $prefix = DB::connection()->getTablePrefix();
        $tabel = collect(Schema::getTableListing())
            ->map(function (string $nama) use ($prefix) {
                $nama = str_contains($nama, '.') ? substr(strrchr($nama, '.'), 1) : $nama;
                if ($prefix !== '' && str_starts_with($nama, $prefix)) {
                    $nama = substr($nama, strlen($prefix));
                }
                return $nama;
            })
            ->filter(fn (string $nama) => preg_match('/^[A-Za-z0-9_]+$/', $nama) === 1)
            ->unique()->sort()->values()->all();
        return $tabel;
    }

    private function kolomSensitif(string $kolom): bool
    {
        return preg_match('/(password|passwd|token|secret|credential|api[_-]?key|private[_-]?key|remember|recovery|otp|pin|auth|session|cookie|payload|_hash$|^hash$)/i', $kolom) === 1;
    }

    public function index(Request $request)
    {
        $this->pastikanPengelolaUtama($request);
        $q = trim((string) $request->query('q', ''));
        $semua = $this->daftarTabel();
        $terfilter = $q === '' ? $semua : array_values(array_filter(
            $semua,
            fn (string $nama) => stripos($nama, $q) !== false
        ));
        // Jumlah baris di-cache 60 detik supaya membuka halaman ini tidak
        // menghitung ulang semua tabel setiap kali.
        $daftar = collect($terfilter)->map(function (string $nama) {
            $baris = \Illuminate\Support\Facades\Cache::remember('admin-db-baris-' . $nama, 60, function () use ($nama) {
                try { return DB::table($nama)->count(); } catch (\Throwable) { return null; }
            });
            return ['nama' => $nama, 'baris' => $baris, 'kolom' => count(Schema::getColumnListing($nama))];
        });
        AuditAdminPlatform::catat($request->user(), 'Membuka penampil database', 'database', null,
            count($daftar) . ' tabel ditampilkan' . ($q !== '' ? ' dengan pencarian nama tabel' : ''));
        return view('admin.database', [
            'statistik' => [],
            'mode' => 'daftar',
            'daftar' => $daftar,
            'totalTabel' => count($semua),
            'q' => $q,
        ]);
    }

    public function tabel(Request $request, string $tabel)
    {
        $this->pastikanPengelolaUtama($request);
        if (! in_array($tabel, $this->daftarTabel(), true)) {
            abort(404, 'Tabel tidak ditemukan.');
        }
        $kolom = collect(Schema::getColumns($tabel))->map(fn (array $k) => [
            'nama' => $k['name'],
            'tipe' => $k['type'] ?? ($k['type_name'] ?? '-'),
            'boleh_kosong' => (bool) ($k['nullable'] ?? false),
            'bawaan' => $k['default'] ?? null,
            'auto_increment' => (bool) ($k['auto_increment'] ?? false),
            'sensitif' => $this->kolomSensitif($k['name']),
        ])->values();
        $indeks = [];
        try {
            $indeks = collect(Schema::getIndexes($tabel))->map(fn (array $i) => [
                'nama' => $i['name'] ?? '-',
                'kolom' => implode(', ', $i['columns'] ?? []),
                'utama' => (bool) ($i['primary'] ?? false),
                'unik' => (bool) ($i['unique'] ?? false),
            ])->values()->all();
        } catch (\Throwable) {
        }
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $kueri = DB::table($tabel);
        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $kolomCari = $kolom->reject(fn (array $k) => $k['sensitif'])
                ->reject(fn (array $k) => preg_match('/(blob|binary|geometry)/i', (string) $k['tipe']) === 1)
                ->pluck('nama')->all();
            if ($kolomCari !== []) {
                $kueri->where(function ($sub) use ($kolomCari, $like) {
                    foreach ($kolomCari as $nama) {
                        $sub->orWhere($nama, 'like', $like);
                    }
                });
            }
        }
        if ($kolom->contains('nama', 'id')) {
            $kueri->orderByDesc('id');
        } elseif ($kolom->contains('nama', 'created_at')) {
            $kueri->orderByDesc('created_at');
        }
        $baris = $kueri->paginate(25)->withQueryString();
        $baris->getCollection()->transform(function ($item) use ($kolom) {
            $hasil = [];
            foreach ($kolom as $k) {
                $nama = $k['nama'];
                $nilai = $item->{$nama} ?? null;
                if ($k['sensitif']) {
                    $hasil[$nama] = $nilai === null || $nilai === '' ? null : '••••••••';
                } elseif (is_string($nilai) && preg_match('/(blob|binary)/i', (string) $k['tipe']) === 1) {
                    $hasil[$nama] = '[data biner ' . number_format(strlen($nilai), 0, ',', '.') . ' byte]';
                } elseif (is_bool($nilai)) {
                    $hasil[$nama] = $nilai ? '1' : '0';
                } elseif ($nilai !== null) {
                    $teks = (string) $nilai;
                    $hasil[$nama] = mb_strlen($teks) > 300 ? mb_substr($teks, 0, 300) . '…' : $teks;
                } else {
                    $hasil[$nama] = null;
                }
            }
            return $hasil;
        });
        AuditAdminPlatform::catat($request->user(), 'Melihat tabel database ' . $tabel, 'database', null,
            'Halaman ' . $baris->currentPage() . ($q !== '' ? ', dengan pencarian isi' : '') . ', kolom sensitif disamarkan');
        return view('admin.database', [
            'statistik' => [],
            'mode' => 'tabel',
            'tabel' => $tabel,
            'kolom' => $kolom,
            'indeks' => $indeks,
            'baris' => $baris,
            'q' => $q,
        ]);
    }
}
