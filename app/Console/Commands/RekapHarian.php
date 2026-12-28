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
use Illuminate\Support\Carbon;
class RekapHarian extends Command {
    protected $signature = 'lapakpilot:rekap-harian {--finalisasi-kemarin : Hitung ulang rekap kemarin secara penuh sesudah tengah malam, tanpa notifikasi dan usul restock baru}';
    protected $description = 'Susun rekap harian tiap toko dari data toko itu saja dan buat usul pesanan ulang untuk stok kritis';
    public function handle(UsulPesananUlang $usul): int {
        $stores = Store::all();
        if ($stores->isEmpty()) { $this->warn('Belum ada toko.'); return self::SUCCESS; }
        // Rekap jam 21.00 adalah kabar malam untuk pemilik, jadi pesanan
        // 21.00 sampai tengah malam belum terlihat di situ. Finalisasi
        // kemarin menghitung ulang hari yang sudah tutup secara penuh
        // supaya baris rekap tersimpan tidak selamanya kekurangan pesanan
        // malam. Finalisasi tidak mengirim notifikasi kedua dan tidak
        // menyapu usul restock lagi.
        $finalisasi = (bool) $this->option('finalisasi-kemarin');
        $tanggal = $finalisasi ? today()->subDay() : today();
        foreach ($stores as $store) {
            [$recap, $ringkas] = $this->susunRekap($store, $tanggal, $finalisasi ? 'Kemarin' : 'Hari ini');
            if ($finalisasi) {
                AgentLog::create(['store_id' => $store->id, 'action' => 'jadwal:rekap_harian',
                    'context' => json_encode(['recap_id' => $recap->id, 'finalisasi_kemarin' => true]),
                    'reason' => 'Finalisasi rekap kemarin sesudah tengah malam, termasuk pesanan sesudah jam 21.00.',
                    'result' => $ringkas]);
                $this->info($store->name . ': finalisasi kemarin. ' . $ringkas);
                continue;
            }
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

    /** @return array{0:DailyRecap, 1:string} */
    private function susunRekap(Store $store, Carbon $tanggal, string $labelHari): array {
        // Semua angka dibatasi toko ini saja, tidak pernah lintas toko.
        $orders = Order::where('store_id', $store->id)->whereDate('created_at', $tanggal);
        $total = (clone $orders)->count();
        $revenue = \App\Support\OmzetSah::totalQuery(clone $orders);
        $agentOrders = (clone $orders)->where('source', 'agent')->count();
        $eskalasi = Approval::where('store_id', $store->id)->whereDate('created_at', $tanggal)->count();
        $persen = $total > 0 ? round($agentOrders / $total * 100) : 0;
        $ringkas = $labelHari . ' ' . $total . ' pesanan dengan omzet sah Rp' . number_format($revenue, 0, ',', '.') .
            '. ' . $persen . '% dibuat agen sendiri, ' . $eskalasi . ' hal naik ke pemilik.';
        $recap = DailyRecap::where('store_id', $store->id)->whereDate('date', $tanggal)->first()
            ?? new DailyRecap(['store_id' => $store->id, 'date' => $tanggal->toDateString()]);
        $recap->fill(['orders_count' => $total, 'revenue' => $revenue, 'agent_handled_percent' => (int) $persen,
             'escalations_count' => $eskalasi, 'suggestion' => $ringkas])->save();
        return [$recap, $ringkas];
    }
}
