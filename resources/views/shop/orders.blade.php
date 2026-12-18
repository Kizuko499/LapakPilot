@extends('layouts.shop')
@section('content')
<p class="font-display text-lg font-semibold text-lp-ink">Pesanan Saya</p>
<form method="GET" action="/toko/pesanan" class="mt-3 flex items-center gap-2">
    <label class="flex min-w-0 flex-1 items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5">
        <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/></svg>
        <input name="nama" value="{{ $nama }}" placeholder="Nama yang dipakai saat pesan" class="min-w-0 flex-1 bg-transparent text-sm outline-none">
    </label>
    <button class="btn-press shrink-0 rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 text-sm font-semibold text-white">Cari</button>
</form>
{{-- Chip filter status pola daftar transaksi marketplace --}}
<div class="mt-3 flex gap-2 overflow-x-auto pb-1">
    @foreach ([null => 'Semua', 'created' => 'Menunggu pembayaran', 'waiting_approval' => 'Menunggu persetujuan toko', 'paid' => 'Dibayar', 'packed' => 'Dikemas', 'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $kunci => $label)
        <a href="/toko/pesanan{{ $kunci ? '?status=' . $kunci : '' }}" class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-semibold {{ ($status ?? null) === $kunci ? 'border-lp-primary bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep text-white' : 'border-slate-300 bg-white text-slate-600' }}">{{ $label }}</a>
    @endforeach
</div>
<div class="mt-3 space-y-3">
    @forelse ($orders as $o)
        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm">
            <div class="flex items-center gap-2">
                @if ($o->store)
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-lp-sidebar text-[11px] font-bold text-lp-sky">{{ substr($o->store->name, 0, 1) }}</span>
                    <span class="min-w-0 flex-1 truncate font-semibold text-lp-ink">{{ $o->store->name }} <span class="font-normal text-slate-400">· {{ $o->store->city }}</span></span>
                @endif
                <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ \App\Support\StatusPesanan::warna($o->status) }}">{{ \App\Support\StatusPesanan::labelPesanan($o) }}</span>
            </div>
            <div class="mt-3 flex items-center gap-3">
                @if ($o->product && $o->product->image && file_exists(public_path(ltrim($o->product->image, '/'))))
                    <img src="{{ $o->product->image }}" alt="{{ $o->product->name }}" class="h-14 w-14 shrink-0 rounded-xl object-cover">
                @else
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-lp-bg text-lg font-bold text-lp-deep">{{ substr($o->product->name ?? 'P', 0, 1) }}</div>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="line-clamp-2 leading-snug text-slate-800">{{ $o->product->name ?? 'Produk' }}</p>
                    <p class="tnum mt-0.5 text-[11px] text-slate-400">{{ $o->qty }} pcs · {{ $o->created_at->translatedFormat('d M Y H:i') }}</p>
                    <p class="text-[11px] text-slate-400">{{ $o->source === 'agent' ? 'Dibuat oleh agen sesudah nego' : ($o->conversation_id ? 'Dibuat sesudah persetujuan pemilik' : 'Checkout langsung dari etalase') }}</p>
                </div>
            </div>
            @if (\App\Support\StatusPesanan::keterangan($o))
                <p class="mt-2 rounded-xl bg-lp-sky/15 px-3 py-2 text-xs font-medium text-lp-deep">{{ \App\Support\StatusPesanan::keterangan($o) }}@if ($o->status === 'created' && ! $o->deal_checkout_at && $o->deal_expires_at) Harga deal berlaku sampai {{ $o->deal_expires_at->translatedFormat('d M Y H:i') }}.@endif</p>
            @endif
            @include('partials.linimasa-pesanan', ['order' => $o])
            <div class="mt-3 flex items-center gap-2 border-t border-slate-100 pt-3">
                <div class="leading-tight">
                    <p class="text-[11px] text-slate-400">Total belanja</p>
                    <p class="tnum font-display text-base font-bold text-lp-ink">Rp{{ number_format($o->final_price, 0, ',', '.') }}</p>
                </div>
                <a href="/toko/pesanan/{{ $o->id }}" class="btn-press ml-auto rounded-xl border border-lp-primary px-4 py-2 text-xs font-semibold text-lp-deep">Detail</a>
                @if ($o->status === 'created' && ! $o->deal_checkout_at)
                    <a href="/toko/pesanan/{{ $o->id }}/checkout" class="btn-press rounded-xl bg-lp-primary px-4 py-2 text-xs font-semibold text-white">Bayar Sekarang</a>
                @elseif (in_array($o->status, ['done', 'cancelled'], true) && $o->product && $o->product->stock > 0)
                    <form method="POST" action="/toko/keranjang/{{ $o->product->id }}" data-keranjang>@csrf
                        <button class="btn-press rounded-xl bg-lp-primary px-4 py-2 text-xs font-semibold text-white">Beli lagi</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-10 text-center">
            <svg class="mx-auto h-14 w-14 text-lp-sky" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8"/></svg>
            <p class="font-display mt-3 font-semibold text-lp-ink">Belum ada pesanan di sini</p>
            <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">@if ($nama) Tidak ada pesanan yang cocok. Cek ejaan namanya, atau ganti filter statusnya. @else Isi namamu di halaman Akun atau selesaikan checkout, lalu pesananmu muncul di sini. @endif</p>
            <a href="/" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Mulai belanja</a>
        </div>
    @endforelse
</div>
@endsection
