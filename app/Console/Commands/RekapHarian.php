<?php
namespace App\Console\Commands;
use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\DailyRecap;
use App\Models\Order;
use App\Models\Store;
use App\Services\Agent\Tools\UsulPesananUlang;
use App\Support\StatusPesanan;
use Illuminate\Console\Command;
class RekapHarian extends Command {
    protected $signature = 'lapakpilot:rekap-harian';
    protected $description = 'Susun rekap harian tiap toko dari data toko itu saja dan buat usul pesanan ulang untuk stok kritis';
    public function handle(UsulPesananUlang $usul): int {
        $stores = Store::all();
        if ($stores->isEmpty()) { $this->warn('Belum ada toko.'); return self::SUCCESS; }
        $hariIni = today();
        foreach ($stores as $store) {
            // Semua angka dibatasi toko ini saja, tidak pernah lintas toko.
            $orders = Order::where('store_id', $store->id)->whereDate('created_at', $hariIni);
            $total = (clone $orders)->count();
            $revenue = (int) (clone $orders)->whereIn('status', StatusPesanan::OMZET_SAH)->sum('final_price');
            $agentOrders = (clone $orders)->where('source', 'agent')->count();
            $eskalasi = Approval::where('store_id', $store->id)->whereDate('created_at', $hariIni)->count();
            $persen = $total > 0 ? round($agentOrders / $total * 100) : 0;
            $ringkas = 'Hari ini ' . $total . ' pesanan dengan omzet sah Rp' . number_format($revenue, 0, ',', '.') .
                '. ' . $persen . '% dibuat agen sendiri, ' . $eskalasi . ' hal naik ke pemilik.';
            $recap = DailyRecap::where('store_id', $store->id)->whereDate('date', $hariIni)->first()
                ?? new DailyRecap(['store_id' => $store->id, 'date' => $hariIni->toDateString()]);
            $recap->fill(['orders_count' => $total, 'revenue' => $revenue, 'agent_handled_percent' => (int) $persen,
                 'escalations_count' => $eskalasi, 'suggestion' => $ringkas])->save();
            $dibuat = $usul->sapuStokKritis($store);
            foreach ($dibuat as $r) {
                AgentLog::create(['store_id' => $store->id, 'action' => 'tool:usul_pesanan_ulang',
                    'context' => json_encode(['approval_id' => $r['approval']->id]),
                    'reason' => $r['approval']->reason, 'result' => $r['reason']]);
            }
            AgentLog::create(['store_id' => $store->id, 'action' => 'jadwal:rekap_harian',
                'context' => json_encode(['recap_id' => $recap->id, 'usul_baru' => count($dibuat)]),
                'reason' => 'Rekap harian otomatis jam 21.00.', 'result' => $ringkas]);
            app(\App\Services\Sambungan\SambunganService::class)
                ->notifikasiJenis($store, 'rekap', 'Rekap harian ' . $store->name . '. ' . $ringkas . ' Lihat di ' . url('/rekap-optimasi'));
            $this->info($store->name . ': ' . $ringkas . ' Usul pesan ulang baru: ' . count($dibuat) . '.');
        }
        return self::SUCCESS;
    }
}
