@extends('layouts.console')
@section('content')
<div class="rise rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-center gap-3">
        <div class="min-w-0 flex-1">
            <p class="font-display text-lg font-bold text-lp-deep">Mode fokus</p>
            <p class="mt-1 text-sm text-slate-500">Satu keputusan sekali jalan, urut prioritas. Keyboard: A setujui, R tolak, N lewati ke daftar. Di HP geser kartu ke kanan untuk setujui, ke kiri untuk membuka alasan tolak.</p>
        </div>
        <a href="/persetujuan" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Keluar fokus</a>
    </div>
    <p class="mt-3 text-xs font-semibold text-slate-500">Sisa menunggu: {{ $sisaFokus }}</p>
    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
        <div class="h-full rounded-full bg-lp-primary" style="width: {{ $sisaFokus > 0 ? max(8, 100 - min(92, $sisaFokus * 8)) : 100 }}%"></div>
    </div>
</div>
@if ($fokus)
    <div class="mt-4" id="kartu-fokus" style="touch-action: pan-y">
        @include('persetujuan._kartu', ['a' => $fokus, 'pola' => $pola, 'alasanCepat' => $alasanCepat, 'fokusMode' => true])
    </div>
    <script>
    (function () {
        var kartu = document.getElementById('kartu-fokus');
        if (!kartu) return;
        var setujui = kartu.querySelector('[data-tombol-setujui]');
        var tolak = kartu.querySelector('[data-tombol-tolak]');
        document.addEventListener('keydown', function (e) {
            var tag = (e.target.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.metaKey || e.ctrlKey) return;
            if (e.key === 'a' || e.key === 'A') { e.preventDefault(); if (setujui) setujui.click(); }
            if (e.key === 'r' || e.key === 'R') { e.preventDefault(); if (tolak) tolak.click(); }
            if (e.key === 'n' || e.key === 'N') { window.location.href = '/persetujuan'; }
        });
        var mulaiX = null;
        kartu.addEventListener('touchstart', function (e) { mulaiX = e.changedTouches[0].clientX; }, { passive: true });
        kartu.addEventListener('touchend', function (e) {
            if (mulaiX === null) return;
            var geser = e.changedTouches[0].clientX - mulaiX;
            mulaiX = null;
            if (geser > 90 && setujui) setujui.click();
            if (geser < -90) {
                var rincian = kartu.querySelector('[data-form-tolak] details');
                if (rincian) { rincian.open = true; rincian.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
            }
        }, { passive: true });
    })();
    </script>
@else
    <div class="mt-4">@include('partials.kosong', ['judul' => 'Antrean kosong', 'teks' => 'Semua keputusan sudah beres. Agen menangani chat di dalam pagar toko.'])</div>
@endif
@endsection
