@extends('layouts.console')
@section('content')
<style>
.ro-tab{display:flex;gap:2px;width:fit-content;max-width:100%;overflow-x:auto;padding:4px;border:1px solid #dbeafe;border-radius:999px;background:#fff;box-shadow:0 1px 3px rgb(15 23 42/.06);scroll-padding-inline:16px;scrollbar-width:none}
.ro-tab::-webkit-scrollbar{display:none}
.ro-tab-item{flex:none;min-height:40px;display:inline-flex;align-items:center;padding:8px 16px;border-radius:999px;color:#1e40af;font-size:.88rem;font-weight:700;white-space:nowrap;text-decoration:none}
.ro-tab-item:hover{background:#eff6ff}
.ro-tab-item.aktif{background:#1d4ed8;color:#fff}
html.gelap .ro-tab{background:#16233c;border-color:#2a3f66}
html.gelap .ro-tab-item{color:#7dd3fc}
html.gelap .ro-tab-item:hover{background:#1e3a5f}
html.gelap .ro-tab-item.aktif{background:#1d4ed8;color:#fff}
</style>
<div class="mb-4 min-w-0">
    <p class="text-sm text-slate-500">Angka toko dan tindak lanjutnya dalam satu menu. Semua angka dihitung server dari data toko ini, tab Tugas Optimasi berisi pekerjaan yang perlu dikerjakan, bukan salinan angka.</p>
    <nav id="tab-rekap-optimasi" class="ro-tab lp-segmented lp-subtab mt-3" data-segmented aria-label="Tab Rekap dan Optimasi">
        @foreach ($tabList as $kunciTab => $labelTab)
            <a href="/rekap-optimasi?tab={{ $kunciTab }}"
                class="ro-tab-item lp-subtab-item {{ $kunciTab === $tabAktif ? 'aktif-seg aktif' : '' }}"
                @if ($kunciTab === $tabAktif) aria-current="page" @endif>{{ $labelTab }}</a>
        @endforeach
    </nav>
    <script>document.querySelector('#tab-rekap-optimasi [aria-current="page"]')?.scrollIntoView({block:'nearest',inline:'center'});</script>
</div>

@if ($tabAktif === 'tugas' || $tabAktif === 'staf')
    @include('optimasi.partials.isi')
@else
    @include('rekap.partials.isi')
@endif

@if ($tabAktif === 'ringkasan')
    <section id="digest" class="mt-6 scroll-mt-24">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="font-display text-lg font-bold text-slate-900">Digest mingguan</h2>
            <p class="text-xs text-slate-500">Ringkasan mingguan yang sama dengan halaman digest lama.</p>
        </div>
        @include('digest.partials.isi')
    </section>
@endif
@endsection
