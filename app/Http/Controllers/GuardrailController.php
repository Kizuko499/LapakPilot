<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
class GuardrailController extends Controller {
    public function edit() {
        $store = $this->tokoAktif()->load(['guardrail', 'products']);
        if (! $store->guardrail) {
            $store->setRelation('guardrail', $store->guardrail()->create([
                'max_discount_percent' => 20, 'auto_order_limit' => 500000, 'allow_orders' => true,
                'allow_restock_proposals' => true, 'allow_refund_approval' => false,
                'platform_fee_percent' => 6, 'min_margin_percent' => 15,
            ]));
        }
        return view('pagar.edit', [
            'title' => 'Pagar Agen',
            'guardrail' => $store->guardrail,
            'products' => $store->products,
        ]);
    }
    public function update(Request $request) {
        $data = $request->validate([
            'max_discount_percent' => ['required', 'integer', 'min:0', 'max:90'],
            'auto_order_limit' => ['required', 'integer', 'min:0'],
            'platform_fee_percent' => ['required', 'integer', 'min:0', 'max:50'],
            'min_margin_percent' => ['required', 'integer', 'min:0', 'max:80'],
            'tone' => ['required', 'in:ramah,santai,formal'],
            'agent_open_time' => ['required', 'date_format:H:i'],
            'agent_close_time' => ['required', 'date_format:H:i'],
            'floor' => ['array'],
            'floor.*' => ['nullable', 'integer', 'min:0'],
            'negotiable' => ['array'],
        ]);
        $store = $this->tokoAktif()->load(['guardrail', 'products']);
        foreach ($store->products as $p) {
            $floor = $data['floor'][$p->id] ?? null;
            if ($floor !== null && $floor > $p->price) {
                return back()->withErrors(['floor' => "Harga lantai {$p->name} tidak boleh di atas harga jual."])->withInput();
            }
        }
        $store->guardrail->update([
            'max_discount_percent' => $data['max_discount_percent'],
            'auto_order_limit' => $data['auto_order_limit'],
            'platform_fee_percent' => $data['platform_fee_percent'],
            'min_margin_percent' => $data['min_margin_percent'],
            'allow_orders' => $request->boolean('allow_orders'),
            'allow_restock_proposals' => $request->boolean('allow_restock_proposals'),
            'deal_approval' => $request->boolean('deal_approval'),
            'reply_approval' => $request->boolean('reply_approval'),
        ]);
        $store->update([
            'tone' => $data['tone'],
            'agent_open_time' => $data['agent_open_time'],
            'agent_close_time' => $data['agent_close_time'],
        ]);
        foreach ($store->products as $p) {
            $floor = $data['floor'][$p->id] ?? null;
            $nego = isset($data['negotiable'][$p->id]);
            $p->update(['floor_price' => $nego ? $floor : null, 'negotiable' => $nego]);
        }
        return back()->with('sukses', 'Pagar agen tersimpan. Agen akan memakai aturan baru ini mulai chat berikutnya.');
    }
}
