<?php
namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\Agent\Tools\AuditMargin;

class MarginController extends Controller
{
    public function index(AuditMargin $audit)
    {
        $store = $this->tokoAktif()->load('guardrail');
        $fee = (int) ($store->guardrail->platform_fee_percent ?? 6);
        $min = (int) ($store->guardrail->min_margin_percent ?? 15);
        $baris = $store->products()->where('is_active', true)->orderBy('name')->get()->map(fn ($p) => [
            'product' => $p,
            'fee_rp' => (int) round($p->price * $fee / 100),
            'margin' => $p->cost_price > 0 ? $audit->marginPersen($p, $fee) : null,
            'flagged' => $p->cost_price > 0 && $audit->marginPersen($p, $fee) < $min,
        ]);
        return view('margin.index', ['title' => 'Audit Margin', 'baris' => $baris, 'fee' => $fee, 'min' => $min]);
    }

    public function audit(AuditMargin $audit)
    {
        if ($tolak = \App\Support\BatasanNara::tolakSalahSatu($this->tokoAktif(), ['katalog', 'rekap'])) {
            return back()->with('gagal', $tolak[0]);
        }
        $hasil = $audit->audit($this->tokoAktif());
        $dibuat = collect($hasil)->whereNotNull('approval')->count();
        $tertag = collect($hasil)->where('flagged', true)->count();
        return back()->with('sukses', 'Audit margin selesai: ' . count($hasil) . ' produk diperiksa, ' . $tertag
            . ' di bawah ambang, ' . $dibuat . ' usul harga baru masuk Antrean Persetujuan.');
    }
}
