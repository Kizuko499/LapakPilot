<?php
namespace App\Http\Controllers;
use App\Models\AgentLog;
use App\Models\Product;
use App\Support\BatasanNara;
use App\Support\PengaturanPersetujuanAgen;
use App\Models\Store;
use App\Services\Agent\Tools\AuditMargin;
use Illuminate\Http\Request;
class GuardrailController extends Controller {
    /** Tiga tab, satu fungsi tiap tab: pengaturan (batasan, persetujuan, pagar), margin, pemasok. */
    public function terpadu(Request $request, AuditMargin $audit) {
        // Tab pagar lama sudah digabung ke tab Pengaturan Nara.
        if ($request->query('tab') === 'pagar') {
            return redirect('/pengaturan-nara?tab=lanjutan#pagar-harga');
        }
        $tab = in_array($request->query('tab'), ['lanjutan', 'margin', 'pemasok'], true)
            ? $request->query('tab') : 'lanjutan';
        $store = $this->tokoAktif()->load(['guardrail', 'products', 'zonaOngkir']);
        if (! $store->guardrail) {
            $store->setRelation('guardrail', $store->guardrail()->create([
                'max_discount_percent' => 20, 'auto_order_limit' => 500000, 'allow_orders' => true,
                'allow_restock_proposals' => true, 'allow_refund_approval' => false,
                'platform_fee_percent' => 6, 'min_margin_percent' => 15,
            ]));
        }
        $fee = (int) ($store->guardrail->platform_fee_percent ?? 6);
        $min = (int) ($store->guardrail->min_margin_percent ?? 15);
        $batasan = BatasanNara::dariToko($store);
        return view('pengaturan-nara.index', [
            'title' => 'Pengaturan Nara',
            'tabNara' => $tab,
            'statusNaraTerpadu' => BatasanNara::status($batasan),
            'lpStore' => $store,
            'guardrail' => $store->guardrail,
            'products' => $store->products,
            'persetujuanAgen' => PengaturanPersetujuanAgen::dariGuardrail($store->guardrail),
            'dampakPersetujuan' => PengaturanPersetujuanAgen::dampak(PengaturanPersetujuanAgen::dariGuardrail($store->guardrail)),
            'batasanNara' => $batasan,
            'auditNara' => AgentLog::where('store_id', $store->id)
                ->whereIn('action', ['nara:batasan_disimpan', 'nara:batasan_ditolak'])
                ->latest('id')->limit(5)->get(),
            'baris' => $store->products->where('is_active', true)->sortBy('name')->map(fn ($produk) => [
                'product' => $produk,
                'fee_rp' => (int) round($produk->price * $fee / 100),
                'margin' => $produk->cost_price > 0 ? $audit->marginPersen($produk, $fee) : null,
                'flagged' => $produk->cost_price > 0 && $audit->marginPersen($produk, $fee) < $min,
            ])->values(),
            'fee' => $fee,
            'min' => $min,
            'suppliers' => $store->suppliers()->with('product')->orderBy('name')->get(),
            'purchaseOrders' => $store->purchaseOrders()->with(['supplier', 'product'])->latest()->limit(50)->get(),
        ]);
    }
    public function edit() {
        $store = $this->tokoAktif()->load(['guardrail', 'products', 'zonaOngkir']);
        if (! $store->guardrail) {
            $store->setRelation('guardrail', $store->guardrail()->create([
                'max_discount_percent' => 20, 'auto_order_limit' => 500000, 'allow_orders' => true,
                'allow_restock_proposals' => true, 'allow_refund_approval' => false,
                'platform_fee_percent' => 6, 'min_margin_percent' => 15,
            ]));
        }
        return view('pagar.edit', [
            'title' => 'Pagar Nara',
            'guardrail' => $store->guardrail,
            'products' => $store->products,
            'persetujuanAgen' => PengaturanPersetujuanAgen::dariGuardrail($store->guardrail),
            'dampakPersetujuan' => PengaturanPersetujuanAgen::dampak(PengaturanPersetujuanAgen::dariGuardrail($store->guardrail)),
            'lpStore' => $store,
            'batasanNara' => BatasanNara::dariToko($store),
            'auditNara' => AgentLog::where('store_id', $store->id)
                ->whereIn('action', ['nara:batasan_disimpan', 'nara:batasan_ditolak'])
                ->latest('id')->limit(5)->get(),
        ]);
    }
    public function update(Request $request) {
        $data = $request->validate([
            'max_discount_percent' => ['required', 'integer', 'min:0', 'max:90'],
            'auto_order_limit' => ['nullable', 'integer', 'min:0'],
            'platform_fee_percent' => ['required', 'integer', 'min:0', 'max:50'],
            'min_margin_percent' => ['required', 'integer', 'min:0', 'max:80'],
            'tone' => ['required', 'in:ramah,santai,formal'],
            'agent_open_time' => ['nullable', 'date_format:H:i'],
            'agent_close_time' => ['nullable', 'date_format:H:i'],
            'floor' => ['array'],
            'floor.*' => ['nullable', 'integer', 'min:0'],
            'negotiable' => ['array'],
        ]);
        $store = $this->tokoAktif()->load(['guardrail', 'products', 'zonaOngkir']);
        foreach ($store->products as $p) {
            $floor = $data['floor'][$p->id] ?? null;
            if ($floor !== null && $floor > $p->price) {
                return back()->withErrors(['floor' => "Harga lantai {$p->name} tidak boleh di atas harga jual."])->withInput();
            }
        }
        $store->guardrail->update([
            'max_discount_percent' => $data['max_discount_percent'],
            'auto_order_limit' => $data['auto_order_limit'] ?? $store->guardrail->auto_order_limit,
            'platform_fee_percent' => $data['platform_fee_percent'],
            'min_margin_percent' => $data['min_margin_percent'],
            'allow_orders' => $request->boolean('allow_orders'),
            'allow_restock_proposals' => $request->boolean('allow_restock_proposals'),
            'deal_approval' => $request->boolean('deal_approval'),
            'reply_approval' => $request->boolean('reply_approval'),
        ]);
        // Jam aktif diatur satu tempat di batasan Nara, form pagar tidak
        // mengirimnya lagi supaya tidak ada dua sumber yang bertabrakan.
        $store->update(array_filter([
            'tone' => $data['tone'],
            'agent_open_time' => $data['agent_open_time'] ?? null,
            'agent_close_time' => $data['agent_close_time'] ?? null,
        ], fn ($nilai) => $nilai !== null));
        if (($data['agent_open_time'] ?? null) !== null || ($data['agent_close_time'] ?? null) !== null) {
            // Jalur lama yang benar benar mengirim jam adalah pilihan
            // eksplisit, sinkronkan ke sumber Pengaturan Nara.
            $mulai = $data['agent_open_time'] ?? substr((string) $store->agent_open_time, 0, 5);
            $selesai = $data['agent_close_time'] ?? substr((string) $store->agent_close_time, 0, 5);
            $setelan = BatasanNara::dariToko($store);
            $setelan['preset'] = 'custom';
            $setelan['mode_jam'] = $mulai === $selesai ? 'selalu' : 'batas';
            $setelan['jam_mulai'] = $mulai;
            $setelan['jam_selesai'] = $selesai;
            $store->guardrail->update(['nara_limits' => BatasanNara::normalisasi($setelan, $store)]);
        }
        foreach ($store->products as $p) {
            $floor = $data['floor'][$p->id] ?? null;
            $nego = isset($data['negotiable'][$p->id]);
            $p->update(['floor_price' => $nego ? $floor : null, 'negotiable' => $nego]);
        }
        return back()->with('sukses', 'Pagar agen tersimpan. Agen akan memakai aturan baru ini mulai chat berikutnya.');
    }
    public function updatePersetujuanAgen(Request $request) {
        $jenis = array_keys(PengaturanPersetujuanAgen::JENIS);
        $aturan = ['paham_dampak' => ['required', 'accepted']];
        foreach ($jenis as $j) {
            $aturan['modes.' . $j] = ['required', 'in:' . implode(',', array_keys(PengaturanPersetujuanAgen::MODES))];
            $aturan['limits.' . $j] = ['required', 'integer', 'min:0', 'max:500000'];
        }
        $data = $request->validate($aturan);
        $store = $this->tokoAktif()->load('guardrail');
        if (! $store->guardrail) return back()->withErrors(['modes' => 'Pagar agen belum siap.']);
        $setelan = PengaturanPersetujuanAgen::normalisasi($data['modes'], $data['limits']);
        $store->guardrail->update(['approval_modes' => $setelan['modes'], 'approval_limits' => $setelan['limits']]);
        AgentLog::create(['store_id' => $store->id, 'action' => 'persetujuan:pengaturan_disimpan',
            'context' => json_encode(['modes' => $setelan['modes']]),
            'reason' => 'Pemilik menyimpan delegasi keputusan Nara sesudah melihat pratinjau dampak.',
            'result' => 'Pengaturan persetujuan Nara aktif dengan pagar server.']);
        return back()->with('sukses', 'Pengaturan persetujuan agen tersimpan. Refund tetap keputusanmu, nilai di atas Rp500.000 tetap kembali ke kamu.');
    }
}
