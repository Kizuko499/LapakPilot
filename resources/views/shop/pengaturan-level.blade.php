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

    {{-- Posisi sekarang, latar sesuai peringkatnya --}}
    @php $posisiGelap = \App\Support\LevelPembeli::latarGelap($level['tingkat']); @endphp
    <div class="relative mt-4 overflow-hidden rounded-3xl bg-lp-sidebar p-5 shadow-sm">
        <img src="{{ \App\Support\LevelPembeli::latar($level['tingkat']) }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full object-cover">
        <span aria-hidden="true" class="pointer-events-none absolute inset-0" style="background:linear-gradient(90deg,{{ $posisiGelap ? 'rgba(11,18,38,.55)' : 'rgba(255,255,255,.45)' }},transparent 75%)"></span>
        <div class="relative flex flex-wrap items-center gap-3">
            <img src="{{ \App\Support\LencanaLevelGambar::untuk($level['tingkat']) }}" alt="Lencana {{ $level['nama'] }}" class="ikon-lingkaran h-14 w-14 shrink-0 rounded-full">
            <div class="min-w-0 flex-1 basis-44 leading-tight">
                <p class="text-[11px] font-bold tracking-[0.14em]" style="color:{{ $posisiGelap ? '#7dd3fc' : '#1e40af' }}">POSISIMU SEKARANG · LEVEL {{ $level['tingkat'] }}</p>
                <p class="font-display break-words text-xl font-bold leading-snug" style="color:{{ $posisiGelap ? '#ffffff' : '#172554' }}">{{ $level['nama'] }}</p>
            </div>
            <span class="tnum order-3 w-full shrink-0 rounded-full px-3 py-1.5 text-center text-xs font-semibold backdrop-blur sm:order-none sm:w-auto" style="background:{{ $posisiGelap ? 'rgba(255,255,255,.14)' : 'rgba(255,255,255,.65)' }};color:{{ $posisiGelap ? '#ffffff' : '#172554' }}">{{ $level['selesai'] }} selesai · hemat Rp{{ number_format($level['hemat'], 0, ',', '.') }}</span>
        </div>
        @if ($level['berikutnya'])
            <div class="relative mt-4 h-2 overflow-hidden rounded-full" style="background:{{ $posisiGelap ? 'rgba(255,255,255,.18)' : 'rgba(30,64,175,.18)' }}">
                <div class="h-full rounded-full {{ $posisiGelap ? 'bg-lp-sky' : 'bg-lp-primary' }}" style="width: {{ $level['progres'] }}%"></div>
            </div>
            <p class="relative mt-2 text-[13px] leading-relaxed" style="color:{{ $posisiGelap ? 'rgba(255,255,255,.85)' : '#334155' }}">Menuju <b style="color:{{ $posisiGelap ? '#ffffff' : '#172554' }}">{{ $level['berikutnya'] }}</b>: {{ $level['syarat'] }}.</p>
        @else
            <p class="relative mt-3 text-[13px] leading-relaxed" style="color:{{ $posisiGelap ? 'rgba(255,255,255,.85)' : '#334155' }}">Kamu sudah di peringkat tertinggi.</p>
        @endif
    </div>

    {{-- Semua peringkat --}}
    <p class="font-display mt-6 text-base font-semibold text-lp-ink">Semua peringkat dan benefitnya</p>
    <div class="mt-3 space-y-3">
        @foreach ($daftarLevel as $item)
            @php
                $sekarang = $item['tingkat'] === $level['tingkat'];
                $tercapai = $item['tingkat'] < $level['tingkat'];
                $latarGelap = \App\Support\LevelPembeli::latarGelap($item['tingkat']);
            @endphp
            <div class="relative overflow-hidden rounded-3xl border p-5 shadow-sm {{ $sekarang ? 'border-lp-primary ring-2 ring-lp-sky/70' : 'border-transparent' }}">
                <img src="{{ \App\Support\LevelPembeli::latar($item['tingkat']) }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full object-cover {{ $tercapai || $sekarang ? '' : 'opacity-60 saturate-50' }}">
                <span aria-hidden="true" class="pointer-events-none absolute inset-0" style="background:linear-gradient(90deg,{{ $latarGelap ? 'rgba(11,18,38,.5)' : 'rgba(255,255,255,.4)' }},transparent 78%)"></span>
                <div class="relative flex flex-wrap items-center gap-3">
                    <img src="{{ \App\Support\LencanaLevelGambar::untuk($item['tingkat']) }}" alt="Lencana {{ $item['nama'] }}" class="ikon-lingkaran h-14 w-14 shrink-0 rounded-full {{ $tercapai || $sekarang ? '' : 'opacity-50 grayscale' }}">
                    <div class="min-w-0 flex-1 basis-44 leading-tight">
                        <p class="font-display break-words text-base font-semibold leading-snug" style="color:{{ $latarGelap ? '#ffffff' : '#172554' }}">{{ $item['nama'] }}</p>
                        <p class="mt-0.5 text-[13px] leading-relaxed" style="color:{{ $latarGelap ? 'rgba(255,255,255,.85)' : '#334155' }}">{{ $item['keterangan'] }}</p>
                    </div>
                    @if ($sekarang)
                        <span class="shrink-0 rounded-full bg-lp-primary px-2.5 py-1 text-[11px] font-bold text-white shadow-sm">Posisi kamu</span>
                    @elseif ($tercapai)
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold" style="background:#4ade80;color:#172554">Tercapai</span>
                    @else
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold backdrop-blur" style="background:{{ $latarGelap ? 'rgba(0,0,0,.35)' : 'rgba(255,255,255,.7)' }};color:{{ $latarGelap ? 'rgba(255,255,255,.9)' : '#475569' }}">Belum</span>
                    @endif
                </div>
                <div class="relative mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl p-3 backdrop-blur" style="background:{{ $latarGelap ? 'rgba(255,255,255,.12)' : 'rgba(255,255,255,.62)' }}">
                        <p class="text-[11px] font-bold tracking-[0.12em]" style="color:{{ $latarGelap ? '#7dd3fc' : '#64748b' }}">SYARAT</p>
                        <p class="tnum mt-1 text-[13px] leading-relaxed" style="color:{{ $latarGelap ? '#ffffff' : '#334155' }}">
                            Minimal {{ $item['minimalSelesai'] }} pesanan selesai
                            @if ($item['minimalHemat'] > 0)
                                dan hemat nego Rp{{ number_format($item['minimalHemat'], 0, ',', '.') }}
                            @endif
                        </p>
                    </div>
                    <div class="rounded-2xl p-3 backdrop-blur" style="background:{{ $latarGelap ? 'rgba(255,255,255,.12)' : 'rgba(255,255,255,.62)' }}">
                        <p class="text-[11px] font-bold tracking-[0.12em]" style="color:{{ $latarGelap ? '#7dd3fc' : '#1e40af' }}">BENEFIT</p>
                        <p class="mt-1 text-[13px] leading-relaxed" style="color:{{ $latarGelap ? '#ffffff' : '#334155' }}">{{ $item['benefit'] }}</p>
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
