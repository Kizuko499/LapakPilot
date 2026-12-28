<?php
namespace App\Http\Controllers;
use App\Models\Approval;
use App\Models\DailyRecap;
use App\Models\Order;
use App\Models\Product;
use App\Services\Agent\Tools\UsulPesananUlang;
use App\Support\RekapPenjual;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RekapController extends Controller
{
    /** Baca bab + periode + banding dari query, selalu aman walau input aneh. */
    private function parameter(Request $request): array
    {
        $bab = (string) $request->query('bab', 'keseluruhan');
        if (! isset(RekapPenjual::BAB[$bab])) $bab = 'keseluruhan';
        $sampai = today();
        $dari = today()->subDays(29);
        $rentang = (int) $request->query('rentang', 0);
        if (in_array($rentang, [7, 30, 90], true) && ! $request->query('dari')) {
            $dari = today()->subDays($rentang - 1);
        }
        foreach (['dari', 'sampai'] as $kunci) {
            $nilai = $request->query($kunci);
            if (is_string($nilai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
                try {
                    $tanggal = Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay();
                    // Tanggal overflow seperti 31 Februari diabaikan.
                    if ($tanggal->format('Y-m-d') !== $nilai) continue;
                    if ($kunci === 'dari') $dari = $tanggal; else $sampai = $tanggal;
                } catch (\Throwable $e) {
                    // Tanggal tidak sah diabaikan, pakai bawaan.
                }
            }
        }
        if ($sampai->lt($dari)) [$dari, $sampai] = [$sampai, $dari];
        if ($dari->diffInDays($sampai) > 365) $dari = $sampai->copy()->subDays(365);
        if ($sampai->gt(today())) $sampai = today();
        if ($dari->gt($sampai)) $dari = $sampai->copy();
        $banding = $request->query('saring') ? $request->boolean('banding') : $request->query('banding', '1') !== '0';
        return [$bab, $dari, $sampai, $banding];
    }

    private function mesin(Request $request): array
    {
        [$bab, $dari, $sampai, $banding] = $this->parameter($request);
        return [$bab, $dari, $sampai, $banding, new RekapPenjual($this->tokoAktif(), $dari, $sampai, $banding)];
    }

    public function index(Request $request)
    {
        return view('rekap.index', $this->dataRekap($request));
    }

    /** Data satu bab rekap, dipakai halaman lama dan tab Rekap dan Optimasi. */
    public function dataRekap(Request $request, ?string $babPaksa = null): array
    {
        $store = $this->tokoAktif();
        if ($babPaksa !== null) {
            $request->merge(['bab' => $babPaksa]);
        }
        [$bab, $dari, $sampai, $banding, $mesin] = $this->mesin($request);
        $isi = $mesin->bab($bab);
        $hariIni = Order::where('store_id', $store->id)->whereDate('created_at', today());
        $totalHariIni = (clone $hariIni)->count();
        $agenHariIni = (clone $hariIni)->whereIn('source', ['agent', 'nara_manual'])->count();
        // Laba kotor dari mesin rekap yang sama dengan KPI Penjualan,
        // supaya angka Ringkasan dan Penjualan tidak pernah beda definisi.
        $labaKotor = $mesin->labaKotorPeriode();
        $queryEkspor = http_build_query(array_filter([
            'bab' => $bab === 'keseluruhan' ? null : $bab,
            'dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(),
        ]));
        return [
            'title' => 'Rekap ' . RekapPenjual::BAB[$bab],
            'bab' => $bab,
            'babList' => RekapPenjual::BAB,
            'dari' => $dari, 'sampai' => $sampai, 'banding' => $banding,
            'periodeLabel' => $mesin->periodeLabel(),
            'periodeLaluLabel' => $mesin->periodeLaluLabel(),
            'jumlahHari' => $mesin->jumlahHari(),
            'kpi' => $isi['kpi'], 'blok' => $isi['blok'], 'tabel' => $isi['tabel'],
            'queryEkspor' => $queryEkspor,
            'totalHariIni' => $totalHariIni,
            'omzetHariIni' => \App\Support\OmzetSah::totalQuery(clone $hariIni),
            'labaKotor' => $labaKotor,
            'persenAgenHariIni' => $totalHariIni > 0 ? (int) round($agenHariIni / $totalHariIni * 100) : 0,
            'eskalasiHariIni' => Approval::where('store_id', $store->id)->whereDate('created_at', today())->count(),
            'kritis' => $store->products()->where('is_active', true)->where('stock', '<=', 3)->get(),
            'rekapTersimpan' => DailyRecap::where('store_id', $store->id)->latest('date')->limit(7)->get(),
        ];
    }

    /** Data ekspor bab aktif: kolom berjenis agar XLSX/CSV bertipe benar. */
    private function dataEkspor(Request $request): array
    {
        $store = $this->tokoAktif();
        [$bab, $dari, $sampai, $banding, $mesin] = $this->mesin($request);
        $tabel = $mesin->bab($bab)['tabel'];
        $kolom = [];
        foreach ($tabel['kolom'] as $i => $label) {
            $jenis = match (true) {
                str_contains($label, '(Rp)') => 'rp',
                str_contains($label, 'Konversi') => 'persen',
                $label === 'Tanggal' || str_contains($label, 'Terakhir') => 'tanggal',
                $label === 'Jam' => 'jam',
                in_array($label, ['Masuk', 'Waktu'], true) => 'tanggal_jam',
                default => 'teks',
            };
            if ($jenis === 'teks') {
                $nilai = collect($tabel['baris'])->map(fn ($b) => $b[$i] ?? null)
                    ->filter(fn ($v) => $v !== null && $v !== '');
                if ($nilai->isNotEmpty() && $nilai->every(fn ($v) => is_int($v) || (is_string($v) && preg_match('/^-?\d+$/', $v)))) {
                    $jenis = 'angka';
                } elseif ($nilai->isNotEmpty() && $nilai->every(fn ($v) => is_numeric($v))) {
                    $jenis = 'desimal';
                }
            }
            $kolom[] = ['label' => $jenis === 'persen' && ! str_contains($label, '(%)') ? $label . ' (%)' : $label,
                'jenis' => $jenis];
        }
        $dasar = 'rekap-' . $bab . '-' . $store->slug . '-' . $dari->format('Ymd') . '-' . $sampai->format('Ymd');
        return [$dasar, 'Rekap ' . RekapPenjual::BAB[$bab], $kolom,
            array_map('array_values', $tabel['baris']),
            ! empty($tabel['total']) ? array_values($tabel['total']) : null];
    }

    public function eksporXlsx(Request $request)
    {
        [$dasar, $judul, $kolom, $baris, $total] = $this->dataEkspor($request);
        return \App\Support\EksporSpreadsheet::xlsx($dasar . '.xlsx', $judul, $kolom, $baris, $total);
    }

    public function eksporCsv(Request $request)
    {
        [$dasar, $judul, $kolom, $baris, $total] = $this->dataEkspor($request);
        return \App\Support\EksporSpreadsheet::csv($dasar . '.csv', $kolom, $baris, $total);
    }

    public function eksporPdf(Request $request)
    {
        $store = $this->tokoAktif();
        [$bab, $dari, $sampai, $banding, $mesin] = $this->mesin($request);
        $isi = $mesin->bab($bab);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('rekap.pdf', [
            'store' => $store,
            'babLabel' => RekapPenjual::BAB[$bab],
            'periodeLabel' => $mesin->periodeLabel(),
            'kpi' => $isi['kpi'],
            'tabel' => $isi['tabel'],
            'dibuatPada' => now(),
        ])->setPaper('a4', count($isi['tabel']['kolom']) > 6 ? 'landscape' : 'portrait');
        return $pdf->download('rekap-' . $bab . '-' . $store->slug . '-' . $dari->format('Ymd') . '-' . $sampai->format('Ymd') . '.pdf');
    }

    public function usul(Product $product, UsulPesananUlang $usul)
    {
        $this->pastikanMilikToko($product);
        if ($penolakan = \App\Support\BatasanNara::tolakDanAudit($this->tokoAktif(), 'rekap')) return back()->with('gagal', $penolakan);
        $r = $usul->usul($this->tokoAktif(), $product);
        \App\Models\AgentLog::create(['store_id' => $product->store_id, 'action' => 'tool:usul_pesanan_ulang',
            'context' => json_encode(['produk' => $product->name]), 'reason' => $r['reason'], 'result' => $r['created'] ? 'usul dibuat' : 'sudah ada usul menggantung']);
        return back()->with('sukses', $r['reason']);
    }
}
