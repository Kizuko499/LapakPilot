@php
    $konteksTab = $kunciAktif ?? ($title ?? 'Konsol');
    $riwayatPanel = session('agen_panel_riwayat', []);
    try {
        $berkasTerakhir = isset($lpStore) && $lpStore ? \App\Support\BerkasAgen::riwayat($lpStore, 5) : [];
    } catch (\Throwable $e) {
        $berkasTerakhir = [];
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
        <button id="tutup-panel-agen" type="button" class="panel-agen-tutup" aria-label="Tutup panel agen">×</button>
    </header>
    <div id="isi-panel-agen" class="panel-agen-isi">
        @if ($riwayatPanel === [])
            <div class="panel-agen-pesan agen agen-masuk" style="--d:0ms">
                <span class="maskot-agen panel-agen-avatar-kecil" aria-hidden="true"></span>
                <p>Halo, saya agen tokomu di tab {{ $konteksTab }}. Tanya ringkasan laba, stok menipis, pesanan menunggu, atau suruh saya membuat berkas, misalnya: Buatin pdfnya ringkasan laba omzet modal.</p>
            </div>
        @endif
        @foreach ($riwayatPanel as $i => $pesanPanel)
            <div class="panel-agen-pesan {{ $pesanPanel['dari'] === 'kamu' ? 'kamu' : 'agen' }} agen-masuk" style="--d:{{ min($i, 8) * 60 }}ms">
                @if ($pesanPanel['dari'] !== 'kamu')
                    <span class="maskot-agen panel-agen-avatar-kecil" aria-hidden="true"></span>
                @endif
                <div class="min-w-0">
                    <p class="whitespace-pre-wrap">{{ $pesanPanel['teks'] }}</p>
                    @include('partials.kartu-berkas', ['berkas' => $pesanPanel['berkas'] ?? null])
                </div>
            </div>
        @endforeach
        <div id="berpikir-panel-agen" hidden>
            @include('partials.pill-berpikir')
        </div>
        @if ($berkasTerakhir !== [])
            <section class="panel-agen-riwayat" aria-label="Riwayat berkas agen">
                <p class="text-xs font-bold tracking-wide uppercase opacity-60">Berkas terakhir, kedaluwarsa 7 hari</p>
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
        <p class="panel-agen-catatan">Berkas Excel, Word, PDF, CSV, dan Markdown dibuat server dari data tokomu. Tautan unduh bertoken, kedaluwarsa 7 hari, hanya akun toko ini.</p>
    </div>
</aside>
<script>
(function () {
    var tombol = document.getElementById('tombol-agen');
    var panel = document.getElementById('panel-agen');
    var latar = document.getElementById('latar-agen');
    var tutup = document.getElementById('tutup-panel-agen');
    var isi = document.getElementById('isi-panel-agen');
    var form = document.getElementById('form-panel-agen');
    var input = document.getElementById('input-panel-agen');
    var kirim = document.getElementById('kirim-panel-agen');
    var berpikir = document.getElementById('berpikir-panel-agen');
    if (!tombol || !panel || !form) return;
    var konteks = @json($konteksTab);
    var csrf = @json(csrf_token());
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
            tombol.focus({ preventScroll: true });
        }
    }
    tombol.addEventListener('click', function () { atur(true); });
    tutup.addEventListener('click', function () { atur(false); });
    latar.addEventListener('click', function () { atur(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && terbuka) atur(false);
    });
    panel.querySelectorAll('[data-chip-agen]').forEach(function (chip) {
        chip.addEventListener('click', function () {
            input.value = chip.dataset.chipAgen;
            form.requestSubmit();
        });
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
        isi.insertBefore(baris, berpikir);
        isi.scrollTop = isi.scrollHeight;
        return baris;
    }
    function kartuBerkas(b) {
        var kartu = document.createElement('div');
        kartu.className = 'kartu-berkas agen-masuk';
        kartu.dataset.kartuBerkas = '';
        var ikon = document.createElement('span');
        ikon.className = 'kartu-berkas-ikon';
        ikon.textContent = (b.format === 'md' ? 'MD' : b.format).toUpperCase();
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
        fetch('/agen/panel/tanya', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ pesan: pesan, konteks: konteks })
        }).then(function (r) {
            if (!r.ok) throw new Error('gagal');
            return r.json();
        }).then(function (hasil) {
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
})();
</script>
