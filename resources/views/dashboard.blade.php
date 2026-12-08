@extends('layouts.console')
@section('content')
<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Produk aktif</p>
        <p class="mt-1 text-lg font-bold text-lp-deep sm:text-xl lg:text-2xl">{{ $produk }}</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Pesanan 30 hari</p>
        <p class="mt-1 text-lg font-bold text-lp-deep sm:text-xl lg:text-2xl">{{ $pesanan }}</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Omzet simulasi 30 hari</p>
        <p class="mt-1 text-lg font-bold text-lp-ungu sm:text-xl lg:text-2xl">Rp{{ number_format($omzet, 0, ',', '.') }}</p>
    </div>
</div>
<div class="mt-4 rounded-xl bg-white p-6 shadow-sm">
    <p class="font-semibold text-lp-deep">Mode Rencana</p>
    <p class="mt-1 text-sm text-slate-500">Perintah satu kalimat, agen memecahnya jadi langkah yang tampil dan tercatat di jurnal. Contoh: "Naikkan harga Kaos Polos Premium 5000, cek stok kritis, lalu buatkan promo bundel".</p>
    <form method="POST" action="/rencana" class="mt-3 flex gap-2">
        @csrf
        <input name="perintah" required placeholder="Tulis perintah untuk agen..." value="{{ session('perintah_terakhir') }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white hover:bg-lp-deep">Jalankan</button>
    </form>
    @if (session('rencana'))
        <div class="mt-4 space-y-2">
            @foreach (session('rencana') as $l)
                <div class="flex gap-3 rounded-lg bg-lp-bg px-3 py-2 text-sm">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $l['status'] === 'selesai' ? 'bg-lp-green text-lp-deep' : ($l['status'] === 'gagal' ? 'bg-lp-deep text-white' : 'bg-lp-sky text-lp-deep') }}">{{ $loop->iteration }}</span>
                    <p><span class="font-semibold">{{ $l['judul'] }}.</span> {{ $l['detail'] }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
