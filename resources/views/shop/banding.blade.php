@extends('layouts.shop')
@section('content')
<div class="mx-auto max-w-2xl">
  <p class="font-display text-xl font-semibold text-lp-ink">Bantuan Banding Moderasi</p>
  <p class="mt-1 text-sm text-slate-500">Toko dibekukan, produk disembunyikan, atau akun dibatasi admin platform. Ajukan banding dengan alasan jelas, keputusan admin tercatat.</p>
  @if(session('sukses'))
    <div class="mt-4 rounded-2xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-700">{{ session('sukses') }}</div>
  @endif
  @if(session('gagal') || $errors->any())
    <div class="mt-4 rounded-2xl bg-sky-50 p-4 text-sm font-semibold text-blue-800">{{ session('gagal') ?? $errors->first() }}</div>
  @endif
  @if($target->isEmpty())
    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600">Tidak ada tindakan moderasi aktif pada akun atau tokomu, jadi belum ada yang perlu dibanding.</div>
  @else
    <form method="post" action="/banding" class="mt-4 grid gap-4 rounded-2xl border border-slate-200 bg-white p-5">
      @csrf
      <label class="grid gap-2 text-sm font-semibold text-slate-700">Target banding
        <select name="target" required class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 font-normal">
          @foreach($target as $item)
            <option value="{{ $item['jenis'] }}:{{ $item['id'] }}">{{ $item['nama'] }}</option>
          @endforeach
        </select>
      </label>
      <label class="grid gap-2 text-sm font-semibold text-slate-700">Alasan banding
        <textarea name="alasan" rows="5" required minlength="10" maxlength="1000" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 font-normal" placeholder="Jelaskan kronologi dan bukti perbaikanmu"></textarea>
      </label>
      <button type="submit" class="rounded-full bg-blue-700 px-5 py-3 text-sm font-bold text-white">Kirim banding</button>
    </form>
  @endif
  @foreach($riwayat as $item)
    <div class="mt-3 rounded-2xl border border-slate-200 bg-white p-4">
      <p class="text-sm font-bold text-lp-ink">{{ ucfirst($item->jenis) }} · {{ ucfirst($item->status) }}</p>
      <p class="mt-1 text-sm text-slate-600">{{ $item->alasan }}</p>
      @if($item->keputusan)
        <p class="mt-1 text-sm text-slate-600">Keputusan admin: {{ $item->keputusan }}</p>
      @endif
    </div>
  @endforeach
</div>
@endsection
