@extends('layouts.console')
@section('content')
<div class="rise rounded-xl bg-white p-6 shadow-sm">
    <p class="font-semibold text-lp-deep">Menunggu keputusanmu</p>
    <p class="mt-1 text-sm text-slate-500">Agen berhenti dan chat membeku sampai kamu memutuskan. Setujui berarti agen langsung melanjutkan chat dan menjalankan aksinya.</p>
    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        @forelse ($pending as $a)
            <div class="rounded-xl border border-lp-sky/60 p-4">
                <div class="flex items-center justify-between">
                    <span class="rounded-full bg-lp-sky/20 px-2.5 py-1 text-xs font-semibold text-lp-deep">
                        {{ ['below_floor' => 'Di bawah harga lantai', 'over_limit' => 'Pesanan besar', 'refund' => 'Refund', 'complaint' => 'Komplain', 'restock' => 'Pesanan ulang stok', 'margin' => 'Audit margin', 'catalog' => 'Rapikan katalog', 'deal_approval' => 'Persetujuan deal', 'agent_reply' => 'Balasan agen'][$a->type] ?? $a->type }}
                    </span>
                    <span class="text-xs text-slate-400">{{ $a->created_at->translatedFormat('d M H:i') }}</span>
                </div>
                <p class="mt-3 font-medium">{{ $a->proposal }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $a->reason }}</p>
                @if ($a->conversation)
                    <p class="mt-2 text-xs text-slate-500">Pembeli: {{ $a->conversation->buyer_name }} · {{ $a->conversation->product->name ?? '' }}</p>
                @endif
                @if ($a->type === 'agent_reply' && $a->payload)
                    <div class="mt-3 space-y-2 text-sm">
                        <div class="rounded-lg bg-slate-50 p-3"><p class="font-semibold text-slate-500">Pesan pembeli</p><p class="mt-1 whitespace-pre-line">{{ $a->payload['buyer_text'] ?? '' }}</p></div>
                        <div class="rounded-lg border border-lp-sky/60 bg-lp-bg p-3"><p class="font-semibold text-lp-deep">Draf balasan agen, belum terkirim</p><p class="mt-1 whitespace-pre-line">{{ $a->payload['body'] ?? '' }}</p></div>
                        @if (!empty($a->payload['order_id']))
                            <p class="text-xs text-slate-500">Draf ini terkait pesanan #{{ $a->payload['order_id'] }} yang ikut menunggu. Setujui untuk mengirim balasan dan melepas pesanan, tolak untuk membatalkan pesanan dan mengembalikan stok.</p>
                        @endif
                    </div>
                @endif
                @if ($a->type === 'margin' && $a->payload)
                    <p class="mt-2 text-sm">Harga sekarang <b>Rp{{ number_format($a->payload['old_price'], 0, ',', '.') }}</b> menjadi usul <b class="text-lp-deep">Rp{{ number_format($a->payload['new_price'], 0, ',', '.') }}</b> · margin saat ini {{ $a->payload['margin_now'] }}%</p>
                @endif
                @if ($a->type === 'catalog' && $a->payload)
                    <div class="mt-2 grid grid-cols-1 gap-2 text-xs">
                        <div class="rounded-lg bg-slate-50 p-3"><p class="font-semibold text-slate-500">Sebelum</p><p class="mt-1 whitespace-pre-line">{{ $a->payload['before'] ?: '(kosong)' }}</p></div>
                        <div class="rounded-lg bg-lp-bg p-3"><p class="font-semibold text-lp-deep">Sesudah (usul agen)</p><p class="mt-1 whitespace-pre-line">{{ $a->payload['after'] }}</p></div>
                    </div>
                @endif
                @if ($a->type === 'restock' && !empty($a->payload['alternatives']))
                    <div class="mt-2 text-xs">
                        <p class="font-semibold text-slate-500">Perbandingan pemasok</p>
                        <ul class="mt-1 space-y-1">
                            @foreach ($a->payload['alternatives'] as $alt)
                                <li>{{ $alt['name'] }}: Rp{{ number_format($alt['unit_price'], 0, ',', '.') }}/pcs · MOQ {{ $alt['moq'] }} · total Rp{{ number_format($alt['total'], 0, ',', '.') }}@if (($a->payload['supplier_id'] ?? null) === $alt['supplier_id']) <span class="font-semibold text-lp-deep">(pilihan agen)</span>@endif</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="/persetujuan/{{ $a->id }}/setujui">@csrf
                        <button class="btn-press rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">Setujui</button>
                    </form>
                    <form method="POST" action="/persetujuan/{{ $a->id }}/tolak">@csrf
                        <button class="btn-press rounded-lg border border-lp-deep px-4 py-2 text-sm font-semibold text-lp-deep">Tolak</button>
                    </form>
                    @if ($a->conversation)
                        <form method="POST" action="/persetujuan/{{ $a->id }}/ambil-alih">@csrf
                            <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">Ambil alih chat</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="lg:col-span-2">@include('partials.kosong', ['judul' => 'Tidak ada yang menunggu', 'teks' => 'Semua chat sedang ditangani agen di dalam pagar. Keputusan baru muncul di sini begitu ada hal sensitif.'])</div>
        @endforelse
    </div>
</div>
@if ($riwayat->count())
<div class="rise mt-4 rounded-xl bg-white p-6 shadow-sm" style="--d:60ms">
    <p class="font-semibold text-lp-deep">Riwayat keputusan</p>
    <div class="mt-3 space-y-2 text-sm">
        @foreach ($riwayat as $a)
            <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                <span>{{ $a->proposal }}</span>
                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $a->status === 'approved' ? 'bg-lp-green/30 text-lp-deep' : 'bg-lp-sky/20 text-lp-deep' }}">
                    {{ $a->status === 'approved' ? 'Disetujui' : 'Ditolak' }} · {{ $a->decided_at?->translatedFormat('d M H:i') }}
                </span>
            </div>
        @endforeach
    </div>
</div>
@endif
@endsection
