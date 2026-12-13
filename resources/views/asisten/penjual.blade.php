@extends('layouts.console')
@section('content')
<div class="max-w-2xl rounded-2xl bg-white p-6 shadow-sm">
    <p class="font-display text-lg font-semibold text-lp-ink">Asisten Pemilik {{ $store->name }}</p>
@include('partials.panel-chat', ['baru' => '/asisten/baru', 'buka' => '/asisten/buka', 'hapus' => '/asisten/hapus', 'ubah' => '/asisten/ubah'])

    <p class="mt-1 text-sm text-slate-500">Tanya soal tokomu sendiri, misalnya ringkasan laba setahun, omzet bulan ini, stok menipis, produk terlaris, atau pesanan yang menunggu. Asisten ini hanya membaca data tokomu dan tidak bisa dipakai untuk hal di luar toko.</p>
    <div class="mt-4 space-y-3">
        @forelse ($riwayat as $r)
            <div class="{{ $r['dari'] === 'kamu' ? 'ml-auto bg-lp-primary text-white' : 'mr-auto bg-lp-bg text-slate-700' }} w-fit max-w-[85%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed">{{ $r['teks'] }}
                @if (! empty($r['langkah']))
                    <span class="mt-2 block space-y-0.5 border-t border-slate-200/70 pt-2 text-[11px] leading-snug opacity-75">
                        <details><summary class="cursor-pointer font-semibold">Aktivitas Agen</summary>
                        @foreach ($r['langkah'] as $i => $langkah)
                            <span class="flex items-start gap-1.5"><span class="mt-0.5 flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-full bg-lp-positif text-[9px] font-bold text-white">✓</span><span>Langkah {{ $i + 1 }}. {{ $langkah }}</span></span>
                        @endforeach
                    </details>
                    </span>
                @endif
            </div>
        @empty
            <p class="rounded-xl bg-lp-bg px-4 py-3 text-sm text-slate-600">Halo, saya asisten pengelola {{ $store->name }}. Mau mulai dari ringkasan laba setahun atau cek stok menipis?</p>
        @endforelse
    </div>
    <div class="mt-4 flex flex-wrap gap-1.5">
        @foreach (['Ringkas laba setahun', 'Omzet bulan ini', 'Stok apa yang menipis?', 'Produk terlaris', 'Berapa pesanan yang menunggu?'] as $cepat)
            <form method="POST" action="/asisten">@csrf
                <input type="hidden" name="pesan" value="{{ $cepat }}">
                <button class="btn-press rounded-full border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-lp-primary hover:text-lp-deep">{{ $cepat }}</button>
            </form>
        @endforeach
    </div>
    <form method="POST" action="/asisten" data-berpikir class="mt-3 flex gap-2">
        @csrf
        <input name="pesan" required maxlength="500" placeholder="Tulis pertanyaan soal tokomu..." class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
        <button class="btn-press shrink-0 rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Kirim</button>
    </form>
</div>
<script>
// Agen berpikir dulu: gelembung titik bergerak tampil sebelum jawaban datang.
document.querySelectorAll('form[data-berpikir], form[action="/asisten"]').forEach(function (form) {
    form.addEventListener('submit', function () {
        if (document.getElementById('agen-berpikir')) return;
        var gelembung = document.createElement('div');
        gelembung.id = 'agen-berpikir';
        gelembung.className = 'mr-auto w-fit rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-500';
        gelembung.innerHTML = 'Agen sedang berpikir dan mencari<span class="animate-pulse">...</span>';
        var daftar = document.querySelector('.space-y-3');
        if (daftar) { daftar.appendChild(gelembung); gelembung.scrollIntoView({behavior: 'smooth', block: 'center'}); }
        var tombol = form.querySelector('button');
        if (tombol) { tombol.disabled = true; tombol.textContent = 'Mencari...'; }
    });
});
</script>
@endsection
