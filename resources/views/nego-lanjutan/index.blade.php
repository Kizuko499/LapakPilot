@extends('layouts.console')
@section('content')
<div>
    <p class="text-sm leading-relaxed text-slate-500">Pembeli mengajukan lanjut nego dari harga terakhir sesudah deal gagal atau kedaluwarsa. Nego hanya dibuka lagi sesudah kamu menyetujui di menu ini.</p>
    <div class="mt-4 space-y-3">
    @forelse ($daftar as $n)
        <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-semibold text-slate-800">{{ $n->product->name ?? 'Produk' }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">Pembeli {{ $n->user->name ?? $n->conversation->buyer_name ?? 'Pembeli' }} · harga terakhir <b class="tnum text-lp-deep">Rp{{ number_format($n->harga_terakhir, 0, ',', '.') }}</b> · {{ $n->created_at->translatedFormat('d M Y H:i') }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $n->status === 'approved' ? 'bg-lp-green/20 text-lp-deep' : ($n->status === 'rejected' ? 'bg-slate-100 text-slate-500' : 'bg-lp-sky/25 text-lp-deep') }}">
                    {{ $n->status === 'approved' ? 'Disetujui' : ($n->status === 'rejected' ? 'Ditolak' : 'Menunggu keputusanmu') }}
                </span>
            </div>
            @if ($n->status === 'pending')
            <div class="mt-3 flex flex-wrap gap-2">
                <form method="POST" action="/nego-lanjutan/{{ $n->id }}/putuskan">@csrf
                    <input type="hidden" name="keputusan" value="setuju">
                    <button class="btn-press rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Setujui, buka nego lagi</button>
                </form>
                <form method="POST" action="/nego-lanjutan/{{ $n->id }}/putuskan">@csrf
                    <input type="hidden" name="keputusan" value="tolak">
                    <button class="btn-press rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">Tolak</button>
                </form>
                <a href="/kotak-masuk/{{ $n->conversation_id }}" class="btn-press inline-flex items-center rounded-full border border-lp-primary px-4 py-2.5 text-sm font-semibold text-lp-deep">Lihat chat</a>
            </div>
            @endif
        </div>
    @empty
        <p class="rounded-3xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-sm text-slate-500">Belum ada pengajuan lanjut nego dari pembeli.</p>
    @endforelse
    </div>
</div>
@endsection
