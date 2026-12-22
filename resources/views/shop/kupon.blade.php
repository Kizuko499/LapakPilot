@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl">
    <p class="flex items-center gap-2 font-display text-xl font-semibold text-lp-ink">@include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'h-9 w-9'])Kupon Promo</p>
    <p class="mt-1 text-sm text-slate-500">Kupon aktif dari toko di LapakPilot. Pilih kuponnya, potongan dihitung server saat checkout untuk barang dari toko pemilik kupon.</p>

    {{-- Redeem kode kupon manual --}}
    <div class="mt-4 rounded-3xl border border-slate-200 bg-white p-4">
        <p class="font-display font-bold text-lp-ink">Punya kode kupon?</p>
        <p class="mt-1 text-xs leading-relaxed text-slate-500">Masukkan kodenya, server memeriksa toko, jenis potongan, masa berlaku, target, kuota, dan syarat belanjanya.</p>
        @auth
        <form method="POST" action="/toko/kupon/redeem" class="mt-3 flex gap-2">
            @csrf
            <input type="hidden" name="asal" value="kupon">
            <label class="min-w-0 flex-1">
                <span class="sr-only">Kode kupon</span>
                <input name="kode" value="{{ old('kode', $kodeDariTautan ?? '') }}" required maxlength="30" autocomplete="off" placeholder="Kode kupon, misalnya HEMAT10" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase">
            </label>
            <button class="btn-press shrink-0 rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Redeem</button>
        </form>
        @else
        <a href="/toko/masuk" class="btn-press mt-3 inline-flex rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Masuk untuk redeem kupon</a>
        @endauth
        @if (! empty($kuponTerpakai))
        <div class="mt-3 flex items-center gap-3 rounded-xl border border-lp-green/50 bg-lp-green/10 px-3.5 py-3">
            <p class="min-w-0 flex-1 text-sm text-lp-ink">Kupon <b>{{ $kuponTerpakai->kode }}</b> sedang dipakai · {{ $kuponTerpakai->store->name }} · {{ $kuponTerpakai->jenisLabel() }}<span class="block text-xs text-slate-500">{{ $kuponTerpakai->syaratTeks() }}</span></p>
            <form method="POST" action="/toko/kupon/lepas" class="shrink-0">@csrf
                <button class="btn-press rounded-full border border-lp-deep/30 bg-white px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Lepas</button>
            </form>
        </div>
        @endif
    </div>
    @auth
    <div class="mt-4 rounded-3xl border border-lp-sky bg-lp-sky/10 p-4">
        <p class="font-display font-bold text-lp-ink">Poin Hemat Nego: <span class="tnum">{{ $poin['saldo'] ?? 0 }} poin</span></p>
        <p class="mt-1 text-xs leading-relaxed text-slate-600">Poin hanya lahir dari pesanan selesai yang memakai kupon toko peserta, 1 poin per Rp10.000 hemat. Tukar {{ \App\Support\PoinHemat::POIN_TUKAR }} poin untuk memilih kupon aktif yang sudah dibuat toko peserta, bukan diskon baru dari sistem.</p>
        <p class="tnum mt-1 text-xs text-slate-500">Diperoleh {{ $poin['diperoleh'] ?? 0 }} · sudah ditukar {{ $poin['ditukar'] ?? 0 }} · pesanan berkupon selesai {{ $poin['pesananKupon'] ?? 0 }}</p>
        @if (($poin['kuponPeserta'] ?? collect())->isNotEmpty())
        <div class="mt-3 space-y-2">
            @foreach ($poin['kuponPeserta'] as $kp)
            <form method="POST" action="/toko/poin/tukar" class="flex items-center gap-3 rounded-2xl bg-white p-3">@csrf
                <input type="hidden" name="kupon_id" value="{{ $kp->id }}">
                <span class="min-w-0 flex-1 text-sm"><b>{{ $kp->kode }}</b> <span class="text-slate-500">· {{ $kp->store->name }} · {{ $kp->jenisLabel() }}</span></span>
                <button @disabled(($poin['saldo'] ?? 0) < \App\Support\PoinHemat::POIN_TUKAR) class="btn-press shrink-0 rounded-full bg-lp-primary px-3.5 py-1.5 text-xs font-semibold text-white disabled:opacity-40">Tukar {{ \App\Support\PoinHemat::POIN_TUKAR }} poin</button>
            </form>
            @endforeach
        </div>
        @else
        <p class="mt-2 text-xs font-medium text-lp-deep">Belum ada kupon aktif toko peserta, poinmu tetap tersimpan.</p>
        @endif
    </div>
    @endauth
    @if ($kupon->isEmpty())
        <p class="mt-4 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500">Belum ada kupon promo aktif dari toko mana pun.</p>
    @else
        <div class="mt-4 space-y-3">
            @foreach ($kupon as $k)
                @php $dipakai = ! empty($kuponTerpakai) && $kuponTerpakai->id === $k->id; @endphp
                <div class="flex items-center gap-3 rounded-2xl border border-dashed {{ $dipakai ? 'border-lp-green bg-lp-green/10 ring-1 ring-lp-green/50' : 'border-lp-sky bg-white' }} p-4">
                    @include('partials.ikon-pengaturan', ['nama' => 'kupon', 'class' => 'h-11 w-11 shrink-0'])
                    <div class="min-w-0 flex-1">
                        <p class="font-display font-bold tracking-wide text-lp-ink">{{ $k->kode }}</p>
                        <p class="text-xs text-slate-500">{{ $k->store->name ?? 'Toko' }} · {{ $k->jenisLabel() }} saat checkout · {{ $k->syaratTeks() }}</p>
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
                                <input type="hidden" name="kode" value="{{ $k->kode }}"><input type="hidden" name="kupon_id" value="{{ $k->id }}">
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
