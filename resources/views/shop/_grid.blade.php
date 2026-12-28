{{-- Umpan produk pola marketplace: kartu foto penuh, harga pahlawan, chip keunggulan, terjual dan kota --}}
<div id="katalog" class="mt-5">
    <form method="GET" action="/toko/bandingkan" id="form-bandingkan"></form>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
        <div class="flex min-w-0 flex-1 items-baseline gap-2">
            @if ($q !== '')
                <p class="font-display min-w-0 truncate text-base font-semibold text-lp-ink sm:text-lg">Hasil untuk "{{ $q }}"</p>
            @elseif ($kategori !== 'semua')
                <p class="font-display min-w-0 truncate text-base font-semibold text-lp-ink sm:text-lg">{{ $judulKategori ?? 'Produk' }}</p>
            @else
                <p class="font-display min-w-0 truncate text-base font-semibold text-lp-ink sm:text-lg">{{ $judulUmpan ?? 'Buat kamu' }}</p>
            @endif
            <span class="tnum hidden shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500 min-[430px]:inline-flex">{{ method_exists($products, 'total') ? $products->total() : $products->count() }} produk</span>
        </div>
        <button type="button" id="saklar-bandingkan" aria-pressed="false" title="Klik untuk masuk mode bandingkan, klik lagi untuk keluar" class="btn-press flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-lp-deep shadow-sm transition">
            <span aria-hidden="true">⇄</span><span class="hidden min-[430px]:inline">Mode </span>Bandingkan
            <span id="keadaan-bandingkan" class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-500">Mati</span>
        </button>
        <button form="form-bandingkan" id="tombol-bandingkan" disabled class="btn-press hidden min-h-9 shrink-0 rounded-full bg-lp-primary px-4 py-1.5 text-xs font-semibold text-white disabled:opacity-40">Bandingkan (0/2)</button>
    </div>
    <p id="petunjuk-bandingkan" class="mt-1 hidden text-xs text-slate-400 sm:block">Aktifkan mode untuk memilih dua produk.</p>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6">
        @forelse ($products as $p)
            @include('partials.kartu-produk', ['p' => $p, 'tampilToko' => $tampilToko ?? false])
        @empty
            <div class="col-span-full rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center">
                <p class="font-display font-semibold text-lp-ink">Tidak ada produk yang cocok</p>
                <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Coba kata kunci lain atau kategori Semua. Di LapakPilot kamu juga bisa tanya langsung ke agen toko lewat halaman produk.</p>
                <a href="/" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Lihat semua produk</a>
            </div>
        @endforelse
    </div>
</div>
@if (method_exists($products, 'hasPages') && $products->hasPages())<div class="mt-5">@include('partials.pagination', ['paginator' => $products])</div>@endif
<script>
(function(){function semuaCek(){return [].slice.call(document.querySelectorAll(".cek-bandingkan"))}var b=document.getElementById("tombol-bandingkan"),
s=document.getElementById("saklar-bandingkan"),k=document.getElementById("keadaan-bandingkan"),
p=document.getElementById("petunjuk-bandingkan"),mode=false;
function u(){var c=semuaCek();var ids={};c.forEach(function(x){if(x.checked)ids[x.value]=1});var n=Object.keys(ids).length;b.textContent="Bandingkan ("+n+"/2)";b.disabled=n!==2;
c.forEach(function(x){x.disabled=!x.checked&&n>=2;var l=x.closest(".label-bandingkan");if(!l)return;
var t=l.querySelector(".teks-bandingkan");if(t)t.textContent=x.checked?"Terpilih":"Bandingkan";
l.classList.toggle("terpilih",x.checked);l.style.background="";l.style.color="";
l.style.opacity=x.disabled?".55":"1"})}
function terapkan(){document.querySelectorAll(".label-bandingkan").forEach(function(l){l.style.display=mode?"flex":"none"});
b.classList.toggle("hidden",!mode);s.setAttribute("aria-pressed",mode?"true":"false");
s.classList.toggle("mode-aktif",mode);
k.textContent=mode?"Aktif":"Mati";k.style.background=mode?"rgba(255,255,255,.25)":"#f1f5f9";k.style.color=mode?"#fff":"#64748b";
if(p)p.textContent=mode?"Ketuk pill Bandingkan di pojok dua produk, lalu tekan Bandingkan (n/2).":"Aktifkan mode untuk memilih dua produk.";
if(!mode){semuaCek().forEach(function(x){x.checked=false})}u()}
s.addEventListener("click",function(){mode=!mode;terapkan()});
document.addEventListener("change",function(e){if(e.target.classList&&e.target.classList.contains("cek-bandingkan"))u()});terapkan()})();
</script>
