@extends('layouts.shop')
@section('content')
@php
    $ikonJenis = [
        'pesanan' => 'M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8',
        'chat' => 'M8 12h.01M12 12h.01M16 12h.01M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z',
        'promo' => 'M7 7h.01M7 3h5c.5 0 1 .2 1.4.6l7 7a2 2 0 010 2.8l-5 5a2 2 0 01-2.8 0l-7-7A2 2 0 013 10V5c0-1.1.9-2 2-2h2z',
        'harga' => 'M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 13a3 3 0 100-6 3 3 0 000 6z',
        'keamanan' => 'M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6zM9.5 12l2 2 3.5-4',
    ];
    $labelJenis = ['semua' => 'Semua', 'pesanan' => 'Pesanan', 'chat' => 'Chat agen', 'promo' => 'Promo', 'harga' => 'Harga dan stok', 'keamanan' => 'Keamanan'];
    $tampilPenuh = ($saring ?? 'semua') === 'semua' ? ($item ?? collect()) : ($item ?? collect())->where('jenis', $saring);
    $batasTampil = max(20, min(200, (int) request()->query('tampil', 20)));
    $tampil = $tampilPenuh->take($batasTampil);
    $grup = ['Hari ini' => collect(), 'Minggu ini' => collect(), 'Lebih lama' => collect()];
    foreach ($tampil as $x) $grup[$x['waktu']->isToday() ? 'Hari ini' : ($x['waktu']->gte(now()->subDays(7)) ? 'Minggu ini' : 'Lebih lama')]->push($x);
    $saklarMati = collect(['notif_pesanan', 'notif_chat', 'notif_promo', 'notif_peringatan_harga', 'notif_keamanan'])
        ->filter(fn ($k) => ! ($pref[$k] ?? true))->count();
@endphp
<div class="mx-auto max-w-3xl">
<div class="flex flex-wrap items-center gap-x-3 gap-y-2.5">
    <p class="font-display shrink-0 text-xl font-semibold whitespace-nowrap text-lp-ink">Notifikasi</p>
    @if (($belumDibaca ?? 0) > 0)<span class="tnum shrink-0 rounded-full bg-lp-primary px-2.5 py-0.5 text-[11px] font-bold whitespace-nowrap text-white">{{ $belumDibaca }} baru</span>@endif
    <span class="flex w-full gap-2 sm:ml-auto sm:w-auto">
        <form method="POST" action="/toko/notifikasi/tandai" class="min-w-0 flex-1 sm:flex-none">@csrf<input type="hidden" name="aksi" value="semua">
            <button class="btn-press w-full rounded-full border border-lp-primary px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap text-lp-deep sm:w-auto">Tandai semua dibaca</button></form>
        <form method="POST" action="/toko/notifikasi/tandai" class="min-w-0 flex-1 sm:flex-none">@csrf<input type="hidden" name="aksi" value="bersihkan">
            @foreach (($item ?? collect())->where('belum', false) as $x)<input type="hidden" name="kunci[]" value="{{ $x['kunci'] }}">@endforeach
            <button class="btn-press w-full rounded-full border border-slate-300 px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap text-slate-600 sm:w-auto">Bersihkan dibaca</button></form>
    </span>
</div>
@if (!$nama)
    <div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-8 text-center shadow-sm shadow-slate-100">
        @include('partials.bila-avatar', ['jenis' => 'full', 'lebar' => 128])
        <p class="font-display mt-2 font-semibold text-lp-ink">Masuk dulu untuk melihat notifikasi</p>
        <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Notifikasi mengikuti akunmu. Isi nama di halaman Akun atau mulai chat dengan agen.</p>
        <a href="/toko/akun" class="btn-press mt-4 inline-block rounded-full bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white">Ke Akun</a>
    </div>
@else
    <p class="mt-1 text-sm text-slate-500">Untuk {{ $nama }}, sesuai saklar di <a href="/toko/pengaturan/notifikasi" class="font-semibold text-lp-deep">Pengaturan Notifikasi</a>.</p>
    @if (! empty($pantauAktif) && $pantauAktif->isNotEmpty())
        <section class="mt-4" aria-label="Pantauan harga aktif">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-display text-sm font-bold text-lp-ink">Pantauan Harga aktif</h2>
                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-lp-positif">{{ $pantauAktif->count() }} aktif</span>
            </div>
            @foreach ($pantauAktif->take(3) as $pantau)
                @include('partials.pantau-harga', ['product' => $pantau->product, 'pantauHarga' => $pantau, 'konteks' => 'notifikasi'])
            @endforeach
            @if ($pantauAktif->count() > 3)
                <details class="mt-2"><summary class="cursor-pointer rounded-full border border-lp-primary px-4 py-2 text-center text-xs font-semibold text-lp-deep">Lihat {{ $pantauAktif->count() - 3 }} pantauan lain</summary>
                <div class="max-h-[70dvh] overflow-y-auto overscroll-contain pr-1">
                @foreach ($pantauAktif->skip(3) as $pantau)
                    @include('partials.pantau-harga', ['product' => $pantau->product, 'pantauHarga' => $pantau, 'konteks' => 'notifikasi'])
                @endforeach
                </div></details>
            @endif
        </section>
    @endif
    <div class="sticky top-[117px] z-[9] -mx-1 mt-3 flex flex-nowrap gap-2 overflow-x-auto overscroll-x-contain scroll-smooth bg-lp-bg/95 px-1 py-2 [scrollbar-width:none] backdrop-blur-md [-webkit-overflow-scrolling:touch] [&::-webkit-scrollbar]:hidden md:top-[68px]" aria-label="Saring notifikasi">
        @foreach ($labelJenis as $kunci => $label)
            <a href="/toko/notifikasi{{ $kunci !== 'semua' ? '?jenis=' . $kunci : '' }}" class="tnum shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap {{ ($saring ?? 'semua') === $kunci ? 'border-lp-primary bg-lp-primary text-white' : 'border-slate-200 bg-white text-slate-600' }}">{{ $label }} <span class="{{ ($saring ?? 'semua') === $kunci ? 'text-white/80' : 'text-slate-400' }}">{{ $kunci === 'semua' ? ($item ?? collect())->count() : ($hitungJenis[$kunci] ?? 0) }}</span></a>
        @endforeach
    </div>
    @foreach ($grup as $judulGrup => $daftar)
        @if ($daftar->isNotEmpty())
        <p class="font-display mt-5 text-sm font-semibold text-lp-ink">{{ $judulGrup }}</p>
        <div class="mt-2.5 space-y-2.5">
        @foreach ($daftar as $x)
            <div data-geser-hapus style="touch-action:pan-y" class="flex gap-3 rounded-3xl border p-4 shadow-sm shadow-slate-100 {{ $x['belum'] ? 'border-lp-sky/70 bg-lp-sky/10' : 'border-slate-200/80 bg-white' }}">
                @if ($x['gambar'] && \App\Support\MediaProduk::tampil($x['gambar']))
                    <img src="{{ $x['gambar'] }}" alt="" class="h-12 w-12 shrink-0 rounded-2xl object-cover">
                @else
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-lp-sky/20 text-lp-deep">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikonJenis[$x['jenis']] }}"/></svg>
                    </span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="flex items-start gap-2 text-sm font-semibold text-lp-ink"><span class="min-w-0 flex-1">{{ $x['judul'] }}</span>
                        @if ($x['belum'])<span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-lp-primary" aria-label="Belum dibaca"></span>@endif</p>
                    <p class="mt-0.5 text-[13px] leading-relaxed break-words text-slate-600">{{ $x['isi'] }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">{{ $x['waktu']->diffForHumans() }} · {{ $x['waktu']->translatedFormat('d M Y H:i') }}</p>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        <a href="{{ $x['url'] }}" class="btn-press rounded-full bg-lp-primary px-3.5 py-1.5 text-xs font-semibold text-white">{{ $x['aksi'] }}</a>
                        <form method="POST" action="/toko/notifikasi/tandai" data-form-hapus-notif onsubmit="return confirm('Hapus notifikasi ini?')">@csrf
                            <input type="hidden" name="aksi" value="hapus"><input type="hidden" name="kunci" value="{{ $x['kunci'] }}">
                            <button class="btn-press rounded-full border border-slate-300 px-3.5 py-1.5 text-xs font-semibold text-slate-600">Hapus</button></form>
                    </div>
                </div>
            </div>
        @endforeach
        </div>
        @endif
    @endforeach
    @if ($tampilPenuh->count() > $tampil->count())
        <p class="mt-5 text-center"><a class="btn-press inline-block rounded-full border border-lp-primary px-5 py-2.5 text-sm font-semibold text-lp-deep" href="/toko/notifikasi?{{ http_build_query(array_filter(['jenis' => ($saring ?? 'semua') !== 'semua' ? $saring : null, 'tampil' => $batasTampil + 20])) }}">Tampilkan lebih banyak ({{ $tampil->count() }} dari {{ $tampilPenuh->count() }})</a></p>
    @endif
    @if (collect($grup)->flatten(1)->isEmpty())
        <div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-8 text-center shadow-sm shadow-slate-100">
            @include('partials.bila-avatar', ['jenis' => 'full', 'lebar' => 140])
            <p class="font-display mt-2 font-semibold text-lp-ink">Belum ada notifikasi</p>
            <p class="mt-1 text-xs font-bold text-lp-deep">Bila, Teman Belanja, akan mengabari di sini</p>
            <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">
                @if ($saklarMati > 0) {{ $saklarMati }} jenis notifikasi sedang mati di Pengaturan, jadi kabar jenis itu tidak tampil di sini.
                @else Pesanan, balasan agen, promo, peringatan harga, dan masuk baru akan muncul di sini. @endif
            </p>
            <a href="/toko/pengaturan/notifikasi" class="btn-press mt-4 inline-block rounded-full border border-lp-primary px-5 py-2.5 text-sm font-semibold text-lp-deep">Atur saklar notifikasi</a>
            <a href="/" class="btn-press mt-4 ml-2 inline-block rounded-full bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white">Mulai belanja</a>
        </div>
    @endif
@endif
</div>
<script>
document.querySelectorAll('[data-geser-hapus]').forEach(function(kartu){
    var mulaiX=null,geser=0;
    kartu.addEventListener('pointerdown',function(e){mulaiX=e.clientX;geser=0});
    kartu.addEventListener('pointermove',function(e){
        if(mulaiX===null)return;
        geser=Math.min(0,e.clientX-mulaiX);
        if(geser<-8)kartu.style.transform='translateX('+Math.max(-96,geser)+'px)';
    });
    function lepas(){
        if(mulaiX!==null&&geser<-72){
            var form=kartu.querySelector('[data-form-hapus-notif]');
            if(form&&confirm('Hapus notifikasi ini?')){form.submit();return}
        }
        kartu.style.transition='transform .2s ease';kartu.style.transform='';
        setTimeout(function(){kartu.style.transition=''},220);
        mulaiX=null;geser=0;
    }
    kartu.addEventListener('pointerup',lepas);
    kartu.addEventListener('pointercancel',function(){mulaiX=null;geser=0;kartu.style.transition='transform .2s ease';kartu.style.transform=''});
});
</script>
@endsection
