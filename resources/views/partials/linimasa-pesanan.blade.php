{{-- Linimasa status pesanan: $order wajib tersedia. --}}
@php $idx = \App\Support\StatusPesanan::indeks($order->status); $tuntasSemua = $order->status === 'done'; @endphp
@if($order->status === 'cancelled')
    <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-500">
        @include('partials.ikon-status-pesanan', ['kode' => 'cancelled', 'keadaan' => 'batal', 'class' => 'h-5 w-5'])
        Pesanan dibatalkan
    </p>
@else
    <ol class="mt-2.5 flex items-center" aria-label="Linimasa status pesanan">
        @foreach(\App\Support\StatusPesanan::ALUR as $i => $kode)
            <li class="flex items-center {{ $i < 4 ? 'flex-1' : '' }}">
                <span class="flex flex-col items-center gap-1">
                    @include('partials.ikon-status-pesanan', [
                        'kode' => $kode,
                        'keadaan' => $tuntasSemua && $i === 4 ? 'selesai' : ($i < $idx || $tuntasSemua ? 'lewat' : ($i === $idx ? 'aktif' : 'mendatang')),
                        'class' => 'h-8 w-8 rounded-full sm:h-9 sm:w-9' . ($i === $idx && ! $tuntasSemua ? ' ring-4 ring-lp-sky/40' : ''),
                    ])
                    <span class="whitespace-nowrap text-[9px] font-semibold {{ ($i <= $idx || $tuntasSemua) ? 'text-lp-deep' : 'text-slate-400' }}">{{ $kode === 'created' ? 'Menunggu bayar' : \App\Support\StatusPesanan::label($kode) }}</span>
                </span>
                @if($i < 4)
                    <span class="mx-1 mb-4 h-1.5 flex-1 rounded-full {{ ($i < $idx || $tuntasSemua) ? 'lp-linimasa-garis' . ($tuntasSemua ? ' selesai' : '') : 'bg-lp-sky/40' }}"></span>
                @endif
            </li>
        @endforeach
    </ol>
@endif
