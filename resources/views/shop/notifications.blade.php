@extends('layouts.shop')
@section('content')
<p class="font-semibold text-lp-deep">Notifikasi</p>
@if (!$nama)
    <p class="mt-3 text-sm text-slate-500">Notifikasi mengikuti nama pembeli. Isi namamu dulu di halaman Akun, atau mulai chat dengan agen.</p>
    <a href="/toko/akun" class="mt-3 inline-block rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Ke Akun</a>
@else
    <p class="mt-1 text-sm text-slate-500">Untuk {{ $nama }}: kabar pesanan dan balasan agen terbaru.</p>
    <div class="mt-4 space-y-3">
        @foreach ($pesanan as $o)
            <div class="rounded-xl border border-slate-200 p-3 text-sm">
                <p><b>Pesanan #{{ $o->id }}</b> · {{ $o->product->name ?? 'Produk' }}</p>
                <p class="mt-0.5 text-slate-500">Status: {{ ['created' => 'Dibuat', 'paid' => 'Dibayar', 'packed' => 'Dikemas', 'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'][$o->status] ?? $o->status }} · {{ $o->created_at->format('d M H:i') }}</p>
            </div>
        @endforeach
        @foreach ($balasan as $m)
            <a href="/toko/chat/{{ $m->conversation_id }}" class="block rounded-xl border border-lp-sky/60 bg-lp-bg/60 p-3 text-sm">
                <p class="font-medium text-lp-deep">Balasan agen</p>
                <p class="mt-0.5 text-slate-600">{{ \Illuminate\Support\Str::limit($m->body, 110) }}</p>
                <p class="mt-0.5 text-xs text-slate-400">{{ $m->created_at->format('d M H:i') }} · ketuk untuk membuka chat</p>
            </a>
        @endforeach
        @if ($pesanan->isEmpty() && $balasan->isEmpty())
            <p class="text-sm text-slate-500">Belum ada kabar. Pesanan dan balasan agen untukmu akan muncul di sini.</p>
        @endif
    </div>
@endif
@endsection
