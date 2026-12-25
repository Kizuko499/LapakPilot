<!DOCTYPE html>
<html lang="id" class="{{ (session('preferensi.mode_tampilan') ?? auth()->user()?->preferences['mode_tampilan'] ?? 'terang') === 'gelap' ? 'gelap' : '' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title }} · LapakPilot</title>
@vite(['resources/css/app.css'])
</head>
<body class="lp-mm-body">
<header class="lp-mm-top">
    <a class="lp-mm-back" href="/catatan/{{ $catatan->id }}" aria-label="Kembali ke catatan">‹ <span>Catatan</span></a>
    <div class="lp-mm-title-wrap">
        <strong class="lp-mm-title">Mind Map</strong>
        <span class="lp-mm-sub">Otomatis dari isi catatan, klik node untuk mengubah</span>
    </div>
    <span id="mm-status" class="lp-mm-status" role="status">Tersimpan</span>
    <div class="lp-mm-tools" role="group" aria-label="Alat mind map">
        <button type="button" id="mm-zoom-kurang" aria-label="Perkecil">−</button>
        <span id="mm-zoom-label" aria-live="polite">100%</span>
        <button type="button" id="mm-zoom-tambah" aria-label="Perbesar">+</button>
        <button type="button" id="mm-pas">Pas layar</button>
    </div>
    <div class="lp-mm-tools" role="group" aria-label="Unduh mind map">
        <button type="button" data-unduh="png">PNG</button>
        <button type="button" data-unduh="svg">SVG</button>
        <button type="button" data-unduh="pdf">PDF</button>
    </div>
</header>

<main class="lp-mm-stage-wrap">
    <div id="mm-stage" class="lp-mm-stage" aria-label="Kanvas mind map, seret untuk menggeser, roda tetikus atau cubit untuk zoom">
        <svg id="mm-svg" xmlns="http://www.w3.org/2000/svg" role="tree" aria-label="Diagram mind map {{ $catatan->judul }}"></svg>
        <p id="mm-kosong" class="lp-mm-empty" hidden>Catatan ini belum punya cabang. Tambah cabang pertama, diagramnya langsung tergambar dan tersimpan ke catatan.</p>
    </div>

    <section class="lp-mm-panel" aria-label="Ubah node terpilih">
        <label class="lp-mm-panel-label" for="mm-teks">Node terpilih</label>
        <input id="mm-teks" maxlength="200" placeholder="Klik node di diagram">
        <div class="lp-mm-panel-actions">
            <button type="button" id="mm-tambah-anak" class="primary">+ Anak</button>
            <button type="button" id="mm-tambah-cabang">+ Cabang</button>
            <button type="button" id="mm-hapus">Hapus node</button>
        </div>
        <p class="lp-mm-hint">Perubahan node tersimpan otomatis ke isi catatan. Judul tengah adalah judul catatan.</p>
    </section>
</main>

<script>
(function () {
    var pohon = @json($pohon);
    var warna = @json(\App\Support\CatatanMindMap::WARNA);
    var gelap = document.documentElement.classList.contains('gelap');
    var svg = document.getElementById('mm-svg');
    var stage = document.getElementById('mm-stage');
    var status = document.getElementById('mm-status');
    var input = document.getElementById('mm-teks');
    var NS = 'http://www.w3.org/2000/svg';
    var skala = 1, lebarIsi = 900, tinggiIsi = 600;
    var vb = { x: 0, y: 0, w: 900, h: 600 };
    var terpilih = null; // {jalur:[i,j,k]} kosong = akar
    var timer = null;

    function el(nama, atribut) {
        var e = document.createElementNS(NS, nama);
        Object.keys(atribut || {}).forEach(function (k) { e.setAttribute(k, atribut[k]); });
        return e;
    }
    function bungkus(teks, maks) {
        var kata = String(teks || '').split(/\s+/), baris = [], kini = '';
        kata.forEach(function (k) {
            if ((kini + ' ' + k).trim().length > maks && kini) { baris.push(kini); kini = k; } else kini = (kini + ' ' + k).trim();
        });
        if (kini) baris.push(kini);
        if (baris.length > 2) { baris = [baris[0], baris.slice(1).join(' ')]; }
        if (baris[1] && baris[1].length > maks + 4) baris[1] = baris[1].slice(0, maks + 3) + '…';
        return baris.length ? baris : [''];
    }
    function nodeDariJalur(jalur) {
        if (!jalur || jalur.length === 0) return null;
        var node = pohon.cabang[jalur[0]];
        for (var i = 1; i < jalur.length && node; i++) node = (node.anak || [])[jalur[i]];
        return node || null;
    }
    function indukDariJalur(jalur) {
        if (jalur.length === 1) return pohon.cabang;
        var induk = nodeDariJalur(jalur.slice(0, -1));
        return induk ? (induk.anak = induk.anak || []) : null;
    }

    function tataLetak() {
        var daun = 0, posisi = [];
        function ukur(node, kedalaman, jalur, cabangIdx) {
            var baris = bungkus(node.teks, kedalaman === 0 ? 18 : 22);
            var lebar = Math.max(120, Math.min(230, 34 + Math.max.apply(null, baris.map(function (b) { return b.length; })) * 7.4));
            var tinggi = baris.length > 1 ? 52 : 40;
            var anak = node.anak || [];
            var yAnak = anak.map(function (a, i) { return ukur(a, kedalaman + 1, jalur.concat(i), cabangIdx); });
            var y;
            if (yAnak.length) y = (yAnak[0] + yAnak[yAnak.length - 1]) / 2;
            else { y = 46 + daun * 62; daun++; }
            posisi.push({ node: node, jalur: jalur, kedalaman: kedalaman, cabangIdx: cabangIdx,
                x: 24 + kedalaman * 272, y: y, lebar: lebar, tinggi: tinggi, baris: baris });
            return y;
        }
        var akar = { teks: pohon.judul, anak: pohon.cabang };
        var yAkar = pohon.cabang.length
            ? pohon.cabang.map(function (c, i) { return ukur(c, 1, [i], i); })
            : [];
        var tengah = yAkar.length ? (yAkar[0] + yAkar[yAkar.length - 1]) / 2 : 120;
        var barisAkar = bungkus(pohon.judul, 18);
        posisi.push({ node: akar, jalur: [], kedalaman: 0, cabangIdx: -1, x: 24, y: tengah,
            lebar: Math.max(140, Math.min(230, 40 + Math.max.apply(null, barisAkar.map(function (b) { return b.length; })) * 8)),
            tinggi: barisAkar.length > 1 ? 58 : 46, baris: barisAkar });
        lebarIsi = Math.max.apply(null, posisi.map(function (p) { return p.x + p.lebar; })) + 28;
        tinggiIsi = Math.max(240, 46 + Math.max(daun, 1) * 62);
        return posisi;
    }

    function gambar() {
        var posisi = tataLetak();
        var perJalur = {};
        posisi.forEach(function (p) { perJalur[p.jalur.join('.')] = p; });
        svg.setAttribute('viewBox', vb.x + ' ' + vb.y + ' ' + vb.w + ' ' + vb.h);
        svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
        svg.innerHTML = '';
        var latar = el('rect', { x: vb.x - vb.w, y: vb.y - vb.h, width: vb.w * 3, height: vb.h * 3, fill: gelap ? '#0d1730' : '#f4f8ff' });
        svg.appendChild(latar);
        var grup = el('g', {});
        svg.appendChild(grup);
        posisi.forEach(function (p) {
            if (p.kedalaman === 0) return;
            var induk = perJalur[p.jalur.slice(0, -1).join('.')];
            if (!induk) return;
            var x1 = induk.x + induk.lebar, y1 = induk.y, x2 = p.x, y2 = p.y, mx = (x1 + x2) / 2;
            grup.appendChild(el('path', {
                d: 'M' + x1 + ' ' + y1 + ' C ' + mx + ' ' + y1 + ', ' + mx + ' ' + y2 + ', ' + x2 + ' ' + y2,
                fill: 'none', stroke: warna[p.cabangIdx % warna.length], 'stroke-width': p.kedalaman === 1 ? 3.4 : 2.4,
                'stroke-linecap': 'round', opacity: gelap ? 0.95 : 0.85
            }));
        });
        posisi.forEach(function (p) {
            var g = el('g', { 'class': 'lp-mm-node', tabindex: '0', role: 'treeitem',
                'aria-label': p.node.teks, 'data-jalur': p.jalur.join('.') });
            var isi, teksWarna, garis;
            if (p.kedalaman === 0) { isi = '#172554'; teksWarna = '#ffffff'; garis = '#172554'; }
            else if (p.kedalaman === 1) { isi = warna[p.cabangIdx % warna.length]; teksWarna = '#ffffff'; garis = isi; }
            else { isi = gelap ? '#16233f' : '#ffffff'; teksWarna = gelap ? '#e9effa' : '#172554'; garis = warna[p.cabangIdx % warna.length]; }
            var aktif = terpilih && terpilih.join('.') === p.jalur.join('.');
            g.appendChild(el('rect', { x: p.x, y: p.y - p.tinggi / 2, width: p.lebar, height: p.tinggi, rx: 15,
                fill: isi, stroke: aktif ? '#7dd3fc' : garis, 'stroke-width': aktif ? 3.4 : 1.6 }));
            var t = el('text', { x: p.x + p.lebar / 2, y: p.y, 'text-anchor': 'middle', fill: teksWarna,
                'font-size': p.kedalaman === 0 ? 15 : 13.5, 'font-weight': p.kedalaman <= 1 ? 700 : 600,
                'font-family': 'Plus Jakarta Sans, system-ui, sans-serif' });
            p.baris.forEach(function (b, i) {
                var ts = el('tspan', { x: p.x + p.lebar / 2, dy: i === 0 ? (p.baris.length > 1 ? -3 : 5) : 17 });
                ts.textContent = b;
                t.appendChild(ts);
            });
            g.appendChild(t);
            g.addEventListener('click', function (ev) { ev.stopPropagation(); pilih(p.jalur); });
            g.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); pilih(p.jalur); } });
            grup.appendChild(g);
        });
        document.getElementById('mm-kosong').hidden = pohon.cabang.length > 0;
        document.getElementById('mm-zoom-label').textContent = Math.round(skala * 100) + '%';
    }

    function pilih(jalur) {
        terpilih = jalur.slice();
        input.value = jalur.length === 0 ? pohon.judul : (nodeDariJalur(jalur) || {}).teks || '';
        document.getElementById('mm-hapus').disabled = jalur.length === 0;
        document.getElementById('mm-tambah-anak').disabled = jalur.length >= 3;
        gambar();
    }

    function jadwalSimpan() {
        status.textContent = 'Menyimpan…';
        clearTimeout(timer);
        timer = setTimeout(simpan, 650);
    }
    function simpan() {
        fetch('/catatan/{{ $catatan->id }}/mindmap/simpan', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify(pohon)
        }).then(function (r) { return r.json(); }).then(function (j) {
            status.textContent = j.ok ? 'Tersimpan ' + j.tersimpan_pada : 'Gagal menyimpan';
        }).catch(function () { status.textContent = 'Gagal menyimpan, periksa koneksi'; });
    }

    input.addEventListener('input', function () {
        if (!terpilih) return;
        if (terpilih.length === 0) pohon.judul = input.value;
        else { var n = nodeDariJalur(terpilih); if (n) n.teks = input.value; }
        gambar(); jadwalSimpan();
    });
    document.getElementById('mm-tambah-cabang').addEventListener('click', function () {
        pohon.cabang.push({ teks: 'Cabang baru', anak: [] });
        pilih([pohon.cabang.length - 1]); input.select(); jadwalSimpan();
    });
    document.getElementById('mm-tambah-anak').addEventListener('click', function () {
        if (!terpilih) { document.getElementById('mm-tambah-cabang').click(); return; }
        if (terpilih.length === 0) { document.getElementById('mm-tambah-cabang').click(); return; }
        var n = nodeDariJalur(terpilih); if (!n) return;
        n.anak = n.anak || [];
        n.anak.push({ teks: 'Node baru', anak: [] });
        pilih(terpilih.concat(n.anak.length - 1)); input.select(); jadwalSimpan();
    });
    document.getElementById('mm-hapus').addEventListener('click', function () {
        if (!terpilih || terpilih.length === 0) return;
        var induk = indukDariJalur(terpilih);
        if (induk) induk.splice(terpilih[terpilih.length - 1], 1);
        pilih([]); jadwalSimpan();
    });

    function pasLayar() {
        tataLetak();
        var r = stage.getBoundingClientRect();
        var rasio = r.width / Math.max(r.height, 1);
        vb.w = lebarIsi + 32; vb.h = tinggiIsi + 32;
        if (vb.w / vb.h < rasio) vb.w = vb.h * rasio; else vb.h = vb.w / rasio;
        vb.x = (lebarIsi - vb.w) / 2; vb.y = (tinggiIsi - vb.h) / 2;
        skala = r.width / vb.w;
        gambar();
    }
    function zoom(faktor, cx, cy) {
        var r = stage.getBoundingClientRect();
        cx = cx === undefined ? r.width / 2 : cx; cy = cy === undefined ? r.height / 2 : cy;
        var baru = Math.min(2.6, Math.max(0.15, skala * faktor));
        var titikX = vb.x + cx / skala, titikY = vb.y + cy / skala;
        vb.w = r.width / baru; vb.h = r.height / baru;
        vb.x = titikX - cx / baru; vb.y = titikY - cy / baru;
        skala = baru; gambar();
    }
    document.getElementById('mm-zoom-tambah').addEventListener('click', function () { zoom(1.2); });
    document.getElementById('mm-zoom-kurang').addEventListener('click', function () { zoom(1 / 1.2); });
    document.getElementById('mm-pas').addEventListener('click', pasLayar);
    stage.addEventListener('wheel', function (ev) {
        ev.preventDefault();
        var r = stage.getBoundingClientRect();
        zoom(ev.deltaY < 0 ? 1.1 : 1 / 1.1, ev.clientX - r.left, ev.clientY - r.top);
    }, { passive: false });

    var penunjuk = new Map(), jarakAwal = 0, skalaAwal = 1;
    stage.addEventListener('pointerdown', function (ev) {
        penunjuk.set(ev.pointerId, { x: ev.clientX, y: ev.clientY });
        stage.setPointerCapture(ev.pointerId);
        if (penunjuk.size === 2) {
            var p = Array.from(penunjuk.values());
            jarakAwal = Math.hypot(p[0].x - p[1].x, p[0].y - p[1].y); skalaAwal = skala;
        }
    });
    stage.addEventListener('pointermove', function (ev) {
        if (!penunjuk.has(ev.pointerId)) return;
        var lama = penunjuk.get(ev.pointerId);
        penunjuk.set(ev.pointerId, { x: ev.clientX, y: ev.clientY });
        if (penunjuk.size === 2 && jarakAwal > 0) {
            var p = Array.from(penunjuk.values());
            var jarak = Math.hypot(p[0].x - p[1].x, p[0].y - p[1].y);
            var r = stage.getBoundingClientRect();
            zoom((skalaAwal * jarak / jarakAwal) / skala, (p[0].x + p[1].x) / 2 - r.left, (p[0].y + p[1].y) / 2 - r.top);
        } else if (penunjuk.size === 1) {
            vb.x -= (ev.clientX - lama.x) / skala;
            vb.y -= (ev.clientY - lama.y) / skala;
            gambar();
        }
    });
    ['pointerup', 'pointercancel'].forEach(function (nama) {
        stage.addEventListener(nama, function (ev) { penunjuk.delete(ev.pointerId); });
    });

    function svgBersih() {
        var salin = svg.cloneNode(true);
        salin.setAttribute('xmlns', NS);
        salin.setAttribute('width', lebarIsi); salin.setAttribute('height', tinggiIsi);
        salin.setAttribute('viewBox', '0 0 ' + lebarIsi + ' ' + tinggiIsi);
        var latarSalin = salin.querySelector('rect');
        if (latarSalin) { latarSalin.setAttribute('x', 0); latarSalin.setAttribute('y', 0);
            latarSalin.setAttribute('width', lebarIsi); latarSalin.setAttribute('height', tinggiIsi); }
        return new XMLSerializer().serializeToString(salin);
    }
    function unduhBlob(blob, nama) {
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob); a.download = nama;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
    }
    function keKanvas(selesai) {
        var img = new Image();
        var url = URL.createObjectURL(new Blob([svgBersih()], { type: 'image/svg+xml;charset=utf-8' }));
        img.onload = function () {
            var kanvas = document.createElement('canvas');
            kanvas.width = lebarIsi * 2; kanvas.height = tinggiIsi * 2;
            var ctx = kanvas.getContext('2d');
            ctx.fillStyle = gelap ? '#0d1730' : '#f4f8ff';
            ctx.fillRect(0, 0, kanvas.width, kanvas.height);
            ctx.drawImage(img, 0, 0, kanvas.width, kanvas.height);
            URL.revokeObjectURL(url);
            selesai(kanvas);
        };
        img.src = url;
    }
    function namaBerkas(ext) {
        return (pohon.judul || 'mind-map').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.' + ext;
    }
    document.querySelectorAll('[data-unduh]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var format = tombol.getAttribute('data-unduh');
            if (format === 'svg') { unduhBlob(new Blob([svgBersih()], { type: 'image/svg+xml;charset=utf-8' }), namaBerkas('svg')); return; }
            keKanvas(function (kanvas) {
                if (format === 'png') { kanvas.toBlob(function (b) { unduhBlob(b, namaBerkas('png')); }, 'image/png'); return; }
                // PDF satu halaman berisi gambar diagram.
                var jpeg = atob(kanvas.toDataURL('image/jpeg', 0.92).split(',')[1]);
                var lebarPt = 842, tinggiPt = Math.round(842 * kanvas.height / kanvas.width);
                var isi = 'q ' + lebarPt + ' 0 0 ' + tinggiPt + ' 0 0 cm /Im0 Do Q';
                var objek = [
                    '<< /Type /Catalog /Pages 2 0 R >>',
                    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
                    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' + lebarPt + ' ' + tinggiPt + '] /Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>',
                    null,
                    '<< /Length ' + isi.length + ' >>\nstream\n' + isi + '\nendstream'
                ];
                var pdf = '%PDF-1.4\n', offset = [];
                objek.forEach(function (o, i) {
                    offset[i] = pdf.length;
                    if (o === null) {
                        pdf += '4 0 obj\n<< /Type /XObject /Subtype /Image /Width ' + kanvas.width + ' /Height ' + kanvas.height
                            + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + jpeg.length + ' >>\nstream\n'
                            + jpeg + '\nendstream\nendobj\n';
                    } else pdf += (i + 1) + ' 0 obj\n' + o + '\nendobj\n';
                });
                var xref = pdf.length;
                pdf += 'xref\n0 6\n0000000000 65535 f \n';
                offset.forEach(function (o) { pdf += String(o).padStart(10, '0') + ' 00000 n \n'; });
                pdf += 'trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n' + xref + '\n%%EOF';
                var byte = new Uint8Array(pdf.length);
                for (var i = 0; i < pdf.length; i++) byte[i] = pdf.charCodeAt(i) & 0xff;
                unduhBlob(new Blob([byte], { type: 'application/pdf' }), namaBerkas('pdf'));
            });
        });
    });

    pilih([]);
    requestAnimationFrame(pasLayar);
    window.addEventListener('resize', function () { gambar(); });
})();
</script>
</body>
</html>
