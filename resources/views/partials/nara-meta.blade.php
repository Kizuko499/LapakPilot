@if (! empty($meta['lampiran']))
    <div class="nara-lampiran-daftar">
        @foreach ($meta['lampiran'] as $l)
            <span class="nara-lampiran">
                <span class="nara-lampiran-nama">{{ $l['nama'] }}</span>
                <span class="nara-lampiran-meta">{{ number_format(($l['ukuran'] ?? 0) / 1024, 0, ',', '.') }} KB · berlaku sampai {{ $l['kedaluwarsa'] ?? '' }}</span>
                @if (! empty($l['url']) && \App\Support\UrlAman::boleh($l['url']))<a href="{{ $l['url'] }}" download>Unduh</a>@else<span>Kedaluwarsa</span>@endif
            </span>
        @endforeach
    </div>
@endif
{{-- Hasil visual Nara: diagram, grafik, kanvas, aksi cepat. Semua aksi ubah data menunggu klik persetujuan. --}}
@php $meta = $meta ?? []; $pesanId = $pesanId ?? null; @endphp
@if (! empty($meta['diagram']))
    @php $d = \App\Support\NaraDiagram::bersihkanMeta($meta)['diagram']; @endphp
    <div class="nara-diagram" data-nara-diagram data-judul="{{ $d['judul'] }}">
        <div class="nara-diagram-svg">{!! $d['svg'] !!}</div>
        <div class="nara-alat">
            <button type="button" class="nara-tombol" data-nara-salin-gambar>Salin gambar</button>
            <button type="button" class="nara-tombol" data-nara-salin-teks>Salin teks</button>
            <details class="nara-unduh">
                <summary class="nara-tombol">Unduh</summary>
                <div class="nara-unduh-menu">
                    <button type="button" data-nara-unduh="png" data-skala="2">PNG 2x</button>
                    <button type="button" data-nara-unduh="png" data-skala="3">PNG 3x</button>
                    <button type="button" data-nara-unduh="jpg" data-skala="2">JPG 2x</button>
                    @if ($pesanId)
                        <a href="/nara/diagram/{{ $pesanId }}/unduh/svg" download>SVG vektor</a>
                        <a href="/nara/diagram/{{ $pesanId }}/unduh/pdf" download>PDF vektor</a>
                    @else
                        <button type="button" data-nara-unduh="svg">SVG vektor</button>
                    @endif
                </div>
            </details>
        </div>
    </div>
@endif
@if (! empty($meta['grafik']))
    @php $g = $meta['grafik']; $maks = max(1, collect($g['data'])->max('nilai')); @endphp
    <div class="nara-grafik" data-nara-grafik data-judul="{{ $g['judul'] }}">
        <p class="nara-grafik-judul">{{ $g['judul'] }}</p>
        @foreach ($g['data'] as $baris)
            <div class="nara-grafik-baris">
                <span class="nara-grafik-label">{{ $baris['label'] }}</span>
                <span class="nara-grafik-rel"><span class="nara-grafik-isi" style="width:{{ max(2, round($baris['nilai'] / $maks * 100)) }}%"></span></span>
                <span class="nara-grafik-nilai">{{ $g['satuan'] === 'rupiah' ? 'Rp' . number_format($baris['nilai'], 0, ',', '.') : $baris['nilai'] . ' pcs' }}</span>
            </div>
        @endforeach
        <div class="nara-alat">
            <button type="button" class="nara-tombol" data-nara-salin-teks>Salin tabel</button>
            <details class="nara-unduh">
                <summary class="nara-tombol">Unduh</summary>
                <div class="nara-unduh-menu">
                    <button type="button" data-nara-grafik-unduh="png">PNG 2x</button>
                    <button type="button" data-nara-grafik-unduh="svg">SVG vektor</button>
                    <button type="button" data-nara-grafik-unduh="csv">CSV</button>
                </div>
            </details>
        </div>
        <script type="application/json" data-nara-grafik-data>@json($g)</script>
    </div>
@endif
@if (! empty($meta['kanvas']))
    <div class="nara-kanvas" data-nara-kanvas>
        <div class="nara-kanvas-kepala">
            <input type="text" value="{{ $meta['kanvas']['judul'] }}" data-kanvas-judul aria-label="Judul kanvas">
            <span>Kanvas Nara, edit bebas</span>
        </div>
        <textarea data-kanvas-isi rows="10" aria-label="Isi kanvas">{{ $meta['kanvas']['isi'] }}</textarea>
        <div class="nara-alat">
            <button type="button" class="nara-tombol" data-kanvas-salin>Salin</button>
            <button type="button" class="nara-tombol nara-tombol-utama" data-kanvas-simpan>Simpan ke Catatan</button>
            <details class="nara-unduh">
                <summary class="nara-tombol">Unduh</summary>
                <div class="nara-unduh-menu">
                    <button type="button" data-kanvas-unduh="md">Markdown</button>
                    <button type="button" data-kanvas-unduh="docx">Word</button>
                    <button type="button" data-kanvas-unduh="pdf">PDF</button>
                    <button type="button" data-kanvas-unduh="txt">Teks</button>
                </div>
            </details>
        </div>
    </div>
@endif
@if (! empty($meta['aksi']))
    <div class="nara-aksi">
        @foreach ($meta['aksi'] as $aksi)
            @if (($aksi['jenis'] ?? '') === 'tautan')
                @if (\App\Support\UrlAman::boleh($aksi['url'] ?? null))<a class="nara-tombol" href="{{ $aksi['url'] }}">{{ $aksi['label'] }}</a>@endif
            @elseif (($aksi['jenis'] ?? '') === 'pesan')
                <button type="button" class="nara-tombol" data-nara-pesan="{{ $aksi['pesan'] }}">{{ $aksi['label'] }}</button>
            @else
                @if (! empty($aksi['token_usulan']))
                    <button type="button" class="nara-tombol nara-tombol-utama" data-nara-aksi='@json(['jenis' => $aksi['jenis'], 'label' => $aksi['label'], 'token_usulan' => $aksi['token_usulan']])'>{{ $aksi['label'] }}</button>
                @else
                    <span class="nara-tombol" aria-disabled="true">Usulan lama sudah tidak berlaku, minta Nara membuat usulan baru.</span>
                @endif
            @endif
        @endforeach
    </div>
@endif
