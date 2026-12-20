@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl">
    <p class="flex items-center gap-2 font-display text-xl font-semibold text-lp-ink">@include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'h-9 w-9'])Kupon Promo</p>
    <p class="mt-1 text-sm text-slate-500">Kupon aktif dari toko di LapakPilot. Pilih kuponnya, potongan dihitung server saat checkout untuk barang dari toko pemilik kupon.</p>
    @if ($kupon->isEmpty())
        <p class="mt-4 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500">Belum ada kupon promo aktif dari toko mana pun.</p>
    @else
        <div class="mt-4 space-y-3">
            @foreach ($kupon as $k)
                @php $dipakai = ($kuponDipakai ?? '') === $k->kode; @endphp
                <div class="flex items-center gap-3 rounded-2xl border border-dashed {{ $dipakai ? 'border-lp-green bg-lp-green/10 ring-1 ring-lp-green/50' : 'border-lp-sky bg-white' }} p-4">
                    @include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'h-11 w-11 shrink-0'])
                    <div class="min-w-0 flex-1">
                        <p class="font-display font-bold tracking-wide text-lp-ink">{{ $k->kode }}</p>
                        <p class="text-xs text-slate-500">{{ $k->store->name ?? 'Toko' }} · potongan {{ $k->persen }}% saat checkout</p>
                        @if ($dipakai)
                            <p class="mt-0.5 text-xs font-semibold text-lp-deep">Sedang dipakai untuk checkout berikutnya.</p>
                        @endif
                    </div>
                    @auth
                        @if ($dipakai)
                            <span class="shrink-0 rounded-full bg-lp-green/20 px-2.5 py-1 text-[11px] font-bold text-lp-deep ring-1 ring-lp-green/50">Terpakai</span>
                            <form method="POST" action="/toko/kupon/lepas" class="shrink-0">
                                @csrf
                                <button class="btn-press rounded-full border border-lp-deep/30 bg-white px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Lepas</button>
                            </form>
                        @else
                            <form method="POST" action="/toko/kupon/pakai" class="shrink-0">
                                @csrf
                                <input type="hidden" name="kode" value="{{ $k->kode }}">
                                <button class="btn-press rounded-full bg-lp-primary px-3.5 py-1.5 text-xs font-semibold text-white">Pakai</button>
                            </form>
                        @endif
                    @else
                        <span class="shrink-0 rounded-full bg-lp-green/15 px-2.5 py-1 text-[11px] font-bold text-lp-deep ring-1 ring-lp-green/40">Aktif</span>
                    @endauth
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
