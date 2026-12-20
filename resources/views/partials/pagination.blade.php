@if ($paginator->hasPages())
    @php
        $halaman = $paginator->currentPage();
        $terakhir = $paginator->lastPage();
        $nomor = collect(range(max(1, $halaman - 2), min($terakhir, $halaman + 2)));
        if ($nomor->first() > 1) $nomor->prepend(1);
        if ($nomor->last() < $terakhir) $nomor->push($terakhir);
        $nomor = $nomor->unique()->values();
    @endphp
    <nav class="lp-pagination" aria-label="Navigasi halaman">
        <a href="{{ $paginator->previousPageUrl() ?: '#' }}" class="lp-page-panah {{ $paginator->onFirstPage() ? 'mati' : '' }}" aria-label="Halaman sebelumnya" @if ($paginator->onFirstPage()) aria-disabled="true" @endif>‹</a>
        @foreach ($nomor as $n)
            @if ($loop->index > 0 && $n - $nomor[$loop->index - 1] > 1)
                <span class="lp-page-titik" aria-hidden="true">…</span>
            @endif
            <a href="{{ $paginator->url($n) }}" class="lp-page-nomor {{ $n === $halaman ? 'aktif' : '' }}" @if ($n === $halaman) aria-current="page" @endif>{{ $n }}</a>
        @endforeach
        <a href="{{ $paginator->nextPageUrl() ?: '#' }}" class="lp-page-panah {{ ! $paginator->hasMorePages() ? 'mati' : '' }}" aria-label="Halaman berikutnya" @if (! $paginator->hasMorePages()) aria-disabled="true" @endif>›</a>
        <form method="GET" class="lp-page-ke">
            @foreach (request()->except('page') as $kunci => $nilai)
                @if (! is_array($nilai))<input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">@endif
            @endforeach
            <label for="ke-halaman-{{ $paginator->getPageName() }}">Ke halaman</label>
            <select id="ke-halaman-{{ $paginator->getPageName() }}" name="page" aria-label="Pilih halaman">
                @for ($i = 1; $i <= $terakhir; $i++)
                    <option value="{{ $i }}" @selected($i === $halaman)>{{ $i }}</option>
                @endfor
            </select>
            <button type="submit">GO</button>
        </form>
    </nav>
@endif
