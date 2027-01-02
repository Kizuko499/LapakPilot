@extends('layouts.console')
@section('content')
<div class="mx-auto max-w-md">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm shadow-slate-100">
        <h1 class="font-display text-xl font-bold text-lp-deep">Kirim ulang aksi tersimpan</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-500">
            Verifikasi berhasil. Aksi <b>{{ $pending['label'] ?? 'sensitif' }}</b> belum dijalankan dan isianmu tersimpan di server.
            Tekan tombol di bawah untuk mengirimnya sekarang, atau batalkan dan ulangi dari halaman semula.
        </p>
        @if(session('sukses'))<p class="mt-3 rounded-2xl bg-lp-green/25 p-3 text-sm text-lp-deep">{{ session('sukses') }}</p>@endif
        <form method="POST" action="{{ $pending['path'] }}" class="mt-5">
            @csrf
            @foreach($isian as [$nama, $nilai])
                @if($nama !== '_method')
                <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
                @endif
            @endforeach
            @php $metode = collect($isian)->firstWhere(0, '_method')[1] ?? null; @endphp
            @if($metode)@method($metode)@endif
            <button class="w-full rounded-full bg-lp-primary px-5 py-3 text-sm font-bold text-white">Kirim ulang aksi ini</button>
        </form>
        <a href="{{ $pending['kembali'] ?? '/konsol' }}" class="mt-4 inline-block text-sm font-semibold text-lp-primary underline">Batal, kembali ke halaman semula</a>
    </div>
</div>
@endsection
