@extends('layouts.console')
@section('content')
<div class="rounded-xl bg-white p-6 shadow-sm">
    <p class="font-semibold text-lp-deep">Menunggu keputusanmu</p>
    <p class="mt-1 text-sm text-slate-500">Agen berhenti dan chat membeku sampai kamu memutuskan. Setujui berarti agen langsung melanjutkan chat dan menjalankan aksinya.</p>
    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        @forelse ($pending as $a)
            <div class="rounded-xl border border-lp-sky/60 p-4">
                <div class="flex items-center justify-between">
                    <span class="rounded-full bg-lp-sky/40 px-2.5 py-1 text-xs font-semibold text-lp-deep">
                        {{ ['below_floor' => 'Di bawah harga lantai', 'over_limit' => 'Pesanan besar', 'refund' => 'Refund', 'complaint' => 'Komplain', 'restock' => 'Pesanan ulang stok'][$a->type] ?? $a->type }}
                    </span>
                    <span class="text-xs text-slate-400">{{ $a->created_at->format('d M H:i') }}</span>
                </div>
                <p class="mt-3 font-medium">{{ $a->proposal }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $a->reason }}</p>
                @if ($a->conversation)
                    <p class="mt-2 text-xs text-slate-500">Pembeli: {{ $a->conversation->buyer_name }} · {{ $a->conversation->product->name ?? '' }}</p>
                @endif
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="/persetujuan/{{ $a->id }}/setujui">@csrf
                        <button class="rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">Setujui</button>
                    </form>
                    <form method="POST" action="/persetujuan/{{ $a->id }}/tolak">@csrf
                        <button class="rounded-lg border border-lp-deep px-4 py-2 text-sm font-semibold text-lp-deep">Tolak</button>
                    </form>
                    @if ($a->conversation)
                        <form method="POST" action="/persetujuan/{{ $a->id }}/ambil-alih">@csrf
                            <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">Ambil alih chat</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">Tidak ada yang menunggu. Semua chat sedang ditangani agen.</p>
        @endforelse
    </div>
</div>
@if ($riwayat->count())
<div class="mt-4 rounded-xl bg-white p-6 shadow-sm">
    <p class="font-semibold text-lp-deep">Riwayat keputusan</p>
    <div class="mt-3 space-y-2 text-sm">
        @foreach ($riwayat as $a)
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <span>{{ $a->proposal }}</span>
                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $a->status === 'approved' ? 'bg-lp-green/30 text-lp-deep' : 'bg-lp-sky/40 text-lp-deep' }}">
                    {{ $a->status === 'approved' ? 'Disetujui' : 'Ditolak' }} · {{ $a->decided_at?->format('d M H:i') }}
                </span>
            </div>
        @endforeach
    </div>
</div>
@endif
@endsection
