{{-- Linimasa status pesanan: $order wajib tersedia. --}}
@php $idx = \App\Support\StatusPesanan::indeks($order->status); $tuntasSemua = $order->status === 'done'; @endphp
@if($order->status === 'cancelled')
    <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-500">
        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
        Pesanan dibatalkan
    </p>
@else
    <ol class="mt-2.5 flex items-center" aria-label="Linimasa status pesanan">
        @foreach(\App\Support\StatusPesanan::ALUR as $i => $kode)
            <li class="flex items-center {{ $i < 4 ? 'flex-1' : '' }}">
                <span class="flex flex-col items-center gap-1">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full text-[9px] font-bold {{ ($i < $idx || $tuntasSemua) ? 'bg-lp-deep text-white' : ($i === $idx ? 'bg-lp-primary text-white ring-4 ring-lp-sky/30' : 'bg-slate-200 text-slate-400') }}">
                        @if($i < $idx || $tuntasSemua)
                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg>
                        @else
                            {{ $i + 1 }}
                        @endif
                    </span>
                    <span class="whitespace-nowrap text-[9px] font-semibold {{ ($i <= $idx || $tuntasSemua) ? 'text-lp-deep' : 'text-slate-400' }}">{{ $kode === 'created' ? 'Menunggu bayar' : \App\Support\StatusPesanan::label($kode) }}</span>
                </span>
                @if($i < 4)
                    <span class="mx-1 mb-4 h-0.5 flex-1 rounded {{ ($i < $idx || $tuntasSemua) ? 'bg-lp-deep' : 'bg-slate-200' }}"></span>
                @endif
            </li>
        @endforeach
    </ol>
@endif
