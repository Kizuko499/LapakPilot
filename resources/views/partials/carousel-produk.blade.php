{{-- Carousel media produk: geser sentuh, drag mouse, indikator, thumbnail, video bisa diputar.
     Dipakai halaman produk pembeli dan pratinjau pembeli di katalog penjual. --}}
@php
    $daftarMedia = \App\Support\MediaProduk::daftar($product);
    $fotoUtama = $daftarMedia->firstWhere('type', 'foto');
@endphp
@if ($daftarMedia->isEmpty())
    <div class="mt-3 flex aspect-square items-center justify-center rounded-2xl bg-lp-bg text-6xl font-bold text-lp-deep">{{ substr($product->name, 0, 1) }}</div>
@else
<div class="lp-carousel mt-3" data-carousel>
    <div class="lp-carousel-viewport">
        <div class="lp-carousel-track" data-carousel-track tabindex="0" role="region" aria-label="Foto dan video {{ $product->name }}">
            @foreach ($daftarMedia as $m)
                <div class="lp-carousel-slide" data-carousel-slide>
                    @if ($m->type === 'video')
                        <video class="lp-carousel-media" data-carousel-video preload="metadata" playsinline
                               @if ($fotoUtama) poster="{{ $fotoUtama->url }}" @endif
                               src="{{ $m->url }}"></video>
                        <button type="button" class="lp-carousel-play" data-carousel-play aria-label="Putar video {{ $product->name }}">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg>
                        </button>
                        <span class="lp-carousel-badge-video">Video</span>
                    @else
                        <img src="{{ $m->url }}" alt="{{ $product->name }}{{ $loop->first ? '' : ' foto ' . ($loop->index + 1) }}"
                             class="lp-carousel-media" @if (! $loop->first) loading="lazy" @endif draggable="false">
                    @endif
                </div>
            @endforeach
        </div>
        @if ($daftarMedia->count() > 1)
            <button type="button" class="lp-carousel-nav lp-carousel-prev" data-carousel-prev aria-label="Media sebelumnya">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
            </button>
            <button type="button" class="lp-carousel-nav lp-carousel-next" data-carousel-next aria-label="Media berikutnya">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
            </button>
            <span class="lp-carousel-counter tnum" data-carousel-counter>1/{{ $daftarMedia->count() }}</span>
        @endif
    </div>
    @if ($daftarMedia->count() > 1)
        <div class="lp-carousel-dots" data-carousel-dots aria-hidden="true">
            @foreach ($daftarMedia as $m)
                <span class="lp-carousel-dot{{ $loop->first ? ' aktif' : '' }}"></span>
            @endforeach
        </div>
        <div class="lp-carousel-thumbs" data-carousel-thumbs>
            @foreach ($daftarMedia as $m)
                <button type="button" class="lp-carousel-thumb{{ $loop->first ? ' aktif' : '' }}" data-carousel-thumb="{{ $loop->index }}"
                        aria-label="Lihat {{ $m->type === 'video' ? 'video' : 'foto ' . ($loop->index + 1) }} {{ $product->name }}">
                    @if ($m->type === 'video')
                        @if ($fotoUtama)<img src="{{ $fotoUtama->url }}" alt="" loading="lazy" draggable="false">@endif
                        <span class="lp-carousel-thumb-play">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg>
                        </span>
                    @else
                        <img src="{{ $m->url }}" alt="" loading="lazy" draggable="false">
                    @endif
                </button>
            @endforeach
        </div>
    @endif
</div>
<script>
(function () {
    document.querySelectorAll('[data-carousel]').forEach(function (root) {
        if (root.dataset.siap) return;
        root.dataset.siap = '1';
        var track = root.querySelector('[data-carousel-track]');
        var slides = root.querySelectorAll('[data-carousel-slide]');
        var dots = root.querySelectorAll('.lp-carousel-dot');
        var thumbs = root.querySelectorAll('[data-carousel-thumb]');
        var counter = root.querySelector('[data-carousel-counter]');
        var aktif = 0;
        function ke(i) {
            aktif = Math.max(0, Math.min(slides.length - 1, i));
            track.scrollTo({ left: aktif * track.clientWidth, behavior: 'smooth' });
            segar();
        }
        function segar() {
            dots.forEach(function (d, i) { d.classList.toggle('aktif', i === aktif); });
            thumbs.forEach(function (t, i) { t.classList.toggle('aktif', i === aktif); });
            if (counter) counter.textContent = (aktif + 1) + '/' + slides.length;
            slides.forEach(function (s, i) {
                if (i !== aktif) {
                    var v = s.querySelector('[data-carousel-video]');
                    if (v && !v.paused) v.pause();
                }
            });
        }
        var gulirTimer = null;
        track.addEventListener('scroll', function () {
            clearTimeout(gulirTimer);
            gulirTimer = setTimeout(function () {
                var i = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
                if (i !== aktif) { aktif = i; segar(); }
            }, 60);
        }, { passive: true });
        var prev = root.querySelector('[data-carousel-prev]');
        var next = root.querySelector('[data-carousel-next]');
        if (prev) prev.addEventListener('click', function () { ke(aktif - 1); });
        if (next) next.addEventListener('click', function () { ke(aktif + 1); });
        thumbs.forEach(function (t) {
            t.addEventListener('click', function () { ke(parseInt(t.dataset.carouselThumb, 10)); });
        });
        track.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') { e.preventDefault(); ke(aktif - 1); }
            if (e.key === 'ArrowRight') { e.preventDefault(); ke(aktif + 1); }
        });
        // Drag mouse di desktop. Sentuh memakai gulir bawaan track.
        var drag = null;
        track.addEventListener('pointerdown', function (e) {
            if (e.pointerType !== 'mouse') return;
            drag = { x: e.clientX, kiri: track.scrollLeft, gerak: false };
            track.classList.add('dragging');
        });
        track.addEventListener('pointermove', function (e) {
            if (!drag) return;
            var dx = e.clientX - drag.x;
            if (Math.abs(dx) > 4) drag.gerak = true;
            track.scrollLeft = drag.kiri - dx;
        });
        function lepasDrag() {
            if (!drag) return;
            var gerak = drag.gerak;
            drag = null;
            track.classList.remove('dragging');
            if (gerak) ke(Math.round(track.scrollLeft / Math.max(1, track.clientWidth)));
        }
        track.addEventListener('pointerup', lepasDrag);
        track.addEventListener('pointercancel', lepasDrag);
        track.addEventListener('pointerleave', lepasDrag);
        // Video: tombol putar besar, lalu kontrol bawaan peramban.
        root.querySelectorAll('[data-carousel-play]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var video = btn.parentElement.querySelector('[data-carousel-video]');
                if (!video) return;
                video.controls = true;
                btn.classList.add('hidden');
                video.play();
            });
        });
        segar();
    });
})();
</script>
@endif
