{{-- Umpan produk pola marketplace: kartu foto penuh, harga pahlawan, chip keunggulan, terjual dan kota --}}
<div id="katalog" class="mt-5">
    <form method="GET" action="/toko/bandingkan" id="form-bandingkan"></form>
    <div class="mb-1 flex items-center gap-2">
        <p class="text-xs text-slate-400">Ketuk pill <b>Bandingkan</b> di pojok dua produk untuk membandingkan harga, rating, stok, dan ongkir.</p>
        <button form="form-bandingkan" id="tombol-bandingkan" disabled class="btn-press ml-auto shrink-0 rounded-full bg-lp-primary px-4 py-1.5 text-xs font-semibold text-white disabled:opacity-40">Bandingkan (0/2)</button>
    </div>
    <div class="flex items-baseline gap-2">
        @if ($q !== '')
            <p class="font-display text-base font-semibold text-lp-ink">Hasil untuk "{{ $q }}"</p>
        @elseif ($kategori !== 'semua')
            <p class="font-display text-base font-semibold text-lp-ink">{{ $judulKategori ?? 'Produk' }}</p>
        @else
            <p class="font-display text-base font-semibold text-lp-ink">{{ $judulUmpan ?? 'Buat kamu' }}</p>
        @endif
        <span class="tnum text-xs text-slate-400">{{ $products->count() }} produk</span>
    </div>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6">
        @forelse ($products as $p)
            @include('partials.kartu-produk', ['p' => $p])
        @empty
            <div class="col-span-full rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center">
                <p class="font-display font-semibold text-lp-ink">Tidak ada produk yang cocok</p>
                <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Coba kata kunci lain atau kategori Semua. Di LapakPilot kamu juga bisa tanya langsung ke agen toko lewat halaman produk.</p>
                <a href="/" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Lihat semua produk</a>
            </div>
        @endforelse
    </div>
</div>
<script>
(function(){var c=document.querySelectorAll(".cek-bandingkan"),b=document.getElementById("tombol-bandingkan");function u(){var n=[].filter.call(c,function(x){return x.checked}).length;b.textContent="Bandingkan ("+n+"/2)";b.disabled=n!==2;c.forEach(function(x){x.disabled=!x.checked&&n>=2;var l=x.closest(".label-bandingkan");if(!l)return;var t=l.querySelector(".teks-bandingkan");if(t)t.textContent=x.checked?"Terpilih":"Bandingkan";l.style.background=x.checked?"#1D4ED8":"rgba(255,255,255,.95)";l.style.color=x.checked?"#fff":"#1E40AF";l.style.opacity=x.disabled?".55":"1";l.title=x.checked?"Terpilih untuk dibandingkan, ketuk lagi untuk membatalkan":"Ketuk untuk membandingkan produk ini dengan produk lain"})}c.forEach(function(x){x.addEventListener("change",u)});u()})();
</script>
