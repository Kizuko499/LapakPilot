@extends('layouts.console')
@section('content')
<p class="font-display text-xl font-semibold text-lp-ink">Ulasan Pembeli</p>
<p class="mt-1 text-sm text-slate-500">Balas ulasan pembeli untuk produk tokomu. Balasan tampil di bawah ulasan di halaman produk.</p>
<div class="mt-4 space-y-3">
@forelse ($ulasan as $u)
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="flex flex-wrap items-center gap-2">
            <img src="{{ \App\Support\AvatarPreset::bawaanAnonim($u->buyer_name)['gambar'] }}" alt="Avatar anonim {{ $u->buyer_name }}" class="h-8 w-8 shrink-0 rounded-full object-cover" data-avatar-anonim>
            <span class="text-sm font-semibold text-lp-ink">{{ $u->buyer_name }}</span>
            <span class="text-xs text-slate-400">{{ $u->product->name }} · {{ $u->created_at->translatedFormat('d M Y') }}</span>
            <span class="tnum ml-auto text-sm text-amber-500">{{ str_repeat('★', $u->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $u->rating) }}</span></span>
        </div>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $u->body }}</p>
        @if ($u->balasan_toko)
        <div class="mt-3 rounded-xl bg-lp-bg px-3.5 py-2.5">
            <p class="text-xs font-bold text-lp-deep">Balasan toko</p>
            <p class="mt-0.5 text-sm text-slate-600">{{ $u->balasan_toko }}</p>
        </div>
        @endif
        <form method="POST" action="/ulasan/{{ $u->id }}/balas" class="mt-3 flex gap-2">@csrf
            <input name="balasan" required maxlength="500" placeholder="{{ $u->balasan_toko ? 'Ubah balasan toko' : 'Tulis balasan toko' }}" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
            <button class="btn-press shrink-0 rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Balas</button>
        </form>
    </div>
@empty
    <p class="rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500">Belum ada ulasan untuk produk tokomu.</p>
@endforelse
</div>
@endsection
