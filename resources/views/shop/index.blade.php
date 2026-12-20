@extends('layouts.shop')
@section('content')
@php
    $kategoriIkon = [
        ['semua', 'Semua', 'kategori', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
        ['nego', 'Bisa Nego', 'nego', 'M8 12h.01M12 12h.01M16 12h.01M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z'],
        ['pas', 'Harga Pas', 'nego', 'M7 7h.01M7 3h5c.5 0 1 .2 1.4.6l7 7a2 2 0 010 2.8l-5 5a2 2 0 01-2.8 0l-7-7A2 2 0 013 10V5c0-1.1.9-2 2-2h2z'],
        ['menipis', 'Stok Menipis', 'keamanan', 'M12 3L2 20h20L12 3zM12 10v4M12 17.5h.01'],
        ['laris', 'Terlaris', 'asisten', 'M13 2L4.5 13.5H11L9.5 22 19 10h-6.5L13 2z'],
    ];
@endphp
<style>@media (max-width:767px){#bar-kategori{display:none!important}}</style>
{{-- Bilah pencarian, pola beranda marketplace --}}
<div class="relative">
<form method="GET" action="/" class="kotak-cari flex w-full min-w-0 items-center gap-1 rounded-full border border-slate-200 bg-white p-1 shadow-sm shadow-slate-100 transition">
    <label class="flex min-w-0 flex-1 items-center gap-1.5 pl-1">
        @include('partials.ikon-menu', ['nama' => 'cari', 'class' => 'h-9 w-9 shrink-0'])
        <input id="cari-beranda" name="q" value="{{ $q }}" autocomplete="off" placeholder="Cari produk atau toko..." class="min-w-0 flex-1 bg-transparent py-2 text-sm outline-none placeholder:text-slate-400">
    </label>
    <button type="button" id="cari-suara" class="btn-press flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep" aria-label="Cari dengan suara" title="Cari dengan suara">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
    </button>
    <label class="btn-press flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-full bg-lp-sky/20 text-lp-deep" aria-label="Cari dengan foto" title="Cari dengan foto">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
        <input id="cari-foto" type="file" accept="image/*" capture="environment" class="sr-only">
    </label>
    <button class="btn-press shrink-0 rounded-full bg-lp-primary px-5 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Cari</button>
</form>
<p id="kabar-cari" class="mt-1.5 hidden px-2 text-[11px] font-medium text-lp-deep" role="status"></p>
<script>
(function(){
var input=document.getElementById('cari-beranda'),kabar=document.getElementById('kabar-cari');
function info(t){kabar.textContent=t;kabar.classList.remove('hidden')}
document.getElementById('cari-suara').addEventListener('click',function(){
    var SR=window.SpeechRecognition||window.webkitSpeechRecognition;
    if(!SR){info('Pencarian suara belum didukung browser ini. Ketik kata carinya ya.');input.focus();return}
    var r=new SR();r.lang='id-ID';r.interimResults=false;
    info('Mendengarkan, sebutkan produk yang kamu cari.');
    r.onresult=function(e){input.value=e.results[0][0].transcript;info('Mencari: '+input.value);input.form.submit()};
    r.onerror=function(){info('Suara tidak terbaca. Coba lagi atau ketik kata carinya.')};
    r.start();
});
document.getElementById('cari-foto').addEventListener('change',function(e){
    var f=e.target.files[0];if(!f)return;
    var nama=f.name.replace(/\.[^.]+$/,'').replace(/[-_]+/g,' ').trim();
    var kataWarna=['putih','hitam','merah','biru','hijau','kuning','cokelat','abu','pink','ungu','oranye','khaki','flanel','kanvas','kulit'];
    function cari(kata,asal){if(!kata){info('Foto belum dikenali. Beri nama berkas berisi nama atau warna produk, atau ketik kata carinya.');return}
        input.value=kata;info('Mencari dari foto ('+asal+'): '+kata);input.form.submit()}
    var dariNama=kataWarna.concat(['sepatu','tas','kemeja','celana','jaket','topi','sandal','dress','hoodie','kaos']).find(function(k){return nama.toLowerCase().includes(k)});
    if(dariNama){cari(nama.length>2?nama:dariNama,'nama berkas');return}
    var img=new Image();
    img.onload=function(){
        try{
            var c=document.createElement('canvas');c.width=24;c.height=24;
            var x=c.getContext('2d');x.drawImage(img,0,0,24,24);
            var d=x.getImageData(0,0,24,24).data,r=0,g=0,b=0,n=0;
            for(var i=0;i<d.length;i+=16){r+=d[i];g+=d[i+1];b+=d[i+2];n++}
            r/=n;g/=n;b/=n;
            var warna=(r>205&&g>205&&b>205)?'putih':(r<55&&g<55&&b<55)?'hitam':(b>r+25&&b>g+15)?'biru':(r>g+45&&r>b+45)?'merah':(g>r+25&&g>b+15)?'hijau':(r>130&&g>90&&b<90)?'cokelat':'';
            cari(warna,'warna dominan foto, bukan pengenalan gambar AI');
        }catch(err){cari('','')}
        URL.revokeObjectURL(img.src);
    };
    img.onerror=function(){cari('','')};
    img.src=URL.createObjectURL(f);
});
})();
</script>
<div class="mt-2.5 flex items-center gap-2 overflow-x-auto pb-0.5 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden md:hidden">
    @include('partials.kategori-menu', ['sheet' => true])
    <a href="/semua-toko" class="flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-sm font-medium whitespace-nowrap text-slate-600 shadow-sm transition hover:border-lp-sky hover:text-lp-deep">@include('partials.ikon-menu', ['nama' => 'buka-toko', 'class' => 'h-6 w-6'])Semua Toko</a>
    <a href="/?kategori=nego#katalog" class="flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border px-3 py-1 text-sm whitespace-nowrap shadow-sm transition {{ $kategori === 'nego' ? 'border-lp-primary bg-lp-sky/15 font-semibold text-lp-deep' : 'border-slate-200 bg-white font-medium text-slate-600 hover:border-lp-sky hover:text-lp-deep' }}">@include('partials.ikon-menu', ['nama' => 'nego', 'class' => 'h-6 w-6'])Bisa Nego</a>
</div>
<div id="saran-cari" class="absolute inset-x-0 top-full z-30 mt-2 hidden overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xl shadow-slate-200/60"></div>
<div class="mt-2 flex items-center gap-1.5 overflow-x-auto whitespace-nowrap pb-1 text-[11px] text-slate-400 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"><span class="shrink-0">Populer:</span>
    @foreach (($kataPopuler ?? collect()) as $kata)<a href="/?q={{ urlencode($kata) }}" class="shrink-0 rounded-full bg-white px-2.5 py-1 font-medium text-lp-deep shadow-sm">{{ $kata }}</a>@endforeach
</div>
</div>
<script>
(function(){var i=document.getElementById('cari-beranda'),b=document.getElementById('saran-cari'),d=@json($saranCari ?? []);
function tampil(){var q=i.value.trim().toLowerCase();if(q.length<2){b.classList.add('hidden');return}
var h=d.filter(function(x){return x.label.toLowerCase().includes(q)}).slice(0,7);
b.innerHTML=h.length?h.map(function(x){return '<a href="'+x.url+'" class="flex items-center gap-3 px-4 py-3 hover:bg-lp-sky/10"><span class="min-w-0 flex-1 truncate text-sm font-medium text-slate-700">'+x.label+'</span><span class="shrink-0 text-[11px] font-semibold text-lp-deep">'+x.jenis+'</span></a>'}).join(''):'<p class="px-4 py-3 text-sm text-slate-500">Tidak ada saran, tekan Cari untuk mencari.</p>';
b.classList.remove('hidden')}
i.addEventListener('input',tampil);i.addEventListener('focus',tampil);
document.addEventListener('click',function(e){if(!b.contains(e.target)&&e.target!==i)b.classList.add('hidden')})})();
</script>
{{-- Hero keunggulan: layar pertama membuktikan ide produk, contoh nego nyata sampai deal --}}
<div class="rise relative mt-3 overflow-hidden rounded-3xl bg-lp-sidebar p-5 text-white lg:grid lg:grid-cols-12 lg:items-center lg:gap-8 lg:p-8">
    <img src="/images/latar-banner-hero.svg" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right">
    <span aria-hidden="true" class="pointer-events-none absolute inset-0 bg-gradient-to-r from-lp-sidebar/70 via-lp-sidebar/25 to-transparent"></span>
    <div class="relative lg:col-span-6">
    <p class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold tracking-[0.14em] text-lp-sky backdrop-blur"><span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>AGEN TOKO 24 JAM</p>
    <p class="font-display mt-3.5 text-2xl font-bold leading-tight text-white lg:text-4xl lg:leading-[1.15]">Tawar langsung, <span class="text-lp-sky">agen toko</span> yang menjawab.</p>
    <p class="mt-2.5 max-w-md text-sm leading-relaxed text-white/75">Setiap toko punya agen AI yang bernegosiasi di dalam pagar harga pemiliknya. Kamu menawar, agen membalas saat itu juga.</p>
    <div class="mt-5 flex flex-wrap items-center gap-2.5">
        <a href="/?kategori=nego#katalog" class="btn-press inline-flex items-center gap-2 rounded-full bg-lp-sky px-6 py-3 text-sm font-bold text-lp-deep shadow-lg shadow-sky-400/25 transition hover:bg-white">Lihat produk yang bisa ditawar</a>
        @auth @if (($hematSaya ?? 0) > 0)
        <p class="inline-flex items-center gap-2.5 rounded-full border border-white/15 bg-white/10 py-1.5 pl-1.5 pr-4 backdrop-blur">
            @include('partials.ikon-menu', ['nama' => 'nego', 'class' => 'h-8 w-8 shrink-0'])
            <span class="leading-tight">
                <span class="block text-[10px] font-bold uppercase tracking-wide text-lp-sky">Hemat negomu</span>
                <b class="tnum font-display block text-sm font-bold text-white">Rp{{ number_format($hematSaya, 0, ',', '.') }}</b>
            </span>
        </p>
        @endif @endauth
    </div>
    </div>
    <div class="relative mt-5 rounded-2xl bg-white p-3 text-slate-800 shadow-lg shadow-black/10 lg:col-span-6 lg:mt-0">
        <div class="flex"><p id="hero-tawar" class="ml-auto max-w-[85%] rounded-2xl rounded-br-sm bg-lp-sky/20 px-3 py-2 text-[13px] text-lp-deep transition-opacity duration-300">Kak, Runner X bisa <b class="tnum">Rp180.000</b>?</p></div>
        <div class="mt-1.5 flex"><p id="hero-agen" class="max-w-[85%] rounded-2xl rounded-bl-sm bg-lp-bg px-3 py-2 text-[13px] transition-opacity duration-300">Belum bisa segitu kak, saya kasih <b class="tnum">Rp215.000</b> ya.</p></div>
        <p id="hero-ketik" class="mt-1.5 hidden text-[11px] font-medium text-slate-400">Agen sedang mengetik…</p>
        <script>
        (function(){if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;
        var adegan=[['Kak, Runner X bisa <b>Rp180.000</b>?','Belum bisa segitu kak, saya kasih <b>Rp215.000</b> ya.'],
        ['Kalau <b>Rp195.000</b> gimana kak?','Sedikit lagi kak, <b>Rp205.000</b> saya lepas.'],
        ['Deal <b>Rp200.000</b> ya kak','Deal kak, pesanan saya buatkan. Harga terkunci 24 jam.']],i=0,
        a=document.getElementById('hero-tawar'),b=document.getElementById('hero-agen'),k=document.getElementById('hero-ketik');
        setInterval(function(){i=(i+1)%adegan.length;a.style.opacity=0;b.style.opacity=0;k.classList.remove('hidden');
        setTimeout(function(){a.innerHTML=adegan[i][0];a.style.opacity=1;
        setTimeout(function(){k.classList.add('hidden');b.innerHTML=adegan[i][1];b.style.opacity=1},700)},350)},4200)})();
        </script>
        <div class="mt-2.5 flex items-center gap-2 border-t border-dashed border-slate-200 pt-2.5 text-[13px]">
            <span>Sepatu Runner X</span>
            <b class="tnum font-display text-lp-sidebar">Rp200.000</b>
            <span class="ml-auto rounded-full bg-lp-green/25 px-2.5 py-0.5 text-[11px] font-bold text-lp-deep">DEAL</span>
        </div>
    </div>
</div>
{{-- Chip keunggulan platform, semuanya benar-benar jalan di produk ini --}}
<div class="mt-3 flex flex-wrap gap-2 text-xs font-medium">
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">COD tersedia</span>
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">Harga turun bertahap saat nego</span>
    <span class="rounded-full bg-white px-3 py-1.5 text-lp-deep shadow-sm">Agen AI di setiap toko</span>
</div>
{{-- Toko pilihan: kartu toko yang bisa digeser, pola strip toko marketplace --}}
<div class="mt-5 flex items-baseline gap-2">
    <p class="font-display text-base font-semibold text-lp-ink">Toko pilihan</p>
    <span class="text-xs text-slate-400">semua dilayani agen AI</span>
    <a href="/semua-toko" class="ml-auto shrink-0 rounded-full bg-lp-sky/15 px-3 py-1.5 text-xs font-semibold text-lp-deep">Lihat semua</a>
</div>
<div class="mt-3 flex snap-x gap-3 overflow-x-auto pb-2 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
    @foreach ($stores as $t)
        <a href="/toko/{{ $t->slug }}" class="flex w-56 shrink-0 snap-start flex-col rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100 kartu-tautan">
            <span class="flex min-w-0 items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-lp-sidebar font-display text-base font-bold text-lp-sky">{{ substr($t->name, 0, 1) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block break-words text-sm font-semibold leading-snug text-lp-ink">{{ $t->name }}</span>
                    <span class="mt-1 block break-words text-[12px] leading-snug text-slate-500">{{ $t->category }} · {{ $t->city }}</span>
                </span>
            </span>
            <span class="tnum mt-3.5 flex flex-wrap gap-1.5 text-[11px] font-medium text-slate-600">
                @if ($t->rating ?? null)<span class="rounded-full bg-slate-50 px-2.5 py-1">★ {{ number_format($t->rating, 1, ',', '.') }}</span>@endif
                <span class="rounded-full bg-slate-50 px-2.5 py-1">{{ $t->jumlah_produk ?? 0 }} produk</span>
            </span>
            <span class="mt-3.5 flex items-center gap-1.5 border-t border-slate-100 pt-3 text-[11px] font-medium text-slate-500"><span class="h-2 w-2 shrink-0 rounded-full bg-lp-green"></span>Agen aktif</span>
        </a>
    @endforeach
</div>
{{-- Baris ikon kategori: di posisi atas tampil besar berikon, toolbar pill ringkas hanya saat scroll menempel di bawah header --}}
<style>
.bar-saringan{transition:padding .25s ease,border-radius .25s ease,margin .25s ease,box-shadow .25s ease}
.bar-saringan .ikon-saringan{transition:width .25s ease,height .25s ease}
.bar-saringan.ringkas{top:57px;margin-left:-1.25rem;margin-right:-1.25rem;justify-content:flex-start;gap:.5rem;overflow-x:auto;border-left:0;border-right:0;border-radius:0;background:var(--lp-bar);padding:.5rem 1.25rem;box-shadow:0 6px 16px -10px rgba(30,64,175,.35);scrollbar-width:none}
.bar-saringan.ringkas::-webkit-scrollbar{display:none}
.bar-saringan.ringkas>a{flex:0 0 auto;flex-direction:row;align-items:center;gap:.375rem;border:1px solid var(--lp-pill-garis);border-radius:999px;background:var(--lp-pill);padding:.45rem .8rem}
.bar-saringan.ringkas>a.saringan-aktif{border-color:#1D4ED8;background:var(--lp-pill-aktif)}
html.gelap .bar-saringan.ringkas>a.saringan-aktif .label-saringan{color:#fff}
html.gelap .bar-saringan.ringkas>a.saringan-aktif .hitung-saringan{background:rgba(255,255,255,.25);color:#fff}
.bar-saringan.ringkas .ikon-saringan{display:none}
.bar-saringan.ringkas .label-saringan{margin-top:0;font-size:12px}
.bar-saringan.ringkas .hitung-saringan{margin-top:0}
.pill-ringkas{display:none}
@media (max-width:767px){.bar-saringan.ringkas .pill-ringkas{display:flex;flex:0 0 auto;align-items:center}}
.bar-saringan.ringkas .pill-ringkas a,.bar-saringan.ringkas .pill-ringkas summary{min-height:44px}
.toolbar-kanan{display:none}
@media (min-width:768px){
.bar-saringan{padding:1rem 2.5rem}
.bar-saringan .ikon-saringan{height:2.75rem;width:2.75rem}
.bar-saringan .label-saringan{font-size:13px}
.bar-saringan.ringkas{top:68px;margin-left:-2rem;margin-right:-2rem;justify-content:flex-start;gap:.5rem;border-left:0;border-right:0;border-radius:0;background:var(--lp-bar);padding:.55rem 2rem;overflow:visible}
.bar-saringan.ringkas>a{flex:0 0 auto;flex-direction:row;align-items:center;gap:.4rem;border:1px solid var(--lp-pill-garis);border-radius:999px;background:var(--lp-pill);padding:.45rem .85rem}
.bar-saringan.ringkas>a.saringan-aktif{border-color:#1D4ED8;background:#1D4ED8}
.bar-saringan.ringkas>a.saringan-aktif .label-saringan{color:#fff}
.bar-saringan.ringkas>a.saringan-aktif .hitung-saringan{background:rgba(255,255,255,.25);color:#fff}
.bar-saringan.ringkas .ikon-saringan{display:flex;height:1.35rem;width:1.35rem}
.bar-saringan.ringkas .ikon-saringan img{height:100%;width:100%;box-shadow:none}
.bar-saringan.ringkas .label-saringan{margin-top:0;font-size:12.5px}
.bar-saringan.ringkas .hitung-saringan{margin-top:0}
.bar-saringan.ringkas .toolbar-kanan{display:flex}
}
@media (prefers-reduced-motion:reduce){.bar-saringan,.bar-saringan .ikon-saringan{transition:none}}
</style>
<div id="penanda-saringan" aria-hidden="true"></div>
<div id="bar-saringan" class="bar-saringan sticky top-[57px] z-10 mt-4 flex justify-around gap-1 rounded-3xl border border-slate-200/80 bg-white px-2 py-2.5 shadow-sm shadow-slate-100 md:top-[68px]">
    <span class="pill-ringkas">@include('partials.kategori-menu', ['sheet' => true])</span>
    <span class="pill-ringkas"><a href="/semua-toko" class="flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-sm font-medium whitespace-nowrap text-slate-600 shadow-sm">@include('partials.ikon-menu', ['nama' => 'buka-toko', 'class' => 'h-6 w-6'])Semua Toko</a></span>
    @foreach ($kategoriIkon as [$kunci, $label, $ikon, $path])
        <a href="/?kategori={{ $kunci }}{{ $q !== '' ? '&q=' . urlencode($q) : '' }}{{ ($urut ?? 'terlaris') !== 'terlaris' ? '&urut=' . $urut : '' }}#katalog" class="group flex min-w-0 flex-1 flex-col items-center rounded-2xl px-0.5 py-1.5 text-center sm:max-w-36 {{ $kategori === $kunci ? 'saringan-aktif bg-lp-sky/15' : '' }}">
            <span class="ikon-saringan relative flex h-10 w-10 items-center justify-center">
                @include('partials.ikon-menu', ['nama' => $ikon, 'class' => 'h-10 w-10 ' . ($kategori === $kunci ? 'ring-2 ring-lp-primary' : 'opacity-80')])
            </span>
            <span class="label-saringan mt-1.5 block max-w-full whitespace-nowrap text-[10px] leading-tight min-[400px]:text-[11px] {{ $kategori === $kunci ? 'font-bold text-lp-deep' : 'font-medium text-slate-600' }}">{{ $label }}</span>
            <span class="hitung-saringan tnum mt-1 rounded-full px-2 py-0.5 text-[10px] font-semibold leading-none {{ $kategori === $kunci ? 'bg-lp-primary text-white' : 'bg-slate-100 text-slate-500' }}">{{ $hitungBar[$kunci] ?? 0 }}</span>
        </a>
    @endforeach
    <span class="toolbar-kanan ml-auto items-center gap-1.5">
        <span class="text-xs font-medium text-slate-400">Urutkan</span>
        @foreach ([['terlaris', 'Terlaris'], ['harga-rendah', 'Harga terendah'], ['rating', 'Rating']] as [$kunciUrut, $labelUrut])
            <a href="/?kategori={{ $kategori }}{{ $q !== '' ? '&q=' . urlencode($q) : '' }}{{ $kunciUrut !== 'terlaris' ? '&urut=' . $kunciUrut : '' }}#katalog" class="rounded-full px-3 py-1.5 text-xs font-semibold whitespace-nowrap {{ ($urut ?? 'terlaris') === $kunciUrut ? 'bg-lp-primary text-white' : 'bg-slate-100 text-slate-600 hover:bg-lp-sky/15 hover:text-lp-deep' }}">{{ $labelUrut }}</a>
        @endforeach
        <span class="tnum ml-1 text-xs whitespace-nowrap text-slate-400">{{ $products->count() }} produk</span>
    </span>
</div>
<div id="ruang-saringan" aria-hidden="true" style="height:0"></div>
<script>
(function(){var bar=document.getElementById('bar-saringan'),penanda=document.getElementById('penanda-saringan'),ruang=document.getElementById('ruang-saringan'),kategori=document.getElementById('bar-kategori'),ringkas=false,tunggu=false,tinggiBesar=0,bingkai=0;
function sesuaikanRuang(){ruang.style.height=Math.max(0,tinggiBesar-bar.offsetHeight)+'px'}
function animasiRuang(){cancelAnimationFrame(bingkai);var mulai=performance.now();
function langkah(kini){sesuaikanRuang();if(kini-mulai<340)bingkai=requestAnimationFrame(langkah)}
bingkai=requestAnimationFrame(langkah)}
function cek(){tunggu=false;var atas=penanda.getBoundingClientRect().top;
if(!ringkas&&atas<64){tinggiBesar=bar.offsetHeight;ringkas=true;bar.classList.add('ringkas');sesuaikanRuang();animasiRuang();if(kategori&&innerWidth<768)kategori.style.display='none'}
else if(ringkas&&atas>130){ringkas=false;bar.classList.remove('ringkas');sesuaikanRuang();animasiRuang();if(kategori)kategori.style.display=''}}
addEventListener('scroll',function(){if(!tunggu){tunggu=true;requestAnimationFrame(cek)}},{passive:true});
addEventListener('resize',function(){if(!ringkas)tinggiBesar=bar.offsetHeight;else sesuaikanRuang()});cek()})();
</script>
@include('shop._grid', ['tampilToko' => true, 'judulUmpan' => 'Buat kamu', 'judulKategori' => collect($kategoriIkon)->firstWhere(0, $kategori)[1] ?? ['elektronik' => 'Elektronik', 'fashion' => 'Fashion', 'olahraga' => 'Olahraga', 'rumah-tangga' => 'Rumah Tangga'][$kategori] ?? 'Produk'])

@if ($kategori === 'semua' && $q === '')
    @foreach ([['Bisa nego hari ini', $grupNego ?? collect()], ['Terlaris', $grupLaris ?? collect()]] as [$judulGrup, $daftarGrup])
        @if ($daftarGrup->isNotEmpty())
            <div class="mt-7 flex items-baseline gap-2">
                <p class="font-display text-base font-semibold text-lp-ink">{{ $judulGrup }}</p>
                <span class="tnum text-xs text-slate-400">{{ $daftarGrup->count() }} produk</span>
            </div>
            <div class="mt-3 flex gap-3 overflow-x-auto pb-1 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden lg:grid lg:grid-cols-5 lg:overflow-visible xl:grid-cols-6">
                @foreach ($daftarGrup as $p)
                    <div class="w-40 shrink-0 lg:w-auto">@include('partials.kartu-produk', ['p' => $p, 'tampilToko' => true])</div>
                @endforeach
            </div>
        @endif
    @endforeach
@endif
@endsection
