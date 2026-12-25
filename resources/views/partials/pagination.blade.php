@if ($paginator->hasPages())
    @php
        $halaman = $paginator->currentPage();
        $terakhir = $paginator->lastPage();
        $namaHalaman = $paginator->getPageName();
        $idKeHalaman = 'ke-halaman-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $namaHalaman);
        $nomor = collect(range(max(1, $halaman - 2), min($terakhir, $halaman + 2)));
        if ($nomor->first() > 1) $nomor->prepend(1);
        if ($nomor->last() < $terakhir) $nomor->push($terakhir);
        $nomor = $nomor->unique()->values();
    @endphp
    <nav class="lp-pagination" aria-label="Navigasi halaman">
        <div class="lp-page-utama">
            @if ($paginator->onFirstPage())
                <span class="lp-page-panah mati" aria-label="Halaman sebelumnya" aria-disabled="true">@include('partials.ikon-dropdown', ['nama' => 'kiri', 'kelas' => 'ikon-chevron-page'])</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="lp-page-panah" aria-label="Halaman sebelumnya" rel="prev">@include('partials.ikon-dropdown', ['nama' => 'kiri', 'kelas' => 'ikon-chevron-page'])</a>
            @endif
            @foreach ($nomor as $n)
                @if ($loop->index > 0 && $n - $nomor[$loop->index - 1] > 1)
                    <span class="lp-page-titik" aria-hidden="true">…</span>
                @endif
                <a href="{{ $paginator->url($n) }}" class="lp-page-nomor {{ $n === $halaman ? 'aktif' : '' }}" aria-label="Halaman {{ $n }}" @if ($n === $halaman) aria-current="page" @endif>{{ $n }}</a>
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="lp-page-panah" aria-label="Halaman berikutnya" rel="next">@include('partials.ikon-dropdown', ['nama' => 'kanan', 'kelas' => 'ikon-chevron-page'])</a>
            @else
                <span class="lp-page-panah mati" aria-label="Halaman berikutnya" aria-disabled="true">@include('partials.ikon-dropdown', ['nama' => 'kanan', 'kelas' => 'ikon-chevron-page'])</span>
            @endif
        </div>
        <span class="lp-page-pemisah" aria-hidden="true"></span>
        <form method="GET" class="lp-page-ke">
            @foreach (request()->except($namaHalaman) as $kunci => $nilai)
                @if (! is_array($nilai))<input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">@endif
            @endforeach
            <label for="{{ $idKeHalaman }}">Ke halaman</label>
            <input id="{{ $idKeHalaman }}" name="{{ $namaHalaman }}" type="number" inputmode="numeric" min="1" max="{{ $terakhir }}" step="1" value="{{ $halaman }}" aria-label="Nomor halaman, 1 sampai {{ $terakhir }}" required>
            <button type="submit" aria-label="Buka halaman yang dipilih">Go</button>
        </form>
    </nav>
@endif
