@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl">
    @include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
    <div class="mt-2 flex flex-wrap items-end justify-between gap-2">
        <div>
            <p class="font-display text-xl font-semibold text-lp-ink">Level Pembeli</p>
            <p class="mt-1 text-[13px] leading-relaxed text-slate-500">Peringkat dari pesanan selesai dan hemat nego pesanan selesai. Bukan poin karangan, syaratnya bisa kamu audit sendiri.</p>
        </div>
    </div>

    {{-- Posisi sekarang --}}
    <div class="mt-4 rounded-3xl bg-lp-sidebar p-5 text-white shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <img src="{{ \App\Support\LencanaLevelGambar::untuk($level['tingkat']) }}" alt="Lencana {{ $level['nama'] }}" class="ikon-lingkaran h-14 w-14 shrink-0 rounded-full">
            <div class="min-w-0 flex-1 basis-44 leading-tight">
                <p class="text-[11px] font-bold tracking-[0.14em] text-lp-sky">POSISIMU SEKARANG · LEVEL {{ $level['tingkat'] }}</p>
                <p class="font-display break-words text-xl font-bold leading-snug">{{ $level['nama'] }}</p>
            </div>
            <span class="tnum order-3 w-full shrink-0 rounded-full bg-white/10 px-3 py-1.5 text-center text-xs font-semibold text-white sm:order-none sm:w-auto">{{ $level['selesai'] }} selesai · hemat Rp{{ number_format($level['hemat'], 0, ',', '.') }}</span>
        </div>
        @if ($level['berikutnya'])
            <div class="mt-4 h-2 overflow-hidden rounded-full bg-white/15">
                <div class="h-full rounded-full bg-lp-sky" style="width: {{ $level['progres'] }}%"></div>
            </div>
            <p class="mt-2 text-[13px] leading-relaxed text-white/80">Menuju <b class="text-white">{{ $level['berikutnya'] }}</b>: {{ $level['syarat'] }}.</p>
        @else
            <p class="mt-3 text-[13px] leading-relaxed text-white/80">Kamu sudah di peringkat tertinggi.</p>
        @endif
    </div>

    {{-- Semua peringkat --}}
    <p class="font-display mt-6 text-base font-semibold text-lp-ink">Semua peringkat dan benefitnya</p>
    <div class="mt-3 space-y-3">
        @foreach ($daftarLevel as $item)
            @php
                $sekarang = $item['tingkat'] === $level['tingkat'];
                $tercapai = $item['tingkat'] < $level['tingkat'];
            @endphp
            <div class="rounded-3xl border bg-white p-5 shadow-sm shadow-slate-100 {{ $sekarang ? 'border-lp-primary ring-1 ring-lp-sky/60' : 'border-slate-200/80' }}">
                <div class="flex flex-wrap items-center gap-3">
                    <img src="{{ \App\Support\LencanaLevelGambar::untuk($item['tingkat']) }}" alt="Lencana {{ $item['nama'] }}" class="ikon-lingkaran h-14 w-14 shrink-0 rounded-full {{ $tercapai || $sekarang ? '' : 'opacity-50 grayscale' }}">
                    <div class="min-w-0 flex-1 basis-44 leading-tight">
                        <p class="font-display break-words text-base font-semibold leading-snug text-lp-ink">{{ $item['nama'] }}</p>
                        <p class="mt-0.5 text-[13px] leading-relaxed text-slate-500">{{ $item['keterangan'] }}</p>
                    </div>
                    @if ($sekarang)
                        <span class="shrink-0 rounded-full bg-lp-primary px-2.5 py-1 text-[11px] font-bold text-white">Posisi kamu</span>
                    @elseif ($tercapai)
                        <span class="shrink-0 rounded-full bg-lp-sky/25 px-2.5 py-1 text-[11px] font-bold text-lp-deep">Tercapai</span>
                    @else
                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-500">Belum</span>
                    @endif
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl bg-slate-50 p-3">
                        <p class="text-[11px] font-bold tracking-[0.12em] text-slate-400">SYARAT</p>
                        <p class="tnum mt-1 text-[13px] leading-relaxed text-slate-600">
                            Minimal {{ $item['minimalSelesai'] }} pesanan selesai
                            @if ($item['minimalHemat'] > 0)
                                dan hemat nego Rp{{ number_format($item['minimalHemat'], 0, ',', '.') }}
                            @endif
                        </p>
                    </div>
                    <div class="rounded-2xl bg-lp-sky/10 p-3">
                        <p class="text-[11px] font-bold tracking-[0.12em] text-lp-deep">BENEFIT</p>
                        <p class="mt-1 text-[13px] leading-relaxed text-slate-600">{{ $item['benefit'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
        <p class="font-display text-sm font-semibold text-lp-ink">Catatan jujur soal benefit</p>
        <p class="mt-1.5 text-[13px] leading-relaxed text-slate-500">Saat ini benefit level adalah pengakuan dan lencana di Akun dan Profil. Level tidak mengubah harga, batas harga terendah toko, diskon, ongkir, atau prioritas pesanan. Semua pembeli tetap bisa nego ke agen di dalam pagar pemilik toko, dan hematmu datang dari tawaranmu sendiri.</p>
        <p class="mt-2 text-[13px] leading-relaxed text-slate-500">Hemat nego dihitung dari selisih harga katalog dan harga final pada pesanan yang sudah selesai saja.</p>
    </div>
</div>
@endsection
