@extends('layouts.shop')
@section('content')
<p class="font-semibold text-lp-deep">Mau cari apa hari ini?</p>
<p class="mt-1 text-sm text-slate-500">Chat agennya untuk tanya stok, nego harga, sampai dibuatkan pesanan.</p>
<div class="mt-4 grid grid-cols-2 gap-3">
    @forelse ($products as $p)
        <div class="rise rounded-xl border border-slate-200 p-3 transition duration-200 hover:-translate-y-0.5 hover:shadow-md" style="--d: {{ $loop->index * 50 }}ms">
        <a href="/toko/produk/{{ $p->id }}" class="block hover:opacity-90">
            <div class="flex h-16 items-center justify-center rounded-lg bg-lp-bg text-2xl font-semibold text-lp-deep">{{ mb_substr($p->name, 0, 1) }}</div>
            <p class="mt-2 text-sm font-semibold">{{ $p->name }}</p>
            <p class="text-sm font-semibold text-lp-deep">Rp{{ number_format($p->price, 0, ',', '.') }}</p>
            <div class="mt-1 flex items-center gap-1">
                @if ($p->negotiable)
                    <span class="rounded-full bg-lp-sky/20 px-2 py-0.5 text-[11px] font-medium text-lp-deep">Bisa nego</span>
                @else
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">Harga pas</span>
                @endif
                @if ($p->stock > 0 && $p->stock <= 3)<span class="text-[11px] font-medium text-lp-deep">Sisa {{ $p->stock }}</span>@endif
            </div>
        </a>
        @if ($p->stock > 0)
            <form method="POST" action="/toko/keranjang/{{ $p->id }}" class="mt-2">@csrf
                <button class="btn-press w-full rounded-lg bg-lp-bg px-2 py-1.5 text-xs font-semibold text-lp-deep">+ Keranjang</button>
            </form>
        @else
            <p class="mt-2 rounded-lg bg-slate-100 px-2 py-1.5 text-center text-xs font-medium text-slate-500">Stok habis</p>
        @endif
        </div>
    @empty
        <p class="col-span-2 py-2 text-sm text-slate-500">Belum ada produk yang dijual. Pemilik toko sedang menyiapkan katalognya.</p>
    @endforelse
</div>
@endsection
