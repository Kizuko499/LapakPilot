@php
    $terkait = \App\Models\CatatanTautan::with('catatan')
        ->where('store_id', $storeId)->where('jenis', $jenis)->where('target_id', $targetId)
        ->latest('id')->get()->filter(fn ($t) => $t->catatan && ! $t->catatan->trashed());
@endphp
<div class="mt-3 rounded-2xl border border-slate-200 bg-white p-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm font-bold text-lp-deep">Catatan terkait</p>
        <form method="POST" action="/catatan/cepat">@csrf
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <input type="hidden" name="target_id" value="{{ $targetId }}">
            <button class="rounded-lg bg-lp-primary px-3 py-1.5 text-xs font-semibold text-white">+ Catatan cepat</button>
        </form>
    </div>
    @forelse ($terkait as $t)
        <a href="/catatan/{{ $t->catatan->id }}" class="mt-2 block truncate text-sm font-semibold text-lp-primary hover:underline">{{ $t->catatan->judul }}</a>
    @empty
        <p class="mt-1 text-xs text-slate-400">Belum ada catatan tertaut.</p>
    @endforelse
</div>
