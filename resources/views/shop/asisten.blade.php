@extends('layouts.shop')
@section('content')
<div class="mx-auto w-full max-w-2xl pb-36 md:pb-36">
    <div class="lp-bila-kepala-baris"><div class="lp-bila-kepala">
        @include('partials.bila-avatar', ['ukuran' => 54])
        <div class="min-w-0">
            <p class="lp-bila-kepala-judul font-display">Bila, Teman Belanja</p>
            <p class="lp-bila-kepala-sub"><span></span>Asisten Belanja siap membantu</p>
        </div>
    </div>
@include('partials.panel-chat', ['baru' => '/toko/asisten/baru', 'buka' => '/toko/asisten/buka', 'hapus' => '/toko/asisten/hapus', 'ubah' => '/toko/asisten/ubah'])
</div>

    <p class="mt-1 text-sm text-slate-500">Sebut barang dan anggaranmu, asisten mencarikan yang paling mendekati dari katalog semua toko. Asisten ini hanya membantu belanja dan tidak bisa membuka data toko.</p>
    @if (! empty($pantauAktif) && $pantauAktif->isNotEmpty())
        <section class="mt-4" aria-label="Pantauan harga aktif">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-display text-sm font-bold text-lp-ink">Pantauan Harga aktif</h2>
                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-lp-positif">{{ $pantauAktif->count() }} aktif</span>
            </div>
            @foreach ($pantauAktif as $pantau)
                @include('partials.pantau-harga', ['product' => $pantau->product, 'pantauHarga' => $pantau, 'konteks' => 'asisten'])
            @endforeach
        </section>
    @endif
    <div id="daftar-chat" class="mt-4 space-y-3">
        @forelse ($riwayat as $r)
            <div @if ($loop->last) id="pesan-terbaru" @endif data-pesan-chat class="{{ $r['dari'] === 'kamu' ? 'ml-auto bg-lp-primary text-white' : 'mr-auto bg-white text-slate-700 border border-slate-200' }} w-fit max-w-[88%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed">{{ $r['teks'] }}
                @if (! empty($r['langkah']))
                    <span class="mt-2 block space-y-0.5 border-t border-slate-200/70 pt-2 text-[11px] leading-snug opacity-75">
                        <details><summary class="cursor-pointer font-semibold">Aktivitas Agen</summary>
                        @foreach ($r['langkah'] as $i => $langkah)
                            <span class="flex items-start gap-1.5"><span class="mt-0.5 flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-full bg-lp-positif text-[9px] font-bold text-white">✓</span><span>Langkah {{ $i + 1 }}. {{ $langkah }}</span></span>
                        @endforeach
                    </details>
                    </span>
                @endif
            </div>
            @if (! empty($r['produk']))
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                    @foreach ($r['produk'] as $x)
                        <a href="/toko/produk/{{ $x['id'] }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:shadow-md">
                            @if ($x['image'] && \App\Support\MediaProduk::tampil($x['image']))
                                <img src="{{ $x['image'] }}" alt="{{ $x['name'] }}" class="aspect-square w-full object-cover" loading="lazy">
                            @endif
                            <div class="p-2.5">
                                <p class="line-clamp-2 min-h-8 text-xs leading-snug text-slate-800">{{ $x['name'] }}</p>
                                <p class="tnum font-display mt-0.5 text-sm font-bold text-lp-ink">Rp{{ number_format($x['price'], 0, ',', '.') }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $x['store'] }}{{ $x['negotiable'] ? ' · bisa nego' : '' }}</p>
                                <span class="mt-2 inline-flex rounded-full bg-lp-sky/20 px-2.5 py-1 text-[11px] font-bold text-lp-deep">Pantau Harga</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        @empty
            <div class="lp-sambutan-bila">
                <div class="lp-sambutan-bila-foto">@include('partials.bila-avatar', ['jenis' => 'full', 'lebar' => 132])<b>Bila · Teman Belanja</b></div>
                <div class="lp-sambutan-bila-teks">
                    <p class="lp-sambutan-bila-eyebrow">Asisten Belanja</p>
                    <p class="font-display lp-sambutan-bila-judul">Halo, aku Bila, Teman Belanjamu</p>
                    <p class="lp-sambutan-bila-sub">Lagi cari apa? Misalnya: cari sepatu lari sekitar 200 ribu.</p>
                    <p class="lp-sambutan-bila-aman">Harga dan stok selalu dari server. Batas harga terendah toko tidak pernah dibuka.</p>
                </div>
            </div>
        @endforelse
    </div>
    <div id="izin-asisten-slot"></div>
    @if (! empty($izinPending))
        <div id="izin-asisten" class="mt-4 rounded-3xl border border-lp-primary/40 bg-lp-sky/10 p-4">
            <p class="text-sm font-semibold text-lp-ink">Asisten meminta izinmu</p>
            <p class="mt-1 text-[13px] leading-relaxed text-slate-600">{{ \App\Support\IzinAsisten::label($izinPending['kemampuan'] ?? '') }} belum dijalankan. Setujui untuk melanjutkan sekali ini, atau batalkan.</p>
            <div class="mt-3 flex gap-2">
                <form method="POST" action="/toko/asisten/izin" data-no-loading data-chat-ai class="flex-1">@csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
                    <input type="hidden" name="keputusan" value="setuju">
                    <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Setuju, jalankan</button>
                </form>
                <form method="POST" action="/toko/asisten/izin" data-no-loading data-chat-ai class="flex-1">@csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
                    <input type="hidden" name="keputusan" value="batal">
                    <button class="btn-press w-full rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">Batal</button>
                </form>
            </div>
            <a href="/toko/pengaturan/izin-ai" class="mt-2.5 block text-center text-xs font-semibold text-lp-deep">Atur Izin Asisten AI</a>
        </div>
    @endif
    <div data-komposer-chat class="bar-aksi-bawah bar-aksi-melayang lp-bila-komposer fixed left-1/2 z-20 w-[calc(100%-2.5rem)] max-w-2xl -translate-x-1/2">
    <div class="lp-bila-chip-grup">
        @foreach (['Carikan barang diskon', 'Riwayat pembelianku', 'Di mana pesananku', 'Nego pintar Sepatu Runner X anggaran 200 ribu', 'Pantau Harga', 'Pantau wishlistku', 'Paket hemat lintas toko di bawah 300 ribu', 'Mode hemat target 100 ribu bulan ini', 'Ingatkan beli ulang', 'Cari dari foto sepatu warna putih'] as $cepat)
            <form method="POST" action="/toko/asisten" data-no-loading data-chat-ai>@csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
                <input type="hidden" name="pesan" value="{{ $cepat }}">
                <button class="btn-press lp-bila-chip">{{ $cepat }}</button>
            </form>
        @endforeach
    </div>
    <form method="POST" action="/toko/asisten" data-berpikir data-no-loading data-chat-ai class="flex gap-2">
        @csrf<input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}">
        <input name="pesan" required maxlength="500" autocomplete="off" aria-label="Pesan untuk asisten" placeholder="Lanjut tanya di obrolan ini..." class="lp-bila-komposer-input min-w-0 flex-1">
        <button type="submit" class="btn-press lp-bila-komposer-kirim shrink-0">Kirim</button>
    </form>
    </div>
</div>
<script>
// Chat Asisten Belanja tanpa reload: kirim AJAX, bubble pengguna langsung
// tampil, indikator berpikir kecil di bubble, jawaban masuk di tempat.
// Loader pindah tab tidak dipakai di sini.
(function () {
    var daftar = document.getElementById('daftar-chat');
    var input = document.querySelector('[data-komposer-chat] input[name="pesan"]');
    var KUNCI_DRAFT = 'lp-draft-asisten-belanja';
    var mengirim = false;
    // Escape untuk isi teks DAN atribut berkutip: & < > " ' semua aman.
    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function urlAman(u) {
        var t = String(u == null ? '' : u).trim();
        if (!t || /[\u0000-\u0020\u007f\\"'<>`]/.test(t)) return null;
        if (/^https?:\/\/[^\/\s]+/i.test(t)) return t;
        if (t.indexOf('//') === 0) return null;
        if (/^\/(?!\/)/.test(t) || /^[#?]/.test(t)) return t;
        return /^(?:\.\/|\.\.\/)?[A-Za-z0-9._~%\/-]+(?:\?[A-Za-z0-9._~%&=+\/-]*)?(?:#[A-Za-z0-9._~%\/-]*)?$/.test(t) ? t : null;
    }
    function dekatBawah() {
        return document.documentElement.scrollHeight - window.scrollY - window.innerHeight < 220;
    }
    function gulirBilaPerlu(boleh) {
        if (boleh) window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'smooth' });
    }
    function bubblePengguna(teks) {
        var el = document.createElement('div');
        el.setAttribute('data-pesan-chat', '');
        el.className = 'ml-auto w-fit max-w-[88%] rounded-2xl bg-lp-primary px-4 py-2.5 text-sm leading-relaxed text-white';
        el.textContent = teks;
        daftar.appendChild(el);
        return el;
    }
    function bubbleBerpikir() {
        var el = document.createElement('div');
        el.id = 'agen-berpikir';
        el.setAttribute('role', 'status');
        el.className = 'mr-auto w-fit rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-500';
        el.innerHTML = 'Agen sedang berpikir dan mencari<span class="animate-pulse">...</span>';
        daftar.appendChild(el);
        return el;
    }
    function bubbleAgen(r) {
        if (!r) return;
        var el = document.createElement('div');
        el.setAttribute('data-pesan-chat', '');
        el.className = 'mr-auto w-fit max-w-[88%] rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm leading-relaxed text-slate-700';
        var html = '<span data-mengalir></span>';
        if (r.langkah && r.langkah.length) {
            html += '<span class="mt-2 block space-y-0.5 border-t border-slate-200/70 pt-2 text-[11px] leading-snug opacity-75">'
                + '<details><summary class="cursor-pointer font-semibold">Aktivitas Agen</summary>'
                + r.langkah.map(function (l, i) {
                    return '<span class="flex items-start gap-1.5"><span class="mt-0.5 flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-full bg-lp-positif text-[9px] font-bold text-white">✓</span><span>Langkah ' + (i + 1) + '. ' + esc(l) + '</span></span>';
                }).join('') + '</details></span>';
        }
        el.innerHTML = html;
        daftar.appendChild(el);
        // Jawaban mengalir kata demi kata tanpa reload, langkah dan kartu
        // produk menyusul sesudah teks selesai.
        var wadahTeks = el.querySelector('[data-mengalir]');
        var teksPenuh = String(r.teks || '');
        if (wadahTeks && teksPenuh && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var kata = teksPenuh.split(/(\s+)/), i = 0, langkahKata = Math.max(2, Math.ceil(kata.length / 45));
            wadahTeks.textContent = '';
            var timer = setInterval(function () {
                i = Math.min(kata.length, i + langkahKata);
                wadahTeks.textContent = kata.slice(0, i).join('');
                if (i >= kata.length) clearInterval(timer);
            }, 24);
        } else if (wadahTeks) wadahTeks.textContent = teksPenuh;
        if (r.produk && r.produk.length) {
            var grid = document.createElement('div');
            grid.className = 'grid grid-cols-2 gap-2.5 sm:grid-cols-3';
            grid.innerHTML = r.produk.map(function (x) {
                return '<a href="/toko/produk/' + parseInt(x.id, 10) + '" class="overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:shadow-md">'
                    + (urlAman(x.image) ? '<img src="' + esc(urlAman(x.image)) + '" alt="' + esc(x.name) + '" class="aspect-square w-full object-cover" loading="lazy">' : '')
                    + '<div class="p-2.5"><p class="line-clamp-2 min-h-8 text-xs leading-snug text-slate-800">' + esc(x.name) + '</p>'
                    + '<p class="tnum font-display mt-0.5 text-sm font-bold text-lp-ink">Rp' + Number(x.price).toLocaleString('id-ID') + '</p>'
                    + '<p class="mt-0.5 text-[11px] text-slate-400">' + esc(x.store) + (x.negotiable ? ' · bisa nego' : '') + '</p></div></a>';
            }).join('');
            daftar.appendChild(grid);
        }
    }
    function renderIzin(izin, chatId) {
        var lama = document.getElementById('izin-asisten');
        if (lama) lama.remove();
        var slot = document.getElementById('izin-asisten-slot');
        if (!slot || !izin) return;
        var csrf = document.querySelector('form[data-chat-ai] input[name="_token"]').value;
        slot.innerHTML = '<div id="izin-asisten" class="mt-4 rounded-3xl border border-lp-primary/40 bg-lp-sky/10 p-4">'
            + '<p class="text-sm font-semibold text-lp-ink">Asisten meminta izinmu</p>'
            + '<p class="mt-1 text-[13px] leading-relaxed text-slate-600">' + esc(izin.label || '') + ' belum dijalankan. Setujui untuk melanjutkan sekali ini, atau batalkan.</p>'
            + '<div class="mt-3 flex gap-2">'
            + ['setuju', 'batal'].map(function (k) {
                return '<form method="POST" action="/toko/asisten/izin" data-no-loading data-chat-ai class="flex-1">'
                    + '<input type="hidden" name="_token" value="' + esc(csrf) + '">'
                    + '<input type="hidden" name="chat_id" value="' + esc(chatId || '') + '">'
                    + '<input type="hidden" name="keputusan" value="' + k + '">'
                    + '<button class="btn-press w-full rounded-full ' + (k === 'setuju'
                        ? 'bg-lp-primary text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep'
                        : 'border border-slate-300 bg-white text-slate-600')
                    + ' px-4 py-2.5 text-sm font-semibold">' + (k === 'setuju' ? 'Setuju, jalankan' : 'Batal') + '</button></form>';
            }).join('')
            + '</div><a href="/toko/pengaturan/izin-ai" class="mt-2.5 block text-center text-xs font-semibold text-lp-deep">Atur Izin Asisten AI</a></div>';
        pasangForm(slot);
    }
    function aturTombol(aktifKirim) {
        document.querySelectorAll('form[data-chat-ai] button').forEach(function (b) { b.disabled = aktifKirim; });
        document.querySelectorAll('[data-komposer-chat] button[type="submit"]').forEach(function (b) {
            b.textContent = aktifKirim ? 'Mencari...' : 'Kirim';
        });
    }
    function kirimForm(form, tampilkanPengguna) {
        if (mengirim) return;
        var data = new FormData(form);
        var pesan = String(data.get('pesan') || '').trim();
        if (input && form.contains(input)) { input.value = ''; sessionStorage.removeItem(KUNCI_DRAFT); }
        var bolehGulir = dekatBawah();
        if (tampilkanPengguna && pesan) bubblePengguna(pesan);
        var berpikir = bubbleBerpikir();
        gulirBilaPerlu(bolehGulir);
        mengirim = true; aturTombol(true);
        fetch(form.action, {
            method: 'POST', body: data, credentials: 'same-origin', cache: 'no-store',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        }).then(function (h) {
            berpikir.remove();
            bubbleAgen(h.pesan);
            if (h.chat_id) document.querySelectorAll('form[data-chat-ai] input[name="chat_id"]').forEach(function (i) { i.value = h.chat_id; });
            renderIzin(h.izin_pending, h.chat_id);
            if (input && form.contains(input)) { input.value = ''; sessionStorage.removeItem(KUNCI_DRAFT); }
            gulirBilaPerlu(bolehGulir);
        }).catch(function () {
            berpikir.remove();
            if (input && pesan && !form.action.endsWith('/izin')) {
                input.value = pesan;
                sessionStorage.setItem(KUNCI_DRAFT, pesan);
            }
            var gagal = document.createElement('div');
            gagal.className = 'mr-auto w-fit max-w-[88%] rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-600';
            gagal.innerHTML = 'Maaf, pesan gagal terkirim. Periksa koneksi, draftmu tetap tersimpan. ';
            var lagi = document.createElement('button');
            lagi.type = 'button';
            lagi.className = 'font-semibold text-lp-deep underline';
            lagi.textContent = 'Coba lagi';
            lagi.addEventListener('click', function () { gagal.remove(); kirimForm(form, false); });
            gagal.appendChild(lagi);
            daftar.appendChild(gagal);
            gulirBilaPerlu(bolehGulir);
        }).finally(function () {
            mengirim = false; aturTombol(false);
            if (input) input.focus({ preventScroll: true });
        });
    }
    function pasangForm(akar) {
        (akar || document).querySelectorAll('form[data-chat-ai]').forEach(function (form) {
            if (form.dataset.chatAjax) return;
            form.dataset.chatAjax = '1';
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                kirimForm(form, !form.action.endsWith('/izin'));
            });
        });
    }
    pasangForm(document);
    // Chip rekomendasi bisa digeser kanan kiri. Sentuh memakai gulir
    // bawaan, mouse diseret. Klik sesudah seret dibatalkan supaya chip
    // tidak ikut terkirim.
    var grupChip = document.querySelector('.lp-bila-chip-grup');
    if (grupChip) {
        grupChip.addEventListener('dragstart', function (e) { e.preventDefault(); });
        var seretChip = false, awalXChip = 0, awalKiriChip = 0, bergerakChip = false;
        grupChip.addEventListener('pointerdown', function (e) {
            if (e.pointerType !== 'mouse' || e.button !== 0) return;
            seretChip = true; bergerakChip = false;
            awalXChip = e.clientX; awalKiriChip = grupChip.scrollLeft;
        });
        addEventListener('pointermove', function (e) {
            if (!seretChip) return;
            var dx = e.clientX - awalXChip;
            if (Math.abs(dx) > 6) { bergerakChip = true; grupChip.classList.add('menyeret'); }
            if (bergerakChip) grupChip.scrollLeft = awalKiriChip - dx;
        });
        addEventListener('pointerup', function () {
            if (!seretChip) return;
            seretChip = false; grupChip.classList.remove('menyeret');
        });
        grupChip.addEventListener('click', function (e) {
            if (bergerakChip) { e.preventDefault(); e.stopPropagation(); bergerakChip = false; }
        }, true);
    }
    if (input) {
        var draft = sessionStorage.getItem(KUNCI_DRAFT);
        if (draft && !input.value) input.value = draft;
        input.addEventListener('input', function () {
            if (input.value) sessionStorage.setItem(KUNCI_DRAFT, input.value);
            else sessionStorage.removeItem(KUNCI_DRAFT);
        });
        input.focus({ preventScroll: true });
    }
    window.scrollTo(0, document.documentElement.scrollHeight);
    window.addEventListener('pageshow', function () { aturTombol(false); });
})();
</script>
@endsection
