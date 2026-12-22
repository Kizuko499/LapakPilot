@extends('layouts.console')
@section('content')
<div class="lp-form-produk rounded-2xl bg-white p-4 shadow-sm sm:p-6">
    <p class="font-display text-lg font-semibold text-lp-deep">{{ $product->exists ? 'Ubah ' . $product->name : 'Tambah produk' }}</p>
    <p class="mt-1 text-sm text-slate-500">Harga modal dan harga lantai hanya tampil di konsol penjual. Panduan dan info penting tampil sebagai tab di halaman produk bila diaktifkan.</p>
    @if ($product->archived_at)
        <p class="mt-2 rounded-lg bg-lp-bg px-3 py-2 text-sm font-medium text-lp-deep">Produk ini sedang di arsip. Pulihkan dari katalog saringan Arsip agar tampil lagi ke pembeli.</p>
    @endif
    <form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? '/katalog/' . $product->id : '/katalog' }}" class="mt-4 space-y-4">
        @csrf
        @if ($product->exists) @method('PUT') @endif
        <label class="block">
            <span class="text-sm font-medium">Nama produk</span>
            <input name="name" required value="{{ old('name', $product->name) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">Kategori</span>
            <input name="category" list="daftar-kategori-form" value="{{ old('category', $product->category) }}" placeholder="Pilih atau tulis kategori baru" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            <datalist id="daftar-kategori-form">
                @foreach ($daftarKategori ?? [] as $kat)<option value="{{ $kat }}"></option>@endforeach
            </datalist>
        </label>
        <label class="block">
            <span class="text-sm font-medium">Deskripsi (sumber jawaban agen: bahan, ukuran, warna)</span>
            <textarea name="description" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('description', $product->description) }}</textarea>
        </label>
        @include('katalog._media-form')
        <div class="space-y-3 rounded-xl border border-slate-200 p-4">
            <label class="lp-panduan-baris">
                <span class="text-sm font-medium">Tambahkan Panduan <span class="block text-xs font-normal text-slate-400">Tab Panduan di halaman produk, misalnya cara pakai atau panduan ukuran. Mati berarti tab tidak tampil.</span></span>
                <input type="checkbox" name="pakai_panduan" value="1" data-saklar="panduan" @checked(old('pakai_panduan', filled($product->panduan))) class="h-5 w-5 shrink-0 rounded accent-lp-primary">
            </label>
            <textarea name="panduan" data-isi="panduan" rows="4" placeholder="Tulis panduan produk ini..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('panduan', $product->panduan) }}</textarea>
            <label class="lp-panduan-baris border-t border-slate-100 pt-3">
                <span class="text-sm font-medium">Tambahkan Info Penting <span class="block text-xs font-normal text-slate-400">Tab Info Penting, misalnya syarat garansi, ongkir, atau bonus. Mati berarti tab tidak tampil.</span></span>
                <input type="checkbox" name="pakai_info" value="1" data-saklar="info" @checked(old('pakai_info', filled($product->info_penting))) class="h-5 w-5 shrink-0 rounded accent-lp-primary">
            </label>
            <textarea name="info_penting" data-isi="info" rows="4" placeholder="Tulis info penting produk ini..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('info_penting', $product->info_penting) }}</textarea>
        </div>
        <script>
        document.querySelectorAll('[data-saklar]').forEach(function (saklar) {
            var isi = document.querySelector('[data-isi="' + saklar.dataset.saklar + '"]');
            function segar() { isi.classList.toggle('hidden', !saklar.checked); }
            saklar.addEventListener('change', segar); segar();
        });
        </script>
        <div class="lp-form-harga">
            <label class="block">
                <span class="lp-label-form">Harga jual (Rp)</span>
                <input type="number" name="price" required min="1000" step="500" value="{{ old('price', $product->price) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block">
                <span class="lp-label-form">Harga modal (Rp, untuk Audit Margin)</span>
                <input type="number" name="cost_price" min="0" step="500" value="{{ old('cost_price', $product->cost_price) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block">
                <span class="lp-label-form">Stok</span>
                <input type="number" name="stock" required min="0" value="{{ old('stock', $product->stock) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block">
                <span class="lp-label-form">Harga lantai (Rp, hanya konsol penjual)</span>
                <input type="number" name="floor_price" min="0" step="500" value="{{ old('floor_price', $product->floor_price) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="lp-cek-produk">
                <input type="checkbox" name="negotiable" value="1" @checked(old('negotiable', $product->negotiable))>
                <span>Bisa dinego sampai harga lantai</span>
            </label>
            <label class="lp-cek-produk">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true))>
                <span>Produk aktif di etalase</span>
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
        <div class="lp-form-aksi">
            <button class="btn-press bg-lp-primary px-5 text-white hover:bg-lp-deep">Simpan produk</button>
            <a href="/katalog" class="border border-slate-300 px-5 text-lp-deep">Batal</a>
        </div>
    </form>
</div>
@endsection
