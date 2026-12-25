@extends('layouts.shop')
@section('content')
@include('partials.tombol-kembali', ['href' => '/toko/akun', 'label' => 'Akun'])
<div class="mx-auto mt-4 max-w-3xl">
    <h1 class="font-display text-2xl font-bold text-lp-ink">Nego Lanjutan</h1>
    <p class="mt-1 text-sm leading-relaxed text-slate-500">Deal gagal atau kedaluwarsa bisa diajukan lanjut dari harga terakhir. Penjual wajib menyetujui dulu, sesudah disetujui chat nego dibuka lagi.</p>
    @if (session('sukses'))<p class="mt-3 rounded-2xl bg-lp-green/15 px-4 py-3 text-sm font-semibold text-lp-deep">{{ session('sukses') }}</p>@endif
    @if (session('gagal'))<p class="mt-3 rounded-2xl bg-lp-bg px-4 py-3 text-sm font-semibold text-lp-deep">{{ session('gagal') }}</p>@endif

    <h2 class="font-display mt-6 font-bold text-lp-ink">Pengajuanmu</h2>
    <div class="mt-3 space-y-3">
    @forelse ($pengajuan as $n)
        <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                @include('partials.avatar-toko', ['toko' => $n->store, 'class' => 'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-lp-sidebar text-base font-bold text-lp-sky'])
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-slate-800">{{ $n->product->name ?? 'Produk' }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $n->store->name ?? 'Toko' }} · harga terakhir <b class="tnum text-lp-deep">Rp{{ number_format($n->harga_terakhir, 0, ',', '.') }}</b></p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ in_array($n->status, ['approved', 'counter'], true) ? 'bg-lp-green/20 text-lp-deep' : (in_array($n->status, ['rejected', 'expired'], true) ? 'bg-slate-100 text-slate-500' : 'bg-lp-sky/25 text-lp-deep') }}">
                    {{ $n->status === 'approved' ? 'Disetujui penjual' : ($n->status === 'counter' ? 'Counter dari penjual' : ($n->status === 'rejected' ? 'Ditolak penjual' : ($n->status === 'expired' ? 'Kedaluwarsa' : 'Menunggu persetujuan penjual'))) }}
                </span>
            </div>
            @if ($n->status === 'counter' && $n->counter_harga)
                <p class="mt-2 text-sm font-semibold text-lp-deep">
                    Tawaran spesial penjual Rp{{ number_format($n->counter_harga, 0, ',', '.') }}
                    @if ($n->counterKupon)
                        dengan kupon {{ $n->counterKupon->kode }} hemat Rp{{ number_format($n->counter_diskon_kupon, 0, ',', '.') }} saat deal terbentuk
                    @endif
                </p>
            @endif
            @if (in_array($n->status, ['approved', 'counter'], true) && $n->berlaku_sampai_at)
                <p class="mt-1 text-xs text-slate-500">Berlaku sampai {{ $n->berlaku_sampai_at->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y H.i') }} WIB, maks {{ $n->maks_ronde }} ronde.</p>
            @endif
            @if ($n->status === 'pending' && $n->batas_keputusan_at)
                <p class="mt-1 text-xs text-slate-500">Penjual memutuskan paling lambat {{ $n->batas_keputusan_at->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y H.i') }} WIB.</p>
            @endif
            <a href="/toko/chat/{{ $n->conversation_id }}" class="btn-press mt-3 inline-flex rounded-full border border-lp-primary px-4 py-2 text-xs font-semibold text-lp-deep">Buka chat nego</a>
        </div>
    @empty
        <p class="rounded-3xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Belum ada pengajuan lanjut nego.</p>
    @endforelse
    </div>

    <h2 class="font-display mt-6 font-bold text-lp-ink">Bisa diajukan lanjut</h2>
    <div class="mt-3 space-y-3">
    @forelse ($kandidat as $k)
        <div class="flex flex-wrap items-center gap-3 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
            @include('partials.avatar-toko', ['toko' => $k['conv']->store, 'class' => 'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-lp-sidebar text-base font-bold text-lp-sky'])
            <div class="min-w-0 flex-1">
                <p class="font-semibold text-slate-800">{{ $k['conv']->product->name }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $k['conv']->store->name }} · harga terakhir <b class="tnum text-lp-deep">Rp{{ number_format($k['harga'], 0, ',', '.') }}</b></p>
            </div>
            <form method="POST" action="/toko/nego-lanjutan/{{ $k['conv']->id }}/ajukan">@csrf
                <button class="btn-press rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Ajukan lanjut nego</button>
            </form>
        </div>
    @empty
        <p class="rounded-3xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Tidak ada riwayat nego yang bisa dilanjutkan saat ini. Nego dulu dari halaman produk, lalu kembali ke menu ini bila dealnya gagal atau kedaluwarsa.</p>
    @endforelse
    </div>
</div>
@endsection
