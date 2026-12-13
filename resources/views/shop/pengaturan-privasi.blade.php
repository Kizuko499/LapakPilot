@extends('layouts.shop')
@section('content')
@php
    $saklar = [
        ['privasi_kota', 'Rekomendasi berdasarkan kota', 'Toko sekota ditampilkan lebih dulu dan ongkir terdeteksi otomatis.', 'M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 13a3 3 0 100-6 3 3 0 000 6z'],
        ['privasi_personalisasi', 'Personalisasi rekomendasi', 'Umpan Buat kamu disusun dari produk yang pernah kamu beli dan tawar.', 'M12 3l1.8 4.6L18 9l-4.2 1.4L12 15l-1.8-4.6L6 9l4.2-1.4zM19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z'],
    ];
@endphp
<div class="-mx-5 -mt-4 bg-lp-sidebar px-5 pt-4 pb-12 text-white md:-mx-8 md:px-8">
    @include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
    <p class="font-display mt-3 text-xl font-semibold text-white">Privasi akun</p>
    <p class="font-display mt-4 text-2xl font-bold text-white">Hai, {{ $nama ?? 'Pembeli' }}</p>
    <p class="mt-1 text-sm text-white/80">Atur penggunaan data di sini.</p>
</div>
<div class="relative z-10 -mx-5 -mt-6 rounded-t-3xl bg-white px-5 pt-5 md:-mx-8 md:px-8">
    <p class="font-display text-base font-semibold text-lp-ink">Rekomendasi dan promo</p>
    <p class="mt-0.5 text-[13px] text-slate-500">Gunakan datamu untuk mendapatkan penawaran yang relevan.</p>
    <div class="mt-1 divide-y divide-slate-100">
        @foreach ($saklar as [$kunci, $judul, $sub, $path])
            <div class="flex items-center gap-4 py-4">
                <svg class="h-7 w-7 shrink-0 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                <span class="min-w-0 flex-1 leading-tight">
                    <span class="block font-semibold text-lp-ink">{{ $judul }}</span>
                    <span class="mt-0.5 block text-[13px] text-slate-500">{{ $sub }}</span>
                </span>
                <form method="POST" action="/toko/pengaturan/saklar">@csrf
                    <input type="hidden" name="{{ $kunci }}" value="{{ $pref[$kunci] ? 0 : 1 }}">
                    <button role="switch" aria-checked="{{ $pref[$kunci] ? 'true' : 'false' }}" aria-label="{{ $judul }}" class="relative h-8 w-14 shrink-0 rounded-full transition {{ $pref[$kunci] ? 'bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep' : 'bg-slate-300' }}">
                        <span class="absolute top-1 h-6 w-6 rounded-full bg-white shadow transition-all {{ $pref[$kunci] ? 'left-7' : 'left-1' }}"></span>
                    </button>
                </form>
            </div>
        @endforeach
    </div>
    <p class="font-display mt-5 text-base font-semibold text-lp-ink">Yang tidak pernah dibagikan</p>
    <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm leading-relaxed text-slate-600">
        <li>Batas harga terendah tiap toko tidak pernah ditampilkan ke pembeli, termasuk lewat API publik.</li>
        <li>Harga modal dan margin toko hanya terlihat pemiliknya di konsol.</li>
        <li>Isi chat negomu hanya terlihat kamu dan toko yang kamu ajak bicara.</li>
        <li>API publik LapakPilot hanya membuka katalog dan status stok kasar, tanpa data pribadi.</li>
    </ul>
    <a href="/toko/pemberitahuan-privasi" class="btn-press mt-5 block rounded-xl border border-lp-primary px-4 py-3 text-center text-sm font-semibold text-lp-deep">Baca Pemberitahuan Privasi</a>
</div>
@endsection
