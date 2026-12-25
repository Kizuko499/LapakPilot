@extends('layouts.shop')
@section('content')
@php
    $saklar = [
        ['notif_pesanan', 'Status pesanan', 'Kabar saat pesananmu dibuat, dikemas, dikirim, dan selesai.', 'M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8'],
        ['notif_chat', 'Chat agen', 'Kabar saat agen membalas tawaran atau pertanyaanmu.', 'M8 12h.01M12 12h.01M16 12h.01M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z'],
        ['notif_promo', 'Promo', 'Kupon promo aktif dari toko yang pernah kamu beli.', 'M7 7h.01M7 3h5c.5 0 1 .2 1.4.6l7 7a2 2 0 010 2.8l-5 5a2 2 0 01-2.8 0l-7-7A2 2 0 013 10V5c0-1.1.9-2 2-2h2z'],
        ['notif_peringatan_harga', 'Peringatan harga dan stok', 'Kabar saat produk yang kamu pantau turun harga atau stoknya kembali.', 'M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 13a3 3 0 100-6 3 3 0 000 6z'],
        ['notif_keamanan', 'Peringatan masuk baru', 'Kabar setiap ada yang masuk ke akunmu, dari catatan keamanan akun.', 'M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6zM9.5 12l2 2 3.5-4'],
    ];
@endphp
<div class="mx-auto max-w-2xl">
@include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Notifikasi</p>
<p class="mt-1 text-sm text-slate-500">Atur bagaimana kamu menerima notifikasi belanja dan aktivitas di LapakPilot. Saklar yang mati menyembunyikan jenis itu dari menu Notifikasi. Pilihan tersimpan di akunmu.</p>
<div class="mt-4 divide-y divide-slate-100 rounded-3xl border border-slate-200/80 bg-white px-5 shadow-sm shadow-slate-100">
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
@auth
@include('partials.panel-push')
@endauth
<a href="/toko/notifikasi" class="btn-press mt-4 block rounded-2xl border border-lp-primary px-4 py-3 text-center text-sm font-semibold text-lp-deep">Buka menu Notifikasi</a>
</div>
@endsection
