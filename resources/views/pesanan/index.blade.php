@extends('layouts.console')
@section('content')
<div class="rise rounded-xl bg-white p-6 shadow-sm">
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
            <div class="rounded-xl border border-slate-200 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-medium">#{{ $o->id }} · {{ $o->product->name ?? 'Produk' }} × {{ $o->qty }}</p>
                        <p class="text-sm text-slate-500">{{ $o->buyer_name }} · Rp{{ number_format($o->final_price, 0, ',', '.') }} · {{ $o->created_at->translatedFormat('d M H:i') }} · {{ $o->source === 'agent' ? 'oleh agen' : ($o->conversation_id ? 'sesudah persetujuanmu' : 'checkout langsung') }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ \App\Support\StatusPesanan::warna($o->status) }}">{{ $label[$o->status] ?? $o->status }}</span>
                </div>
                <div class="max-w-md">@include('partials.linimasa-pesanan', ['order' => $o])</div>
                @if (!in_array($o->status, ['done', 'cancelled']))
                    <div class="mt-3 flex flex-wrap gap-2">
                        @php $idx = array_search($o->status, $alur); $berikut = $alur[$idx + 1] ?? null; @endphp
                        @if ($berikut)
                            <form method="POST" action="/pesanan/{{ $o->id }}/status">@csrf
                                <input type="hidden" name="status" value="{{ $berikut }}">
                                <button class="btn-press rounded-lg bg-lp-primary px-3 py-1.5 text-xs font-semibold text-white">Jadikan {{ $label[$berikut] }}</button>
                            </form>
                        @endif
                        <form method="POST" action="/pesanan/{{ $o->id }}/status" onsubmit="return confirm('Batalkan pesanan ini? Stok dikembalikan.')">@csrf
                            <input type="hidden" name="status" value="cancelled">
                            <button class="btn-press rounded-lg border border-lp-deep px-3 py-1.5 text-xs font-semibold text-lp-deep">Batalkan</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            @include('partials.kosong', ['judul' => 'Belum ada pesanan pada filter ini', 'teks' => 'Pesanan dari agen, persetujuan, dan checkout langsung akan tampil di sini.'])
        @endforelse
    </div>
</div>
@endsection
