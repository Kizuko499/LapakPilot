<!DOCTYPE html>
<html lang="id" class="{{ (session('preferensi.mode_tampilan') ?? auth()->user()?->preferences['mode_tampilan'] ?? 'terang') === 'gelap' ? 'gelap' : '' }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · LapakPilot</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-lp-bg font-sans text-slate-800 antialiased">
<main class="mx-auto flex min-h-screen max-w-5xl flex-col p-4 sm:p-8">
    <div class="flex items-center justify-between gap-3">
        <a href="/catatan/{{ $catatan->id }}" class="text-sm font-semibold text-lp-primary hover:underline">← Kembali ke catatan</a>
        <span id="nomor-slide" class="text-sm font-semibold text-slate-500"></span>
    </div>
    <section class="mt-4 flex flex-1 items-center rounded-3xl bg-white p-6 shadow-sm sm:p-12" aria-live="polite">
        <div id="slide-aktif" class="isi-catatan w-full text-lg"></div>
    </section>
    <div class="mt-4 flex items-center justify-between gap-3">
        <button id="slide-sebelum" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold">← Sebelumnya</button>
        <p class="hidden text-xs text-slate-400 sm:block">Pakai tombol panah kiri dan kanan. Slide dipisah judul besar atau pemisah slide.</p>
        <button id="slide-berikut" class="rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Berikutnya →</button>
    </div>
</main>
<script>
var slide = @json($slide);
var indeks = 0;
function tampil() {
    document.getElementById('slide-aktif').innerHTML = slide[indeks];
    document.getElementById('nomor-slide').textContent = 'Slide ' + (indeks + 1) + ' dari ' + slide.length;
    document.getElementById('slide-sebelum').disabled = indeks === 0;
    document.getElementById('slide-berikut').disabled = indeks === slide.length - 1;
}
document.getElementById('slide-sebelum').addEventListener('click', function () { if (indeks > 0) { indeks--; tampil(); } });
document.getElementById('slide-berikut').addEventListener('click', function () { if (indeks < slide.length - 1) { indeks++; tampil(); } });
document.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowRight' && indeks < slide.length - 1) { indeks++; tampil(); }
    if (e.key === 'ArrowLeft' && indeks > 0) { indeks--; tampil(); }
});
tampil();
</script>
</body>
</html>
