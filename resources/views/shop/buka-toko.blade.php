@extends('layouts.shop')
@section('content')
<div class="mx-auto grid w-full max-w-4xl items-center gap-8 pt-6 md:pt-12 lg:grid-cols-2">
    <div class="hidden text-center lg:block">
        @include('partials.ilustrasi-penjual')
        <p class="font-display mt-5 text-xl font-bold text-lp-ink">Buka Toko, Agen yang Menjaga</p>
        <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-slate-500">Tokomu langsung punya agen AI yang bernegosiasi di dalam pagar hargamu, bahkan saat kamu tidur.</p>
    </div>
    <div class="mx-auto w-full max-w-md rounded-3xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
<p class="font-display text-lg font-semibold text-lp-ink">Buka Toko</p>
<p class="mt-1 text-sm text-slate-500">Halo {{ auth()->user()->name }}, satu langkah lagi jadi penjual. Tokomu langsung dibuatkan Nara dengan Pagar Nara bawaan yang aman.</p>
@if ($errors->any())
    <div class="mt-3 rounded-lg border border-lp-deep/40 bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep" role="alert">{{ $errors->first() }}</div>
@endif
<form method="POST" action="/buka-toko" class="mt-4 space-y-3">
    @csrf
    <label class="block">
        <span class="text-sm font-medium text-lp-ink">Nama toko</span>
        <input name="store_name" required value="{{ old('store_name') }}" placeholder="Misalnya: Toko Ayu" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
    </label>
    <div class="grid grid-cols-2 gap-3">
        <label class="block">
            <span class="text-sm font-medium text-lp-ink">Kota</span>
            <input name="city" required value="{{ old('city', auth()->user()->city) }}" placeholder="Misalnya: Semarang" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
        </label>
        <label class="block">
            <span class="text-sm font-medium text-lp-ink">Kategori</span>
            <select name="category" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                @foreach (['Fashion', 'Kuliner', 'Elektronik', 'Olahraga', 'Rumah Tangga', 'Kecantikan', 'Lainnya'] as $kat)
                    <option value="{{ $kat }}" {{ old('category') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <div class="grid grid-cols-2 gap-3">
        <label class="block">
            <span class="text-sm font-medium text-lp-ink">Ongkir dalam kota (Rp)</span>
            <input type="number" name="shipping_local_fee" min="0" value="{{ old('shipping_local_fee', 10000) }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
        </label>
        <label class="block">
            <span class="text-sm font-medium text-lp-ink">Ongkir luar kota (Rp)</span>
            <input type="number" name="shipping_outside_fee" min="0" value="{{ old('shipping_outside_fee', 20000) }}" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
        </label>
    </div>
    <button class="btn-press w-full rounded-lg bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2.5 font-semibold text-white hover:bg-lp-deep">Buka Tokoku</button>
</form>
<p class="mt-3 text-xs text-slate-400">Sesudah toko dibuka, akunmu menjadi akun Penjual dan kamu langsung diarahkan ke Konsol. Harga lantai dan aturan Nara bisa diubah kapan pun di Pengaturan Nara.</p>
    </div>
</div>
@endsection
