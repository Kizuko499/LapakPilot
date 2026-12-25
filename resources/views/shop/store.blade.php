@extends('layouts.shop')
@section('content')
@php
    $kategoriIkon = [
        ['semua', 'Semua', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
        ['nego', 'Bisa Nego', 'M8 12h.01M12 12h.01M16 12h.01M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z'],
        ['pas', 'Harga Pas', 'M7 7h.01M7 3h5c.5 0 1 .2 1.4.6l7 7a2 2 0 010 2.8l-5 5a2 2 0 01-2.8 0l-7-7A2 2 0 013 10V5c0-1.1.9-2 2-2h2z'],
        ['menipis', 'Stok Menipis', 'M12 3L2 20h20L12 3zM12 10v4M12 17.5h.01'],
        ['laris', 'Terlaris', 'M13 2L4.5 13.5H11L9.5 22 19 10h-6.5L13 2z'],
    ];
    $dasar = '/toko/' . $store->slug;
@endphp
@include('partials.tombol-kembali', ['href' => '/', 'label' => 'Semua toko'])
{{-- Kepala toko, geser kiri kanan untuk pindah toko --}}
<style>
#kepala-toko-geser{touch-action:pan-y;cursor:grab;will-change:transform}
#kepala-toko-geser.menyeret{cursor:grabbing;user-select:none;-webkit-user-select:none}
#kepala-toko-geser.kembali{transition:transform .25s ease}
.geser-toko-nav a{min-width:0}
.geser-toko-nav .nama-toko{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#kepala-toko-geser[data-arah="sesudah"] .geser-sesudah,#kepala-toko-geser[data-arah="sebelum"] .geser-sebelum{color:#1e40af;font-weight:700}
html.gelap #kepala-toko-geser[data-arah="sesudah"] .geser-sesudah,html.gelap #kepala-toko-geser[data-arah="sebelum"] .geser-sebelum{color:#7dd3fc}
@media (prefers-reduced-motion:reduce){#kepala-toko-geser.kembali{transition:none}}
</style>
<section id="kepala-toko-geser" tabindex="0" aria-label="Kartu toko {{ $store->name }}. Geser kiri untuk toko berikutnya, geser kanan untuk toko sebelumnya." @if (($tokoSesudah ?? null) && ($tokoSebelum ?? null)) data-toko-sebelum="/toko/{{ $tokoSebelum->slug }}" data-toko-sesudah="/toko/{{ $tokoSesudah->slug }}" @endif class="mt-3 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
    <div class="flex items-start gap-3 p-4 sm:gap-4 sm:p-5">
        @include('partials.avatar-toko', ['toko' => $store, 'class' => 'flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-lp-sky font-display text-xl font-bold text-lp-deep shadow-sm sm:h-16 sm:w-16 sm:text-2xl'])
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <h1 class="font-display min-w-0 text-lg font-bold leading-tight text-lp-ink sm:text-xl">{{ $store->name }}</h1>
                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-lp-green/15 px-2 py-0.5 text-[11px] font-semibold text-lp-deep"><span class="h-1.5 w-1.5 rounded-full bg-lp-green"></span>Agen AI aktif</span>
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5 text-[11px] font-medium text-slate-600">
                <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $store->city }}</span>
                @if ($store->category)<span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $store->category }}</span>@endif
                <span class="rounded-full bg-slate-100 px-2.5 py-1">Jam agen {{ $store->jamKerjaLabel() }}</span>
            </div>
            @if ($store->description)<p class="mt-2.5 max-w-2xl text-sm leading-relaxed text-slate-500">{{ $store->description }}</p>@endif
            <p class="mt-1.5 text-xs font-medium text-lp-deep">Nego di dalam pagar pemilik, harga final dari server.</p>
        </div>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 border-t border-slate-100 px-4 py-3 sm:px-5">
        <p class="flex min-w-0 items-center gap-1.5 text-xs leading-snug text-slate-500" title="Kabar produk baru toko ini muncul di Notifikasi">
            <svg class="h-4 w-4 shrink-0 text-lp-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
            <span><span class="tnum font-semibold text-slate-600">{{ $pengikut ?? 0 }} pengikut</span><span class="hidden sm:inline"> · kabar produk baru di Notifikasi</span></span>
        </p>
        @if ($tokoSendiri ?? false)
        <span class="inline-flex min-h-10 shrink-0 items-center rounded-full border border-lp-green bg-lp-green/10 px-4 py-2 text-sm font-semibold text-lp-deep">Toko kamu</span>
        @elseif ($akunPenjual ?? false)
        <span class="inline-flex min-h-10 shrink-0 items-center rounded-full border border-lp-green bg-lp-green/10 px-4 py-2 text-sm font-semibold text-lp-deep">Pratinjau penjual</span>
        @elseif (auth()->check())
        <form method="POST" action="/toko/toko/{{ $store->id }}/ikuti" class="shrink-0">@csrf
            <button class="btn-press inline-flex min-h-10 items-center gap-1.5 rounded-full border {{ ($diikuti ?? false) ? 'border-lp-green bg-lp-green/10 text-lp-deep' : 'border-lp-primary bg-white text-lp-deep' }} px-4 py-2 text-sm font-semibold">
                @if ($diikuti ?? false)
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>Mengikuti
                @else
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>Ikuti toko
                @endif
            </button>
        </form>
        @else
        <a href="/toko/masuk" class="btn-press inline-flex min-h-10 shrink-0 items-center rounded-full border border-lp-primary bg-white px-4 py-2 text-sm font-semibold text-lp-deep">Masuk untuk mengikuti</a>
        @endif
    </div>
    @if (($tokoSebelum ?? null) && ($tokoSesudah ?? null))
    <nav class="geser-toko-nav flex items-center gap-1 border-t border-slate-100 px-3 py-2 text-xs text-slate-500 sm:px-4" aria-label="Pindah toko">
        <a href="/toko/{{ $tokoSebelum->slug }}" class="geser-sebelum flex min-h-10 flex-1 items-center gap-1 rounded-full px-2 py-1.5 transition hover:bg-slate-50 hover:text-lp-deep" aria-label="Toko sebelumnya, {{ $tokoSebelum->name }}">
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
            <span class="nama-toko">{{ $tokoSebelum->name }}</span>
        </a>
        <span class="shrink-0 px-1 text-center text-[11px] font-medium leading-tight text-slate-400">Geser kartu<br><span class="tnum">{{ $posisiToko }}/{{ $jumlahToko }}</span></span>
        <a href="/toko/{{ $tokoSesudah->slug }}" class="geser-sesudah flex min-h-10 flex-1 items-center justify-end gap-1 rounded-full px-2 py-1.5 text-right transition hover:bg-slate-50 hover:text-lp-deep" aria-label="Toko berikutnya, {{ $tokoSesudah->name }}">
            <span class="nama-toko">{{ $tokoSesudah->name }}</span>
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
        </a>
    </nav>
    @endif
</section>
<script>
(function(){
var kartu=document.getElementById('kepala-toko-geser');
if(!kartu||!kartu.dataset.tokoSesudah)return;
var kurangGerak=matchMedia('(prefers-reduced-motion: reduce)').matches;
var mulai=null,geser=false,dx=0,dy=0;
function interaktif(el){return el.closest('a,button,form,input,select,textarea,label')}
function kembali(){kartu.classList.remove('menyeret');kartu.classList.add('kembali');kartu.style.transform='';delete kartu.dataset.arah;mulai=null;geser=false;dx=0;dy=0}
kartu.addEventListener('pointerdown',function(e){
    if(interaktif(e.target)||(e.pointerType==='mouse'&&e.button!==0))return;
    mulai={x:e.clientX,y:e.clientY,id:e.pointerId};geser=false;dx=0;dy=0;
    kartu.classList.remove('kembali');
});
kartu.addEventListener('pointermove',function(e){
    if(!mulai||e.pointerId!==mulai.id)return;
    dx=e.clientX-mulai.x;dy=e.clientY-mulai.y;
    if(!geser){
        if(Math.abs(dy)>12&&Math.abs(dy)>=Math.abs(dx)){mulai=null;return}
        if(Math.abs(dx)<10||Math.abs(dx)<=Math.abs(dy)*1.2)return;
        geser=true;kartu.classList.add('menyeret');
        try{kartu.setPointerCapture(e.pointerId)}catch(_){}
    }
    e.preventDefault();
    var jarak=Math.max(-64,Math.min(64,dx*0.35));
    kartu.style.transform=kurangGerak?'':'translateX('+jarak+'px)';
    kartu.dataset.arah=dx<0?'sesudah':'sebelum';
});
function selesai(e){
    if(!mulai||e.pointerId!==mulai.id)return;
    var pindah=geser&&Math.abs(dx)>=60;
    var tujuan=dx<0?kartu.dataset.tokoSesudah:kartu.dataset.tokoSebelum;
    kembali();
    if(pindah)location.href=tujuan;
}
kartu.addEventListener('pointerup',selesai);
kartu.addEventListener('pointercancel',kembali);
kartu.addEventListener('dragstart',function(e){e.preventDefault()});
kartu.addEventListener('keydown',function(e){
    if(e.key==='ArrowLeft')location.href=kartu.dataset.tokoSebelum;
    if(e.key==='ArrowRight')location.href=kartu.dataset.tokoSesudah;
});
})();
</script>
{{-- Cari dan saringan khusus toko ini --}}
<section class="mt-3 rounded-3xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
    <form method="GET" action="{{ $dasar }}" class="flex items-center gap-2">
        <label class="kotak-cari flex min-h-11 min-w-0 flex-1 items-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 transition">
            <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/></svg>
            <input name="q" value="{{ $q }}" placeholder="Cari produk di {{ $store->name }}..." class="min-w-0 flex-1 bg-transparent text-sm outline-none">
        </label>
        <button class="btn-press min-h-11 shrink-0 rounded-full bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Cari</button>
    </form>
    <nav aria-label="Saringan produk toko" class="mt-3 grid grid-cols-5 gap-1 border-t border-slate-100 pt-3 sm:gap-2">
        @foreach ($kategoriIkon as [$kunci, $label, $path])
            <a href="{{ $dasar }}?kategori={{ $kunci }}{{ $q !== '' ? '&q=' . urlencode($q) : '' }}" @if ($kategori === $kunci) aria-current="page" @endif class="group min-w-0 rounded-2xl px-1 py-1.5 text-center transition hover:bg-slate-50">
                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full {{ $kategori === $kunci ? 'bg-lp-primary text-white shadow-sm shadow-blue-600/20' : 'bg-lp-sky/20 text-lp-deep group-hover:bg-lp-sky/40' }} sm:h-11 sm:w-11">
                    <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                </span>
                <span class="mt-1 block text-[11px] font-medium leading-tight {{ $kategori === $kunci ? 'text-lp-deep' : 'text-slate-600' }}">{{ $label }}</span>
            </a>
        @endforeach
    </nav>
</section>
@include('shop._grid', ['tampilToko' => false, 'judulUmpan' => 'Produk ' . $store->name, 'judulKategori' => collect($kategoriIkon)->firstWhere(0, $kategori)[1] ?? 'Produk'])
@endsection
