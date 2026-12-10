@extends('layouts.console')
@section('content')
<div class="max-w-2xl rounded-xl bg-white p-6 shadow-sm">
    <p class="font-semibold text-lp-deep">{{ $product->exists ? 'Ubah ' . $product->name : 'Produk baru' }}</p>
    <form method="POST" action="{{ $product->exists ? '/katalog/' . $product->id : '/katalog' }}" class="mt-4 space-y-4">
        @csrf
        @if ($product->exists) @method('PUT') @endif
        <label class="block">
            <span class="text-sm font-medium">Nama produk</span>
            <input name="name" required value="{{ old('name', $product->name) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">Deskripsi (sumber jawaban agen: bahan, ukuran, warna)</span>
            <textarea name="description" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('description', $product->description) }}</textarea>
        </label>
        <div class="grid grid-cols-2 gap-4">
            <label class="block">
                <span class="text-sm font-medium">Harga jual (Rp)</span>
                <input type="number" name="price" required min="1000" step="500" value="{{ old('price', $product->price) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block">
                <span class="text-sm font-medium">Harga modal (Rp, untuk Audit Margin)</span>
                <input type="number" name="cost_price" min="0" step="500" value="{{ old('cost_price', $product->cost_price) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block">
                <span class="text-sm font-medium">Stok</span>
                <input type="number" name="stock" required min="0" value="{{ old('stock', $product->stock) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block">
                <span class="text-sm font-medium">Harga lantai (Rp, kosongkan untuk harga pas)</span>
                <input type="number" name="floor_price" min="0" step="500" value="{{ old('floor_price', $product->floor_price) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="flex items-center gap-2 pt-7 text-sm">
                <input type="checkbox" name="negotiable" value="1" @checked(old('negotiable', $product->negotiable)) class="h-4 w-4 rounded">
                Bisa dinego sampai harga lantai
            </label>
        </div>
        @if ($errors->any())
            <div class="rounded-lg bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">
                <p class="font-semibold">Periksa lagi isian ini:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif
        <div class="flex gap-2">
            <button class="btn-press rounded-lg bg-lp-primary px-5 py-2.5 font-semibold text-white hover:bg-lp-deep">Simpan</button>
            <a href="/katalog" class="rounded-lg border border-slate-300 px-5 py-2.5 font-medium">Batal</a>
        </div>
    </form>
</div>
@endsection
