@extends('layouts.console')
@section('content')
<div class="rise mx-auto max-w-2xl space-y-4">
    <a href="/kupon" class="text-xs font-semibold text-lp-primary hover:underline">Kembali ke Kupon Promo</a>
    <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <p class="font-display text-lg font-semibold text-lp-deep">Pratinjau pembeli</p>
        <p class="mt-1 text-sm text-slate-500">Persis yang dilihat pembeli. Harga lantai dan modal tidak tampil di sini.</p>
        <div class="mt-4 flex items-center gap-3 rounded-2xl border border-dashed border-lp-sky bg-white p-4">
            @include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'h-11 w-11 shrink-0'])
            <div class="min-w-0 flex-1">
                <p class="font-display font-bold tracking-wide text-lp-ink">{{ $kupon->kode }}</p>
                <p class="text-xs text-slate-500">{{ $kupon->store->name }} · {{ $kupon->jenisLabel() }} saat checkout · {{ $kupon->syaratTeks() }}</p>
                <p class="mt-0.5 text-xs font-semibold text-lp-deep">Status {{ $kupon->statusLabel() }}</p>
            </div>
            <span class="shrink-0 rounded-full bg-lp-green/15 px-2.5 py-1 text-[11px] font-bold text-lp-deep ring-1 ring-lp-green/40">{{ $kupon->statusLabel() }}</span>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-4">
            @if ($qr)
                <div class="shrink-0 rounded-2xl border border-slate-200 bg-white p-2">{!! $qr !!}</div>
            @endif
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-lp-ink">QR tautan redeem</p>
                <p class="mt-1 text-xs leading-relaxed text-slate-500">QR dibuat lokal di server sebagai SVG, tanpa layanan eksternal. Isinya tautan redeem kupon ini, pembeli tetap harus masuk dan server tetap memeriksa syaratnya.</p>
                <p class="mt-2 break-all rounded-xl bg-lp-bg px-3 py-2 text-xs text-lp-deep">{{ $tautan }}</p>
                <a href="{{ $tautan }}" class="btn-press mt-2 inline-flex rounded-xl bg-lp-primary px-4 py-2 text-xs font-semibold text-white">Buka tautan redeem</a>
            </div>
        </div>
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <p class="font-display text-sm font-semibold text-lp-ink">Statistik kupon ini</p>
        <p class="tnum mt-2 text-sm text-slate-600">Dilihat {{ $statistik['dilihat'] }} · klaim {{ $statistik['klaim'] }} · dipakai {{ $statistik['pakai'] }} · konversi {{ $statistik['konversi'] === null ? 'belum ada klaim' : $statistik['konversi'] . '%' }} · potongan Rp{{ number_format($statistik['potongan'], 0, ',', '.') }} · omzet Rp{{ number_format($statistik['omzet'], 0, ',', '.') }}</p>
        <p class="mt-1 text-[11px] text-slate-400">Pencatatan mulai {{ $statistik['mulai'] ? $statistik['mulai']->translatedFormat('d M Y H.i') . ' WIB' : 'sejak fitur ini hidup' }}. Masa sebelum itu belum tercatat.</p>
        @if ($riwayat->isNotEmpty())
            <ul class="mt-3 space-y-1.5 text-xs text-slate-500">
                @foreach ($riwayat as $event)
                    <li class="tnum">{{ $event->created_at->translatedFormat('d M Y H.i') }} WIB · {{ $event->jenis_event }}@if ($event->potongan > 0) · potongan Rp{{ number_format($event->potongan, 0, ',', '.') }}@endif</li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
