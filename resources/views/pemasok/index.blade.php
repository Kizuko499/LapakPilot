@extends('layouts.console')
@section('content')
<div class="rise rounded-xl bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="font-semibold text-lp-deep">Pemasok</p>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">Daftar pemasok yang dibandingkan agen saat menyusun usul pesan ulang. Harga satuan, jumlah minimum, dan waktu kirim menentukan pilihan termurah.</p>
        </div>
        <a href="/pemasok/baru" class="rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">+ Pemasok baru</a>
    </div>
    <div class="mt-4 overflow-x-auto">
        <table class="tnum w-full min-w-[640px] text-left text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500">
                    <th class="py-2 pr-3 font-medium">Pemasok</th>
                    <th class="py-2 pr-3 font-medium">Produk</th>
                    <th class="py-2 pr-3 font-medium">Harga satuan</th>
                    <th class="py-2 pr-3 font-medium">MOQ</th>
                    <th class="py-2 pr-3 font-medium">Kirim</th>
                    <th class="py-2 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $s)
                    <tr class="border-b border-slate-200">
                        <td class="py-3 pr-3 font-medium">{{ $s->name }}</td>
                        <td class="py-3 pr-3">{{ $s->product->name ?? 'Semua produk' }}</td>
                        <td class="py-3 pr-3">Rp{{ number_format($s->unit_price, 0, ',', '.') }}</td>
                        <td class="py-3 pr-3">{{ $s->moq }} pcs</td>
                        <td class="py-3 pr-3">{{ $s->lead_days }} hari</td>
                        <td class="py-3">
                            <a href="/pemasok/{{ $s->id }}/ubah" class="font-medium text-lp-primary hover:underline">Ubah</a>
                            <form method="POST" action="/pemasok/{{ $s->id }}" class="inline" onsubmit="return confirm('Hapus pemasok ini?')">@csrf @method('DELETE')
                                <button class="ml-2 font-medium text-lp-deep hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-3 text-slate-500">Belum ada pemasok. Tambahkan agar usul pesan ulang bisa membandingkan harga.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="rise mt-4 rounded-xl bg-white p-6 shadow-sm" style="--d:60ms">
    <p class="font-semibold text-lp-deep">Purchase Order</p>
    <p class="mt-1 text-sm text-slate-500">Terbentuk otomatis setiap kali kamu menyetujui usul pesan ulang yang memakai pemasok.</p>
    <div class="mt-3 space-y-2">
        @forelse ($purchaseOrders as $po)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 p-3 text-sm">
                <p><b>PO #{{ $po->id }}</b> · {{ $po->product->name ?? 'Produk' }} × {{ $po->qty }} dari {{ $po->supplier->name ?? 'pemasok lama' }}</p>
                <p class="font-medium">Rp{{ number_format($po->total, 0, ',', '.') }} · {{ ucfirst($po->status) }} · {{ $po->created_at->translatedFormat('d M H:i') }}</p>
            </div>
        @empty
            @include('partials.kosong', ['judul' => 'Belum ada Purchase Order', 'teks' => 'PO muncul di sini sesudah kamu menyetujui usul pesan ulang dari agen.'])
        @endforelse
    </div>
</div>
@endsection
