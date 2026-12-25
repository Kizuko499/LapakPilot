@if (! empty($berkas))
<div class="kartu-berkas agen-masuk" data-kartu-berkas>
    @include('partials.ikon-dokumen', ['format' => $berkas['format'], 'kelas' => 'kartu-berkas-ikon-gambar'])
    <span class="min-w-0 flex-1">
        <span class="block truncate text-sm font-bold">{{ $berkas['judul'] }}</span>
        <span class="block truncate text-xs opacity-70">{{ $berkas['nama'] }} · {{ $berkas['ukuran'] }} · berlaku sampai {{ $berkas['berlaku_sampai'] }}</span>
    </span>
    @if (! empty($berkas['url']) && \App\Support\UrlAman::boleh($berkas['url']))
        <a href="{{ $berkas['url'] }}" download class="kartu-berkas-unduh">Unduh {{ $berkas['format_label'] }}</a>
    @else
        <span class="text-xs font-semibold opacity-70">Tautan kedaluwarsa, minta buat lagi</span>
    @endif
</div>
@endif
