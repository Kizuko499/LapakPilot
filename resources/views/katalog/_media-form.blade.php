{{-- Media produk: maksimal 9 foto dan 1 video. Urutan, hapus, dan foto utama
     dikirim sebagai token ke server, validasi tipe dan ukuran tetap di server. --}}
@php
    $mediaFoto = ($media ?? collect())->where('type', 'foto')->values();
    $mediaVideo = ($media ?? collect())->firstWhere('type', 'video');
@endphp
<div class="space-y-3 rounded-xl border border-slate-200 p-4" data-media-form>
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <p class="text-sm font-medium">Foto dan video produk</p>
        <p class="tnum text-xs font-semibold text-lp-deep" data-media-hitung>{{ $mediaFoto->count() }}/9 foto · {{ $mediaVideo ? 1 : 0 }}/1 video</p>
    </div>
    <p class="text-xs leading-relaxed text-slate-500">
        Maksimal <strong>9 foto</strong> (JPG, PNG, atau WebP, maks 5 MB per foto) dan <strong>1 video</strong>
        (MP4 atau WebM, maks 30 MB). Foto pertama berlabel Utama tampil di kartu produk.
        Geser petak atau pakai tombol panah untuk mengubah urutan carousel pembeli.
    </p>
    <div class="lp-upload">
        @include('partials.lp-upload-drop', [
            'namaInput' => 'foto[]',
            'accept' => 'image/jpeg,image/png,image/webp',
            'multiple' => true,
            'ringkas' => true,
            'judul' => 'Seret foto produk',
            'subjudul' => 'maksimal 9 foto dan 1 video',
            'atributInput' => 'data-media-input-foto',
        ])
        <div class="lp-media-grid" data-media-grid>
            @foreach ($mediaFoto as $m)
                <div class="lp-media-tile{{ $m->is_primary ? ' utama' : '' }}" data-media-tile data-token="{{ $m->id }}" draggable="true">
                    <img src="{{ $m->url }}" alt="Foto {{ $product->name }}" draggable="false">
                    @if ($m->is_primary)<span class="lp-media-label" data-media-label>Utama</span>@endif
                    <div class="lp-media-aksi">
                        <button type="button" data-media-geser="-1" aria-label="Geser foto ke kiri">&larr;</button>
                        <button type="button" data-media-utama>Utama</button>
                        <button type="button" data-media-hapus>Hapus</button>
                        <button type="button" data-media-geser="1" aria-label="Geser foto ke kanan">&rarr;</button>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="lp-upload-status" data-media-status role="status"></p>
        <div class="lp-upload-file" data-media-video-row>
            <span class="lp-upload-file-ico" data-media-video-tile @if (! $mediaVideo) hidden @endif>
                <video @if ($mediaVideo) src="{{ $mediaVideo->url }}" @endif muted playsinline preload="metadata" data-media-video-preview></video>
            </span>
            <span class="lp-upload-file-ico" data-media-video-ikon @if ($mediaVideo) hidden @endif aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7Z"/></svg></span>
            <p class="lp-upload-file-nama" data-media-video-nama>{{ $mediaVideo ? 'Video produk terpasang' : 'Belum ada video' }}</p>
            <label class="btn-press cursor-pointer rounded-lg border border-lp-primary px-3 py-2 text-xs font-semibold text-lp-deep">
                <span data-media-video-label>{{ $mediaVideo ? 'Ganti video' : 'Tambah video' }}</span>
                <input type="file" name="video" accept="video/mp4,video/webm" class="hidden" data-media-input-video>
            </label>
            <button type="button" class="lp-upload-file-hapus" data-media-hapus-video aria-label="Hapus video" @if (! $mediaVideo) hidden @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
            </button>
        </div>
        <p class="text-xs text-slate-500">Video tampil sesudah foto di carousel dan bisa diputar pembeli.</p>
    </div>
    <input type="hidden" name="urutan_media" data-media-urutan value="{{ $mediaFoto->pluck('id')->implode(',') }}">
    <input type="hidden" name="utama_media" data-media-utama-input value="{{ $mediaFoto->firstWhere('is_primary', true)?->id ?? $mediaFoto->first()?->id }}">
    <span data-media-hapus-wadah></span>
    <input type="hidden" name="hapus_video" value="0" data-media-hapus-video-input>
</div>
<script>
(function () {
    var root = document.querySelector('[data-media-form]');
    if (!root || root.dataset.siap) return;
    root.dataset.siap = '1';
    var grid = root.querySelector('[data-media-grid]');
    var dropFoto = root.querySelector('[data-lp-upload-drop]');
    var statusMedia = root.querySelector('[data-media-status]');
    var barisVideo = root.querySelector('[data-media-video-row]');
    var ikonVideo = root.querySelector('[data-media-video-ikon]');
    var namaVideo = root.querySelector('[data-media-video-nama]');
    var labelVideo = root.querySelector('[data-media-video-label]');
    var tombolHapusVideo = root.querySelector('[data-media-hapus-video]');
    var inputFoto = root.querySelector('[data-media-input-foto]');
    var inputVideo = root.querySelector('[data-media-input-video]');
    var urutanInput = root.querySelector('[data-media-urutan]');
    var utamaInput = root.querySelector('[data-media-utama-input]');
    var hapusWadah = root.querySelector('[data-media-hapus-wadah]');
    var hitung = root.querySelector('[data-media-hitung]');
    var videoTile = root.querySelector('[data-media-video-tile]');
    var videoPreview = root.querySelector('[data-media-video-preview]');
    var hapusVideoInput = root.querySelector('[data-media-hapus-video-input]');
    var berkasBaru = [];
    var adaVideo = !videoTile.hidden;

    function petak() { return Array.prototype.slice.call(grid.querySelectorAll('[data-media-tile]')); }
    function sinkron() {
        var aktif = petak().filter(function (t) { return !t.classList.contains('dihapus'); });
        urutanInput.value = aktif.map(function (t) { return t.dataset.token; }).join(',');
        if (!aktif.some(function (t) { return t.dataset.token === utamaInput.value; })) {
            utamaInput.value = aktif.length ? aktif[0].dataset.token : '';
        }
        petak().forEach(function (t) {
            var utama = t.dataset.token === utamaInput.value && !t.classList.contains('dihapus');
            t.classList.toggle('utama', utama);
            var label = t.querySelector('[data-media-label]');
            if (utama && !label) {
                label = document.createElement('span');
                label.className = 'lp-media-label';
                label.dataset.mediaLabel = '';
                label.textContent = 'Utama';
                t.appendChild(label);
            }
            if (!utama && label) label.remove();
        });
        hitung.textContent = aktif.length + '/9 foto · ' + (adaVideo ? 1 : 0) + '/1 video';
        dropFoto.style.display = aktif.length >= 9 ? 'none' : '';
        grid.style.display = aktif.length ? '' : 'none';
    }
    function bangunInputFoto() {
        var dt = new DataTransfer();
        berkasBaru.forEach(function (f) { dt.items.add(f); });
        inputFoto.files = dt.files;
        petak().filter(function (t) { return t.dataset.token.indexOf('baru-') === 0; })
            .forEach(function (t, i) { t.dataset.token = 'baru-' + i; });
        if (utamaInput.value.indexOf('baru-') === 0) {
            var utamaTile = grid.querySelector('.lp-media-tile.utama');
            if (utamaTile) utamaInput.value = utamaTile.dataset.token;
        }
    }
    function pasangAksi(tile) {
        tile.querySelector('[data-media-utama]').addEventListener('click', function () {
            utamaInput.value = tile.dataset.token;
            sinkron();
        });
        tile.querySelector('[data-media-hapus]').addEventListener('click', function () {
            if (tile.dataset.token.indexOf('baru-') === 0) {
                berkasBaru.splice(parseInt(tile.dataset.token.slice(5), 10), 1);
                tile.remove();
                bangunInputFoto();
            } else {
                tile.classList.add('dihapus');
                var h = document.createElement('input');
                h.type = 'hidden';
                h.name = 'hapus_media[]';
                h.value = tile.dataset.token;
                hapusWadah.appendChild(h);
                tile.remove();
            }
            sinkron();
        });
        tile.querySelectorAll('[data-media-geser]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var arah = parseInt(btn.dataset.mediaGeser, 10);
                var semua = petak();
                var i = semua.indexOf(tile);
                var j = i + arah;
                if (j < 0 || j >= semua.length) return;
                if (arah < 0) grid.insertBefore(tile, semua[j]);
                else grid.insertBefore(semua[j], tile);
                sinkron();
            });
        });
        tile.addEventListener('dragstart', function (e) {
            e.dataTransfer.setData('text/plain', tile.dataset.token);
            tile.classList.add('opacity-50');
        });
        tile.addEventListener('dragend', function () { tile.classList.remove('opacity-50'); sinkron(); });
        tile.addEventListener('dragover', function (e) { e.preventDefault(); });
        tile.addEventListener('drop', function (e) {
            e.preventDefault();
            var token = e.dataTransfer.getData('text/plain');
            var sumber = grid.querySelector('[data-token="' + token + '"]');
            if (sumber && sumber !== tile) {
                grid.insertBefore(sumber, tile);
                sinkron();
            }
        });
    }
    petak().forEach(pasangAksi);
    function tambahFoto(files) {
        var sisa = 9 - petak().filter(function (t) { return !t.classList.contains('dihapus'); }).length;
        var ditolak = [];
        Array.prototype.forEach.call(files || [], function (file) {
            if (sisa <= 0) { ditolak.push(file.name + ' melebihi batas 9 foto'); return; }
            if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) < 0) { ditolak.push(file.name + ' bukan JPG, PNG, atau WebP'); return; }
            if (file.size > 5 * 1024 * 1024) { ditolak.push(file.name + ' lebih dari 5 MB'); return; }
            sisa--;
            berkasBaru.push(file);
            var tile = document.createElement('div');
            tile.className = 'lp-media-tile';
            tile.dataset.mediaTile = '';
            tile.dataset.token = 'baru-' + (berkasBaru.length - 1);
            tile.draggable = true;
            var img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = 'Pratinjau foto baru';
            img.draggable = false;
            tile.appendChild(img);
            var aksi = document.createElement('div');
            aksi.className = 'lp-media-aksi';
            aksi.innerHTML = '<button type="button" data-media-geser="-1" aria-label="Geser foto ke kiri">&larr;</button>'
                + '<button type="button" data-media-utama>Utama</button>'
                + '<button type="button" data-media-hapus>Hapus</button>'
                + '<button type="button" data-media-geser="1" aria-label="Geser foto ke kanan">&rarr;</button>';
            tile.appendChild(aksi);
            grid.appendChild(tile);
            pasangAksi(tile);
        });
        statusMedia.textContent = ditolak.length ? ditolak.join('. ') + '.' : '';
        bangunInputFoto();
        sinkron();
    }
    inputFoto.addEventListener('change', function () { tambahFoto(inputFoto.files); });
    ['dragover', 'dragenter'].forEach(function (ev) {
        dropFoto.addEventListener(ev, function (e) { e.preventDefault(); dropFoto.classList.add('is-drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        dropFoto.addEventListener(ev, function (e) {
            e.preventDefault(); dropFoto.classList.remove('is-drag');
            if (ev === 'drop') tambahFoto(e.dataTransfer.files);
        });
    });
    function tampilVideo(file) {
        if (file) {
            if (['video/mp4', 'video/webm'].indexOf(file.type) < 0 || file.size > 30 * 1024 * 1024) {
                statusMedia.textContent = file.name + ' harus MP4 atau WebM, maks 30 MB.';
                inputVideo.value = '';
                return;
            }
            var dt = new DataTransfer(); dt.items.add(file); inputVideo.files = dt.files;
            videoPreview.src = URL.createObjectURL(file);
            namaVideo.textContent = file.name; namaVideo.title = file.name;
        }
        statusMedia.textContent = '';
        videoTile.hidden = false;
        ikonVideo.hidden = true;
        tombolHapusVideo.hidden = false;
        labelVideo.textContent = 'Ganti video';
        adaVideo = true;
        hapusVideoInput.value = '0';
        sinkron();
    }
    inputVideo.addEventListener('change', function () {
        if (inputVideo.files.length) tampilVideo(inputVideo.files[0]);
    });
    ['dragover', 'dragenter'].forEach(function (ev) {
        barisVideo.addEventListener(ev, function (e) { e.preventDefault(); barisVideo.classList.add('is-drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        barisVideo.addEventListener(ev, function (e) {
            e.preventDefault(); barisVideo.classList.remove('is-drag');
            if (ev === 'drop' && e.dataTransfer.files.length) tampilVideo(e.dataTransfer.files[0]);
        });
    });
    tombolHapusVideo.addEventListener('click', function () {
        inputVideo.value = '';
        videoPreview.removeAttribute('src');
        videoTile.hidden = true;
        ikonVideo.hidden = false;
        tombolHapusVideo.hidden = true;
        labelVideo.textContent = 'Tambah video';
        namaVideo.textContent = 'Belum ada video'; namaVideo.removeAttribute('title');
        adaVideo = false;
        hapusVideoInput.value = '1';
        sinkron();
    });
    sinkron();
})();
</script>
