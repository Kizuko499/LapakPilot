@php
    $ikonKategori = [
        'Olahraga' => 'M13 2 4.5 13.5H11L9.5 22 19 10h-6.5L13 2z',
        'Elektronik' => 'M6 6h12v12H6zM10 10h4v4h-4zM9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4',
        'Fashion' => 'M20.4 5.6 16 3a4 4 0 0 1-8 0L3.6 5.6a2 2 0 0 0-1.2 2.6L4 12l3-1v9a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1v-9l3 1 1.6-3.8a2 2 0 0 0-1.2-2.6z',
        'Rumah Tangga' => 'M4 11h16l-1.5 8.5a2 2 0 0 1-2 1.5h-9a2 2 0 0 1-2-1.5L4 11zM7 11V7a5 5 0 0 1 10 0v4',
    ];
    $sampulKategori = [
        'Elektronik' => '/images/banner-asisten-belanja.webp',
        'Fashion' => '/images/banner-kupon.webp',
        'Rumah Tangga' => '/images/banner-ikuti-toko.webp',
        'Olahraga' => '/images/banner-nego-agen.webp',
    ];
    $sampul = ($t->sampul ?? null) ?: ($sampulKategori[$t->category] ?? null);
    $agenAktif = $t->agenAktif();
    $tokoSendiri = auth()->user()?->pemilikToko($t->id) ?? false;
    $akunPenjual = auth()->user()?->akunPenjual() ?? false;
    $sudahDiikuti = ! $tokoSendiri && in_array($t->id, $diikuti ?? [], true);
@endphp
<article class="lp-kartu-toko" data-kartu-toko="{{ $t->slug }}">
    <div class="lp-kartu-toko-sampul" @if ($sampul) style="background-image:url('{{ $sampul }}')" @endif>
        <span class="lp-kartu-toko-chip">{{ $t->category }}</span>
    </div>
    <div class="lp-kartu-toko-isi">
        @include('partials.avatar-toko', ['toko' => $t, 'class' => 'lp-kartu-toko-avatar'])
        <h3 class="lp-kartu-toko-nama" title="{{ $t->name }}">{{ $t->name }}</h3>
        <p class="lp-kartu-toko-meta">{{ $t->category }} · {{ $t->city }}</p>
        <p class="lp-kartu-toko-stat tnum">
            <span class="lp-bintang" aria-hidden="true">★</span>
            <strong>{{ ($t->rating ?? null) ? number_format($t->rating, 1, ',', '.') : '–' }}</strong>
            <span aria-hidden="true">·</span><span><strong>{{ $t->jumlah_produk ?? 0 }}</strong> produk</span>
            <span aria-hidden="true">·</span><span><strong>{{ number_format($t->jumlah_pengikut ?? 0, 0, ',', '.') }}</strong><span class="lp-kata-pengikut"> pengikut</span></span>
        </p>
        <div class="lp-kartu-toko-kaki">
            <p class="lp-kartu-toko-status {{ $agenAktif ? 'aktif' : 'tutup' }}">
                <i aria-hidden="true"></i>
                <span>{{ $agenAktif ? 'Agen aktif' : 'Agen di luar jam' }}<span class="lp-kata-jam">, {{ $t->jamKerjaLabel() }}</span></span>
            </p>
            <div class="lp-kartu-toko-aksi">
                <a href="/toko/{{ $t->slug }}" class="btn-press lp-tombol-utama">Lihat toko</a>
                @if ($tokoSendiri)
                    <span class="lp-tombol-garis diikuti" aria-label="Ini toko kamu">Toko kamu</span>
                @elseif ($akunPenjual)
                    <span class="lp-tombol-garis diikuti" aria-label="Pratinjau penjual">Pratinjau</span>
                @elseif (auth()->check())
                    <form method="POST" action="/toko/toko/{{ $t->id }}/ikuti">@csrf
                        <button class="btn-press lp-tombol-garis {{ $sudahDiikuti ? 'diikuti' : '' }}" aria-label="{{ $sudahDiikuti ? 'Berhenti mengikuti' : 'Ikuti' }} {{ $t->name }}">
                            @if ($sudahDiikuti)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4.5 12.75 6 6 9-13.5"/></svg><span class="lp-kata-ikuti">Mengikuti</span>
                            @else
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span class="lp-kata-ikuti">Ikuti</span>
                            @endif
                        </button>
                    </form>
                @else
                    <a href="/toko/masuk" class="btn-press lp-tombol-garis" aria-label="Masuk untuk mengikuti {{ $t->name }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span class="lp-kata-ikuti">Ikuti</span>
                    </a>
                @endif
            </div>
        </div>
    </div>
</article>
