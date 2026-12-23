@php
    $konteksTab = $kunciAktif ?? ($title ?? 'Konsol');
    $chatAktifPanel = null;
    $daftarChatPanel = [];
    $riwayatPanel = [];
    $berkasTerakhir = [];
    try {
        if (isset($lpStore) && $lpStore) {
            $chatAktifPanel = \App\Support\AgenChatService::aktif($lpStore);
            $daftarChatPanel = \App\Support\AgenChatService::daftar($lpStore);
            $riwayatPanel = \App\Support\AgenChatService::pesanArray($chatAktifPanel);
            $berkasTerakhir = \App\Support\BerkasAgen::riwayat($lpStore, 5);
        }
    } catch (\Throwable $e) {
        $riwayatPanel = session('agen_panel_riwayat', []);
    }
@endphp
<div id="latar-agen" class="agen-latar" aria-hidden="true"></div>
<button id="tombol-agen" type="button" class="tombol-agen" aria-label="Buka panel agen, konteks tab {{ $konteksTab }}"
    aria-haspopup="dialog" aria-controls="panel-agen" aria-expanded="false" title="Tanya agen">
    <span class="maskot-agen tombol-agen-maskot" aria-hidden="true"></span>
    <span class="tombol-agen-lencana" aria-hidden="true">AI</span>
</button>
<aside id="panel-agen" class="panel-agen" role="dialog" aria-modal="true" aria-label="Panel chat agen" aria-hidden="true">
    <header class="panel-agen-kepala">
        <span class="maskot-agen panel-agen-avatar" aria-hidden="true"></span>
        <div class="min-w-0 flex-1">
            <p class="font-display font-bold text-white">Agen LapakPilot</p>
            <p class="truncate text-xs text-sky-200">Konteks tab aktif: {{ $konteksTab }} · data toko sendiri</p>
        </div>
        <button id="daftar-panel-agen" type="button" class="panel-agen-aksi" aria-expanded="false" aria-controls="panel-agen-daftar">Chats</button>
        <button id="baru-panel-agen" type="button" class="panel-agen-aksi panel-agen-aksi-ikon" aria-label="Chat baru" title="Chat baru">+</button>
        <button id="tutup-panel-agen" type="button" class="panel-agen-tutup" aria-label="Tutup panel agen">×</button>
    </header>

    <section id="panel-agen-daftar" class="panel-agen-daftar" hidden aria-label="Daftar chat agen">
        <div class="panel-agen-daftar-kepala">
            <div>
                <p class="font-display font-bold">Riwayat obrolan</p>
                <p class="text-xs opacity-60">Tersimpan untuk toko ini, lanjutkan kapan saja.</p>
            </div>
            <button id="tutup-daftar-panel-agen" type="button" class="panel-agen-daftar-tutup" aria-label="Tutup daftar chat">×</button>
        </div>
        <label class="sr-only" for="cari-panel-agen">Cari obrolan</label>
        <input id="cari-panel-agen" type="search" placeholder="Cari obrolan" autocomplete="off">
        <div id="isi-daftar-panel-agen" class="panel-agen-daftar-isi"></div>
    </section>

    <div id="isi-panel-agen" class="panel-agen-isi">
        <div id="pesan-panel-agen" class="panel-agen-pesan-wrap">
            @if ($riwayatPanel === [])
                <div class="panel-agen-pesan agen agen-masuk" style="--d:0ms">
                    <span class="maskot-agen panel-agen-avatar-kecil" aria-hidden="true"></span>
                    <p>Halo, saya agen tokomu di tab {{ $konteksTab }}. Tanya ringkasan laba, stok menipis, pesanan menunggu, atau suruh saya membuat berkas, misalnya: Buatin pdfnya ringkasan laba omzet modal.</p>
                </div>
            @endif
            @foreach ($riwayatPanel as $i => $pesanPanel)
                <div class="panel-agen-pesan {{ ($pesanPanel['dari'] ?? $pesanPanel['peran'] ?? '') === 'kamu' || ($pesanPanel['peran'] ?? '') === 'pemilik' ? 'kamu' : 'agen' }} agen-masuk" style="--d:{{ min($i, 8) * 60 }}ms">
                    @if (($pesanPanel['dari'] ?? $pesanPanel['peran'] ?? '') !== 'kamu' && ($pesanPanel['peran'] ?? '') !== 'pemilik')
                        <span class="maskot-agen panel-agen-avatar-kecil" aria-hidden="true"></span>
                    @endif
                    <div class="min-w-0">
                        <p class="whitespace-pre-wrap">{{ $pesanPanel['teks'] }}</p>
                        @include('partials.kartu-berkas', ['berkas' => $pesanPanel['berkas'] ?? null])
                    </div>
                </div>
            @endforeach
        </div>
        <div id="berpikir-panel-agen" hidden>
            @include('partials.pill-berpikir')
        </div>
        @if ($berkasTerakhir !== [])
            <section class="panel-agen-riwayat" aria-label="Riwayat berkas agen">
                <p class="text-xs font-bold tracking-wide uppercase opacity-60">Berkas terakhir, aktif 7 hari</p>
                @foreach ($berkasTerakhir as $berkasRiwayat)
                    @include('partials.kartu-berkas', ['berkas' => $berkasRiwayat])
                @endforeach
            </section>
        @endif
    </div>
    <div class="panel-agen-kaki">
        <div class="panel-agen-chip">
            @foreach (['Ringkas laba bulan ini', 'Buatin pdfnya ringkasan laba omzet modal', 'Buatkan Excel stok', 'Stok apa yang menipis?'] as $chip)
                <button type="button" data-chip-agen="{{ $chip }}">{{ $chip }}</button>
            @endforeach
        </div>
        <form id="form-panel-agen" class="panel-agen-form" autocomplete="off">
            <label class="sr-only" for="input-panel-agen">Pesan untuk agen</label>
            <input id="input-panel-agen" name="pesan" required maxlength="2000"
                placeholder="Tanya agen atau suruh buat berkas...">
            <button type="submit" id="kirim-panel-agen">Kirim</button>
        </form>
        <p class="panel-agen-catatan">Berkas Excel, Word, PDF, CSV, dan Markdown dibuat server dari data tokomu. Tautan unduhan aktif 7 hari, hanya akun toko ini.</p>
    </div>
</aside>
<script>
(function () {
    var tombol = document.getElementById('tombol-agen');
    var panel = document.getElementById('panel-agen');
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
    if (!tombol || !panel || !form) return;
    var konteks = @json($konteksTab);
    var csrf = @json(csrf_token());
    var chatId = @json($chatAktifPanel?->id);
    var chats = @json($daftarChatPanel);
    var ikonDokumen = @json(\App\Support\IkonDokumenGambar::semua());
    var terbuka = false;

    function atur(buka) {
        terbuka = buka;
        panel.classList.toggle('terbuka', buka);
        latar.classList.toggle('tampil', buka);
        tombol.classList.toggle('sembunyi', buka);
        panel.setAttribute('aria-hidden', buka ? 'false' : 'true');
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        document.body.style.overflow = buka ? 'hidden' : '';
        if (buka) {
            isi.scrollTop = isi.scrollHeight;
            window.setTimeout(function () { input.focus({ preventScroll: true }); }, 60);
        } else {
            aturDaftar(false);
            tombol.focus({ preventScroll: true });
        }
    }
    function aturDaftar(buka) {
        daftar.hidden = !buka;
        tombolDaftar.setAttribute('aria-expanded', buka ? 'true' : 'false');
        if (buka) { renderDaftar(); cari.focus({ preventScroll: true }); }
    }
    tombol.addEventListener('click', function () { atur(true); });
    tutup.addEventListener('click', function () { atur(false); });
    latar.addEventListener('click', function () { atur(false); });
    tombolDaftar.addEventListener('click', function () { aturDaftar(daftar.hidden); });
    tutupDaftar.addEventListener('click', function () { aturDaftar(false); input.focus(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && terbuka) {
            if (!daftar.hidden) aturDaftar(false); else atur(false);
        }
    });
    panel.querySelectorAll('[data-chip-agen]').forEach(function (chip) {
        chip.addEventListener('click', function () {
            input.value = chip.dataset.chipAgen;
            form.requestSubmit();
        });
    });
    cari.addEventListener('input', renderDaftar);

    function api(url, method, body) {
        return fetch(url, {
            method: method || 'GET',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: body ? JSON.stringify(body) : undefined
        }).then(function (r) {
            if (!r.ok) throw new Error('gagal');
            return r.json();
        });
    }
    function renderDaftar() {
        var q = (cari.value || '').toLowerCase();
        isiDaftar.textContent = '';
        var tampil = chats.filter(function (c) {
            return !q || (c.judul + ' ' + (c.konteks || '')).toLowerCase().includes(q);
        });
        if (!tampil.length) {
            var kosong = document.createElement('p');
            kosong.className = 'panel-agen-daftar-kosong';
            kosong.textContent = chats.length ? 'Tidak ada obrolan yang cocok.' : 'Belum ada obrolan. Mulai dengan tombol +.';
            isiDaftar.appendChild(kosong);
            return;
        }
        tampil.forEach(function (c, i) {
            var item = document.createElement('div');
            item.className = 'panel-agen-chat-item agen-masuk' + (c.id === chatId ? ' aktif' : '') + (c.arsip ? ' arsip' : '');
            item.style.setProperty('--d', Math.min(i, 8) * 45 + 'ms');
            var buka = document.createElement('button');
            buka.type = 'button';
            buka.className = 'panel-agen-chat-buka';
            var judul = document.createElement('span');
            judul.className = 'panel-agen-chat-judul';
            judul.textContent = (c.pin ? '📌 ' : '') + c.judul;
            var meta = document.createElement('span');
            meta.className = 'panel-agen-chat-meta';
            meta.textContent = [c.konteks, c.jumlah_pesan + ' pesan', c.diperbarui].filter(Boolean).join(' · ');
            buka.appendChild(judul); buka.appendChild(meta);
            buka.addEventListener('click', function () { bukaChat(c.id); });
            item.appendChild(buka);

            var menu = document.createElement('details');
            menu.className = 'panel-agen-chat-menu';
            var ringkas = document.createElement('summary');
            ringkas.textContent = '•••';
            ringkas.setAttribute('aria-label', 'Aksi obrolan ' + c.judul);
            menu.appendChild(ringkas);
            var kotak = document.createElement('div');
            kotak.className = 'panel-agen-chat-aksi';
            [
                [c.pin ? 'Lepas pin' : 'Pin', function () { ubahChat(c.id, 'pin'); }],
                ['Ganti nama', function () {
                    var nama = prompt('Nama obrolan baru', c.judul);
                    if (nama) ubahChat(c.id, 'nama', nama);
                }],
                [c.arsip ? 'Buka arsip' : 'Arsipkan', function () { ubahChat(c.id, 'arsip'); }],
                ['Hapus', function () { if (confirm('Hapus riwayat chat ini?')) hapusChat(c.id); }]
            ].forEach(function (aksi) {
                var b = document.createElement('button');
                b.type = 'button'; b.textContent = aksi[0];
                b.addEventListener('click', function () { menu.open = false; aksi[1](); });
                kotak.appendChild(b);
            });
            menu.appendChild(kotak);
            item.appendChild(menu);
            isiDaftar.appendChild(item);
        });
    }
    function renderPesan(daftarPesan) {
        wrap.textContent = '';
        if (!daftarPesan || !daftarPesan.length) {
            tambahPesan('agen', 'Halo, saya agen tokomu di tab ' + konteks + '. Tanya ringkasan laba, stok menipis, pesanan menunggu, atau suruh saya membuat berkas, misalnya: Buatin pdfnya ringkasan laba omzet modal.', null);
            return;
        }
        daftarPesan.forEach(function (p) { tambahPesan(p.dari, p.teks, p.berkas); });
        isi.scrollTop = isi.scrollHeight;
    }
    function bukaChat(id) {
        api('/agen/panel/chats/' + id).then(function (hasil) {
            chatId = hasil.chat.id;
            chats = hasil.chats || chats;
            renderPesan(hasil.pesan);
            aturDaftar(false);
            input.focus();
        }).catch(function () { tambahPesan('agen', 'Obrolan gagal dibuka. Coba lagi sebentar ya.', null); });
    }
    function ubahChat(id, aksi, judul) {
        api('/agen/panel/chats/' + id + '/ubah', 'POST', { aksi: aksi, judul: judul || null })
            .then(function (hasil) { chats = hasil.chats || chats; renderDaftar(); })
            .catch(function () {});
    }
    function hapusChat(id) {
        api('/agen/panel/chats/' + id + '/hapus', 'POST', {})
            .then(function (hasil) {
                chats = hasil.chats || [];
                chatId = hasil.aktif_id || null;
                renderPesan(hasil.pesan || []);
                renderDaftar();
            }).catch(function () {});
    }
    tombolBaru.addEventListener('click', function () {
        api('/agen/panel/chats/baru', 'POST', { konteks: konteks }).then(function (hasil) {
            chatId = hasil.chat ? hasil.chat.id : null;
            chats = hasil.chats || chats;
            renderPesan([]);
            aturDaftar(false);
            input.focus();
        }).catch(function () { tambahPesan('agen', 'Chat baru gagal dibuat. Coba lagi sebentar ya.', null); });
    });

    function tambahPesan(dari, teks, berkas) {
        var baris = document.createElement('div');
        baris.className = 'panel-agen-pesan ' + dari + ' agen-masuk';
        if (dari === 'agen') {
            var avatar = document.createElement('span');
            avatar.className = 'maskot-agen panel-agen-avatar-kecil';
            avatar.setAttribute('aria-hidden', 'true');
            baris.appendChild(avatar);
        }
        var badan = document.createElement('div');
        badan.className = 'min-w-0';
        var p = document.createElement('p');
        p.className = 'whitespace-pre-wrap';
        p.textContent = teks;
        badan.appendChild(p);
        if (berkas) badan.appendChild(kartuBerkas(berkas));
        baris.appendChild(badan);
        wrap.appendChild(baris);
        isi.scrollTop = isi.scrollHeight;
        return baris;
    }
    function kartuBerkas(b) {
        var kartu = document.createElement('div');
        kartu.className = 'kartu-berkas agen-masuk';
        kartu.dataset.kartuBerkas = '';
        var ikon = document.createElement('img');
        ikon.className = 'kartu-berkas-ikon-gambar';
        ikon.src = ikonDokumen[b.format] || '';
        ikon.alt = '';
        ikon.setAttribute('aria-hidden', 'true');
        ikon.width = 42;
        ikon.height = 60;
        var tengah = document.createElement('span');
        tengah.className = 'min-w-0 flex-1';
        var judul = document.createElement('span');
        judul.className = 'block truncate text-sm font-bold';
        judul.textContent = b.judul;
        var meta = document.createElement('span');
        meta.className = 'block truncate text-xs opacity-70';
        meta.textContent = b.nama + ' · ' + b.ukuran + ' · berlaku sampai ' + b.berlaku_sampai;
        tengah.appendChild(judul); tengah.appendChild(meta);
        kartu.appendChild(ikon); kartu.appendChild(tengah);
        if (b.url) {
            var unduh = document.createElement('a');
            unduh.className = 'kartu-berkas-unduh';
            unduh.href = b.url;
            unduh.setAttribute('download', '');
            unduh.textContent = 'Unduh ' + b.format_label;
            kartu.appendChild(unduh);
        }
        return kartu;
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var pesan = input.value.trim();
        if (!pesan || kirim.disabled) return;
        tambahPesan('kamu', pesan, null);
        input.value = '';
        kirim.disabled = true;
        kirim.textContent = 'Mikir...';
        berpikir.hidden = false;
        isi.scrollTop = isi.scrollHeight;
        api('/agen/panel/tanya', 'POST', { pesan: pesan, konteks: konteks, chat_id: chatId })
            .then(function (hasil) {
                chatId = hasil.chat_id || chatId;
                chats = hasil.chats || chats;
                tambahPesan('agen', hasil.teks, hasil.berkas);
            }).catch(function () {
                tambahPesan('agen', 'Maaf, panel agen gagal menghubungi server. Coba lagi sebentar ya.', null);
            }).finally(function () {
                berpikir.hidden = true;
                kirim.disabled = false;
                kirim.textContent = 'Kirim';
                input.focus({ preventScroll: true });
            });
    });
    renderDaftar();
})();
</script>
