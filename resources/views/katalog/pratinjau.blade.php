@extends('layouts.console')
@section('content')
<div class="rise space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            @include('partials.tombol-kembali', ['href' => '/katalog', 'label' => 'Katalog'])
            <p class="font-display mt-3 text-lg font-semibold text-lp-deep">Pratinjau pembeli</p>
            <p class="mt-0.5 text-sm text-slate-500">Persis yang dilihat pembeli. Harga lantai dan harga modal tidak tampil di sini maupun di halaman pembeli.</p>
        </div>
        <div class="flex gap-2">
            <a href="/katalog/{{ $product->id }}/ubah" class="btn-press rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-lp-deep">Ubah produk</a>
            <a href="/katalog" class="btn-press rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep">Kembali ke katalog</a>
        </div>
    </div>

    @if ($product->archived_at)
        <p class="rounded-2xl border border-lp-sky bg-lp-sky/10 px-5 py-3.5 text-sm font-medium text-lp-deep">
            Produk ini sedang di arsip sejak {{ $product->archived_at->translatedFormat('d M Y') }}. Pembeli dan Nara tidak melihatnya.
        </p>
    @elseif (! $product->is_active)
        <p class="rounded-2xl border border-lp-sky bg-lp-sky/10 px-5 py-3.5 text-sm font-medium text-lp-deep">
            Produk ini nonaktif, pembeli tidak melihatnya di etalase.
        </p>
    @endif

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            @include('partials.carousel-produk', ['product' => $product])
            <p class="tnum font-display mt-4 text-2xl font-bold text-lp-ink">Rp{{ number_format($product->price, 0, ',', '.') }}</p>
            <h1 class="mt-1 text-base leading-snug text-slate-800">{{ $product->name }}</h1>
            <p class="tnum mt-1.5 text-xs text-slate-500">
                Terjual {{ $product->sold_count }} · {{ $product->stock > 0 ? 'Stok ' . $product->stock . ' pcs' : 'Stok habis' }}
                · {{ $product->category ?: 'Belum berkategori' }} · Dikirim dari {{ $product->store->city }}
            </p>
            <div class="mt-2.5 flex flex-wrap gap-1.5">
                @if ($product->negotiable)
                    <span class="rounded-md bg-lp-sky/20 px-2 py-1 text-[11px] font-semibold text-lp-deep">Bisa Nego ke Agen</span>
                @else
                    <span class="rounded-md bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-500">Harga Pas</span>
                @endif
                <span class="rounded-md bg-lp-bg px-2 py-1 text-[11px] font-semibold text-lp-deep">{{ $product->store->name }}</span>
            </div>
            @if ($product->description)
                <p class="mt-4 border-t border-slate-100 pt-3 text-sm whitespace-pre-line text-slate-600">{{ $product->description }}</p>
            @endif
            @if (filled($product->panduan))
                <p class="mt-3 text-sm font-semibold text-lp-deep">Panduan</p>
                <p class="mt-1 text-sm whitespace-pre-line text-slate-600">{{ $product->panduan }}</p>
            @endif
            @if (filled($product->info_penting))
                <p class="mt-3 text-sm font-semibold text-lp-deep">Info Penting</p>
                <p class="mt-1 text-sm whitespace-pre-line text-slate-600">{{ $product->info_penting }}</p>
            @endif
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="font-display text-sm font-semibold text-lp-deep">Kesehatan katalog {{ $kesehatan['skor'] }}/100 · {{ $kesehatan['label'] }}</p>
                <span class="lp-sehat-bar mt-2.5" style="width:100%">
                    <span style="width:{{ $kesehatan['skor'] }}%"></span>
                </span>
                @if ($kesehatan['kurang'])
                    <ul class="mt-3 list-inside list-disc space-y-1 text-sm text-slate-600">
                        @foreach ($kesehatan['kurang'] as $k)<li>{{ $k }}</li>@endforeach
                    </ul>
                @else
                    <p class="mt-3 text-sm text-slate-600">Semua kelengkapan terpenuhi: foto, deskripsi, kategori, harga modal, panduan, dan stok.</p>
                @endif
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="font-display text-sm font-semibold text-lp-deep">Statistik produk</p>
                <dl class="tnum mt-3 grid grid-cols-3 gap-2 text-center">
                    <div class="lp-stat-mini"><dt>Dilihat</dt><dd>{{ $statistik['ada_catatan'] ? $statistik['dilihat'] : 'belum tercatat' }}</dd></div>
                    <div class="lp-stat-mini"><dt>Keranjang</dt><dd>{{ $statistik['ada_catatan'] ? $statistik['keranjang'] : 'belum tercatat' }}</dd></div>
                    <div class="lp-stat-mini"><dt>Chat</dt><dd>{{ $statistik['ada_catatan'] ? $statistik['chat'] : 'belum tercatat' }}</dd></div>
                    <div class="lp-stat-mini"><dt>Terjual total</dt><dd>{{ $statistik['terjual_total'] }}</dd></div>
                    <div class="lp-stat-mini"><dt>Konversi</dt><dd>{{ $statistik['konversi'] !== null ? number_format($statistik['konversi'], 1, ',', '.') . '%' : 'belum tercatat' }}</dd></div>
                    <div class="lp-stat-mini"><dt>Rating</dt><dd>{{ $statistik['rating'] !== null ? number_format($statistik['rating'], 1, ',', '.') . ' (' . $statistik['ulasan'] . ' ulasan)' : 'belum ada ulasan' }}</dd></div>
                </dl>
                <p class="mt-2.5 text-xs leading-relaxed text-slate-500">
                    Dilihat, keranjang, dan chat tercatat sejak {{ $statistik['mulai']?->translatedFormat('d M Y') }}.
                    Konversi adalah pesanan sejak pencatatan dibagi jumlah dilihat.
                    Angka masa sebelumnya belum tercatat dan tidak dikarang.
                </p>
                @if ($restock)
                    <p class="mt-3 rounded-xl bg-lp-bg px-3.5 py-2.5 text-[13px] font-medium text-lp-deep">
                        Restock: {{ $restock['habis'] ? 'stok habis' : 'stok tinggal ' . $restock['stok'] }},
                        usul pesan {{ $restock['usul_qty'] }} pcs
                        @if ($restock['pemasok'])
                            ke {{ $restock['pemasok']->name }} (perkiraan Rp{{ number_format($restock['perkiraan_biaya'], 0, ',', '.') }}, kirim {{ $restock['pemasok']->lead_days }} hari).
                        @else
                            dan belum ada pemasok tercatat untuk produk ini.
                        @endif
                    </p>
                @endif
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="font-display text-sm font-semibold text-lp-deep">Riwayat harga dan stok</p>
                @if ($riwayat->isEmpty())
                    <p class="mt-2 text-sm text-slate-500">Belum ada perubahan tercatat. Perubahan harga jual, harga lantai, stok, saklar, kategori, dan arsip mulai dicatat dari sekarang.</p>
                @else
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($riwayat as $h)
                            <li class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 border-b border-slate-100 pb-2.5 text-sm last:border-0 last:pb-0">
                                <span>
                                    <strong class="font-semibold text-lp-ink">{{ $h->labelField() }}</strong>
                                    <span class="tnum text-slate-600">{{ $h->labelNilai($h->old_value) }} menjadi {{ $h->labelNilai($h->new_value) }}</span>
                                    <span class="text-xs text-slate-400">via {{ $h->source }}</span>
                                </span>
                                <span class="tnum text-xs text-slate-400">{{ $h->created_at?->translatedFormat('d M Y H:i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
