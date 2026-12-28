@extends('layouts.shop')
@section('content')
@php
    $saklar = [
        ['privasi_kota', 'Rekomendasi berdasarkan kota', 'Toko sekota ditampilkan lebih dulu dan ongkir terdeteksi otomatis.', 'M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 13a3 3 0 100-6 3 3 0 000 6z'],
        ['privasi_personalisasi', 'Personalisasi rekomendasi', 'Umpan Buat kamu disusun dari produk yang pernah kamu beli dan tawar.', 'M12 3l1.8 4.6L18 9l-4.2 1.4L12 15l-1.8-4.6L6 9l4.2-1.4zM19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z'],
        ['privasi_lokasi', 'Izin lokasi', 'Kota dipakai untuk ongkir dan toko terdekat. Mati berarti kota hanya dari alamat yang kamu isi sendiri.', 'M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 13a3 3 0 100-6 3 3 0 000 6z'],
        ['privasi_promo_personal', 'Personalisasi promo', 'Kupon dan promo dipilih dari riwayat belanjamu. Mati berarti promo umum untuk semua pembeli.', 'M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24H4a1 1 0 0 0-1 1v5.59c0 .53.21 1.04.59 1.41l9.58 9.59a2 2 0 0 0 2.83 0l4.59-4.59a2 2 0 0 0 0-2.83zM7.5 7h.01'],
    ];
@endphp
<div class="mx-auto max-w-2xl">
    @include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
    <p class="font-display mt-3 text-xl font-semibold text-lp-ink">Privasi akun</p>
    <p class="mt-1 text-sm text-slate-500">Hai, {{ $nama ?? 'Pembeli' }}. Atur penggunaan data di sini.</p>
<div class="mt-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-100">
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
    <p class="font-display mt-6 text-base font-semibold text-lp-ink">Data dan riwayatmu</p>
    <div class="mt-3 grid gap-3">
        <form method="POST" action="/toko/pengaturan/privasi/hapus-riwayat" onsubmit="try{Object.keys(localStorage).filter(k=>/cari|search/i.test(k)).forEach(k=>localStorage.removeItem(k))}catch(e){}">@csrf
            <button class="btn-press w-full rounded-2xl border border-lp-primary px-4 py-3 text-sm font-semibold text-lp-deep">Hapus riwayat pencarian</button>
            <p class="mt-1.5 text-[12px] text-slate-500">Menghapus catatan produk yang dilihat di server dan riwayat pencarian di perangkat ini.</p>
        </form>
        <form method="POST" action="/toko/pengaturan/saklar" class="rounded-2xl bg-lp-bg p-4">@csrf
            <label for="retensi-chat" class="block text-sm font-semibold text-lp-ink">Retensi chat</label>
            <p class="mt-0.5 text-[12px] text-slate-500">Pesan chat milikmu yang lebih lama dari pilihan ini dihapus saat disimpan.</p>
            <div class="mt-2.5 flex flex-wrap gap-2">
                <select id="retensi-chat" name="retensi_chat_hari" class="min-w-0 flex-1 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-lp-ink">
                    @foreach ([0 => 'Selamanya', 365 => '1 tahun', 90 => '90 hari', 30 => '30 hari'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected((int) ($pref['retensi_chat_hari'] ?? 0) === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn-press rounded-full bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white">Simpan</button>
            </div>
        </form>
        <form method="POST" action="/toko/pengaturan/keamanan/unduh-data" class="rounded-2xl bg-lp-bg p-4">@csrf
            <label for="sandi-unduh" class="block text-sm font-semibold text-lp-ink">Unduh data saya</label>
            <p class="mt-0.5 text-[12px] text-slate-500">Berkas JSON profil, pesanan, dan pengaturanmu. Masukkan kata sandi untuk memastikan ini kamu.</p>
            <div class="mt-2.5 flex flex-wrap gap-2">
                <input id="sandi-unduh" type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi" class="min-w-0 flex-1 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm">
                <button class="btn-press rounded-full bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white">Unduh</button>
            </div>
        </form>
    </div>
    <p class="font-display mt-6 text-base font-semibold text-lp-ink">Sesi perangkat aktif</p>
    @if (! ($sesiTersedia ?? false))
        <p class="mt-1.5 text-[13px] text-slate-500">Daftar sesi per perangkat tidak tersedia pada driver sesi saat ini.</p>
    @elseif (($sesi ?? collect())->isEmpty())
        <p class="mt-1.5 text-[13px] text-slate-500">Tidak ada sesi tercatat selain perangkat ini.</p>
    @else
        <ul class="mt-2 divide-y divide-slate-100">
            @foreach ($sesi as $x)
            <li class="flex items-center gap-3 py-3">
                <span class="min-w-0 flex-1"><b class="block truncate text-sm text-lp-ink">{{ $x->label ?? 'Perangkat' }}</b>
                <small class="text-[12px] text-slate-500">{{ $x->id === $sesiIni ? 'Perangkat ini' : 'Terakhir aktif ' . \Illuminate\Support\Carbon::createFromTimestamp($x->last_activity)->diffForHumans() }}</small></span>
                @if ($x->id !== $sesiIni)
                <form method="POST" action="/toko/pengaturan/keamanan/sesi/{{ $x->id }}/akhiri" class="flex shrink-0 gap-1.5">@csrf
                    <input type="password" name="sandi" required placeholder="Kata sandi" aria-label="Kata sandi untuk cabut sesi" class="w-28 rounded-full border border-slate-300 px-3 py-2 text-xs">
                    <button class="btn-press rounded-full border border-lp-primary px-3.5 py-2 text-xs font-semibold text-lp-deep">Cabut</button>
                </form>
                @endif
            </li>
            @endforeach
        </ul>
    @endif
    <p class="font-display mt-6 text-base font-semibold text-lp-ink">Hapus akun</p>
    <form method="POST" action="/toko/pengaturan/keamanan/hapus-akun" class="mt-2 rounded-2xl bg-lp-bg p-4">@csrf
        <p class="text-[13px] leading-relaxed text-slate-600">Data pribadi dianonimkan, sesi diakhiri, catatan pesanan toko tetap ada tanpa namamu. Ketik HAPUS dan kata sandimu untuk melanjutkan.</p>
        <div class="mt-2.5 grid gap-2 sm:grid-cols-2">
            <input type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi" aria-label="Kata sandi hapus akun" class="rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm">
            <input type="text" name="konfirmasi" required placeholder="Ketik HAPUS" aria-label="Ketik HAPUS" class="rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm">
        </div>
        <button class="btn-press mt-3 w-full rounded-full bg-lp-deep px-5 py-3 text-sm font-bold text-white">Hapus akun saya</button>
    </form>
    <a href="/toko/pemberitahuan-privasi" class="btn-press mt-5 block rounded-2xl border border-lp-primary px-4 py-3 text-center text-sm font-semibold text-lp-deep">Baca Pemberitahuan Privasi</a>
</div>
</div>
@endsection
