@extends('layouts.console')
@section('content')
<div class="rise rounded-xl bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="font-display text-lg font-semibold text-lp-deep">Statistik agen {{ $toko->name }}</p>
            <p class="teks-baca mt-1 text-sm text-slate-500">Dihitung dari pesanan dan Antrean Persetujuan toko ini. Pesanan menunggu persetujuan atau batal tidak dihitung sebagai nego berhasil, dan diskon kupon tidak ikut dihitung sebagai hemat negosiasi.</p>
        </div>
        <span class="rounded-full bg-lp-sky/20 px-3 py-1 text-xs font-semibold text-lp-deep">Jam agen {{ $toko->jamKerjaLabel() }}</span>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-lp-sky/50 bg-white p-4">
            <p class="text-sm text-slate-500">Nego berhasil</p>
            <p class="tnum font-display mt-1 text-3xl font-bold text-lp-deep">{{ number_format($statistik['nego_berhasil'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Pesanan berdiskon dari agen atau chat yang sudah lanjut.</p>
        </div>
        <div class="rounded-xl border border-lp-sky/50 bg-white p-4">
            <p class="text-sm text-slate-500">Rata-rata diskon</p>
            <p class="tnum font-display mt-1 text-3xl font-bold text-lp-deep">{{ number_format($statistik['rata_rata_diskon_persen'], 1, ',', '.') }}%</p>
            <p class="mt-1 text-xs text-slate-500">Rata-rata persen potongan per pesanan nego berhasil.</p>
        </div>
        <div class="rounded-xl border border-lp-sky/50 bg-white p-4">
            <p class="text-sm text-slate-500">Eskalasi ke pemilik</p>
            <p class="tnum font-display mt-1 text-3xl font-bold text-lp-deep">{{ number_format($statistik['eskalasi'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($statistik['eskalasi_menunggu'], 0, ',', '.') }} masih menunggu keputusan.</p>
        </div>
        <div class="rounded-xl border border-lp-green/60 bg-lp-green/10 p-4">
            <p class="text-sm text-slate-500">Total hemat pembeli</p>
            <p class="tnum font-display mt-1 text-3xl font-bold text-lp-deep">Rp{{ number_format($statistik['hemat_pembeli'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Selisih total katalog dan harga nego pada pesanan berhasil.</p>
        </div>
    </div>
</div>

<div class="rise mt-4 rounded-xl bg-white p-6 shadow-sm" style="--d:60ms">
    <div class="flex items-center justify-between gap-3">
        <p class="font-display font-semibold text-lp-deep">Nego berhasil terbaru</p>
        <a href="/persetujuan" class="text-sm font-medium text-lp-primary hover:underline">Lihat Antrean Persetujuan</a>
    </div>
    <div class="mt-3 overflow-x-auto">
        <table class="w-full min-w-[640px] text-sm">
            <thead>
                <tr class="border-b border-lp-sky/50 text-left text-slate-500">
                    <th class="py-2 pr-3 font-medium">Pesanan</th>
                    <th class="py-2 pr-3 font-medium">Pembeli</th>
                    <th class="py-2 pr-3 font-medium">Harga katalog</th>
                    <th class="py-2 pr-3 font-medium">Harga nego</th>
                    <th class="py-2 font-medium">Hemat</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($statistik['pesanan_nego_terbaru'] as $baris)
                    <tr class="border-b border-slate-200">
                        <td class="py-3 pr-3">
                            <span class="font-medium">#{{ $baris['order']->id }} {{ $baris['order']->product->name ?? 'Produk' }}</span>
                            <span class="block text-xs text-slate-500">{{ $baris['order']->qty }} pcs · {{ $baris['order']->created_at->translatedFormat('d M Y') }}</span>
                        </td>
                        <td class="py-3 pr-3">{{ $baris['order']->buyer_name }}</td>
                        <td class="tnum py-3 pr-3">Rp{{ number_format($baris['total_katalog'], 0, ',', '.') }}</td>
                        <td class="tnum py-3 pr-3">Rp{{ number_format($baris['harga_nego'], 0, ',', '.') }}</td>
                        <td class="tnum py-3 font-semibold text-lp-deep">Rp{{ number_format($baris['hemat'], 0, ',', '.') }} <span class="text-xs font-medium text-slate-500">({{ number_format($baris['diskon_persen'], 1, ',', '.') }}%)</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-slate-500">Belum ada nego berhasil. Angka akan muncul dari pesanan agen atau chat pertama yang berdiskon dan lanjut.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-slate-500">Harga katalog mengikuti katalog produk saat statistik dibuka karena pesanan lama tidak menyimpan potret harga katalog. Harga final, jumlah, status, dan eskalasi tetap dari data server.</p>
</div>
@endsection
