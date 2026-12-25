@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl">
<div class="flex items-center gap-3">
    @include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
    <a href="/toko/pengaturan/profil" class="ml-auto text-sm font-semibold text-lp-deep">Ubah alamat</a>
</div>
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Daftar alamat</p>
@auth
    @if ($user->address)
    <div class="mt-4 rounded-2xl border border-lp-primary bg-lp-sky/10 p-4">
        <p class="flex items-center gap-2 text-sm font-semibold text-lp-ink">Alamat utama
            <span class="rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-lp-deep">Utama</span>
            <svg class="ml-auto h-5 w-5 text-lp-deep" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </p>
        <p class="font-display mt-2 font-semibold text-lp-ink">{{ $user->name }}</p>
        @if ($user->phone)<p class="tnum text-sm text-slate-600">{{ $user->phone }}</p>@endif
        <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $user->address }}@if ($user->city), {{ $user->city }}@endif</p>
        <p class="mt-2 inline-flex items-center gap-1 text-[13px] font-semibold text-lp-deep">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 13a3 3 0 100-6 3 3 0 000 6z"/></svg>
            Kota terdeteksi untuk ongkir otomatis
        </p>
        <a href="/toko/pengaturan/profil" class="btn-press mt-3 block rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-center text-sm font-semibold text-slate-600">Ubah alamat</a>
        <button type="button" id="tombol-tambah-alamat" aria-label="Tambah alamat baru" title="Tambah alamat baru" class="btn-press mt-3 flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-lp-primary/60 bg-white/80 px-4 py-2.5 text-center text-sm font-semibold text-lp-deep transition hover:bg-white" style="min-height:2.75rem">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
            <span>Tambah alamat baru</span>
        </button>
    </div>
    <p class="mt-3 text-xs text-slate-400">Alamat utama dari profilmu terisi otomatis saat checkout. Tambah alamat lain di bawah, misalnya rumah, kos, atau kantor.</p>
    @else
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center">
        <p class="font-display font-semibold text-lp-ink">Belum ada alamat tersimpan</p>
        <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Isi alamat dan kotamu di profil supaya checkout terisi otomatis dan ongkir terdeteksi.</p>
        <a href="/toko/pengaturan/profil" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Isi alamat</a>
    </div>
    @endif

    @foreach (($alamats ?? collect()) as $a)
    <div class="mt-3 rounded-2xl border {{ $a->utama ? 'border-lp-primary bg-lp-sky/10' : 'border-slate-200 bg-white' }} p-4">
        <p class="flex items-center gap-2 text-sm font-semibold text-lp-ink">{{ $a->label }}
            @if ($a->utama)<span class="rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-lp-deep">Utama</span>@endif</p>
        <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $a->alamat }}, {{ $a->kota }}{{ $a->provinsi ? ', ' . $a->provinsi : '' }}</p>
        <div class="mt-3 flex gap-2">
            @unless ($a->utama)
            <form method="POST" action="/toko/pengaturan/alamat/{{ $a->id }}/utama">@csrf
                <button class="btn-press rounded-xl border border-lp-primary px-3 py-1.5 text-xs font-semibold text-lp-deep">Jadikan utama</button></form>
            @endunless
            <form method="POST" action="/toko/pengaturan/alamat/{{ $a->id }}/hapus" onsubmit="return confirm('Hapus alamat {{ $a->label }}?')">@csrf
                <button class="btn-press rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600">Hapus</button></form>
        </div>
    </div>
    @endforeach
    <form id="form-tambah-alamat" method="POST" action="/toko/pengaturan/alamat" class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
        @csrf
        <p class="font-display text-sm font-semibold text-lp-ink">Tambah alamat</p>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <label class="block"><span class="text-xs font-medium text-slate-500">Label</span>
                <input id="label-alamat-baru" name="label" required maxlength="30" placeholder="Rumah, Kos, Kantor" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Kota</span>
                <input name="kota" required maxlength="60" placeholder="Rembang" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="text-xs font-medium text-slate-500">Provinsi</span>
                <input name="provinsi" maxlength="80" placeholder="Jawa Tengah" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></label>
        </div>
        <p class="mt-1.5 text-[11px] text-slate-400">Provinsi dipakai menentukan zona ongkir sepulau atau luar pulau.</p>
        <label class="mt-3 block"><span class="text-xs font-medium text-slate-500">Alamat lengkap</span>
            <textarea name="alamat" required maxlength="300" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea></label>
        <label class="mt-3 flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="utama" value="1" class="h-4 w-4 accent-lp-primary"> Jadikan alamat utama</label>
        <button class="btn-press mt-3 w-full rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Simpan alamat</button>
    </form>
@else
<div class="mt-6 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center">
    <p class="font-display font-semibold text-lp-ink">Masuk dulu untuk menyimpan alamat</p>
    <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Sebagai tamu, alamat diisi manual setiap checkout.</p>
    <a href="/toko/masuk" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-5 py-2.5 text-sm font-semibold text-white">Masuk</a>
</div>
@endauth
</div>
<script>
(function(){var t=document.getElementById('tombol-tambah-alamat'),f=document.getElementById('form-tambah-alamat'),l=document.getElementById('label-alamat-baru');
if(t&&f)t.addEventListener('click',function(){f.scrollIntoView({behavior:'smooth',block:'start'});setTimeout(function(){if(l)l.focus({preventScroll:true})},450)})})();
</script>
@endsection
