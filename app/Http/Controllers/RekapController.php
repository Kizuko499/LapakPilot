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
                    if ($kunci === 'dari') $dari = $tanggal; else $sampai = $tanggal;
                } catch (\Throwable $e) {
                    // Tanggal tidak sah diabaikan, pakai bawaan.
                }
            }
        }
        if ($sampai->lt($dari)) [$dari, $sampai] = [$sampai, $dari];
        if ($dari->diffInDays($sampai) > 365) $dari = $sampai->copy()->subDays(365);
        if ($sampai->gt(today())) $sampai = today();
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
        $store = $this->tokoAktif();
        [$bab, $dari, $sampai, $banding, $mesin] = $this->mesin($request);
        $isi = $mesin->bab($bab);
        $hariIni = Order::where('store_id', $store->id)->whereDate('created_at', today());
        $totalHariIni = (clone $hariIni)->count();
        $agenHariIni = (clone $hariIni)->where('source', 'agent')->count();
        $ordersPeriode = Order::with('product')->where('store_id', $store->id)
            ->whereBetween('created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])->get();
        $feePersen = (int) ($store->guardrail->platform_fee_percent ?? 6);
        $labaKotor = (int) $ordersPeriode->reject(fn ($o) => in_array($o->status, ['cancelled', 'waiting_approval'], true))
            ->sum(fn ($o) => $o->final_price - $o->final_price * $feePersen / 100 - (int) ($o->product->cost_price ?? 0) * $o->qty);
        $queryEkspor = http_build_query(array_filter([
            'bab' => $bab === 'keseluruhan' ? null : $bab,
            'dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(),
        ]));
        return view('rekap.index', [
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
            'omzetHariIni' => (int) (clone $hariIni)->sum('final_price'),
            'labaKotor' => $labaKotor,
            'persenAgenHariIni' => $totalHariIni > 0 ? (int) round($agenHariIni / $totalHariIni * 100) : 0,
            'eskalasiHariIni' => Approval::where('store_id', $store->id)->whereDate('created_at', today())->count(),
            'kritis' => $store->products()->where('is_active', true)->where('stock', '<=', 3)->get(),
            'rekapTersimpan' => DailyRecap::where('store_id', $store->id)->latest('date')->limit(7)->get(),
        ]);
    }

    public function eksporCsv(Request $request)
    {
        $store = $this->tokoAktif();
        [$bab, $dari, $sampai, $banding, $mesin] = $this->mesin($request);
        $tabel = $mesin->bab($bab)['tabel'];
        $nama = 'rekap-' . $bab . '-' . $store->slug . '-' . $dari->format('Ymd') . '-' . $sampai->format('Ymd') . '.csv';
        return response()->streamDownload(function () use ($tabel) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar
            fwrite($out, "sep=;\r\n"); // Excel langsung memisah kolom tanpa wizard impor
            fputcsv($out, $tabel['kolom'], ';');
            foreach ($tabel['baris'] as $baris) {
                fputcsv($out, $baris, ';');
            }
            if (! empty($tabel['total'])) {
                fputcsv($out, $tabel['total'], ';');
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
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
        $r = $usul->usul($this->tokoAktif(), $product);
        \App\Models\AgentLog::create(['store_id' => $product->store_id, 'action' => 'tool:usul_pesanan_ulang',
            'context' => json_encode(['produk' => $product->name]), 'reason' => $r['reason'], 'result' => $r['created'] ? 'usul dibuat' : 'sudah ada usul menggantung']);
        return back()->with('sukses', $r['reason']);
    }
}
