@extends('layouts.console')
@section('content')
<p class=" text-sm text-slate-500">Buat kode diskon untuk tokomu. Pembeli memakainya saat checkout, potongannya tampil jujur di Detail pesanan.</p>
<form method="POST" action="/kupon" class="mt-4 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
    @csrf
    <label class="block min-w-0 flex-1 basis-40"><span class="text-xs font-medium text-slate-500">Kode kupon</span>
        <input name="kode" required maxlength="30" placeholder="HEMAT10" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm uppercase"></label>
    <label class="block"><span class="text-xs font-medium text-slate-500">Diskon persen</span>
        <input name="persen" required type="number" min="1" max="90" placeholder="10" class="mt-1 block w-28 rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
    <label class="block"><span class="text-xs font-medium text-slate-500">Min. belanja di toko ini (Rp, opsional)</span>
        <input name="min_belanja" type="number" min="0" step="1000" placeholder="0" class="mt-1 block w-44 rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
    <label class="block min-w-0 flex-1 basis-52"><span class="text-xs font-medium text-slate-500">Berlaku sampai (opsional)</span>
        <input name="berlaku_sampai" type="datetime-local" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
    <button class="btn-press rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Buat kupon</button>
</form>
<div class="mt-4 space-y-2">
@forelse ($kupons as $k)
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-2xl border border-slate-200 bg-white p-4">
        <p class="font-display font-bold text-lp-ink">{{ $k->kode }}</p>
        <span class="rounded-md bg-lp-sky/20 px-2 py-0.5 text-xs font-semibold text-lp-deep">Diskon {{ $k->persen }} persen</span>
        <span class="text-xs font-medium {{ $k->berlaku() ? 'text-lp-deep' : 'text-slate-400' }}">{{ $k->kedaluwarsa() ? 'Kedaluwarsa' : ($k->aktif ? 'Aktif' : 'Mati') }}</span>
        <span class="text-xs text-slate-500">{{ $k->syaratTeks() }}</span>
        <form method="POST" action="/kupon/{{ $k->id }}/saklar" class="ml-auto shrink-0">@csrf
            <button class="btn-press rounded-xl border border-lp-primary px-3 py-1.5 text-xs font-semibold text-lp-deep">{{ $k->aktif ? 'Matikan' : 'Aktifkan' }}</button></form>
    </div>
@empty
    <p class="rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500">Belum ada kupon. Buat yang pertama di atas.</p>
@endforelse
</div>
@endsection
