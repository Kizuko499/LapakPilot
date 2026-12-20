@extends('layouts.console')
@section('content')
<div class="rise rounded-3xl bg-white p-4 shadow-sm sm:p-6">
    <p class="font-semibold text-lp-deep">Pesanan masuk</p>
    <p class="mt-1 text-sm text-slate-500">Semua pesanan toko, dari agen, persetujuan, maupun checkout langsung. Majukan statusnya di sini, pembeli melihat perubahan yang sama di Pesanan Saya dan Notifikasi.</p>
    <div class="mt-4 flex flex-wrap gap-2">
        <a href="/pesanan" class="rounded-full px-3 py-1 text-xs font-semibold {{ !$status ? 'bg-lp-primary text-white' : 'bg-lp-bg text-lp-deep' }}">Semua ({{ $hitung->sum() }})</a>
        @foreach ($label as $k => $v)
            <a href="/pesanan?status={{ $k }}" class="rounded-full px-3 py-1 text-xs font-semibold {{ $status === $k ? 'bg-lp-primary text-white' : 'bg-lp-bg text-lp-deep' }}">{{ $v }} ({{ $hitung[$k] ?? 0 }})</a>
        @endforeach
    </div>
    <div class="mt-4 space-y-3">
        @forelse ($orders as $o)
            @include('partials.kartu-pesanan-penjual', ['o' => $o, 'aksi' => true])
        @empty
            @include('partials.kosong', ['judul' => 'Belum ada pesanan pada filter ini', 'teks' => 'Pesanan dari agen, persetujuan, dan checkout langsung akan tampil di sini.'])
        @endforelse
    </div>
    @include('partials.pagination', ['paginator' => $orders])
</div>
@endsection
