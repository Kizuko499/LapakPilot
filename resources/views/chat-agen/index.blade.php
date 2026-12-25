@extends('layouts.console')
@section('content')
<div class="rise space-y-4">
    <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="maskot-agen" style="width:48px;height:48px" aria-hidden="true"></span>
                <div>
                    <p class="font-display text-lg font-semibold text-lp-deep">Nara, Agen Toko</p>
                    <p class="mt-1 max-w-2xl text-sm text-slate-500">Ruang kerja penuh Nara, data obrolannya sama persis dengan panel bundaran maskot di kanan bawah. Tanya omzet, stok, pesanan, minta ringkasan barang, flowchart SOP, mind map, kanvas dokumen, unggah berkas, atau suruh Nara membuat Excel dan PDF. Angka selalu dari server toko kamu.</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $mesin }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $kembali ? '/' . ltrim($kembali, '/') . '?nara=1' : '/konsol?nara=1' }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold">Kecilkan ke panel</a>
                <form method="POST" action="/chat-agen/baru">@csrf<button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold">Obrolan baru</button></form>
            </div>
        </div>
        @if (session('sukses'))<p class="mt-3 rounded-xl bg-lp-bg p-3 text-sm font-medium text-lp-deep" role="status">{{ session('sukses') }}</p>@endif
        @if (session('galat'))<p class="mt-3 rounded-xl bg-lp-bg p-3 text-sm font-medium text-lp-deep" role="alert">{{ session('galat') }}</p>@endif
        @include('partials.panel-chat', ['chats' => $chats, 'aktifId' => $aktifId, 'baru' => '/chat-agen/baru', 'buka' => '/chat-agen/buka', 'ubah' => '/chat-agen/ubah', 'hapus' => '/chat-agen/hapus'])
        <details class="nara-memori">
            <summary>Memori toko Nara, {{ $memori->count() }} preferensi tersimpan</summary>
            @forelse ($memori as $m)
                <div class="nara-memori-baris"><span>{{ $m->isi }}</span>
                    <form method="POST" action="/nara/memori/{{ $m->id }}/hapus">@csrf<button type="submit">Hapus</button></form>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada. Bilang ke Nara misalnya: Ingat bahwa promo utama toko setiap Jumat.</p>
            @endforelse
        </details>
    </div>
    <section id="isi-nara" class="lp-stagger space-y-3" data-stagger aria-label="Riwayat obrolan Nara">
        @forelse ($riwayat as $i => $pesan)
            @if (($pesan['peran'] ?? $pesan['dari'] ?? '') === 'pemilik' || ($pesan['dari'] ?? '') === 'kamu')
                <div class="agen-masuk nara-pesan ml-auto max-w-2xl rounded-2xl bg-lp-primary p-4 text-sm text-white shadow-sm" data-dari="kamu" data-pesan-id="{{ $pesan['id'] ?? '' }}" data-pesan-teks="{{ $pesan['teks'] }}" data-reaksi='@json($pesan['reaksi'] ?? [])' tabindex="0" style="--d:{{ min($i, 8) * 60 }}ms">
                    @if (! empty($pesan['meta']['kutipan']))<p class="nara-kutipan"><span class="nara-kutipan-label">Membalas {{ ($pesan['meta']['kutipan']['peran'] ?? '') === 'kamu' ? 'kamu' : 'Nara' }}</span>{{ $pesan['meta']['kutipan']['teks'] }}</p>@endif
                    <p class="whitespace-pre-wrap">{{ $pesan['teks'] }}</p>
                    @if (! empty($pesan['konteks']))<p class="mt-1 text-xs opacity-80">Konteks: {{ $pesan['konteks'] }}</p>@endif
                </div>
            @else
                <div class="agen-masuk nara-pesan max-w-3xl rounded-2xl bg-white p-4 text-sm shadow-sm" data-dari="agen" data-pesan-id="{{ $pesan['id'] ?? '' }}" data-pesan-teks="{{ $pesan['teks'] }}" data-reaksi='@json($pesan['reaksi'] ?? [])' tabindex="0" style="--d:{{ min($i, 8) * 60 }}ms">
                    <p class="flex items-center gap-2 text-xs font-bold tracking-wide text-slate-400 uppercase">
                        <span class="maskot-agen" style="width:28px;height:28px" aria-hidden="true"></span>Nara, Agen Toko
                        @if (($batasanNara['kemampuan']['bacakan'] ?? true))<button type="button" class="nara-baca" data-nara-baca aria-pressed="false" aria-label="Bacakan jawaban Nara">Bacakan</button>
                        <button type="button" class="nara-baca nara-suara-buka" data-nara-suara aria-haspopup="dialog" aria-expanded="false" aria-label="Pilih suara bacakan Nara">Suara</button>@endif
                    </p>
                    <div class="nara-md mt-1">{!! \App\Support\MarkdownAgen::render($pesan['teks']) !!}</div>
                    @include('partials.nara-meta', ['meta' => $pesan['meta'] ?? [], 'pesanId' => $pesan['id'] ?? null])
                    @include('partials.kartu-berkas', ['berkas' => $pesan['berkas'] ?? null])
                    @if (! empty($pesan['catatan_id']))
                        <form method="POST" action="/chat-agen/sisip" class="mt-3">@csrf
                            <input type="hidden" name="pesan_id" value="{{ $pesan['id'] ?? '' }}"><input type="hidden" name="indeks" value="{{ $i }}">
                            <input type="hidden" name="catatan_id" value="{{ $pesan['catatan_id'] }}">
                            <button class="rounded-xl bg-lp-primary px-3 py-2 text-xs font-semibold text-white">Setujui, sisipkan jawaban ke catatan</button>
                        </form>
                    @endif
                </div>
            @endif
        @empty
            <div class="rounded-2xl bg-white p-8 text-center shadow-sm">
                <span class="maskot-agen mx-auto block" style="width:72px;height:72px" aria-hidden="true"></span>
                <p class="mt-2 font-display font-semibold text-lp-deep">Halo, saya Nara</p>
                <p class="mt-1 text-sm text-slate-500">Coba: ringkasan barang yang ada, buatkan flowchart SOP pengiriman, mind map promo toko, atau buatin pdfnya ringkasan laba omzet modal.</p>
            </div>
        @endforelse
    </section>
    <div id="berpikir-nara" class="hidden">@include('partials.pill-berpikir')</div>
    <form method="POST" action="/chat-agen" data-berpikir data-no-loading data-chat-ai class="rounded-2xl bg-white p-4 shadow-sm">@csrf
        <input type="hidden" name="chat_id" value="{{ $aktifId ?? '' }}"><input type="hidden" name="balas_id" id="balas-id-nara" value="">
        <div class="flex flex-wrap items-center gap-2">
            <span class="nara-chip-konteks" id="chip-konteks-nara"><span id="chip-konteks-teks">@if ($konteks)Konteks catatan: {{ $konteks->judul }}@else Tanpa konteks catatan @endif</span>
                <button type="button" id="ganti-konteks-nara" aria-expanded="false">Ganti</button></span>
            <label class="sr-only" for="pilih-konteks-nara">Konteks catatan, opsional</label>
            <select name="catatan_id" id="pilih-konteks-nara" class="nara-pilih-konteks" hidden>
                <option value="">Tanpa konteks, cari di semua catatan toko</option>
                @foreach ($catatans as $c)
                    <option value="{{ $c->id }}" @selected($konteks && $konteks->id === $c->id)>{{ $c->pin ? '📌 ' : '' }}{{ $c->judul }}</option>
                @endforeach
            </select>
        </div>
        <div class="mt-3 flex flex-wrap gap-1.5">
            @foreach (['Ringkasan barang yang ada', 'Buatkan flowchart SOP pengiriman', 'Mind map promo toko', 'Berapa omzet 30 hari?', 'Buatin pdfnya ringkasan laba omzet modal', 'Buatkan Excel stok', 'Mode kanvas dokumen SOP toko'] as $contoh)
                <button type="button" class="tombol-alat" data-contoh="{{ $contoh }}">{{ $contoh }}</button>
            @endforeach
        </div>
        <div id="kutipan-nara" class="nara-kutipan-bar" hidden><span id="kutipan-nara-teks"></span><button type="button" id="batal-kutipan-nara" aria-label="Batalkan balasan"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>
        <div id="upload-nara-penuh" class="lp-upload lp-upload-panel" hidden>
            @include('partials.lp-upload-drop', [
                'idInput' => 'lampiran-nara',
                'accept' => '.txt,.md,.csv,.json,.pdf,.docx,.xlsx,image/*',
                'multiple' => true,
                'ringkas' => true,
                'judul' => 'Seret berkas ke Nara',
                'subjudul' => 'teks, CSV, PDF, Word, Excel, foto',
            ])
        </div>
        <div id="pratinjau-nara" class="nara-pratinjau lp-upload-files" hidden></div>
        <div class="mt-3 flex items-end gap-2">
            <button type="button" class="nara-ikon-tombol" title="Lampirkan foto atau berkas" aria-label="Lampirkan foto atau berkas" aria-expanded="false" aria-controls="upload-nara-penuh" data-lp-upload-toggle="upload-nara-penuh"><svg class="lp-ikon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg></button>
            @if (($batasanNara['kemampuan']['mic'] ?? true))<button type="button" id="mic-nara" class="nara-ikon-tombol" title="Input suara" aria-label="Input suara"><svg class="lp-ikon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3a3 3 0 0 1 3 3v5a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3Z"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/></svg></button>@endif
            <input name="pesan" id="pesan-agen" required maxlength="2000" placeholder="Tanya Nara, Agen Toko..." class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            <button class="rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white">Kirim</button>
        </div>
        <p id="status-nara" class="mt-2 text-xs text-slate-400" role="status">Lampiran teks, CSV, dan Markdown diringkas Nara. Foto dibaca OCR browser bila tersedia, butuh internet. Suara memakai pengenal suara browser bila tersedia.</p>
    </form>
</div>
<script>
document.querySelectorAll('[data-contoh]').forEach(function (b) {
    b.addEventListener('click', function () { document.getElementById('pesan-agen').value = b.dataset.contoh; document.getElementById('pesan-agen').focus(); });
});
var ganti = document.getElementById('ganti-konteks-nara');
var pilih = document.getElementById('pilih-konteks-nara');
if (ganti && pilih) ganti.addEventListener('click', function () {
    pilih.hidden = !pilih.hidden;
    ganti.setAttribute('aria-expanded', pilih.hidden ? 'false' : 'true');
    if (!pilih.hidden) pilih.focus();
});
if (pilih) pilih.addEventListener('change', function () {
    var label = pilih.options[pilih.selectedIndex].textContent.replace('📌 ', '');
    document.getElementById('chip-konteks-teks').textContent = pilih.value ? 'Konteks catatan: ' + label : 'Tanpa konteks catatan';
    pilih.hidden = true;
});
</script>
@endsection
