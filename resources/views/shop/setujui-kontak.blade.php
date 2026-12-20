@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-md">
    <p class="font-display mt-6 text-xl font-semibold text-lp-ink">Persetujuan {{ $permintaan->labelJenis() }}</p>
    @if ($permintaan->masihBerlaku())
        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-sm leading-relaxed text-slate-600">Kamu meminta <span class="font-semibold text-lp-ink">{{ $permintaan->labelJenis() }}</span>
            menjadi <span class="font-semibold text-lp-ink">{{ $permintaan->nilai_baru }}</span>.
            Tautan ini kedaluwarsa {{ $permintaan->kedaluwarsa_at->translatedFormat('d M Y H:i') }} WIB dan hanya berlaku sekali.</p>
            <p class="mt-2 text-xs leading-relaxed text-slate-500">Bila bukan kamu yang meminta, jangan setujui. Batalkan permintaan dari halaman Keamanan akun dan ganti kata sandimu.</p>
            <form method="POST" action="/toko/pengaturan/keamanan/kontak/setujui/{{ $token }}" class="mt-4">@csrf
                <button class="btn-press w-full rounded-xl bg-lp-primary px-4 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">Setujui Perubahan</button>
            </form>
            <a href="/toko/pengaturan/keamanan" class="mt-3 block text-center text-sm font-semibold text-lp-deep">Kembali ke Keamanan akun</a>
        </div>
    @else
        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-sm leading-relaxed text-slate-600">Tautan persetujuan ini sudah kedaluwarsa atau sudah dipakai, jadi tidak ada perubahan yang diterapkan.</p>
            <a href="/toko/pengaturan/keamanan" class="btn-press mt-4 block rounded-xl bg-lp-primary px-4 py-3 text-center text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">Ke Keamanan Akun</a>
        </div>
    @endif
</div>
@endsection
