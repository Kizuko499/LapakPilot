@php
    $batasanNaraPanel = \App\Support\BatasanNara::dariToko($lpStore ?? null);
    $konteksTab = $kunciAktif ?? ($title ?? 'Konsol');
    $chatAktifPanel = null; $daftarChatPanel = []; $riwayatPanel = []; $berkasTerakhir = [];
    try {
        if (isset($lpStore) && $lpStore) {
            $chatAktifPanel = \App\Support\AgenChatService::aktif($lpStore);
            $daftarChatPanel = \App\Support\AgenChatService::daftar($lpStore);
            $riwayatPanel = \App\Support\AgenChatService::pesanArray($chatAktifPanel);
            $berkasTerakhir = \App\Support\BerkasAgen::riwayat($lpStore, 5);
        }
    } catch (\Throwable $e) { $riwayatPanel = session('agen_panel_riwayat', []); }
@endphp
@unless ($batasanNaraPanel['kemampuan']['bacakan'])<style>[data-nara-baca],[data-nara-suara]{display:none!important}</style>@endunless
<div id="latar-agen" class="agen-latar" aria-hidden="true"></div>
<button id="tombol-agen" type="button" class="tombol-agen" data-nara-bundaran="chat" aria-label="Buka Nara, Agen Toko, konteks tab {{ $konteksTab }}"
    style="position:fixed;z-index:95;width:56px;height:56px;right:calc(var(--lp-nara-right,28px) + env(safe-area-inset-right,0px));bottom:calc(var(--lp-nara-bottom,28px) + env(safe-area-inset-bottom,0px));border-radius:999px"
    aria-haspopup="dialog" aria-controls="panel-agen" aria-expanded="false" title="Tanya Nara, Agen Toko">
    <span class="maskot-agen tombol-agen-maskot" aria-hidden="true"></span>
    <span class="tombol-agen-lencana" aria-hidden="true">Nara</span>
</button>
<aside id="panel-agen" class="panel-agen" role="dialog" aria-modal="true" aria-label="Panel Nara, Agen Toko" aria-hidden="true">
    <header class="panel-agen-kepala">
        <span class="panel-agen-avatar-wrap" aria-hidden="true">
            <span class="maskot-agen panel-agen-avatar"></span>
            <span class="panel-agen-titik-aktif"></span>
        </span>
        <div class="panel-agen-judul min-w-0">
            <p class="font-display font-bold text-white">Nara <span class="panel-agen-aktif">Aktif</span></p>
            <p class="panel-agen-konteks" title="Konteks tab aktif: {{ $konteksTab }} · data toko sendiri"><span class="sr-only">Konteks tab aktif: </span>{{ $konteksTab }}<span class="sr-only"> · data toko sendiri</span></p>
        </div>
        <div class="panel-agen-aksi-bar" aria-label="Aksi panel Nara">
            <a id="perbesar-panel-agen" class="panel-agen-aksi panel-agen-aksi-ikon" href="/chat-agen?dari={{ urlencode(request()->path()) }}" title="Perbesar jadi ruang kerja penuh" aria-label="Perbesar jadi ruang kerja penuh Nara"><svg class="lp-ikon-svg lp-ikon-svg-kecil" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 4H4v5M15 4h5v5M9 20H4v-5M15 20h5v-5"/></svg></a>
            <button id="daftar-panel-agen" type="button" class="panel-agen-aksi" aria-expanded="false" aria-controls="panel-agen-daftar">Chats</button>
            <button id="baru-panel-agen" type="button" class="panel-agen-aksi panel-agen-aksi-ikon" aria-label="Chat baru" title="Chat baru"><svg class="lp-ikon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg></button>
            <button id="tutup-panel-agen" type="button" class="panel-agen-tutup" aria-label="Tutup panel Nara"><svg class="lp-ikon-svg lp-ikon-svg-kecil lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
    </header>
    <section id="panel-agen-daftar" class="panel-agen-daftar" hidden aria-label="Daftar chat Nara">
        <div class="panel-agen-daftar-kepala">
            <div><p class="font-display font-bold">Riwayat obrolan</p>
            <p class="text-xs opacity-60">Sama dengan ruang kerja penuh Nara.</p></div>
            <button id="tutup-daftar-panel-agen" type="button" class="panel-agen-daftar-tutup" aria-label="Tutup daftar chat"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <label class="sr-only" for="cari-panel-agen">Cari obrolan</label>
        <input id="cari-panel-agen" type="search" placeholder="Cari obrolan" autocomplete="off">
        <div id="isi-daftar-panel-agen" class="panel-agen-daftar-isi"></div>
        @if ($berkasTerakhir !== [])
            <details class="panel-agen-berkas">
                <summary>Berkas terakhir, aktif 7 hari</summary>
                <div class="panel-agen-riwayat">
                    @foreach ($berkasTerakhir as $berkasRiwayat)
                        @include('partials.kartu-berkas', ['berkas' => $berkasRiwayat])
                    @endforeach
                </div>
            </details>
        @endif
    </section>
    <div id="isi-panel-agen" class="panel-agen-isi">
        <div id="pesan-panel-agen" class="panel-agen-pesan-wrap">
            @if ($riwayatPanel === [])
                <div class="panel-agen-pesan agen agen-masuk" style="--d:0ms">
                    <span class="maskot-agen panel-agen-avatar-kecil" aria-hidden="true"></span>
                    <div class="min-w-0"><p>Halo, saya Nara, Agen Toko kamu di tab {{ $konteksTab }}. Tanya ringkasan barang, omzet, stok, minta flowchart SOP, mind map, kanvas, atau suruh saya membuat berkas.</p></div>
                </div>
            @endif
            @foreach ($riwayatPanel as $i => $pesanPanel)
                @php $dariKamu = ($pesanPanel['dari'] ?? $pesanPanel['peran'] ?? '') === 'kamu' || ($pesanPanel['peran'] ?? '') === 'pemilik'; @endphp
                <div class="panel-agen-pesan {{ $dariKamu ? 'kamu' : 'agen' }} agen-masuk nara-pesan" data-pesan-id="{{ $pesanPanel['id'] ?? '' }}" data-dari="{{ $dariKamu ? 'kamu' : 'agen' }}" data-pesan-teks="{{ $pesanPanel['teks'] }}" data-reaksi='@json($pesanPanel['reaksi'] ?? [])' tabindex="0" style="--d:{{ min($i, 8) * 60 }}ms">
                    @unless ($dariKamu)<span class="maskot-agen panel-agen-avatar-kecil" aria-hidden="true"></span>@endunless
                    <div class="min-w-0">
                        @if ($dariKamu)
                            @if (! empty($pesanPanel['meta']['kutipan']))<p class="nara-kutipan"><span class="nara-kutipan-label">Membalas {{ ($pesanPanel['meta']['kutipan']['peran'] ?? '') === 'kamu' ? 'kamu' : 'Nara' }}</span>{{ $pesanPanel['meta']['kutipan']['teks'] }}</p>@endif
                            <p class="whitespace-pre-wrap">{{ $pesanPanel['teks'] }}</p>
                        @else
                            <div class="nara-md">{!! \App\Support\MarkdownAgen::render($pesanPanel['teks']) !!}</div>
                            @include('partials.nara-meta', ['meta' => $pesanPanel['meta'] ?? [], 'pesanId' => $pesanPanel['id'] ?? null])
                        @endif
                        @include('partials.kartu-berkas', ['berkas' => $pesanPanel['berkas'] ?? null])
                    </div>
                </div>
            @endforeach
        </div>
        <div id="berpikir-panel-agen" hidden>@include('partials.pill-berpikir')</div>
    </div>
    <div class="panel-agen-kaki">
        <p id="chip-konteks-panel" class="nara-chip-konteks" hidden><span id="chip-konteks-panel-teks"></span>
            <button type="button" id="lepas-konteks-panel">Lepas</button></p>
        <div class="panel-agen-chip" data-chip-geser role="group" aria-label="Aksi cepat Nara, geser untuk melihat pilihan lain">
            @foreach (['Status persetujuan Nara', 'Status sambungan Drive Telegram WhatsApp email', 'Ulasan dan usulan Nara', 'Kupon otomatis Nara', 'Rapikan katalog', 'Rekap dan statistik Nara'] as $chip)
                <button type="button" data-chip-agen="{{ $chip }}">{{ $chip }}</button>
            @endforeach
        </div>
        <div id="kutipan-panel" class="nara-kutipan-bar" hidden><span id="kutipan-panel-teks"></span><button type="button" id="batal-kutipan-panel" aria-label="Batalkan balasan"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>
        <div id="upload-panel-agen" class="lp-upload lp-upload-panel" hidden>
            @include('partials.lp-upload-drop', [
                'idInput' => 'lampiran-panel-agen',
                'accept' => '.txt,.md,.csv,.json,.pdf,.docx,.xlsx,image/*',
                'multiple' => true,
                'ringkas' => true,
                'judul' => 'Seret berkas ke Nara',
                'subjudul' => 'teks, CSV, PDF, Word, Excel, foto',
            ])
        </div>
        <div id="pratinjau-panel" class="nara-pratinjau lp-upload-files" hidden></div>
        <form id="form-panel-agen" data-no-loading data-chat-ai class="panel-agen-form" autocomplete="off">
            <button type="button" class="nara-ikon-tombol" title="Lampirkan foto atau berkas" aria-label="Lampirkan foto atau berkas" aria-expanded="false" aria-controls="upload-panel-agen" data-lp-upload-toggle="upload-panel-agen"><svg class="lp-ikon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg></button>
            @if ($batasanNaraPanel['kemampuan']['mic'])<button type="button" id="mic-panel-agen" class="nara-ikon-tombol" title="Input suara" aria-label="Input suara"><svg class="lp-ikon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3a3 3 0 0 1 3 3v5a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3Z"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/></svg></button>@endif
            <label class="sr-only" for="input-panel-agen">Pesan untuk Nara</label>
            <input id="input-panel-agen" name="pesan" required maxlength="2000" placeholder="Tanya Nara atau suruh buat berkas...">
            <button type="submit" id="kirim-panel-agen">Kirim</button>
        </form>
        <p class="panel-agen-catatan" id="status-panel-agen">Satu pintu Nara di semua tab penjual. Perbesar untuk ruang kerja penuh, daftar chatnya sama. Berkas dibuat server dari data tokomu, tautan unduhan aktif 7 hari.</p>
    </div>
</aside>
<script>
(function () {
    var csrf = @json(csrf_token());
    var konteks = @json($konteksTab);
    var chatId = @json($chatAktifPanel?->id);
    var chats = @json($daftarChatPanel);
    var ikonDokumen = @json(\App\Support\IkonDokumenGambar::semua());
    var catatanId = null;
    var balasId = null, balasTeks = '', balasDari = 'agen';
    function metaKutipanAktif() {
        return balasId ? { kutipan: { id: balasId, peran: balasDari === 'kamu' ? 'kamu' : 'agen', teks: balasTeks.slice(0, 220) } } : null;
    }
    function elemenKutipan(meta) {
        if (!meta || !meta.kutipan || !meta.kutipan.teks) return null;
        var q = document.createElement('p'); q.className = 'nara-kutipan';
        var label = document.createElement('span'); label.className = 'nara-kutipan-label';
        label.textContent = 'Membalas ' + (meta.kutipan.peran === 'kamu' ? 'kamu' : 'Nara');
        q.appendChild(label); q.appendChild(document.createTextNode(meta.kutipan.teks));
        return q;
    }

    // Escape untuk isi teks DAN atribut berkutip: & < > " ' semua aman.
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    // URL dari data pengguna atau meta hanya http, https, atau relatif aman.
    // javascript:, data:, vbscript:, //host, dan backslash ditolak.
    function urlAman(u) {
        var t = String(u == null ? '' : u).trim();
        if (!t || /[\u0000-\u0020\u007f\\"'<>`]/.test(t)) return null;
        if (/^https?:\/\/[^\/\s]+/i.test(t)) return t;
        if (t.indexOf('//') === 0) return null;
        if (/^\/(?!\/)/.test(t) || /^[#?]/.test(t)) return t;
        return /^(?:\.\/|\.\.\/)?[A-Za-z0-9._~%\/-]+(?:\?[A-Za-z0-9._~%&=+\/-]*)?(?:#[A-Za-z0-9._~%\/-]*)?$/.test(t) ? t : null;
    }
    // JSON di dalam script type application/json: kutip harus utuh agar bisa
    // di-parse, jadi < > & ditulis sebagai unicode escape, bukan entitas.
    function jsonAman(v) {
        return JSON.stringify(v).replace(/</g, '\\u003c').replace(/>/g, '\\u003e').replace(/&/g, '\\u0026');
    }
    function inlineMd(s) {
        s = esc(s);
        var simpan = [];
        s = s.replace(/`([^`]+)`/g, function (m, c) { simpan.push('<code>' + c + '</code>'); return '\u0000' + (simpan.length - 1) + '\u0000'; });
        s = s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/(?!\/)[^\s)]*)\)/g, function (m, teks, url) {
            var bersih = urlAman(url.replace(/&quot;/g, '"').replace(/&#39;/g, "'").replace(/&amp;/g, '&'));
            return bersih ? '<a href="' + esc(bersih) + '" target="_blank" rel="noopener noreferrer">' + teks + '</a>' : teks;
        });
        s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>').replace(/__([^_]+)__/g, '<strong>$1</strong>');
        s = s.replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>').replace(/~~([^~]+)~~/g, '<del>$1</del>');
        simpan.forEach(function (v, i) { s = s.replace('\u0000' + i + '\u0000', v); });
        return s;
    }
    function renderMd(teks) {
        var baris = String(teks || '').split(/\r?\n/), html = '', daftar = null, tabel = [], kode = null;
        function tutup() { if (daftar) { html += '</' + daftar + '>'; daftar = null; } }
        function flushTabel() {
            if (tabel.length >= 2) {
                html += '<div class="nara-tabel-wrap"><table class="nara-tabel"><thead><tr>' + tabel[0].map(function (c) { return '<th>' + inlineMd(c) + '</th>'; }).join('') + '</tr></thead><tbody>';
                tabel.slice(2).forEach(function (r) { html += '<tr>' + r.map(function (c) { return '<td>' + inlineMd(c) + '</td>'; }).join('') + '</tr>'; });
                html += '</tbody></table></div>';
            } else tabel.forEach(function (r) { html += '<p>' + inlineMd(r.join(' | ')) + '</p>'; });
            tabel = [];
        }
        baris.forEach(function (b) {
            var t = b.trim(), m;
            if (kode !== null) { if (t.indexOf('```') === 0) { html += '<pre class="nara-kode"><code>' + esc(kode) + '</code></pre>'; kode = null; } else kode += (kode ? '\n' : '') + b; return; }
            if (t.indexOf('```') === 0) { tutup(); flushTabel(); kode = ''; return; }
            if (!t) { tutup(); flushTabel(); return; }
            if (/^\|.*\|$/.test(t)) { tutup(); tabel.push(t.replace(/^\||\|$/g, '').split('|').map(function (c) { return c.trim(); })); return; }
            flushTabel();
            if ((m = t.match(/^(#{1,4})\s+(.+)$/))) { tutup(); html += '<h' + Math.min(m[1].length + 2, 5) + ' class="nara-judul">' + inlineMd(m[2]) + '</h' + Math.min(m[1].length + 2, 5) + '>'; return; }
            if (/^(-{3,}|\*{3,})$/.test(t)) { tutup(); html += '<hr>'; return; }
            if ((m = t.match(/^[-*•]\s+(.+)$/))) { if (daftar !== 'ul') { tutup(); html += '<ul class="nara-daftar">'; daftar = 'ul'; } html += '<li>' + inlineMd(m[1]) + '</li>'; return; }
            if ((m = t.match(/^\d+[.)]\s+(.+)$/))) { if (daftar !== 'ol') { tutup(); html += '<ol class="nara-daftar">'; daftar = 'ol'; } html += '<li>' + inlineMd(m[1]) + '</li>'; return; }
            tutup(); html += '<p>' + inlineMd(t) + '</p>';
        });
        if (kode !== null) html += '<pre class="nara-kode"><code>' + esc(kode) + '</code></pre>';
        tutup(); flushTabel();
        return html;
    }
    window.naraRenderMd = renderMd;
    // Jawaban Nara mengalir kata demi kata di bubble yang sama, tanpa reload.
    function alirkanTeks(wadahMd, teks) {
        var penuh = String(teks || '');
        if (!penuh || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            wadahMd.innerHTML = renderMd(penuh); return;
        }
        var kata = penuh.split(/(\s+)/), i = 0, langkah = Math.max(2, Math.ceil(kata.length / 45));
        wadahMd.innerHTML = '';
        var timer = setInterval(function () {
            i = Math.min(kata.length, i + langkah);
            wadahMd.innerHTML = renderMd(kata.slice(0, i).join(''));
            if (i >= kata.length) clearInterval(timer);
        }, 24);
    }


    function api(url, method, body) {
        return fetch(url, { method: method || 'GET', cache: 'no-store', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: body ? JSON.stringify(body) : undefined
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (h) {
                if (!r.ok) throw new Error(h.pesan || 'Permintaan gagal, coba lagi sebentar.');
                return h;
            });
        });
    }
    function toast(pesan) {
        var el = document.createElement('div'); el.className = 'nara-toast'; el.textContent = pesan; el.setAttribute('role', 'status');
        document.body.appendChild(el);
        setTimeout(function () { el.classList.add('tampil'); }, 20);
        setTimeout(function () { el.remove(); }, 3400);
    }
    window.naraToast = toast;
    function namaFile(judul, ext) {
        return (String(judul || 'nara').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'nara') + '.' + ext;
    }
    function unduhBlob(blob, nama) {
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = nama;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
    }
    function svgKeCanvas(svgTeks, skala) {
        return new Promise(function (selesai, gagal) {
            var img = new Image();
            var url = URL.createObjectURL(new Blob([svgTeks], { type: 'image/svg+xml;charset=utf-8' }));
            img.onload = function () {
                var c = document.createElement('canvas');
                c.width = Math.max(1, Math.round((img.naturalWidth || 760) * skala));
                c.height = Math.max(1, Math.round((img.naturalHeight || 420) * skala));
                var ctx = c.getContext('2d'); ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, c.width, c.height);
                ctx.drawImage(img, 0, 0, c.width, c.height);
                URL.revokeObjectURL(url); selesai(c);
            };
            img.onerror = function () { URL.revokeObjectURL(url); gagal(new Error('svg')); };
            img.src = url;
        });
    }
    function salinTeks(teks, pesanSukses) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(teks).then(function () { toast(pesanSukses || 'Tersalin ke clipboard.'); });
        }
        var ta = document.createElement('textarea'); ta.value = teks; ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); toast(pesanSukses || 'Tersalin ke clipboard.'); }
        catch (e) { toast('Clipboard tidak tersedia di browser ini.'); }
        ta.remove(); return Promise.resolve();
    }
    function salinGambarDiagram(kotak) {
        var svg = kotak.querySelector('svg');
        if (!svg) return;
        var teksSvg = new XMLSerializer().serializeToString(svg);
        if (navigator.clipboard && window.ClipboardItem) {
            svgKeCanvas(teksSvg, 2).then(function (c) {
                c.toBlob(function (blob) {
                    navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })])
                        .then(function () { toast('Gambar PNG tersalin ke clipboard.'); })
                        .catch(function () { salinTeks(teksSvg, 'Clipboard gambar ditolak, teks SVG tersalin sebagai cadangan.'); });
                }, 'image/png');
            }).catch(function () { salinTeks(teksSvg, 'Teks SVG tersalin sebagai cadangan.'); });
        } else {
            salinTeks(teksSvg, 'Browser belum mendukung salin gambar, teks SVG tersalin sebagai cadangan.');
        }
    }
    function grafikSvg(g) {
        var maks = Math.max.apply(null, g.data.map(function (d) { return d.nilai; }).concat([1]));
        var h = 70 + g.data.length * 38, isi = '';
        g.data.forEach(function (d, i) {
            var y = 56 + i * 38, w = Math.max(4, Math.round(d.nilai / maks * 340));
            isi += '<text x="16" y="' + (y + 16) + '" font-size="12" fill="#172554">' + esc(String(d.label == null ? '' : d.label).slice(0, 26)) + '</text>'
                + '<rect x="190" y="' + y + '" width="' + w + '" height="20" rx="6" fill="#1d4ed8"/>'
                + '<text x="' + (198 + w) + '" y="' + (y + 16) + '" font-size="12" font-weight="700" fill="#172554">' + esc(d.nilai) + '</text>';
        });
        return '<svg xmlns="http://www.w3.org/2000/svg" width="760" height="' + h + '" viewBox="0 0 760 ' + h + '"><rect width="100%" height="100%" fill="#ffffff"/>'
            + '<text x="380" y="32" text-anchor="middle" font-family="Arial" font-size="17" font-weight="700" fill="#172554">' + esc(g.judul) + '</text>'
            + '<g font-family="Arial">' + isi + '</g></svg>';
    }

    // Bacakan Nara: satu bacaan aktif saja, tombol yang sama menjadi Stop bacakan.
    var naraTombolBacaAktif = null;
    var naraUcapAktif = null;
    var naraAudioAktif = null;
    var naraAudioUrl = null;
    var naraFetchSuara = null;
    var naraBacaToken = 0;
    var naraBacaJaga = null;
    function aturTombolBaca(tombol, aktif) {
        if (!tombol) return;
        tombol.textContent = aktif ? 'Stop bacakan' : 'Bacakan';
        tombol.classList.toggle('is-bacakan', !!aktif);
        tombol.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        tombol.setAttribute('aria-label', aktif ? 'Stop bacakan jawaban Nara' : 'Bacakan jawaban Nara');
        if (aktif) tombol.dataset.naraBacakan = 'jalan';
        else delete tombol.dataset.naraBacakan;
    }
    function hentikanBacakan() {
        naraBacaToken++;
        if (naraBacaJaga) { clearInterval(naraBacaJaga); naraBacaJaga = null; }
        if (naraFetchSuara) { try { naraFetchSuara.abort(); } catch (e) {} naraFetchSuara = null; }
        if (naraAudioAktif) {
            try { naraAudioAktif.pause(); naraAudioAktif.currentTime = 0; naraAudioAktif.removeAttribute('src'); naraAudioAktif.load(); } catch (e) {}
            naraAudioAktif = null;
        }
        if (naraAudioUrl) { URL.revokeObjectURL(naraAudioUrl); naraAudioUrl = null; }
        if ('speechSynthesis' in window) speechSynthesis.cancel();
        aturTombolBaca(naraTombolBacaAktif, false);
        naraTombolBacaAktif = null;
        naraUcapAktif = null;
    }
    window.naraHentikanBacakan = hentikanBacakan;
    window.addEventListener('pagehide', hentikanBacakan);

    // Suara bacakan: perempuan server langsung lebih dulu, browser jadi fallback, preferensi disimpan lokal.
    var KUNCI_SUARA_NARA = 'lp-nara-suara-bacakan';
    var panelSuaraNara = null;
    var pemicuSuaraNara = null;
    function suaraBrowser() {
        if (!('speechSynthesis' in window) || !speechSynthesis.getVoices) return [];
        return speechSynthesis.getVoices() || [];
    }
    function bahasaIndonesia(suara) {
        return /^id(?:-|_|$)/i.test(String(suara && suara.lang || ''));
    }
    function suaraPerempuan(suara) {
        var nama = String(suara && suara.name || '').toLowerCase();
        if (/\b(andika|ardi|budi|male|man|pria|laki-laki|lakilaki)\b/.test(nama)) return false;
        return /(gadis|damayanti|siti|dewi|ayu|putri|female|woman|wanita|perempuan|zira|amelia|aria|jenny|sonia|natasha|ekasari|larasati)/.test(nama);
    }
    function suaraLaki(suara) {
        return /\b(andika|ardi|budi|male|man|pria|laki-laki|lakilaki)\b/.test(String(suara && suara.name || '').toLowerCase());
    }
    function labelSuara(suara) {
        var jenis = bahasaIndonesia(suara)
            ? (suaraPerempuan(suara) ? 'Perempuan Indonesia' : 'Indonesia')
            : String(suara.lang || 'Bahasa lain');
        var nama = String(suara.name || '').replace(/\s*-\s*Indonesian.*$/i, '').replace(/\s*\(Indonesia\)\s*$/i, '');
        return nama + ' · ' + jenis;
    }
    function preferensiSuara() {
        try { return JSON.parse(localStorage.getItem(KUNCI_SUARA_NARA) || 'null'); }
        catch (e) { return null; }
    }
    function modeSuaraNara() {
        var pref = preferensiSuara();
        if (pref && pref.mode === 'manual') return 'manual';
        if (pref && pref.mode === 'browser') return 'browser';
        // Preferensi lama otomatis naik menjadi suara perempuan server.
        return 'server';
    }
    function simpanPreferensiSuara(suara, mode) {
        try {
            if (mode === 'server' || mode === 'browser') {
                localStorage.setItem(KUNCI_SUARA_NARA, JSON.stringify({ mode: mode }));
            } else if (!suara) localStorage.setItem(KUNCI_SUARA_NARA, JSON.stringify({ mode: 'server' }));
            else localStorage.setItem(KUNCI_SUARA_NARA, JSON.stringify({
                mode: 'manual', voiceURI: suara.voiceURI || '', name: suara.name || '', lang: suara.lang || ''
            }));
        } catch (e) {}
    }
    function pilihSuaraNara() {
        var semua = suaraBrowser();
        var indonesia = semua.filter(bahasaIndonesia);
        var perempuanIndonesia = indonesia.filter(suaraPerempuan);
        var pref = preferensiSuara();
        var terpilih = null;
        var manualTerpilih = null;
        if (pref && pref.mode === 'manual') {
            manualTerpilih = semua.find(function (s) {
                return (pref.voiceURI && s.voiceURI === pref.voiceURI)
                    || (s.name === pref.name && s.lang === pref.lang);
            }) || null;
            terpilih = manualTerpilih;
        }
        if (!terpilih) terpilih = perempuanIndonesia[0]
            || indonesia.find(function (s) { return !suaraLaki(s); })
            || indonesia[0]
            || semua.find(function (s) { return s.default; })
            || semua[0] || null;
        return {
            suara: terpilih,
            semua: semua,
            indonesia: indonesia,
            perempuanIndonesia: perempuanIndonesia,
            manual: !!manualTerpilih,
            manualHilang: !!(pref && pref.mode === 'manual' && semua.length && !manualTerpilih),
            fallback: !perempuanIndonesia.length
        };
    }
    function statusSuaraNara(hasil) {
        if (hasil.manualHilang) return 'Suara tersimpan tidak tersedia lagi di browser ini. Dipakai pilihan otomatis, utamakan perempuan Indonesia bila ada.';
        if (!hasil.semua.length) return 'Browser belum memberi daftar suara. Bacakan memakai suara bawaan browser bila tersedia.';
        if (!hasil.perempuanIndonesia.length) {
            return hasil.indonesia.length
                ? 'Suara perempuan Indonesia tidak tersedia di browser ini. Dipakai suara Indonesia yang ada.'
                : 'Suara perempuan Indonesia tidak tersedia di browser ini. Dipakai suara bawaan browser.';
        }
        return 'Suara perempuan Indonesia tersedia dan diprioritaskan untuk Nara.';
    }
    function buatPanelSuaraNara() {
        if (panelSuaraNara) return panelSuaraNara;
        panelSuaraNara = document.createElement('section');
        panelSuaraNara.className = 'nara-suara-panel';
        panelSuaraNara.hidden = true;
        panelSuaraNara.setAttribute('role', 'dialog');
        panelSuaraNara.setAttribute('aria-modal', 'false');
        panelSuaraNara.setAttribute('aria-label', 'Pilih suara bacakan Nara');
        panelSuaraNara.setAttribute('data-nara-suara-panel', '');
        panelSuaraNara.innerHTML =
            '<div class="nara-suara-kepala"><div><p class="nara-suara-judul">Suara bacakan Nara</p>' +
            '<p class="nara-suara-sub">Suara perempuan server langsung, browser otomatis bila server gagal.</p></div>' +
            '<button type="button" class="nara-suara-tutup" data-nara-suara-tutup aria-label="Tutup pemilih suara"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>' +
            '<label class="nara-suara-label" for="nara-suara-pilih">Suara</label>' +
            '<select id="nara-suara-pilih" class="nara-suara-pilih" data-nara-suara-pilih></select>' +
            '<p class="nara-suara-status" data-nara-suara-status role="status" aria-live="polite"></p>' +
            '<div class="nara-suara-aksi">' +
            '<button type="button" class="nara-suara-tombol" data-nara-suara-otomatis>Perempuan server langsung</button>' +
            '<button type="button" class="nara-suara-tombol" data-nara-suara-browser>Perempuan browser</button>' +
            '<button type="button" class="nara-suara-tombol nara-suara-utama" data-nara-suara-contoh>Coba suara</button>' +
            '<button type="button" class="nara-suara-tombol" data-nara-suara-stop>Stop bacakan</button></div>';
        document.body.appendChild(panelSuaraNara);

        var pilih = panelSuaraNara.querySelector('[data-nara-suara-pilih]');
        pilih.addEventListener('change', function () {
            var hasil = pilihSuaraNara();
            var suara = hasil.semua[Number(pilih.value)] || null;
            simpanPreferensiSuara(suara);
            hentikanBacakan();
            renderPanelSuaraNara();
            toast(suara ? 'Suara bacakan disimpan: ' + labelSuara(suara) : 'Suara bacakan otomatis disimpan.');
        });
        panelSuaraNara.querySelector('[data-nara-suara-otomatis]').addEventListener('click', function () {
            simpanPreferensiSuara(null, 'server');
            hentikanBacakan();
            renderPanelSuaraNara();
            toast('Nara memakai suara perempuan server langsung.');
        });
        panelSuaraNara.querySelector('[data-nara-suara-browser]').addEventListener('click', function () {
            simpanPreferensiSuara(null, 'browser');
            hentikanBacakan();
            renderPanelSuaraNara();
            toast('Nara memakai suara perempuan browser bila tersedia.');
        });
        panelSuaraNara.querySelector('[data-nara-suara-contoh]').addEventListener('click', function () {
            bacaTeksNara('Halo, saya Nara. Saya siap membacakan jawaban untukmu.', null, true);
        });
        panelSuaraNara.querySelector('[data-nara-suara-stop]').addEventListener('click', function () {
            hentikanBacakan();
            toast('Bacakan dihentikan.');
        });
        panelSuaraNara.querySelector('[data-nara-suara-tutup]').addEventListener('click', tutupPanelSuaraNara);
        panelSuaraNara.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { e.preventDefault(); tutupPanelSuaraNara(); }
        });
        return panelSuaraNara;
    }
    function renderPanelSuaraNara() {
        var panel = buatPanelSuaraNara();
        var hasil = pilihSuaraNara();
        var pilih = panel.querySelector('[data-nara-suara-pilih]');
        var status = panel.querySelector('[data-nara-suara-status]');
        var urut = hasil.semua.map(function (suara, indeks) { return { suara: suara, indeks: indeks }; })
            .sort(function (a, b) {
                function skor(x) {
                    if (bahasaIndonesia(x.suara) && suaraPerempuan(x.suara)) return 0;
                    if (bahasaIndonesia(x.suara) && !suaraLaki(x.suara)) return 1;
                    if (bahasaIndonesia(x.suara)) return 2;
                    if (suaraPerempuan(x.suara)) return 3;
                    return 4;
                }
                return skor(a) - skor(b) || a.suara.name.localeCompare(b.suara.name);
            });
        pilih.innerHTML = urut.length
            ? urut.map(function (x) {
                return '<option value="' + x.indeks + '">' + esc(labelSuara(x.suara)) + '</option>';
            }).join('')
            : '<option value="">Suara bawaan browser</option>';
        if (hasil.suara) pilih.value = String(hasil.semua.indexOf(hasil.suara));
        pilih.disabled = !urut.length;
        var modeSuara = modeSuaraNara();
        status.textContent = modeSuara === 'server'
            ? 'Suara perempuan server dicoba langsung. Bila server gagal, otomatis memakai suara perempuan browser bila tersedia.'
            : statusSuaraNara(hasil)
                + (hasil.suara ? ' Terpilih: ' + labelSuara(hasil.suara) + '.' : '')
                + (hasil.manual ? ' Preferensi tersimpan di browser ini.' : ' Mode browser otomatis.');
        return hasil;
    }
    function bukaPanelSuaraNara(pemicu) {
        var panel = buatPanelSuaraNara();
        pemicuSuaraNara = pemicu || null;
        renderPanelSuaraNara();
        panel.hidden = false;
        if (pemicu) pemicu.setAttribute('aria-expanded', 'true');
        var pilih = panel.querySelector('[data-nara-suara-pilih]');
        if (pilih) pilih.focus({ preventScroll: true });
    }
    function tutupPanelSuaraNara() {
        if (!panelSuaraNara) return;
        panelSuaraNara.hidden = true;
        if (pemicuSuaraNara) {
            pemicuSuaraNara.setAttribute('aria-expanded', 'false');
            pemicuSuaraNara.focus({ preventScroll: true });
        }
        pemicuSuaraNara = null;
    }
    if ('speechSynthesis' in window && speechSynthesis.addEventListener) {
        speechSynthesis.addEventListener('voiceschanged', function () {
            if (panelSuaraNara && !panelSuaraNara.hidden) renderPanelSuaraNara();
        });
    }
    function potongTeksBaca(isiBaca, maks) {
        var potongan = String(isiBaca || '').replace(/\s+/g, ' ').trim()
            .match(/[^.!?\n]+[.!?]+|[^.!?\n]+$/g) || [];
        var antre = [], gabung = '';
        potongan.forEach(function (kalimat) {
            var sisa = kalimat.trim();
            while (sisa.length > maks) {
                if (gabung) { antre.push(gabung); gabung = ''; }
                var batas = sisa.lastIndexOf(' ', maks);
                if (batas < Math.floor(maks / 2)) batas = maks;
                antre.push(sisa.slice(0, batas).trim());
                sisa = sisa.slice(batas).trim();
            }
            if (!sisa) return;
            if (gabung && (gabung + ' ' + sisa).length > maks) { antre.push(gabung); gabung = sisa; }
            else gabung = gabung ? gabung + ' ' + sisa : sisa;
        });
        if (gabung) antre.push(gabung);
        return antre;
    }
    function selesaiBacakan(tombol, tokenBaca) {
        if (tokenBaca !== naraBacaToken) return;
        if (naraBacaJaga) { clearInterval(naraBacaJaga); naraBacaJaga = null; }
        if (naraAudioUrl) { URL.revokeObjectURL(naraAudioUrl); naraAudioUrl = null; }
        naraAudioAktif = null;
        naraFetchSuara = null;
        aturTombolBaca(tombol, false);
        naraTombolBacaAktif = null;
        naraUcapAktif = null;
    }
    function bacaBrowserNara(isiBaca, tombol, tokenBaca, contoh) {
        if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') {
            toast('Suara server gagal dan browser ini belum mendukung bacakan jawaban.');
            selesaiBacakan(tombol, tokenBaca);
            return false;
        }
        var hasilSuara = pilihSuaraNara();
        var antre = [];
        potongTeksBaca(isiBaca, 180).forEach(function (kalimat) {
            var sisa = kalimat.trim();
            while (sisa.length > 180) {
                var batas = sisa.lastIndexOf(' ', 180);
                if (batas < 80) batas = 180;
                antre.push(sisa.slice(0, batas).trim());
                sisa = sisa.slice(batas).trim();
            }
            if (sisa) antre.push(sisa);
        });
        if (!antre.length) { selesaiBacakan(tombol, tokenBaca); return false; }
        var indeksBaca = 0;
        function bacaBerikutnya() {
            if (tokenBaca !== naraBacaToken) return;
            if (indeksBaca >= antre.length) { selesaiBacakan(tombol, tokenBaca); return; }
            var ucap = new SpeechSynthesisUtterance(antre[indeksBaca++]);
            ucap.lang = hasilSuara.suara && hasilSuara.suara.lang ? hasilSuara.suara.lang : 'id-ID';
            if (hasilSuara.suara) ucap.voice = hasilSuara.suara;
            naraUcapAktif = ucap;
            ucap.onend = bacaBerikutnya;
            ucap.onerror = function (e) {
                if (e && (e.error === 'canceled' || e.error === 'interrupted')) return;
                bacaBerikutnya();
            };
            speechSynthesis.speak(ucap);
        }
        if (naraBacaJaga) clearInterval(naraBacaJaga);
        naraBacaJaga = setInterval(function () {
            if (tokenBaca === naraBacaToken && speechSynthesis.paused) speechSynthesis.resume();
        }, 5000);
        bacaBerikutnya();
        if ((hasilSuara.fallback || hasilSuara.manualHilang) && !contoh) toast(statusSuaraNara(hasilSuara));
        return true;
    }
    function bacaServerNara(isiBaca, tombol, tokenBaca, contoh) {
        var antre = potongTeksBaca(isiBaca, 650);
        var indeksBaca = 0;
        function fallbackSisa() {
            if (tokenBaca !== naraBacaToken) return;
            toast('Suara server belum tersedia, memakai suara browser.');
            bacaBrowserNara(antre.slice(indeksBaca).join(' '), tombol, tokenBaca, contoh);
        }
        function putarBerikutnya() {
            if (tokenBaca !== naraBacaToken) return;
            if (indeksBaca >= antre.length) { selesaiBacakan(tombol, tokenBaca); return; }
            var pengendali = window.AbortController ? new AbortController() : null;
            naraFetchSuara = pengendali;
            fetch('/nara/suara/bacakan', {
                method: 'POST', cache: 'no-store', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'audio/*, application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ teks: antre[indeksBaca] }),
                signal: pengendali ? pengendali.signal : undefined
            }).then(function (r) {
                if (tokenBaca !== naraBacaToken) return null;
                if (!r.ok) throw new Error('suara-server-gagal');
                return r.blob();
            }).then(function (blob) {
                if (!blob || tokenBaca !== naraBacaToken) return;
                if (!blob.size || !/^audio\//.test(blob.type || '')) throw new Error('audio-tidak-valid');
                indeksBaca++;
                naraFetchSuara = null;
                if (naraAudioUrl) URL.revokeObjectURL(naraAudioUrl);
                naraAudioUrl = URL.createObjectURL(blob);
                var audio = new Audio(naraAudioUrl);
                audio.preload = 'auto';
                naraAudioAktif = audio;
                audio.onended = putarBerikutnya;
                audio.onerror = function () {
                    if (tokenBaca !== naraBacaToken) return;
                    // Potongan ini sudah diterima server tetapi gagal diputar,
                    // fallback mulai dari potongan yang sama agar tidak hilang.
                    indeksBaca--;
                    fallbackSisa();
                };
                return audio.play();
            }).catch(function (e) {
                if (tokenBaca !== naraBacaToken || (e && e.name === 'AbortError')) return;
                fallbackSisa();
            });
        }
        putarBerikutnya();
        return true;
    }
    function bacaTeksNara(isiBaca, tombol, contoh) {
        hentikanBacakan();
        var teks = String(isiBaca || '').replace(/\s+/g, ' ').trim();
        if (!teks) { toast('Tidak ada teks yang bisa dibacakan.'); return false; }
        var tokenBaca = ++naraBacaToken;
        naraTombolBacaAktif = tombol || null;
        aturTombolBaca(tombol, true);
        if (modeSuaraNara() === 'server') return bacaServerNara(teks, tombol, tokenBaca, contoh);
        return bacaBrowserNara(teks, tombol, tokenBaca, contoh);
    }

    // Delegasi global: diagram, grafik, kanvas, aksi, bacakan, di panel dan ruang kerja.
    document.addEventListener('click', function (e) {
        var t = e.target;
        var salinGambar = t.closest('[data-nara-salin-gambar]');
        if (salinGambar) { salinGambarDiagram(salinGambar.closest('[data-nara-diagram]')); return; }
        var salinT = t.closest('[data-nara-salin-teks]');
        if (salinT) {
            var kotakD = salinT.closest('[data-nara-diagram]');
            var kotakG = salinT.closest('[data-nara-grafik]');
            if (kotakD) salinTeks(new XMLSerializer().serializeToString(kotakD.querySelector('svg')), 'Teks SVG tersalin.');
            else if (kotakG) {
                var g = JSON.parse(kotakG.querySelector('[data-nara-grafik-data]').textContent);
                salinTeks(g.judul + '\n' + g.data.map(function (d) { return d.label + ': ' + d.nilai; }).join('\n'), 'Tabel grafik tersalin.');
            }
            return;
        }
        var unduh = t.closest('[data-nara-unduh]');
        if (unduh) {
            var kotak = unduh.closest('[data-nara-diagram]');
            var svgTeks = new XMLSerializer().serializeToString(kotak.querySelector('svg'));
            var judul = kotak.dataset.judul || 'diagram-nara';
            var format = unduh.dataset.naraUnduh, skala = parseFloat(unduh.dataset.skala || '2');
            if (format === 'svg') unduhBlob(new Blob([svgTeks], { type: 'image/svg+xml' }), namaFile(judul, 'svg'));
            else svgKeCanvas(svgTeks, skala).then(function (c) {
                c.toBlob(function (blob) { unduhBlob(blob, namaFile(judul, format)); }, format === 'jpg' ? 'image/jpeg' : 'image/png', 0.92);
            }).catch(function () { toast('Gagal membuat gambar, unduh SVG vektor saja.'); });
            return;
        }
        var gUnduh = t.closest('[data-nara-grafik-unduh]');
        if (gUnduh) {
            var kotak2 = gUnduh.closest('[data-nara-grafik]');
            var g2 = JSON.parse(kotak2.querySelector('[data-nara-grafik-data]').textContent);
            var fmt = gUnduh.dataset.naraGrafikUnduh;
            if (fmt === 'csv') unduhBlob(new Blob(['\ufeffLabel;Nilai\r\n' + g2.data.map(function (d) { var l = String(d.label).replace(/^[\t\r ]*([=+\-@])/, "'$1"); return '"' + l.replace(/"/g, '""') + '";' + String(d.nilai).replace('.', ','); }).join('\r\n') + '\r\n'], { type: 'text/csv;charset=utf-8' }), namaFile(g2.judul, 'csv'));
            else if (fmt === 'svg') unduhBlob(new Blob([grafikSvg(g2)], { type: 'image/svg+xml' }), namaFile(g2.judul, 'svg'));
            else svgKeCanvas(grafikSvg(g2), 2).then(function (c) { c.toBlob(function (b) { unduhBlob(b, namaFile(g2.judul, 'png')); }, 'image/png'); });
            return;
        }
        var kanvasSalin = t.closest('[data-kanvas-salin]');
        if (kanvasSalin) { salinTeks(kanvasSalin.closest('[data-nara-kanvas]').querySelector('[data-kanvas-isi]').value, 'Isi kanvas tersalin.'); return; }
        var kanvasSimpan = t.closest('[data-kanvas-simpan]');
        if (kanvasSimpan) {
            if (kanvasSimpan.disabled) return;
            kanvasSimpan.disabled = true;
            var teksSimpanAwal = kanvasSimpan.textContent;
            kanvasSimpan.textContent = 'Menyimpan...';
            var kv = kanvasSimpan.closest('[data-nara-kanvas]');
            // Isi hasil edit didaftarkan sebagai usulan server sekali pakai,
            // lalu disimpan dengan token saja.
            api('/nara/usulan/kanvas', 'POST', { judul: kv.querySelector('[data-kanvas-judul]').value,
                isi: kv.querySelector('[data-kanvas-isi]').value })
                .then(function (usulan) { return api('/nara/aksi', 'POST', { token_usulan: usulan.token_usulan }); })
                .then(function (h) { toast(h.pesan); })
                .catch(function (e) { toast(e.message || 'Kanvas gagal disimpan, coba lagi.'); })
                .finally(function () { kanvasSimpan.disabled = false; kanvasSimpan.textContent = teksSimpanAwal; });
            return;
        }
        var kanvasUnduh = t.closest('[data-kanvas-unduh]');
        if (kanvasUnduh) {
            var kv2 = kanvasUnduh.closest('[data-nara-kanvas]');
            var fd = new FormData();
            fd.append('judul', kv2.querySelector('[data-kanvas-judul]').value);
            fd.append('isi', kv2.querySelector('[data-kanvas-isi]').value);
            fd.append('format', kanvasUnduh.dataset.kanvasUnduh);
            fetch('/nara/kanvas/ekspor', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf }, body: fd })
                .then(function (r) { if (!r.ok) throw new Error('gagal'); return r.blob(); })
                .then(function (b) { unduhBlob(b, namaFile(kv2.querySelector('[data-kanvas-judul]').value, kanvasUnduh.dataset.kanvasUnduh)); })
                .catch(function () { toast('Unduhan kanvas gagal, coba lagi.'); });
            return;
        }
        var aksi = t.closest('[data-nara-aksi]');
        if (aksi) {
            var payload = JSON.parse(aksi.dataset.naraAksi);
            if (!payload.token_usulan) { toast('Usulan lama sudah tidak berlaku, minta Nara membuat usulan baru.'); return; }
            if (!confirm(payload.label + '? Tindakan ini hanya jalan sesudah persetujuanmu.')) return;
            aksi.disabled = true;
            // Hanya token yang dikirim, payload usulan diambil server.
            api('/nara/aksi', 'POST', { token_usulan: payload.token_usulan }).then(function (h) {
                toast(h.pesan);
                var tujuan = urlAman(h.url);
                if (tujuan) setTimeout(function () { window.location.href = tujuan; }, 900);
            }).catch(function (e) { aksi.disabled = false; toast(e.message || 'Aksi gagal, coba lagi sebentar.'); });
            return;
        }
        var pesanBtn = t.closest('[data-nara-pesan]');
        if (pesanBtn) {
            var inputPanel = document.getElementById('input-panel-agen');
            var formPanel = document.getElementById('form-panel-agen');
            if (pesanBtn.closest('#panel-agen') && inputPanel && formPanel) {
                inputPanel.value = pesanBtn.dataset.naraPesan; formPanel.requestSubmit();
            } else {
                var inputPenuh = document.getElementById('pesan-agen');
                if (inputPenuh) { inputPenuh.value = pesanBtn.dataset.naraPesan; inputPenuh.form.requestSubmit(); }
            }
            return;
        }
        var suaraBtn = t.closest('[data-nara-suara]');
        if (suaraBtn) { bukaPanelSuaraNara(suaraBtn); return; }
        var baca = t.closest('[data-nara-baca]');
        if (baca) {
            if (naraTombolBacaAktif === baca) {
                hentikanBacakan();
                toast('Bacakan dihentikan.');
                return;
            }
            var wadah = baca.closest('.agen-masuk, .panel-agen-pesan');
            var teksBaca = wadah ? wadah.querySelector('.nara-md') : null;
            var isiBaca = teksBaca ? teksBaca.innerText.trim() : '';
            if (!isiBaca) { toast('Tidak ada teks yang bisa dibacakan.'); return; }
            bacaTeksNara(isiBaca, baca, false);
            return;
        }
    });

    function pasangSuara(tombol, input, status) {
        if (!tombol || !input || tombol.dataset.naraMicTerpasang) return;
        tombol.dataset.naraMicTerpasang = '1';
        tombol.setAttribute('aria-haspopup', 'dialog');
        tombol.setAttribute('aria-expanded', 'false');

        var tab = document.createElement('section');
        tab.className = 'nara-mic-tab';
        tab.hidden = true;
        tab.setAttribute('role', 'dialog');
        tab.setAttribute('aria-label', 'Tab mikrofon Nara');
        tab.setAttribute('data-nara-mic-tab', '');
        tab.innerHTML =
            '<div class="nara-mic-kepala"><div><p class="nara-mic-judul">Bicara ke Nara</p>' +
            '<p class="nara-mic-sub">Bahasa Indonesia, hasil bisa diedit sebelum kirim.</p></div>' +
            '<span class="nara-mic-timer" data-mic-timer>00:00</span></div>' +
            '<div class="nara-mic-gelombang" data-mic-gelombang aria-hidden="true">' +
            Array.from({length: 28}, function () { return '<span></span>'; }).join('') + '</div>' +
            '<p class="nara-mic-transkrip" data-mic-transkrip aria-live="polite" lang="id" spellcheck="true">Tekan tombol mic besar, lalu bicara.</p>' +
            '<p class="nara-mic-status" data-mic-status role="status">Siap merekam.</p>' +
            '<div class="nara-mic-aksi">' +
            '<span class="nara-mic-rekam-grup"><button type="button" class="nara-mic-rekam" data-mic-rekam aria-label="Mulai merekam" title="Mulai merekam" aria-pressed="false"><span class="nara-mic-ikon" data-mic-ikon aria-hidden="true"></span></button>' +
            '<span class="nara-mic-rekam-label" data-mic-rekam-label>Mulai</span></span>' +
            '<button type="button" class="nara-mic-tombol nara-mic-jeda" data-mic-jeda disabled aria-label="Jeda merekam"><span class="nara-mic-jeda-ikon" data-mic-jeda-ikon aria-hidden="true"></span><span data-mic-jeda-label>Jeda</span></button>' +
            '<button type="button" class="nara-mic-tombol nara-mic-selesai" data-mic-selesai disabled>Selesai</button>' +
            '<button type="button" class="nara-mic-tombol" data-mic-batal>Batal</button></div>';
        var form = input.form;
        if (form && form.parentNode) form.parentNode.insertBefore(tab, form);
        else input.parentNode.insertBefore(tab, input);

        var elTimer = tab.querySelector('[data-mic-timer]');
        var elTranskrip = tab.querySelector('[data-mic-transkrip]');
        var elStatus = tab.querySelector('[data-mic-status]');
        var elGelombang = tab.querySelector('[data-mic-gelombang]');
        var batang = Array.prototype.slice.call(elGelombang.querySelectorAll('span'));
        var btnRekam = tab.querySelector('[data-mic-rekam]');
        var btnJeda = tab.querySelector('[data-mic-jeda]');
        var btnSelesai = tab.querySelector('[data-mic-selesai]');
        var btnBatal = tab.querySelector('[data-mic-batal]');
        var elIkon = tab.querySelector('[data-mic-ikon]');
        var elLabelRekam = tab.querySelector('[data-mic-rekam-label]');
        var elIkonJeda = tab.querySelector('[data-mic-jeda-ikon]');
        var elLabelJeda = tab.querySelector('[data-mic-jeda-label]');
        var ikonMic = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11.5a6.5 6.5 0 0 0 13 0"/><path d="M12 18v3"/></svg>';
        var ikonJeda = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6.5" y="5" width="4" height="14" rx="1.6"/><rect x="13.5" y="5" width="4" height="14" rx="1.6"/></svg>';
        var ikonLanjut = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.8v12.4c0 .9 1 1.5 1.8 1L19.4 13a1.25 1.25 0 0 0 0-2L9.8 4.8C9 4.3 8 4.9 8 5.8Z"/></svg>';
        var Pengenal = window.SpeechRecognition || window.webkitSpeechRecognition;
        var keadaan = 'siap', pengenal = null, stream = null, perekam = null, potongan = [];
        var transkripFinal = '', transkripSementara = '', mulaiPada = 0, durasiSimpan = 0, intervalTimer = null;
        var konteksAudio = null, analis = null, rafGelombang = null, abaikanAkhir = false;
        var sesiPengenal = 0, finalDiproses = {};

        function formatWaktu(ms) {
            var detik = Math.floor(ms / 1000);
            return String(Math.floor(detik / 60)).padStart(2, '0') + ':' + String(detik % 60).padStart(2, '0');
        }
        function durasi() { return durasiSimpan + (keadaan === 'merekam' && mulaiPada ? Date.now() - mulaiPada : 0); }
        function gambarTimer() { elTimer.textContent = formatWaktu(durasi()); }
        function kataNorm(teks) {
            return String(teks || '').toLowerCase().replace(/[^\p{L}\p{N}\s]/gu, ' ').split(/\s+/).filter(Boolean);
        }
        // Gabung segmen transkrip tanpa mengulang kata yang tumpang tindih,
        // misalnya interim yang sudah dikomit lalu final yang sama datang lagi.
        function gabungTeks(dasar, tambahan) {
            dasar = String(dasar || '').trim(); tambahan = String(tambahan || '').trim();
            if (!tambahan) return dasar;
            if (!dasar) return tambahan;
            var a = kataNorm(dasar), b = kataNorm(tambahan);
            if (b.length && a.length >= b.length && a.slice(-b.length).join(' ') === b.join(' ')) return dasar;
            var maks = Math.min(a.length, b.length, 14), tumpang = 0;
            for (var n = maks; n >= 1; n--) {
                if (n === 1 && b.length < 3) break;
                if (a.slice(-n).join(' ') === b.slice(0, n).join(' ')) { tumpang = n; break; }
            }
            if (tumpang) {
                var sisa = tambahan.split(/\s+/).slice(tumpang).join(' ');
                return sisa ? dasar + ' ' + sisa : dasar;
            }
            return dasar + ' ' + tambahan;
        }
        function teksTranskrip() {
            var teks = gabungTeks(transkripFinal, transkripSementara).replace(/\s+/g, ' ').trim();
            return teks ? teks.charAt(0).toUpperCase() + teks.slice(1) : '';
        }
        function komitSementara() {
            if (transkripSementara.trim()) {
                transkripFinal = gabungTeks(transkripFinal, transkripSementara);
                transkripSementara = '';
            }
        }
        function tampilTranskrip() {
            var teks = teksTranskrip();
            elTranskrip.textContent = teks || (keadaan === 'merekam'
                ? (Pengenal ? 'Mendengarkan...' : 'Merekam audio. Browser ini belum bisa transkrip langsung.')
                : 'Tekan tombol mic besar, lalu bicara.');
            elTranskrip.classList.toggle('ada-teks', !!teks);
        }
        function aturTombol() {
            var labelRekam = keadaan === 'merekam' ? 'Jeda' : keadaan === 'jeda' ? 'Lanjut' : 'Mulai';
            btnRekam.classList.toggle('aktif', keadaan === 'merekam');
            btnRekam.classList.toggle('jeda', keadaan === 'jeda');
            btnRekam.setAttribute('aria-label', labelRekam + ' merekam');
            btnRekam.setAttribute('title', labelRekam + ' merekam');
            btnRekam.setAttribute('aria-pressed', keadaan === 'merekam' ? 'true' : 'false');
            elIkon.innerHTML = keadaan === 'merekam' ? ikonJeda : keadaan === 'jeda' ? ikonLanjut : ikonMic;
            elLabelRekam.textContent = labelRekam;
            elIkonJeda.innerHTML = keadaan === 'jeda' ? ikonLanjut : ikonJeda;
            elLabelJeda.textContent = keadaan === 'jeda' ? 'Lanjut' : 'Jeda';
            btnJeda.setAttribute('aria-label', (keadaan === 'jeda' ? 'Lanjut' : 'Jeda') + ' merekam');
            btnJeda.disabled = !(keadaan === 'merekam' || keadaan === 'jeda');
            btnSelesai.disabled = !(keadaan === 'merekam' || keadaan === 'jeda');
            tab.classList.toggle('merekam', keadaan === 'merekam');
            tab.classList.toggle('jeda', keadaan === 'jeda');
            var bisaEdit = keadaan === 'jeda' && !!teksTranskrip();
            elTranskrip.contentEditable = bisaEdit ? 'true' : 'false';
            elTranskrip.setAttribute('aria-label', bisaEdit ? 'Transkrip suara, bisa diedit sebelum kirim' : 'Transkrip suara');
        }
        function hentiGelombang() {
            if (rafGelombang) cancelAnimationFrame(rafGelombang);
            rafGelombang = null;
            batang.forEach(function (b) { b.style.height = '5px'; });
        }
        function jalanGelombang() {
            hentiGelombang();
            if (!analis) return;
            var data = new Uint8Array(analis.frequencyBinCount);
            var gambar = function () {
                if (keadaan !== 'merekam') return;
                analis.getByteFrequencyData(data);
                batang.forEach(function (b, i) {
                    var nilai = data[Math.floor(i / batang.length * data.length * .72)] || 0;
                    b.style.height = Math.max(5, Math.min(42, 5 + nilai / 255 * 42)) + 'px';
                });
                rafGelombang = requestAnimationFrame(gambar);
            };
            gambar();
        }
        function bersihkanStream() {
            hentiGelombang();
            if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
            stream = null; analis = null;
            if (konteksAudio) konteksAudio.close().catch(function () {});
            konteksAudio = null;
        }
        function mulaiTimer() {
            mulaiPada = Date.now(); gambarTimer();
            clearInterval(intervalTimer); intervalTimer = setInterval(gambarTimer, 250);
        }
        function jedaTimer() {
            if (mulaiPada) durasiSimpan += Date.now() - mulaiPada;
            mulaiPada = 0; clearInterval(intervalTimer); gambarTimer();
        }
        function pesanGalat(pesan) {
            sesiPengenal++; keadaan = 'siap'; jedaTimer(); bersihkanStream(); aturTombol();
            elStatus.textContent = pesan;
            if (status) status.textContent = pesan;
        }
        function alternatifTerbaik(hasil) {
            var terbaik = hasil[0] || null;
            for (var i = 1; i < hasil.length; i++) {
                if ((hasil[i].confidence || 0) > (terbaik.confidence || 0)) terbaik = hasil[i];
            }
            return terbaik;
        }
        function mulaiPengenal() {
            var sesiIni = ++sesiPengenal;
            finalDiproses = {};
            pengenal = new Pengenal();
            var pengenalIni = pengenal;
            pengenalIni.lang = 'id-ID'; pengenalIni.continuous = true; pengenalIni.interimResults = true; pengenalIni.maxAlternatives = 3;
            pengenalIni.onresult = function (ev) {
                if (sesiIni !== sesiPengenal) return;
                var sementara = [];
                for (var i = 0; i < ev.results.length; i++) {
                    var hasil = ev.results[i];
                    var alt = alternatifTerbaik(hasil);
                    var teks = alt ? String(alt.transcript || '').trim() : '';
                    if (!teks) continue;
                    if (hasil.isFinal) {
                        if (finalDiproses[i]) continue;
                        finalDiproses[i] = kataNorm(teks).join(' ');
                        transkripFinal = gabungTeks(transkripFinal, teks);
                    } else if (keadaan === 'merekam') {
                        sementara.push(teks);
                    }
                }
                transkripSementara = keadaan === 'merekam'
                    ? sementara.reduce(function (gabung, teks) { return gabungTeks(gabung, teks); }, '')
                    : '';
                tampilTranskrip();
                if (keadaan === 'jeda') aturTombol();
            };
            pengenalIni.onerror = function (ev) {
                if (sesiIni !== sesiPengenal || abaikanAkhir || keadaan !== 'merekam') return;
                if (ev.error === 'not-allowed' || ev.error === 'service-not-allowed') {
                    pesanGalat('Izin mikrofon ditolak. Aktifkan izin mic untuk situs ini di pengaturan browser, lalu coba lagi.');
                } else if (ev.error === 'no-speech') {
                    elStatus.textContent = 'Belum terdengar suara. Bicara lebih dekat ke mikrofon.';
                } else if (ev.error !== 'aborted') {
                    elStatus.textContent = 'Transkrip langsung terganggu, rekaman tetap berjalan. Tekan Selesai untuk memakai teks yang sudah terbaca.';
                }
            };
            pengenalIni.onend = function () {
                if (sesiIni !== sesiPengenal || abaikanAkhir || keadaan !== 'merekam') return;
                try { pengenalIni.start(); }
                catch (e) {
                    setTimeout(function () {
                        if (sesiIni === sesiPengenal && !abaikanAkhir && keadaan === 'merekam') {
                            try { pengenalIni.start(); } catch (e2) {}
                        }
                    }, 250);
                }
            };
            pengenalIni.start();
        }
        function mulai() {
            if (keadaan === 'merekam') return jeda();
            if (keadaan === 'jeda') return lanjut();
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                pesanGalat('Mikrofon tidak tersedia di browser ini. Ketik saja ya.');
                return;
            }
            if (!Pengenal && !window.MediaRecorder) {
                pesanGalat('Browser ini belum mendukung input suara. Ketik saja ya.');
                return;
            }
            elStatus.textContent = 'Meminta izin mikrofon...';
            navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } }).then(function (s) {
                stream = s; keadaan = 'merekam'; abaikanAkhir = false;
                try {
                    konteksAudio = new (window.AudioContext || window.webkitAudioContext)();
                    analis = konteksAudio.createAnalyser(); analis.fftSize = 256;
                    konteksAudio.createMediaStreamSource(stream).connect(analis);
                } catch (e) { analis = null; }
                if (Pengenal) {
                    try { mulaiPengenal(); }
                    catch (e) { pesanGalat('Pengenal suara gagal dimulai. Coba lagi atau ketik saja.'); return; }
                    elStatus.textContent = 'Merekam, transkrip langsung bahasa Indonesia.';
                } else {
                    potongan = []; perekam = new MediaRecorder(stream);
                    perekam.ondataavailable = function (ev) { if (ev.data.size) potongan.push(ev.data); };
                    perekam.start(250);
                    elStatus.textContent = 'Merekam audio. Selesai akan melampirkan rekaman ke Nara.';
                }
                mulaiTimer(); jalanGelombang(); tampilTranskrip(); aturTombol();
            }).catch(function () {
                pesanGalat('Izin mikrofon ditolak. Aktifkan izin mic untuk situs ini di pengaturan browser, lalu coba lagi.');
            });
        }
        function jeda() {
            if (keadaan !== 'merekam') return;
            komitSementara();
            keadaan = 'jeda'; abaikanAkhir = true; jedaTimer(); hentiGelombang();
            if (pengenal) try { pengenal.stop(); } catch (e) {}
            if (perekam && perekam.state === 'recording') perekam.pause();
            elStatus.textContent = teksTranskrip()
                ? 'Jeda. Transkrip bisa diedit di kotak di atas, atau tekan Lanjut untuk meneruskan.'
                : 'Jeda. Tekan Lanjut untuk meneruskan.';
            tampilTranskrip(); aturTombol();
        }
        function lanjut() {
            if (keadaan !== 'jeda') return;
            keadaan = 'merekam'; abaikanAkhir = false;
            if (Pengenal) { try { mulaiPengenal(); } catch (e) {} }
            else if (perekam && perekam.state === 'paused') perekam.resume();
            elStatus.textContent = Pengenal ? 'Merekam lagi, transkrip langsung bahasa Indonesia.' : 'Merekam audio lagi.';
            mulaiTimer(); jalanGelombang(); aturTombol();
        }
        function tutup() {
            tab.hidden = true; tombol.setAttribute('aria-expanded', 'false');
        }
        function reset() {
            sesiPengenal++; finalDiproses = {};
            transkripFinal = ''; transkripSementara = ''; durasiSimpan = 0; mulaiPada = 0; potongan = [];
            elTimer.textContent = '00:00'; elStatus.textContent = 'Siap merekam.'; tampilTranskrip(); aturTombol();
        }
        function berhentiSemua() {
            sesiPengenal++; abaikanAkhir = true; jedaTimer();
            if (pengenal) try { pengenal.stop(); } catch (e) {}
            pengenal = null;
        }
        function selesai() {
            if (!(keadaan === 'merekam' || keadaan === 'jeda')) return;
            if (keadaan === 'jeda' && elTranskrip.contentEditable === 'true') {
                transkripFinal = elTranskrip.innerText.trim(); transkripSementara = '';
            } else {
                komitSementara();
            }
            var teks = teksTranskrip();
            berhentiSemua();
            if (!Pengenal && perekam && perekam.state !== 'inactive') {
                perekam.onstop = function () {
                    var blob = new Blob(potongan, { type: perekam.mimeType || 'audio/webm' });
                    var ekstensi = blob.type.indexOf('mp4') >= 0 ? 'm4a' : blob.type.indexOf('ogg') >= 0 ? 'ogg' : 'webm';
                    var berkas = new File([blob], 'suara-nara-' + Date.now() + '.' + ekstensi, { type: blob.type });
                    var jenis = input.id === 'input-panel-agen' ? 'panel' : 'penuh';
                    if (window.naraTambahAntrean) window.naraTambahAntrean(jenis, [berkas]);
                    if (!input.value.trim()) input.value = 'Tolong dengarkan dan ringkas rekaman suara ini.';
                    bersihkanStream(); keadaan = 'siap'; reset(); tutup(); input.focus();
                    if (status) status.textContent = 'Rekaman suara terlampir. Periksa pesan, lalu tekan Kirim.';
                    toast('Rekaman suara terlampir ke Nara.');
                };
                perekam.stop();
                return;
            }
            bersihkanStream(); keadaan = 'siap';
            if (teks) {
                input.value = (input.value.trim() ? input.value.trim() + ' ' : '') + teks;
                if (status) status.textContent = 'Hasil suara masuk kotak chat. Edit dulu bila perlu, lalu tekan Kirim.';
                toast('Hasil suara siap diedit di kotak chat.');
            } else if (status) status.textContent = 'Belum ada suara terbaca. Coba rekam lagi atau ketik saja.';
            reset(); tutup(); input.focus();
        }
        function batal() {
            berhentiSemua();
            if (perekam && perekam.state !== 'inactive') { perekam.onstop = null; try { perekam.stop(); } catch (e) {} }
            perekam = null; bersihkanStream(); keadaan = 'siap'; reset(); tutup(); tombol.focus();
            if (status) status.textContent = 'Rekaman dibatalkan.';
        }
        elTranskrip.addEventListener('input', function () {
            if (keadaan !== 'jeda') return;
            transkripFinal = elTranskrip.innerText.trim(); transkripSementara = '';
            elTranskrip.classList.toggle('ada-teks', !!transkripFinal);
        });
        tombol.addEventListener('click', function () {
            var buka = tab.hidden;
            tab.hidden = !buka;
            tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
            if (buka) { reset(); btnRekam.focus(); tab.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
            else if (keadaan === 'merekam' || keadaan === 'jeda') batal();
        });
        btnRekam.addEventListener('click', mulai);
        btnJeda.addEventListener('click', function () { keadaan === 'jeda' ? lanjut() : jeda(); });
        btnSelesai.addEventListener('click', selesai);
        btnBatal.addEventListener('click', batal);
        tab.addEventListener('keydown', function (e) { if (e.key === 'Escape') batal(); });
        reset();
    }
    function unggahBerkas(files, status, selesai, pesan, gagal) {
        files = Array.isArray(files) ? files : [files];
        files = files.filter(Boolean);
        if (!files.length) return;
        var kirim = function (teksOcr) {
            var fd = new FormData();
            files.forEach(function (f) { fd.append('berkas[]', f); });
            if (chatId) fd.append('chat_id', chatId);
            fd.append('konteks', konteks);
            if (pesan) fd.append('pesan', pesan);
            if (window.naraBalasId && window.naraBalasId()) fd.append('balas_id', window.naraBalasId());
            if (teksOcr) fd.append('teks_ocr', teksOcr);
            if (status) status.textContent = 'Mengunggah ' + files.length + ' berkas ke Nara...';
            fetch('/nara/unggah', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd })
                .then(function (r) {
                    return r.json().catch(function () { return {}; }).then(function (h) {
                        if (!r.ok) throw new Error(h.pesan || 'Unggahan ditolak server.');
                        return h;
                    });
                })
                .then(function (h) { chatId = h.chat_id || chatId; chats = h.chats || chats; selesai(h); })
                .catch(function (e) { if (status) status.textContent = e.message + ' Batas 5 berkas, masing masing 5 MB.'; toast(e.message); if (gagal) gagal(e); });
        };
        var gambar = files.find(function (f) { return /^image\//.test(f.type); });
        if (gambar) {
            if (status) status.textContent = 'Membaca foto dengan OCR browser, butuh internet...';
            var skrip = document.createElement('script');
            skrip.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
            skrip.onerror = function () { kirim(''); };
            skrip.onload = function () {
                Tesseract.recognize(gambar, 'ind+eng').then(function (r) { kirim(r.data.text || ''); })
                    .catch(function () { kirim(''); });
            };
            document.head.appendChild(skrip);
        } else kirim('');
    }
    window.naraUnggah = unggahBerkas;
    window.naraPasangSuara = pasangSuara;

    // Ruang kerja penuh: lampir dan mic memakai jalur yang sama.
    var lampiranPenuh = document.getElementById('lampiran-nara');
    if (lampiranPenuh) lampiranPenuh.addEventListener('change', function () {
        window.naraTambahAntrean('penuh', lampiranPenuh.files); lampiranPenuh.value = '';
    });
    var formPenuh = document.getElementById('pesan-agen') ? document.getElementById('pesan-agen').form : null;
    if (formPenuh) {
        var inputPenuh = document.getElementById('pesan-agen');
        var isiPenuh = document.getElementById('isi-nara');
        var KUNCI_DRAFT_PENUH = 'lp-draft-nara-penuh';
        var draftPenuh = sessionStorage.getItem(KUNCI_DRAFT_PENUH);
        if (draftPenuh && !inputPenuh.value) inputPenuh.value = draftPenuh;
        inputPenuh.addEventListener('input', function () {
            if (inputPenuh.value) sessionStorage.setItem(KUNCI_DRAFT_PENUH, inputPenuh.value);
            else sessionStorage.removeItem(KUNCI_DRAFT_PENUH);
        });
        function dekatBawahPenuh() {
            return document.documentElement.scrollHeight - window.scrollY - window.innerHeight < 260;
        }
        function gulirPenuh(boleh) {
            if (boleh) window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'smooth' });
        }
        function bubblePenuh(dari, teks, berkas, meta, pesanId, mengalir) {
            if (!isiPenuh) return null;
            var kosong = isiPenuh.querySelector(':scope > div.text-center');
            if (kosong && !kosong.dataset.pesanId) kosong.remove();
            var el = document.createElement('div');
            el.className = dari === 'kamu'
                ? 'agen-masuk nara-pesan ml-auto max-w-2xl rounded-2xl bg-lp-primary p-4 text-sm text-white shadow-sm'
                : 'agen-masuk nara-pesan max-w-3xl rounded-2xl bg-white p-4 text-sm shadow-sm';
            el.tabIndex = 0;
            if (pesanId) el.dataset.pesanId = pesanId;
            el.dataset.pesanTeks = teks || ''; el.dataset.dari = dari;
            if (dari === 'kamu') {
                var kutipanPenuh = elemenKutipan(meta); if (kutipanPenuh) el.appendChild(kutipanPenuh);
                var p = document.createElement('p');
                p.className = 'whitespace-pre-wrap'; p.textContent = teks;
                el.appendChild(p);
            } else {
                el.innerHTML = '<p class="flex items-center gap-2 text-xs font-bold tracking-wide text-slate-400 uppercase">'
                    + '<span class="maskot-agen" style="width:28px;height:28px" aria-hidden="true"></span>Nara, Agen Toko'
                    + '<button type="button" class="nara-baca" data-nara-baca aria-pressed="false" aria-label="Bacakan jawaban Nara">Bacakan</button>'
                    + '<button type="button" class="nara-baca nara-suara-buka" data-nara-suara aria-haspopup="dialog" aria-expanded="false" aria-label="Pilih suara bacakan Nara">Suara</button></p>'
                    + '<div class="nara-md mt-1"></div>' + metaHtml(meta, pesanId);
                if (berkas) el.appendChild(kartuBerkas(berkas));
            }
            isiPenuh.appendChild(el);
            if (dari !== 'kamu') {
                var mdPenuh = el.querySelector('.nara-md');
                if (mengalir) alirkanTeks(mdPenuh, teks); else mdPenuh.innerHTML = renderMd(teks);
            }
            if (window.naraPasangMenuPesan) window.naraPasangMenuPesan(el);
            return el;
        }
        function berpikirPenuh() {
            var el = document.createElement('div');
            el.className = 'agen-masuk nara-pesan max-w-3xl rounded-2xl bg-white p-4 text-sm text-slate-500 shadow-sm';
            el.setAttribute('role', 'status');
            el.innerHTML = 'Nara sedang berpikir<span class="animate-pulse">...</span>';
            isiPenuh.appendChild(el);
            return el;
        }
        var mengirimPenuh = false;
        function kirimPenuh(pesan, tampilkanPengguna) {
            if (mengirimPenuh) return;
            inputPenuh.value = ''; sessionStorage.removeItem(KUNCI_DRAFT_PENUH);
            var bolehGulir = dekatBawahPenuh();
            if (tampilkanPengguna && (pesan || window.naraAntrean.penuh.length)) bubblePenuh('kamu', pesan || ('Lampiran: ' + window.naraAntrean.penuh.map(function (f) { return f.name; }).join(', ')), null, metaKutipanAktif(), null);
            var berpikir = berpikirPenuh();
            gulirPenuh(bolehGulir);
            mengirimPenuh = true;
            var tombolKirim = formPenuh.querySelector('button:not([type="button"])');
            if (tombolKirim) { tombolKirim.disabled = true; tombolKirim.textContent = 'Nara mikir...'; }
            function selesaiKirim() {
                mengirimPenuh = false;
                if (tombolKirim) { tombolKirim.disabled = false; tombolKirim.textContent = 'Kirim'; }
                inputPenuh.focus({ preventScroll: true });
            }
            var berkasGagal = [];
            function gagalKirim() {
                berpikir.remove();
                if (berkasGagal.length && !window.naraAntrean.penuh.length) {
                    window.naraAntrean.penuh = berkasGagal.slice();
                    window.naraRenderPratinjau('penuh');
                }
                if (pesan) {
                    inputPenuh.value = pesan;
                    sessionStorage.setItem(KUNCI_DRAFT_PENUH, pesan);
                }
                var gagal = bubblePenuh('agen', 'Maaf, Nara gagal menghubungi server. Periksa koneksi, draftmu tetap tersimpan.', null, null, null);
                var lagi = document.createElement('button');
                lagi.type = 'button'; lagi.className = 'nara-tombol'; lagi.textContent = 'Coba lagi';
                lagi.addEventListener('click', function () { gagal.remove(); kirimPenuh(pesan, false); });
                gagal.appendChild(lagi);
                gulirPenuh(bolehGulir);
                selesaiKirim();
            }
            if (window.naraAntrean.penuh.length) {
                var berkasKirim = window.naraAntrean.penuh.slice();
                berkasGagal = berkasKirim.slice();
                window.naraAntrean.penuh = []; window.naraRenderPratinjau('penuh');
                unggahBerkas(berkasKirim, document.getElementById('status-nara'), function (h) {
                    berpikir.remove();
                    bubblePenuh('agen', h.teks, null, h.meta, h.pesan_id, true);
                    inputPenuh.value = ''; sessionStorage.removeItem(KUNCI_DRAFT_PENUH);
                    if (window.naraSetBalas) window.naraSetBalas(null, '');
                    gulirPenuh(bolehGulir);
                    selesaiKirim();
                }, pesan, gagalKirim);
                return;
            }
            var pilihCatatan = document.getElementById('pilih-konteks-nara');
            api('/agen/panel/tanya', 'POST', {
                pesan: pesan, konteks: konteks, chat_id: chatId,
                catatan_id: pilihCatatan ? (pilihCatatan.value ? parseInt(pilihCatatan.value, 10) : null) : catatanId,
                balas_id: window.naraBalasId ? window.naraBalasId() : null
            }).then(function (h) {
                berpikir.remove();
                chatId = h.chat_id || chatId; chats = h.chats || chats;
                var hiddenChat = formPenuh.querySelector('input[name="chat_id"]');
                if (hiddenChat && h.chat_id) hiddenChat.value = h.chat_id;
                bubblePenuh('agen', h.teks, h.berkas, h.meta, h.pesan_id, true);
                inputPenuh.value = ''; sessionStorage.removeItem(KUNCI_DRAFT_PENUH);
                if (window.naraSetBalas) window.naraSetBalas(null, '');
                gulirPenuh(bolehGulir);
            }).catch(gagalKirim).finally(selesaiKirim);
        }
        formPenuh.addEventListener('submit', function (e) {
            e.preventDefault(); e.stopImmediatePropagation();
            var pesan = inputPenuh.value.trim();
            if (!pesan && !window.naraAntrean.penuh.length) return;
            if (window.naraAntrean.penuh.length && !pesan) pesan = '';
            kirimPenuh(pesan, true);
        }, true);
        ['dragover', 'dragenter'].forEach(function (ev) {
            formPenuh.addEventListener(ev, function (e) { e.preventDefault(); formPenuh.classList.add('nara-seret'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            formPenuh.addEventListener(ev, function (e) {
                e.preventDefault(); formPenuh.classList.remove('nara-seret');
                if (ev === 'drop') window.naraTambahAntrean('penuh', e.dataTransfer.files);
            });
        });
        formPenuh.addEventListener('paste', function (e) {
            var berkas = Array.prototype.filter.call(e.clipboardData.files || [], function (f) { return /^image\//.test(f.type); });
            if (berkas.length) { e.preventDefault(); window.naraTambahAntrean('penuh', berkas); }
        });
    }
    pasangSuara(document.getElementById('mic-nara'), document.getElementById('pesan-agen'), document.getElementById('status-nara'));

    var tombol = document.getElementById('tombol-agen');
    var panel = document.getElementById('panel-agen');
    if (!tombol || !panel) return;
    var latar = document.getElementById('latar-agen');
    var tutup = document.getElementById('tutup-panel-agen');
    var isi = document.getElementById('isi-panel-agen');
    var wrap = document.getElementById('pesan-panel-agen');
    var form = document.getElementById('form-panel-agen');
    var input = document.getElementById('input-panel-agen');
    var kirim = document.getElementById('kirim-panel-agen');
    var berpikir = document.getElementById('berpikir-panel-agen');
    var daftar = document.getElementById('panel-agen-daftar');
    var tombolDaftar = document.getElementById('daftar-panel-agen');
    var tombolBaru = document.getElementById('baru-panel-agen');
    var tutupDaftar = document.getElementById('tutup-daftar-panel-agen');
    var isiDaftar = document.getElementById('isi-daftar-panel-agen');
    var cari = document.getElementById('cari-panel-agen');
    var statusPanel = document.getElementById('status-panel-agen');
    var terbuka = false;

    function gulirKePesanTerakhir() {
        requestAnimationFrame(function () { isi.scrollTop = isi.scrollHeight; });
    }
    var segarkanBerjalan = false;
    function segarkanChatDariServer() {
        if (segarkanBerjalan || kirim.disabled) return Promise.resolve();
        segarkanBerjalan = true;
        return api('/agen/panel/chats').then(function (h) {
            var aktifBaru = h.aktif_id || null;
            chats = h.chats || chats;
            // HTML aplikasi bisa basi dari cache WebView. Daftar dan isi aktif
            // selalu diselaraskan dari server saat panel atau Chats dibuka.
            if (aktifBaru !== chatId || (h.pesan && h.pesan.length !== wrap.querySelectorAll('.panel-agen-pesan').length)) {
                chatId = aktifBaru;
                renderPesan(h.pesan || []);
            }
            if (!daftar.hidden) renderDaftar();
        }).catch(function () {
            // Tetap tampilkan data server-render terakhir bila jaringan sesaat gagal.
        }).finally(function () { segarkanBerjalan = false; });
    }
    function atur(buka) {
        terbuka = buka;
        panel.classList.toggle('terbuka', buka);
        latar.classList.toggle('tampil', buka);
        tombol.classList.toggle('sembunyi', buka);
        panel.setAttribute('aria-hidden', buka ? 'false' : 'true');
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        document.body.style.overflow = buka ? 'hidden' : '';
        if (buka) { gulirKePesanTerakhir(); segarkanChatDariServer(); setTimeout(function () { input.focus({ preventScroll: true }); }, 60); }
        else { aturDaftar(false); tombol.focus({ preventScroll: true }); }
    }
    function aturDaftar(buka) {
        daftar.hidden = !buka;
        tombolDaftar.setAttribute('aria-expanded', buka ? 'true' : 'false');
        if (buka) { renderDaftar(); segarkanChatDariServer(); cari.focus({ preventScroll: true }); }
    }
    function setKonteksCatatan(id, judul) {
        catatanId = id || null;
        var chip = document.getElementById('chip-konteks-panel');
        if (chip) {
            chip.hidden = !catatanId;
            document.getElementById('chip-konteks-panel-teks').textContent = catatanId ? 'Konteks catatan: ' + judul : '';
        }
        var perbesar = document.getElementById('perbesar-panel-agen');
        if (perbesar && catatanId) perbesar.href = '/chat-agen?dari=' + encodeURIComponent(location.pathname.replace(/^\//, '')) + '&catatan=' + catatanId;
    }
    tombol.addEventListener('click', function () { atur(true); });
    tutup.addEventListener('click', function () { atur(false); });
    latar.addEventListener('click', function () { atur(false); });
    tombolDaftar.addEventListener('click', function () { aturDaftar(daftar.hidden); });
    tutupDaftar.addEventListener('click', function () { aturDaftar(false); input.focus(); });
    document.getElementById('lepas-konteks-panel').addEventListener('click', function () { setKonteksCatatan(null, ''); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && terbuka) { if (!daftar.hidden) aturDaftar(false); else atur(false); }
    });
    document.querySelectorAll('[data-buka-nara]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            setKonteksCatatan(parseInt(a.dataset.catatanId, 10) || null, a.dataset.catatanJudul || '');
            if (a.dataset.perintahNara) input.value = a.dataset.perintahNara;
            atur(true);
            if (a.dataset.kirimNara === '1' && input.value.trim()) form.requestSubmit();
        });
    });
    // Rel chip aksi cepat: sentuh memakai gulir native, mouse dan pen bisa
    // menarik, roda vertikal diarahkan horizontal selama rel masih bisa jalan.
    // Klik sesudah tarikan ditahan agar geser tidak ikut mengirim perintah.
    var relChip = panel.querySelector('[data-chip-geser]');
    if (relChip) {
        var tarikChip = null;
        var abaikanKlikChipSampai = 0;
        relChip.addEventListener('pointerdown', function (e) {
            if ((e.pointerType !== 'mouse' && e.pointerType !== 'pen') || e.button !== 0) return;
            tarikChip = { id: e.pointerId, x: e.clientX, kiri: relChip.scrollLeft, bergerak: false };
        });
        relChip.addEventListener('pointermove', function (e) {
            if (!tarikChip || e.pointerId !== tarikChip.id) return;
            var jarak = e.clientX - tarikChip.x;
            if (!tarikChip.bergerak && Math.abs(jarak) < 5) return;
            if (!tarikChip.bergerak) {
                tarikChip.bergerak = true;
                relChip.classList.add('digeser');
                try { relChip.setPointerCapture(e.pointerId); } catch (err) {}
            }
            e.preventDefault();
            relChip.scrollLeft = tarikChip.kiri - jarak;
        });
        function selesaiTarikChip(e) {
            if (!tarikChip || e.pointerId !== tarikChip.id) return;
            if (tarikChip.bergerak) abaikanKlikChipSampai = Date.now() + 300;
            tarikChip = null;
            relChip.classList.remove('digeser');
        }
        relChip.addEventListener('pointerup', selesaiTarikChip);
        relChip.addEventListener('pointercancel', selesaiTarikChip);
        relChip.addEventListener('click', function (e) {
            if (Date.now() < abaikanKlikChipSampai) {
                e.preventDefault();
                e.stopPropagation();
            }
        }, true);
        relChip.addEventListener('wheel', function (e) {
            var maksKiri = relChip.scrollWidth - relChip.clientWidth;
            if (maksKiri <= 1) return;
            var delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
            if (!delta) return;
            if (e.deltaMode === 1) delta *= 16;
            else if (e.deltaMode === 2) delta *= relChip.clientWidth;
            var tujuan = Math.max(0, Math.min(maksKiri, relChip.scrollLeft + delta));
            if (tujuan === relChip.scrollLeft) return;
            e.preventDefault();
            relChip.scrollLeft = tujuan;
        }, { passive: false });
        relChip.addEventListener('keydown', function (e) {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            e.preventDefault();
            relChip.scrollBy({ left: (e.key === 'ArrowRight' ? 1 : -1) * Math.max(140, relChip.clientWidth * .65),
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        });
    }
    panel.querySelectorAll('[data-chip-agen]').forEach(function (chip) {
        chip.addEventListener('click', function () { input.value = chip.dataset.chipAgen; form.requestSubmit(); });
    });
    cari.addEventListener('input', renderDaftar);
    pasangSuara(document.getElementById('mic-panel-agen'), input, statusPanel);
    var lampiranPanel = document.getElementById('lampiran-panel-agen');
    if (lampiranPanel) lampiranPanel.addEventListener('change', function () {
        window.naraTambahAntrean('panel', lampiranPanel.files); lampiranPanel.value = '';
    });
    ['dragover', 'dragenter'].forEach(function (ev) {
        panel.addEventListener(ev, function (e) { e.preventDefault(); panel.classList.add('nara-seret'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        panel.addEventListener(ev, function (e) {
            e.preventDefault(); panel.classList.remove('nara-seret');
            if (ev === 'drop') window.naraTambahAntrean('panel', e.dataTransfer.files);
        });
    });
    panel.addEventListener('paste', function (e) {
        var berkas = Array.prototype.filter.call(e.clipboardData.files || [], function (f) { return /^image\//.test(f.type); });
        if (berkas.length) { e.preventDefault(); window.naraTambahAntrean('panel', berkas); }
    });

    function renderDaftar() {
        var q = (cari.value || '').toLowerCase();
        isiDaftar.textContent = '';
        var tampil = chats.filter(function (c) { return !q || (c.judul + ' ' + (c.konteks || '')).toLowerCase().includes(q); });
        if (!tampil.length) {
            var kosong = document.createElement('p'); kosong.className = 'panel-agen-daftar-kosong';
            kosong.textContent = chats.length ? 'Tidak ada obrolan yang cocok.' : 'Belum ada obrolan. Mulai dengan tombol +.';
            isiDaftar.appendChild(kosong); return;
        }
        tampil.forEach(function (c, i) {
            var item = document.createElement('div');
            item.className = 'panel-agen-chat-item agen-masuk' + (c.id === chatId ? ' aktif' : '') + (c.arsip ? ' arsip' : '');
            item.style.setProperty('--d', Math.min(i, 8) * 45 + 'ms');
            var buka = document.createElement('button'); buka.type = 'button'; buka.className = 'panel-agen-chat-buka';
            var judul = document.createElement('span'); judul.className = 'panel-agen-chat-judul';
            judul.textContent = (c.pin ? '📌 ' : '') + c.judul;
            var meta = document.createElement('span'); meta.className = 'panel-agen-chat-meta';
            meta.textContent = [c.id === chatId ? 'Sedang dibuka' : null, c.konteks, c.jumlah_pesan + ' pesan', c.diperbarui].filter(Boolean).join(' · ');
            buka.appendChild(judul); buka.appendChild(meta);
            buka.addEventListener('click', function () { bukaChat(c.id); });
            item.appendChild(buka);
            var menu = document.createElement('details'); menu.className = 'panel-agen-chat-menu';
            var ringkas = document.createElement('summary'); ringkas.textContent = '•••';
            ringkas.setAttribute('aria-label', 'Aksi obrolan ' + c.judul);
            menu.appendChild(ringkas);
            var kotak = document.createElement('div'); kotak.className = 'panel-agen-chat-aksi';
            [[c.pin ? 'Lepas pin' : 'Pin', function () { ubahChat(c.id, 'pin'); }],
             ['Ganti nama', function () { var n = prompt('Nama obrolan baru', c.judul); if (n) ubahChat(c.id, 'nama', n); }],
             [c.arsip ? 'Buka arsip' : 'Arsipkan', function () { ubahChat(c.id, 'arsip'); }],
             ['Hapus', function () { if (confirm('Hapus riwayat chat ini?')) hapusChat(c.id); }]]
            .forEach(function (aksi) {
                var b = document.createElement('button'); b.type = 'button'; b.textContent = aksi[0];
                b.addEventListener('click', function () { menu.open = false; aksi[1](); });
                kotak.appendChild(b);
            });
            menu.appendChild(kotak); item.appendChild(menu); isiDaftar.appendChild(item);
        });
    }
    function renderPesan(daftarPesan) {
        wrap.textContent = '';
        if (!daftarPesan || !daftarPesan.length) {
            tambahPesan('agen', 'Halo, saya Nara, Agen Toko kamu di tab ' + konteks + '. Tanya ringkasan barang, omzet, stok, atau minta flowchart SOP.', null, null);
            return;
        }
        daftarPesan.forEach(function (p) { tambahPesan(p.dari, p.teks, p.berkas, p.meta, p.id); });
        isi.scrollTop = isi.scrollHeight;
    }
    function bukaChat(id) {
        api('/agen/panel/chats/' + id).then(function (h) {
            chatId = h.chat.id; chats = h.chats || chats;
            renderPesan(h.pesan); aturDaftar(false); input.focus();
        }).catch(function () { tambahPesan('agen', 'Obrolan gagal dibuka. Coba lagi sebentar ya.', null, null); });
    }
    function ubahChat(id, aksi, judul) {
        api('/agen/panel/chats/' + id + '/ubah', 'POST', { aksi: aksi, judul: judul || null })
            .then(function (h) { chats = h.chats || chats; renderDaftar(); }).catch(function () {});
    }
    function hapusChat(id) {
        api('/agen/panel/chats/' + id + '/hapus', 'POST', {}).then(function (h) {
            chats = h.chats || []; chatId = h.aktif_id || null;
            renderPesan(h.pesan || []); renderDaftar();
        }).catch(function () {});
    }
    tombolBaru.addEventListener('click', function () {
        api('/agen/panel/chats/baru', 'POST', { konteks: konteks }).then(function (h) {
            chatId = h.chat ? h.chat.id : null; chats = h.chats || chats;
            renderPesan([]); aturDaftar(false); input.focus();
        }).catch(function () { tambahPesan('agen', 'Chat baru gagal dibuat. Coba lagi sebentar ya.', null, null); });
    });
    function metaHtml(meta, pesanId) {
        if (!meta) return '';
        var html = '';
        if (meta.diagram) {
            html += '<div class="nara-diagram" data-nara-diagram data-judul="' + esc(meta.diagram.judul) + '"><div class="nara-diagram-svg">' + meta.diagram.svg + '</div>'
                + '<div class="nara-alat"><button type="button" class="nara-tombol" data-nara-salin-gambar>Salin gambar</button>'
                + '<button type="button" class="nara-tombol" data-nara-salin-teks>Salin teks</button>'
                + '<details class="nara-unduh"><summary class="nara-tombol">Unduh</summary><div class="nara-unduh-menu">'
                + '<button type="button" data-nara-unduh="png" data-skala="2">PNG 2x</button>'
                + '<button type="button" data-nara-unduh="png" data-skala="3">PNG 3x</button>'
                + '<button type="button" data-nara-unduh="jpg" data-skala="2">JPG 2x</button>'
                + (parseInt(pesanId, 10) ? '<a href="/nara/diagram/' + parseInt(pesanId, 10) + '/unduh/svg" download>SVG vektor</a><a href="/nara/diagram/' + parseInt(pesanId, 10) + '/unduh/pdf" download>PDF vektor</a>'
                           : '<button type="button" data-nara-unduh="svg">SVG vektor</button>')
                + '</div></details></div></div>';
        }
        if (meta.lampiran && meta.lampiran.length) {
            html += '<div class="nara-lampiran-daftar">' + meta.lampiran.map(function (l) {
                return '<span class="nara-lampiran"><span class="nara-lampiran-nama">' + esc(l.nama) + '</span>'
                    + '<span class="nara-lampiran-meta">' + Math.max(1, Math.round(l.ukuran / 1024)) + ' KB · berlaku sampai ' + esc(l.kedaluwarsa || '') + '</span>'
                    + (urlAman(l.url) ? '<a href="' + esc(urlAman(l.url)) + '" download>Unduh</a>' : '<span>Kedaluwarsa</span>') + '</span>';
            }).join('') + '</div>';
        }
        if (meta.grafik) {
            var maks = Math.max.apply(null, meta.grafik.data.map(function (d) { return d.nilai; }).concat([1]));
            html += '<div class="nara-grafik" data-nara-grafik data-judul="' + esc(meta.grafik.judul) + '"><p class="nara-grafik-judul">' + esc(meta.grafik.judul) + '</p>'
                + meta.grafik.data.map(function (d) {
                    return '<div class="nara-grafik-baris"><span class="nara-grafik-label">' + esc(d.label) + '</span>'
                        + '<span class="nara-grafik-rel"><span class="nara-grafik-isi" style="width:' + Math.max(2, Math.round(d.nilai / maks * 100)) + '%"></span></span>'
                        + '<span class="nara-grafik-nilai">' + esc(d.nilai) + '</span></div>';
                }).join('')
                + '<div class="nara-alat"><button type="button" class="nara-tombol" data-nara-salin-teks>Salin tabel</button>'
                + '<details class="nara-unduh"><summary class="nara-tombol">Unduh</summary><div class="nara-unduh-menu">'
                + '<button type="button" data-nara-grafik-unduh="png">PNG 2x</button><button type="button" data-nara-grafik-unduh="svg">SVG vektor</button><button type="button" data-nara-grafik-unduh="csv">CSV</button>'
                + '</div></details></div><script type="application/json" data-nara-grafik-data>' + jsonAman(meta.grafik) + '<\/script></div>';
        }
        if (meta.kanvas) {
            html += '<div class="nara-kanvas" data-nara-kanvas><div class="nara-kanvas-kepala">'
                + '<input type="text" value="' + esc(meta.kanvas.judul) + '" data-kanvas-judul aria-label="Judul kanvas"><span>Kanvas Nara, edit bebas</span></div>'
                + '<textarea data-kanvas-isi rows="9" aria-label="Isi kanvas">' + esc(meta.kanvas.isi) + '</textarea>'
                + '<div class="nara-alat"><button type="button" class="nara-tombol" data-kanvas-salin>Salin</button>'
                + '<button type="button" class="nara-tombol nara-tombol-utama" data-kanvas-simpan>Simpan ke Catatan</button>'
                + '<details class="nara-unduh"><summary class="nara-tombol">Unduh</summary><div class="nara-unduh-menu">'
                + '<button type="button" data-kanvas-unduh="md">Markdown</button><button type="button" data-kanvas-unduh="docx">Word</button>'
                + '<button type="button" data-kanvas-unduh="pdf">PDF</button><button type="button" data-kanvas-unduh="txt">Teks</button>'
                + '</div></details></div></div>';
        }
        if (meta.aksi && meta.aksi.length) {
            html += '<div class="nara-aksi">' + meta.aksi.map(function (a) {
                if (a.jenis === 'tautan') return urlAman(a.url)
                    ? '<a class="nara-tombol" href="' + esc(urlAman(a.url)) + '">' + esc(a.label) + '</a>' : '';
                if (a.jenis === 'pesan') return '<button type="button" class="nara-tombol" data-nara-pesan="' + esc(a.pesan) + '">' + esc(a.label) + '</button>';
                if (!a.token_usulan) return '<span class="nara-tombol" aria-disabled="true">Usulan lama sudah tidak berlaku, minta Nara membuat usulan baru.</span>';
                return '<button type="button" class="nara-tombol nara-tombol-utama" data-nara-aksi=\''
                    + esc(JSON.stringify({ jenis: a.jenis, label: a.label, token_usulan: a.token_usulan })) + '\'>' + esc(a.label) + '</button>';
            }).join('') + '</div>';
        }
        return html;
    }
    function tambahPesan(dari, teks, berkas, meta, pesanId, mengalir) {
        var baris = document.createElement('div');
        baris.className = 'panel-agen-pesan ' + dari + ' agen-masuk nara-pesan';
        baris.tabIndex = 0;
        if (pesanId) baris.dataset.pesanId = pesanId;
        baris.dataset.pesanTeks = teks; baris.dataset.dari = dari;
        if (dari === 'agen') {
            var avatar = document.createElement('span');
            avatar.className = 'maskot-agen panel-agen-avatar-kecil'; avatar.setAttribute('aria-hidden', 'true');
            baris.appendChild(avatar);
        }
        var badan = document.createElement('div'); badan.className = 'min-w-0';
        if (dari === 'agen') {
            var md = document.createElement('div'); md.className = 'nara-md'; if (mengalir) alirkanTeks(md, teks); else md.innerHTML = renderMd(teks);
            badan.appendChild(md);
            var metaEl = document.createElement('div'); metaEl.innerHTML = metaHtml(meta, pesanId);
            while (metaEl.firstChild) badan.appendChild(metaEl.firstChild);
            var baca = document.createElement('button'); baca.type = 'button'; baca.className = 'nara-baca';
            baca.dataset.naraBaca = ''; baca.textContent = 'Bacakan';
            baca.setAttribute('aria-pressed', 'false');
            baca.setAttribute('aria-label', 'Bacakan jawaban Nara');
            badan.appendChild(baca);
            var suara = document.createElement('button'); suara.type = 'button';
            suara.className = 'nara-baca nara-suara-buka'; suara.dataset.naraSuara = '';
            suara.textContent = 'Suara';
            suara.setAttribute('aria-haspopup', 'dialog');
            suara.setAttribute('aria-expanded', 'false');
            suara.setAttribute('aria-label', 'Pilih suara bacakan Nara');
            badan.appendChild(suara);
        } else {
            var kutipanPanel = elemenKutipan(meta); if (kutipanPanel) badan.appendChild(kutipanPanel);
            var p = document.createElement('p'); p.className = 'whitespace-pre-wrap'; p.textContent = teks; badan.appendChild(p);
        }
        if (berkas) badan.appendChild(kartuBerkas(berkas));
        baris.appendChild(badan); wrap.appendChild(baris);
        if (window.naraPasangMenuPesan) window.naraPasangMenuPesan(baris);
        isi.scrollTop = isi.scrollHeight;
        return baris;
    }
    function kartuBerkas(b) {
        var kartu = document.createElement('div'); kartu.className = 'kartu-berkas agen-masuk'; kartu.dataset.kartuBerkas = '';
        var ikon = document.createElement('img'); ikon.className = 'kartu-berkas-ikon-gambar';
        ikon.src = ikonDokumen[b.format] || ''; ikon.alt = ''; ikon.setAttribute('aria-hidden', 'true'); ikon.width = 42; ikon.height = 60;
        var tengah = document.createElement('span'); tengah.className = 'min-w-0 flex-1';
        var judul = document.createElement('span'); judul.className = 'block truncate text-sm font-bold'; judul.textContent = b.judul;
        var meta = document.createElement('span'); meta.className = 'block truncate text-xs opacity-70';
        meta.textContent = b.nama + ' · ' + b.ukuran + ' · berlaku sampai ' + b.berlaku_sampai;
        tengah.appendChild(judul); tengah.appendChild(meta);
        kartu.appendChild(ikon); kartu.appendChild(tengah);
        if (urlAman(b.url)) {
            var unduh = document.createElement('a'); unduh.className = 'kartu-berkas-unduh';
            unduh.href = urlAman(b.url); unduh.setAttribute('download', ''); unduh.textContent = 'Unduh ' + b.format_label;
            kartu.appendChild(unduh);
        }
        return kartu;
    }
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (kirim.disabled) return;
        var pesan = input.value.trim();
        if (window.naraAntrean.panel.length) {
            var berkasKirim = window.naraAntrean.panel.slice();
            tambahPesan('kamu', (pesan ? pesan + '\n' : '') + 'Lampiran: ' + berkasKirim.map(function (f) { return f.name; }).join(', '), null, metaKutipanAktif());
            input.value = ''; window.naraAntrean.panel = []; window.naraRenderPratinjau('panel');
            kirim.disabled = true; kirim.textContent = 'Nara mikir...';
            berpikir.hidden = false;
            unggahBerkas(berkasKirim, statusPanel, function (h) {
                berpikir.hidden = true;
                kirim.disabled = false; kirim.textContent = 'Kirim';
                tambahPesan('agen', h.teks, null, h.meta, h.pesan_id, true);
                if (window.naraSetBalas) window.naraSetBalas(null, '');
            }, pesan, function () {
                berpikir.hidden = true;
                kirim.disabled = false; kirim.textContent = 'Kirim';
                // Draft dan berkas kembali agar bisa dikirim ulang.
                if (pesan) { input.value = pesan; sessionStorage.setItem('lp-draft-nara-panel', pesan); }
                if (!window.naraAntrean.panel.length) {
                    window.naraAntrean.panel = berkasKirim.slice();
                    window.naraRenderPratinjau('panel');
                }
            });
            return;
        }
        if (!pesan || kirim.disabled) return;
        tambahPesan('kamu', pesan, null, metaKutipanAktif());
        input.value = ''; sessionStorage.removeItem('lp-draft-nara-panel');
        kirim.disabled = true; kirim.textContent = 'Nara mikir...';
        berpikir.hidden = false; isi.scrollTop = isi.scrollHeight;
        api('/agen/panel/tanya', 'POST', { pesan: pesan, konteks: konteks, chat_id: chatId, catatan_id: catatanId, balas_id: window.naraBalasId ? window.naraBalasId() : null })
            .then(function (h) {
                chatId = h.chat_id || chatId; chats = h.chats || chats;
                tambahPesan('agen', h.teks, h.berkas, h.meta, h.pesan_id, true);
                if (window.naraSetBalas) window.naraSetBalas(null, '');
            }).catch(function () {
                input.value = pesan;
                sessionStorage.setItem('lp-draft-nara-panel', pesan);
                var gagal = tambahPesan('agen', 'Maaf, Nara gagal menghubungi server. Periksa koneksi, draftmu tetap tersimpan.', null, null);
                var lagi = document.createElement('button');
                lagi.type = 'button'; lagi.className = 'nara-tombol'; lagi.textContent = 'Coba lagi';
                lagi.addEventListener('click', function () { input.value = pesan; form.requestSubmit(); });
                gagal.querySelector('.min-w-0').appendChild(lagi);
            }).finally(function () {
                berpikir.hidden = true; kirim.disabled = false; kirim.textContent = 'Kirim';
                input.focus({ preventScroll: true });
            });
    });

    // Reply, reaksi, salin pesan: hover, fokus keyboard, atau tekan lama.
    function setBalas(id, teks, dari) {
        balasId = id || null; balasTeks = balasId ? String(teks || '') : ''; balasDari = dari === 'kamu' ? 'kamu' : 'agen';
        [['kutipan-panel', 'kutipan-panel-teks'], ['kutipan-nara', 'kutipan-nara-teks']].forEach(function (pasang) {
            var bar = document.getElementById(pasang[0]);
            if (bar) { bar.hidden = !balasId; document.getElementById(pasang[1]).textContent = balasId ? 'Sedang membalas ' + (balasDari === 'kamu' ? 'kamu' : 'Nara') + ': \u201c' + balasTeks.replace(/\s+/g, ' ').slice(0, 140) + '\u201d' : ''; }
        });
        var hidden = document.getElementById('balas-id-nara');
        if (hidden) hidden.value = balasId || '';
        if (balasId) (document.getElementById('input-panel-agen') && panel.classList.contains('terbuka')
            ? input : document.getElementById('pesan-agen') || input).focus();
    }
    ['batal-kutipan-panel', 'batal-kutipan-nara'].forEach(function (id) {
        var b = document.getElementById(id);
        if (b) b.addEventListener('click', function () { setBalas(null, ''); });
    });
    function renderReaksi(wadah, reaksi) {
        var lama = wadah.querySelector('.nara-reaksi-daftar');
        if (lama) lama.remove();
        if (!reaksi || !reaksi.length) return;
        var el = document.createElement('div'); el.className = 'nara-reaksi-daftar';
        reaksi.forEach(function (e) { var s = document.createElement('span'); s.textContent = e; el.appendChild(s); });
        (wadah.querySelector('.min-w-0') || wadah).appendChild(el);
    }
    function pasangMenuPesan(wadah) {
        if (!wadah || wadah.dataset.menuNara) return;
        wadah.dataset.menuNara = '1';
        var id = wadah.dataset.pesanId, teks = wadah.dataset.pesanTeks || '';
        try { renderReaksi(wadah, JSON.parse(wadah.dataset.reaksi || '[]')); } catch (e) {}
        if (!id) return;
        var menu = document.createElement('div'); menu.className = 'nara-menu-pesan';
        var balas = document.createElement('button'); balas.type = 'button'; balas.textContent = 'Balas';
        balas.addEventListener('click', function () { setBalas(parseInt(id, 10), teks, wadah.dataset.dari || (wadah.classList.contains('kamu') ? 'kamu' : 'agen')); menu.classList.remove('tampil'); });
        var salin = document.createElement('button'); salin.type = 'button'; salin.textContent = 'Salin';
        salin.addEventListener('click', function () { salinTeks(teks, 'Pesan tersalin ke clipboard.'); menu.classList.remove('tampil'); });
        var bacakan = document.createElement('button'); bacakan.type = 'button'; bacakan.textContent = 'Bacakan';
        bacakan.setAttribute('data-nara-baca', '');
        bacakan.addEventListener('click', function () { bacaTeksNara(teks, bacakan); });
        menu.appendChild(balas); menu.appendChild(salin); menu.appendChild(bacakan);
        ['👍', '❤️', '😂', '😮', '🙏'].forEach(function (emoji) {
            var b = document.createElement('button'); b.type = 'button'; b.textContent = emoji;
            b.setAttribute('aria-label', 'Beri reaksi ' + emoji);
            b.addEventListener('click', function () {
                api('/nara/pesan/' + id + '/reaksi', 'POST', { emoji: emoji })
                    .then(function (h) { renderReaksi(wadah, h.reaksi); wadah.dataset.reaksi = JSON.stringify(h.reaksi); })
                    .catch(function () { toast('Reaksi gagal disimpan.'); });
                menu.classList.remove('tampil');
            });
            menu.appendChild(b);
        });
        wadah.appendChild(menu);
        var timer = null;
        wadah.addEventListener('touchstart', function () {
            timer = setTimeout(function () { menu.classList.add('tampil'); }, 550);
        }, { passive: true });
        ['touchend', 'touchmove', 'touchcancel'].forEach(function (ev) {
            wadah.addEventListener(ev, function () { clearTimeout(timer); }, { passive: true });
        });
        wadah.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target === wadah) menu.classList.toggle('tampil');
            if (e.key === 'Escape') menu.classList.remove('tampil');
        });
    }
    document.querySelectorAll('.nara-pesan').forEach(pasangMenuPesan);
    window.naraPasangMenuPesan = pasangMenuPesan;
    window.naraSetBalas = setBalas;
    window.naraBalasId = function () { return balasId; };
    window.naraBalasInfo = function () { return balasId ? { id: balasId, teks: balasTeks, dari: balasDari } : null; };

    document.querySelectorAll('[data-lp-upload-toggle]').forEach(function (tombolUpload) {
        tombolUpload.addEventListener('click', function () {
            var panelUpload = document.getElementById(tombolUpload.dataset.lpUploadToggle);
            if (!panelUpload) return;
            panelUpload.hidden = !panelUpload.hidden;
            tombolUpload.setAttribute('aria-expanded', panelUpload.hidden ? 'false' : 'true');
            if (!panelUpload.hidden) {
                var inputUpload = panelUpload.querySelector('input[type="file"]');
                if (inputUpload) inputUpload.focus();
            }
        });
    });
    document.querySelectorAll('[data-lp-upload-drop]').forEach(function (dropUpload) {
        ['dragover', 'dragenter'].forEach(function (ev) {
            dropUpload.addEventListener(ev, function (e) { e.preventDefault(); dropUpload.classList.add('is-drag'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            dropUpload.addEventListener(ev, function (e) { e.preventDefault(); dropUpload.classList.remove('is-drag'); });
        });
    });

    // Antrean lampiran: pratinjau thumbnail, nama, ukuran, hapus sebelum kirim.
    var antrean = { panel: [], penuh: [] };
    function formatUkuran(n) { return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }
    function renderPratinjau(kunci) {
        var kotak = document.getElementById(kunci === 'panel' ? 'pratinjau-panel' : 'pratinjau-nara');
        if (!kotak) return;
        kotak.textContent = ''; kotak.hidden = antrean[kunci].length === 0;
        antrean[kunci].forEach(function (file, i) {
            var item = document.createElement('div'); item.className = 'nara-pratinjau-item lp-upload-file';
            var ikon = document.createElement('span'); ikon.className = 'lp-upload-file-ico'; ikon.setAttribute('aria-hidden', 'true');
            if (/^image\//.test(file.type)) {
                var img = document.createElement('img'); img.alt = ''; img.src = URL.createObjectURL(file);
                ikon.appendChild(img);
            } else ikon.textContent = '▣';
            item.appendChild(ikon);
            var label = document.createElement('p'); label.className = 'lp-upload-file-nama';
            label.textContent = file.name; label.title = file.name;
            var meta = document.createElement('span'); meta.className = 'lp-upload-file-meta'; meta.textContent = formatUkuran(file.size);
            var hapus = document.createElement('button'); hapus.type = 'button'; hapus.className = 'lp-upload-file-hapus';
            hapus.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>';
            hapus.setAttribute('aria-label', 'Hapus lampiran ' + file.name);
            hapus.addEventListener('click', function () { antrean[kunci].splice(i, 1); renderPratinjau(kunci); });
            item.appendChild(label); item.appendChild(meta); item.appendChild(hapus); kotak.appendChild(item);
        });
    }
    function tambahAntrean(kunci, files) {
        Array.prototype.forEach.call(files || [], function (file) {
            if (antrean[kunci].length >= 5) { toast('Maksimal 5 berkas sekali kirim.'); return; }
            if (file.size > 5 * 1024 * 1024) { toast(file.name + ' lebih dari 5 MB, tidak ditambahkan.'); return; }
            antrean[kunci].push(file);
        });
        renderPratinjau(kunci);
    }
    window.naraAntrean = antrean;
    window.naraTambahAntrean = tambahAntrean;
    window.naraRenderPratinjau = renderPratinjau;

    var draftPanel = sessionStorage.getItem('lp-draft-nara-panel');
    if (draftPanel && !input.value) input.value = draftPanel;
    input.addEventListener('input', function () {
        if (input.value) sessionStorage.setItem('lp-draft-nara-panel', input.value);
        else sessionStorage.removeItem('lp-draft-nara-panel');
    });
    renderDaftar();
    var params = new URLSearchParams(location.search);
    if (params.get('nara') === '1') {
        if (params.get('catatan')) setKonteksCatatan(parseInt(params.get('catatan'), 10) || null, 'catatan terpilih');
        if (params.get('perintah')) input.value = params.get('perintah');
        atur(true);
        if (params.get('kirim') === '1' && input.value.trim()) form.requestSubmit();
    }
    document.querySelectorAll('[data-form-nara]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            var perintah = f.querySelector('[name="perintah"]');
            input.value = perintah ? perintah.value : '';
            atur(true);
            if (input.value.trim()) form.requestSubmit();
        });
    });
})();
</script>
