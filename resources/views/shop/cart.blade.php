@extends('layouts.shop')
@section('content')
<p class="font-display text-xl font-bold text-lp-ink">Keranjang</p>
@if ($items === [])
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white px-4 py-10 text-center">
        <svg class="mx-auto h-14 w-14 text-lp-sky" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.4 11.2a1.5 1.5 0 001.5 1.2h7.9a1.5 1.5 0 001.5-1.2L20 8H6"/><circle cx="9.5" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/></svg>
        <p class="font-display mt-3 font-semibold text-lp-ink">Keranjangmu masih kosong</p>
        <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Lihat produk di Beranda, atau nego dulu lewat Chat Nara untuk harga spesial.</p>
        <a href="/" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Lihat produk</a>
    </div>
@else
    <form method="POST" action="/toko/keranjang-pilih" id="form-pilih" class="hidden">@csrf</form>
    {{-- From Uiverse.io by elijahgummer - https://uiverse.io/elijahgummer/friendly-wombat-2 | MIT License, Copyright (c) Farrel Putra --}}
    <label class="mt-4 inline-flex cursor-pointer items-center gap-2.5 rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold leading-none text-slate-700 shadow-sm">
        <span class="lp-check"><input type="checkbox" id="pilih-semua" form="form-pilih" aria-label="Pilih semua untuk dibeli" {{ collect($items)->every(fn ($it) => $it['dipilih']) ? 'checked' : '' }}><span class="lp-check-mark" aria-hidden="true"></span></span>
        Pilih semua untuk dibeli
    </label>
    <noscript><button form="form-pilih" class="btn-press ml-2 rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Simpan pilihan</button></noscript>
    <div class="mt-3 space-y-3">
        @foreach (collect($items)->groupBy(fn ($it) => $it['product']->store_id) as $grupToko)
            @php $tokoGrup = $grupToko->first()['product']->store; @endphp
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <a href="/toko/{{ $tokoGrup->slug }}" class="flex items-center gap-2">
                    @include('partials.avatar-toko', ['toko' => $tokoGrup, 'class' => 'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-lp-sidebar text-[11px] font-bold text-lp-sky'])
                    <span class="text-sm font-semibold text-lp-ink">{{ $tokoGrup->name }}</span>
                    <span class="text-xs text-slate-400">{{ $tokoGrup->city }}</span>
                </a>
                <p class="mt-1 text-[11px] text-slate-400">Checkout dan ongkir dihitung per toko.</p>
                <div class="mt-3 divide-y divide-slate-100">
                @foreach ($grupToko as $it)
                    <div class="flex items-center gap-3 py-4 first:pt-1 last:pb-1 sm:gap-4">
                        <label class="lp-check"><input type="checkbox" form="form-pilih" name="pilih[]" value="{{ $it['product']->id }}" data-pilih data-total="{{ $it['total'] }}" {{ $it['dipilih'] ? 'checked' : '' }} aria-label="Pilih {{ $it['product']->name }} untuk dibeli"><span class="lp-check-mark" aria-hidden="true"></span></label>
                        <a href="/toko/produk/{{ $it['product']->id }}" aria-label="Lihat produk {{ $it['product']->name }}" class="shrink-0 rounded-2xl transition hover:opacity-85 focus:outline-none focus:ring-2 focus:ring-lp-sky focus:ring-offset-2">
                        @if ($it['product']->image && \App\Support\MediaProduk::tampil($it['product']->image))
                            <img src="{{ $it['product']->image }}" alt="{{ $it['product']->name }}" style="width:72px;height:72px" class="rounded-2xl object-cover">
                        @else
                            <div style="width:72px;height:72px" class="flex items-center justify-center rounded-2xl bg-lp-bg text-xl font-bold text-lp-deep">{{ substr($it['product']->name, 0, 1) }}</div>
                        @endif
                        </a>
                        <div class="min-w-0 flex-1">
                            <a href="/toko/produk/{{ $it['product']->id }}" class="block rounded-xl transition hover:text-lp-deep focus:outline-none focus:ring-2 focus:ring-lp-sky focus:ring-offset-2">
                            <p class="line-clamp-2 text-sm leading-snug text-slate-800">{{ $it['product']->name }}</p>
                            <p class="tnum font-display mt-1 text-[15px] font-bold text-lp-ink">Rp{{ number_format($it['total'], 0, ',', '.') }}</p>
                            <p class="tnum text-[11px] text-slate-400">Rp{{ number_format($it['product']->price, 0, ',', '.') }}/pcs · stok {{ $it['product']->stock }}</p>
                            </a>
                            <div class="mt-2.5 flex flex-wrap items-center gap-2 sm:gap-3"><span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-lp-bg p-1">
                                <form method="POST" action="/toko/keranjang-ubah">@csrf
                                    <input type="hidden" name="product_id" value="{{ $it['product']->id }}"><input type="hidden" name="aksi" value="hapus">
                                    <button class="btn-press rounded-full px-3 py-1.5 text-xs font-semibold text-slate-500">Hapus</button>
                                </form>
                                @if ($it['product']->negotiable)
                                    <a href="/toko/produk/{{ $it['product']->id }}#nego" class="btn-press rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-lp-deep shadow-sm">Nego dulu</a>
                                @endif
                                </span>
                                <span class="ml-auto flex items-center rounded-full border border-slate-300">
                                    <form method="POST" action="/toko/keranjang-ubah">@csrf
                                        <input type="hidden" name="product_id" value="{{ $it['product']->id }}"><input type="hidden" name="aksi" value="kurang">
                                        <button class="flex h-8 w-8 items-center justify-center font-semibold text-slate-600" aria-label="Kurangi {{ $it['product']->name }}">−</button>
                                    </form>
                                    <span class="tnum w-7 text-center text-sm font-semibold">{{ $it['qty'] }}</span>
                                    <form method="POST" action="/toko/keranjang-ubah">@csrf
                                        <input type="hidden" name="product_id" value="{{ $it['product']->id }}"><input type="hidden" name="aksi" value="tambah">
                                        <button class="flex h-8 w-8 items-center justify-center font-semibold text-lp-deep" aria-label="Tambah {{ $it['product']->name }}">+</button>
                                    </form>
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
                </div>
            </div>
        @endforeach
    </div>
    <p class="mt-3 text-center text-xs text-slate-400">Mau harga lebih murah? Nego dulu lewat Chat Nara di halaman produk, harga deal langsung jadi pesanan.</p>
    <div class="h-24 md:h-16" aria-hidden="true"></div>
    {{-- Bilah total lengket pola keranjang marketplace --}}
    <div class="bar-aksi-bawah fixed left-1/2 z-10 flex w-full max-w-md md:max-w-3xl lg:max-w-6xl xl:max-w-[1400px] -translate-x-1/2 items-center gap-3 border-t border-slate-200 bg-white px-4 py-3">
        <div class="leading-tight">
            <p class="text-[11px] text-slate-400">Subtotal <span id="jumlah-dipilih">{{ collect($items)->where('dipilih', true)->count() }}</span> barang dipilih, belum ongkir</p>
            <p id="subtotal-dipilih" class="tnum font-display text-base font-bold text-lp-ink">Rp{{ number_format($subtotal, 0, ',', '.') }}</p>
        </div>
        <a href="/toko/checkout" id="tombol-checkout-keranjang" class="btn-press ml-auto rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-8 py-3 text-sm font-semibold text-white">Checkout</a>
    </div>
@endif
<script>
(function () {
    var kotak = document.querySelectorAll('[data-pilih]');
    var semua = document.getElementById('pilih-semua');
    function hitung() {
        var total = 0, jumlah = 0;
        kotak.forEach(function (k) { if (k.checked) { total += parseInt(k.dataset.total, 10); jumlah++; } });
        document.getElementById('subtotal-dipilih').textContent = 'Rp' + total.toLocaleString('id-ID');
        document.getElementById('jumlah-dipilih').textContent = jumlah;
        if (semua) semua.checked = jumlah === kotak.length && jumlah > 0;
        var co = document.getElementById('tombol-checkout-keranjang');
        if (co) { co.style.opacity = jumlah ? '' : '.45'; co.style.pointerEvents = jumlah ? '' : 'none'; co.setAttribute('aria-disabled', jumlah ? 'false' : 'true'); }
    }
    kotak.forEach(function (k) { k.addEventListener('change', function () { hitung(); document.getElementById('form-pilih').submit(); }); });
    if (semua) semua.addEventListener('change', function () {
        kotak.forEach(function (k) { k.checked = semua.checked; });
        hitung(); document.getElementById('form-pilih').submit();
    });
    hitung();
})();
</script>
@endsection
