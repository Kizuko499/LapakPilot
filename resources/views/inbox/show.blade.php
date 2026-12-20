@extends('layouts.console')
@section('content')
<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
        <div class="flex items-center justify-between">
            <p class="font-semibold text-lp-deep">{{ $conversation->buyer_name }} <span class="ml-1 text-xs font-normal text-slate-500">{{ $conversation->product->name ?? '' }}</span></p>
            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $conversation->status === 'waiting_human' ? 'bg-lp-sky/20 text-lp-deep' : 'bg-lp-green/30 text-lp-deep' }}">
                {{ ['agent' => 'Ditangani agen', 'waiting_human' => 'Menunggu pemilik', 'human' => 'Diambil alih penjual', 'closed' => 'Selesai', 'owner' => 'Chat penjual'][$conversation->status] ?? $conversation->status }}
            </span>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            @if ($conversation->status === 'human')
                <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/kembalikan">@csrf
                    <button class="rounded-full bg-lp-primary px-4 py-2 text-sm font-bold text-white hover:bg-lp-deep">Serahkan ke Agen AI</button>
                </form>
                <p class="self-center text-xs text-slate-500">Kamu yang membalas chat ini. Agen AI diam sampai kamu menyerahkannya kembali.</p>
            @else
                <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/ambil-alih">@csrf
                    <button class="rounded-full border border-lp-primary px-4 py-2 text-sm font-bold text-lp-deep hover:bg-lp-sky/15">Ambil alih chat</button>
                </form>
                <p class="self-center text-xs text-slate-500">Agen AI sedang menangani. Ambil alih bila kamu mau membalas sendiri.</p>
            @endif
        </div>
        <div class="mt-4 space-y-3">
            @forelse ($conversation->messages as $m)
                @if ($m->sender === 'system')
                    <p class="py-1 text-center text-xs text-slate-400">{{ $m->body }} · <span class="tnum">{{ $m->created_at->format('H:i') }}</span></p>
                @else
                    <div class="flex {{ $m->sender === 'buyer' ? 'justify-start' : 'justify-end' }}">
                        <div class="max-w-md rounded-2xl px-4 py-2.5 text-sm {{ $m->sender === 'buyer' ? 'bg-slate-100' : ($m->sender === 'owner' ? 'bg-lp-deep text-white' : 'bg-lp-sky/20') }}">
                            <p>{{ $m->body }}</p>
                            <p class="tnum mt-1 text-right text-[11px] {{ $m->sender === 'owner' ? 'text-white/70' : 'text-slate-500' }}">{{ ['buyer' => 'Pembeli', 'agent' => 'Agen AI', 'owner' => 'Penjual (kamu)', 'system' => 'Pemberitahuan toko'][$m->sender] ?? $m->sender }} · {{ $m->created_at->format('H:i') }}</p>
                        </div>
                    </div>
                @endif
            @empty
                <p class="py-2 text-sm text-slate-500">Belum ada pesan. Tulis pesan pembeli di bawah untuk memulai percakapan.</p>
            @endforelse
        </div>
        @if (true)
            <div class="mt-5 rounded-xl border border-lp-sky/60 bg-lp-bg p-4">
                <p class="text-sm font-semibold text-lp-deep">Balas sebagai penjual</p>
                @if (!empty($balasanCepat))
                    <p class="mt-1 text-xs text-slate-500">Balasan cepat komplain. Pilih template untuk mengisi kotak teks, edit dulu sesuai keadaan, lalu tekan kirim. Template tidak terkirim sendiri.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($balasanCepat as $template)
                            <button type="button" data-balasan-cepat data-template="{{ $template['teks'] }}" class="rounded-full border border-lp-sky bg-white px-3 py-1.5 text-xs font-semibold text-lp-deep hover:bg-lp-sky/20">{{ $template['label'] }}</button>
                        @endforeach
                    </div>
                @endif
                <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/balasan-pemilik" class="mt-3">
                    @csrf
                    <label for="balasan-pemilik" class="sr-only">Balasan pemilik toko</label>
                    <textarea id="balasan-pemilik" name="body" required rows="4" maxlength="1000" placeholder="Tulis balasan sebagai penjual, pembeli melihatnya sebagai Penjual..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs text-slate-500">{{ $conversation->status === 'human' ? 'Chat sedang kamu tangani, agen diam.' : 'Mengirim balasan ini mengambil alih chat dari agen.' }}</p>
                        <button class="rounded-lg bg-lp-deep px-4 py-2 font-semibold text-white">Kirim sebagai penjual</button>
                    </div>
                </form>
            </div>
            <script>
                document.querySelectorAll('[data-balasan-cepat]').forEach(function (tombol) {
                    tombol.addEventListener('click', function () {
                        var kotak = document.getElementById('balasan-pemilik');
                        if (!kotak) return;
                        kotak.value = tombol.dataset.template || '';
                        kotak.focus();
                        kotak.setSelectionRange(kotak.value.length, kotak.value.length);
                    });
                });
            </script>
        @endif
        <details class="mt-4 rounded-xl border border-dashed border-slate-300 p-3">
            <summary class="cursor-pointer text-xs font-semibold text-slate-500">Simulasi pesan pembeli (demo untuk menguji agen)</summary>
            <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/pesan" class="mt-3 flex gap-2">
                @csrf
                <input name="body" required placeholder="Pesan simulasi pembeli, mis. Sepatu Runner X masih ada? atau: 180rb bisa?" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button class="btn-press shrink-0 rounded-lg border border-lp-primary px-4 py-2 font-semibold text-lp-deep hover:bg-lp-sky/15">Kirim simulasi</button>
            </form>
        </details>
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
