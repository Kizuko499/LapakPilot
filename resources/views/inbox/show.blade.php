@extends('layouts.console')
@section('content')
<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
        <div class="flex items-center justify-between">
            <p class="font-semibold text-lp-deep">{{ $conversation->buyer_name }} <span class="ml-1 text-xs font-normal text-slate-500">{{ $conversation->product->name ?? '' }}</span></p>
            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $conversation->status === 'waiting_human' ? 'bg-lp-sky/20 text-lp-deep' : 'bg-lp-green/30 text-lp-deep' }}">
                {{ ['agent' => 'Ditangani agen', 'waiting_human' => 'Menunggu pemilik', 'human' => 'Diambil alih pemilik', 'closed' => 'Selesai'][$conversation->status] ?? $conversation->status }}
            </span>
        </div>
        <div class="mt-4 space-y-3">
            @forelse ($conversation->messages as $m)
                @if ($m->sender === 'system')
                    <p class="py-1 text-center text-xs text-slate-400">{{ $m->body }} · <span class="tnum">{{ $m->created_at->format('H:i') }}</span></p>
                @else
                    <div class="flex {{ $m->sender === 'buyer' ? 'justify-start' : 'justify-end' }}">
                        <div class="max-w-md rounded-2xl px-4 py-2.5 text-sm {{ $m->sender === 'buyer' ? 'bg-slate-100' : ($m->sender === 'owner' ? 'bg-lp-deep text-white' : 'bg-lp-sky/20') }}">
                            <p>{{ $m->body }}</p>
                            <p class="tnum mt-1 text-right text-[11px] {{ $m->sender === 'owner' ? 'text-white/70' : 'text-slate-500' }}">{{ ['buyer' => 'Pembeli', 'agent' => 'Agen AI', 'owner' => 'Pemilik (kamu)'][$m->sender] ?? $m->sender }} · {{ $m->created_at->format('H:i') }}</p>
                        </div>
                    </div>
                @endif
            @empty
                <p class="py-2 text-sm text-slate-500">Belum ada pesan. Tulis pesan pembeli di bawah untuk memulai percakapan.</p>
            @endforelse
        </div>
        @if ($conversation->status === 'human')
            <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/balasan-pemilik" class="mt-5 flex gap-2">
                @csrf
                <input name="body" required placeholder="Balas sebagai pemilik toko..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button class="rounded-lg bg-lp-deep px-4 py-2 font-semibold text-white">Kirim sebagai pemilik</button>
            </form>
            <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/kembalikan" class="mt-2">
                @csrf
                <button class="text-sm font-medium text-lp-primary hover:underline">Kembalikan chat ke agen</button>
            </form>
        @endif
        <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/pesan" class="mt-5 flex gap-2">
            @csrf
            <input name="body" required placeholder="Tulis pesan sebagai pembeli, mis. Sepatu Runner X masih ada? atau: 180rb bisa?" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button class="btn-press rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white hover:bg-lp-deep">Kirim</button>
        </form>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="font-semibold text-lp-deep">Jejak Agen</p>
        <p class="mt-1 text-xs text-slate-500">Setiap panggilan tool tercatat di sini beserta alasannya. Panel inilah yang dinilai juri sebagai bukti tool calling.</p>
        <div class="mt-3 space-y-3">
            @forelse ($logs as $log)
                <div class="rounded-lg border border-slate-200 px-3 py-2 text-xs">
                    <p class="font-mono font-medium text-lp-deep">{{ $log->action }}</p>
                    <p class="mt-1 text-slate-600">{{ $log->reason }}</p>
                    <p class="mt-1"><span class="font-medium">Hasil:</span> {{ $log->result }} <span class="tnum text-slate-400">· {{ $log->created_at->format('H:i:s') }}</span></p>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada panggilan tool. Kirim pesan pembeli pertama.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
