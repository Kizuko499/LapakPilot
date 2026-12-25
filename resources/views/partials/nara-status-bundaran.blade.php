@php
    $setelanStatusNara = \App\Support\BatasanNara::dariToko($lpStore ?? null);
    $statusBundaranNara = \App\Support\BatasanNara::status($setelanStatusNara);
    $pesanStatusNara = \App\Support\BatasanNara::penolakan($lpStore ?? null, 'chat')
        ?? 'Nara belum bisa membuka chat saat ini. Periksa Pengaturan Nara.';
    $jamStatusNara = \App\Support\BatasanNara::labelJam($setelanStatusNara);
    $sekarangStatusNara = now('Asia/Jakarta')->format('H.i');
@endphp
{{-- Bundaran status: Nara mati, chat mati, atau di luar jam aktif tetap
     terlihat sebagai penanda jujur, tanpa panel chat. Server tetap menolak
     chat dan aksi Nara sampai batasan pemilik mengizinkan lagi. --}}
<button id="tombol-agen-status" type="button" class="tombol-agen nara-status-bundaran" data-nara-bundaran="status"
    style="position:fixed;z-index:95;width:56px;height:56px;right:calc(var(--lp-nara-right,28px) + env(safe-area-inset-right,0px));bottom:calc(var(--lp-nara-bottom,28px) + env(safe-area-inset-bottom,0px));border-radius:999px"
    aria-label="{{ $statusBundaranNara }}. Lihat alasan dan pengaturan Nara"
    aria-haspopup="dialog" aria-controls="panel-status-nara" aria-expanded="false"
    title="{{ $statusBundaranNara }}, klik untuk alasan dan pengaturan">
    <span class="maskot-agen tombol-agen-maskot" aria-hidden="true"></span>
    <span class="tombol-agen-lencana" aria-hidden="true">Nara</span>
    <span class="nara-status-titik" aria-hidden="true"></span>
</button>
<section id="panel-status-nara" class="nara-status-panel" role="dialog" aria-modal="false"
    aria-labelledby="judul-status-nara" hidden>
    <div class="nara-status-kepala">
        <span class="maskot-agen nara-status-avatar" aria-hidden="true"></span>
        <div class="min-w-0">
            <p class="nara-status-eyebrow">Status Nara</p>
            <h2 id="judul-status-nara">{{ $statusBundaranNara }}</h2>
        </div>
        <button type="button" class="nara-status-tutup" data-status-nara-tutup aria-label="Tutup status Nara"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    </div>
    <p class="nara-status-pesan">{{ $pesanStatusNara }}</p>
    <p class="nara-status-jam">Jam aktif {{ $jamStatusNara }} · sekarang {{ $sekarangStatusNara }} WIB</p>
    <a class="nara-status-atur" href="/pengaturan-nara?tab=lanjutan">Atur jam dan batasan Nara</a>
</section>
<script>
(function () {
    var tombol = document.getElementById('tombol-agen-status');
    var panel = document.getElementById('panel-status-nara');
    if (!tombol || !panel) return;
    var tutup = panel.querySelector('[data-status-nara-tutup]');
    function atur(buka, fokus) {
        panel.hidden = !buka;
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        if (buka && fokus !== false && tutup) tutup.focus({ preventScroll: true });
        if (!buka && fokus !== false) tombol.focus({ preventScroll: true });
    }
    tombol.addEventListener('click', function () { atur(panel.hidden); });
    if (tutup) tutup.addEventListener('click', function () { atur(false); });
    document.addEventListener('click', function (e) {
        if (!panel.hidden && !panel.contains(e.target) && !tombol.contains(e.target)) atur(false, false);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.hidden) atur(false);
    });
})();
</script>
