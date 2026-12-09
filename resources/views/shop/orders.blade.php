@extends('layouts.shop')
@section('content')
<p class="font-semibold text-lp-deep">Pesanan Saya</p>
<form method="GET" action="/toko/pesanan" class="mt-3 flex gap-2">
    <input name="nama" value="{{ $nama }}" placeholder="Nama yang dipakai saat pesan" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <button class="rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white">Cari</button>
</form>
<div class="mt-4 space-y-3">
    @forelse ($orders as $o)
        <div class="rounded-xl border border-slate-200 p-3 text-sm">
            <div class="flex items-center justify-between">
                <p class="font-semibold">{{ $o->product->name ?? 'Produk' }}</p>
                <span class="rounded-full bg-lp-green/30 px-2 py-0.5 text-[11px] font-medium text-lp-deep">{{ ['created' => 'Dibuat', 'paid' => 'Dibayar', 'packed' => 'Dikemas', 'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'][$o->status] ?? $o->status }}</span>
            </div>
            <p class="mt-1 text-slate-500">{{ $o->qty }} pcs · Rp{{ number_format($o->final_price, 0, ',', '.') }} · {{ $o->created_at->format('d M Y H:i') }}</p>
            <p class="text-xs text-slate-400">{{ $o->source === 'agent' ? 'Dibuat oleh agen' : ($o->conversation_id ? 'Dibuat sesudah persetujuan pemilik' : 'Checkout langsung dari etalase') }}</p>
        </div>
    @empty
        @if ($nama)<p class="text-sm text-slate-500">Tidak ada pesanan atas nama itu.</p>@endif
    @endforelse
</div>
@endsection
