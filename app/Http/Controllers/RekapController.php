<?php
namespace App\Http\Controllers;
use App\Models\Approval;
use App\Models\DailyRecap;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Services\Agent\Tools\UsulPesananUlang;
use Illuminate\Support\Facades\DB;
class RekapController extends Controller {
    public function index() {
        $store = $this->tokoAktif();
        $hariIni = Order::where('store_id', $store->id)->whereDate('created_at', today());
        $total = (clone $hariIni)->count();
        $agen = (clone $hariIni)->where('source', 'agent')->count();
        $grafik = Order::select(DB::raw('DATE(created_at) as tgl'), DB::raw('SUM(final_price) as total'))
            ->where('store_id', $store->id)
            ->where('created_at', '>=', now()->subDays(29))->groupBy('tgl')->pluck('total', 'tgl');
        $hari = [];
        $maks = max(1, (int) $grafik->max());
        for ($i = 29; $i >= 0; $i--) {
            $tgl = now()->subDays($i)->toDateString();
            $nilai = (int) ($grafik[$tgl] ?? 0);
            $hari[] = ['label' => now()->subDays($i)->format('d M'), 'nilai' => $nilai, 'persen' => (int) round($nilai / $maks * 100)];
        }
        // Laba kotor 30 hari (gagasan FinBridge): omzet dikurangi modal dan biaya platform.
        $feePersen = (int) ($store->guardrail->platform_fee_percent ?? 6);
        $orders30 = Order::with('product')->where('store_id', $store->id)->where('created_at', '>=', now()->subDays(30))->get();
        $labaKotor30 = (int) $orders30->sum(function ($o) use ($feePersen) {
            $fee = $o->final_price * $feePersen / 100;
            return $o->final_price - $fee - ($o->product->cost_price ?? 0) * $o->qty;
        });
        return view('rekap.index', [
            'title' => 'Rekap',
            'totalHariIni' => $total,
            'omzetHariIni' => (int) (clone $hariIni)->sum('final_price'),
            'labaKotor30' => $labaKotor30,
            'persenAgen' => $total > 0 ? (int) round($agen / $total * 100) : 0,
            'eskalasiHariIni' => Approval::where('store_id', $store->id)->whereDate('created_at', today())->count(),
            'hari' => $hari,
            'kritis' => $store->products()->where('is_active', true)->where('stock', '<=', 3)->get(),
            'rekapTersimpan' => DailyRecap::where('store_id', $store->id)->latest('date')->limit(7)->get(),
        ]);
    }
    public function usul(Product $product, UsulPesananUlang $usul) {
        $this->pastikanMilikToko($product);
        $r = $usul->usul($this->tokoAktif(), $product);
        \App\Models\AgentLog::create(['store_id' => $product->store_id, 'action' => 'tool:usul_pesanan_ulang',
            'context' => json_encode(['produk' => $product->name]), 'reason' => $r['reason'], 'result' => $r['created'] ? 'usul dibuat' : 'sudah ada usul menggantung']);
        return back()->with('sukses', $r['reason']);
    }
}
