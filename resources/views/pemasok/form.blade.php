@extends('layouts.console')
@section('content')
@include('partials.subtab-nara')
<div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    @include('partials.tombol-kembali', ['href' => '/pengaturan-nara?tab=pemasok', 'label' => 'Pemasok'])
    <p class="mt-3 font-semibold text-lp-deep">{{ $supplier->exists ? 'Ubah ' . $supplier->name : 'Pemasok baru' }}</p>
    <form method="POST" action="{{ $supplier->exists ? '/pemasok/' . $supplier->id : '/pemasok' }}" class="mt-4 space-y-4">
        @csrf
        @if ($supplier->exists) @method('PUT') @endif
        <label class="block">
            <span class="text-sm font-medium">Nama pemasok</span>
            <input name="name" required value="{{ old('name', $supplier->name) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">Khusus produk (kosongkan untuk semua produk)</span>
            <select name="product_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Semua produk</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}" @selected(old('product_id', $supplier->product_id) == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="grid grid-cols-3 gap-4">
            <label class="block">
                <span class="text-sm font-medium">Harga satuan (Rp)</span>
                <input type="number" name="unit_price" required min="0" step="500" value="{{ old('unit_price', $supplier->unit_price) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block">
                <span class="text-sm font-medium">MOQ (pcs)</span>
                <input type="number" name="moq" required min="1" value="{{ old('moq', $supplier->moq) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block">
                <span class="text-sm font-medium">Waktu kirim (hari)</span>
                <input type="number" name="lead_days" required min="0" value="{{ old('lead_days', $supplier->lead_days) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
        </div>
        @if ($errors->any())
            <p class="rounded-lg bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">{{ $errors->first() }}</p>
        @endif
        <div class="flex gap-2">
            <button class="btn-press rounded-lg bg-lp-primary px-5 py-2.5 font-semibold text-white hover:bg-lp-deep">Simpan</button>
            <a href="/pengaturan-nara?tab=pemasok" class="rounded-lg border border-slate-300 px-5 py-2.5 font-medium">Batal</a>
        </div>
    </form>
</div>
@endsection
