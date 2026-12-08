@extends('layouts.shop')
@section('content')
<a href="/toko" class="text-sm font-medium text-lp-primary">← Etalase</a>
<p class="mt-2 rounded-lg bg-lp-bg px-3 py-2 text-xs text-lp-deep">Kamu dilayani <b>Agen AI</b> toko ini. Pemilik bisa mengambil alih chat kapan saja.</p>
@if ($conversation->status === 'waiting_human')
    <p class="mt-2 rounded-lg bg-lp-sky/40 px-3 py-2 text-xs font-medium text-lp-deep">Chat sedang menunggu keputusan pemilik toko. Kamu tetap bisa menulis pesan.</p>
@endif
<div class="mt-3 space-y-2">
    @foreach ($messages as $m)
        @if ($m->sender === 'buyer')
            <div class="ml-auto w-fit max-w-[85%] rounded-2xl rounded-br-sm bg-lp-primary px-3 py-2 text-sm text-white">{{ $m->body }}</div>
        @else
            <div class="w-fit max-w-[85%] rounded-2xl rounded-bl-sm bg-lp-bg px-3 py-2 text-sm">
                <p class="text-[10px] font-semibold text-lp-deep">{{ $m->sender === 'owner' ? 'Pemilik toko' : 'Agen AI' }}</p>
                {{ $m->body }}
            </div>
        @endif
    @endforeach
</div>
<form method="POST" action="/toko/chat/{{ $conversation->id }}/pesan" class="sticky bottom-0 mt-4 flex gap-2 bg-white py-2">
    @csrf
    <input name="body" required placeholder="Tulis pesan..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <button class="rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white">Kirim</button>
</form>
@endsection
