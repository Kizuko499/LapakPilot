@php
    $labelPengirimRiwayat = ['buyer' => $o->buyer_name, 'agent' => 'Agen AI toko', 'owner' => 'Penjual', 'system' => 'Sistem'];
    $adaSaringanRiwayat = ($saringNego['q'] ?? '') !== '' || ($saringNego['status'] ?? 'semua') !== 'semua';
@endphp
<div hidden data-riwayat-meta data-total="{{ $riwayatNego?->total() ?? 0 }}"
    data-tertampil="{{ $riwayatNego?->count() ?? 0 }}"
    data-halaman="{{ $riwayatNego?->currentPage() ?? 1 }}"
    data-ada-lagi="{{ $riwayatNego && $riwayatNego->hasMorePages() ? '1' : '0' }}"></div>
@forelse (($riwayatNego?->items() ?? []) as $m)
    <article class="rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed {{ $m->sender === 'buyer' ? 'bg-lp-bg text-slate-600' : 'bg-lp-sky/15 text-slate-700' }}">
        <p class="text-[11px] font-bold text-lp-deep">{{ $labelPengirimRiwayat[$m->sender] ?? $m->sender }} · {{ $m->created_at->translatedFormat('d M H:i') }}</p>
        <p class="mt-0.5 break-words whitespace-pre-line">{{ $m->body }}</p>
    </article>
@empty
    <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center">
        <p class="text-sm font-semibold text-lp-ink">{{ $adaSaringanRiwayat ? 'Tidak ada hasil untuk saringan ini' : 'Belum ada pesan' }}</p>
        <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $adaSaringanRiwayat ? 'Coba kata lain atau atur ulang status nego.' : 'Pesan nego dan chat pesanan ini akan tampil di sini.' }}</p>
    </div>
@endforelse
