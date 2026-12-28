@extends('layouts.shop')
@section('content')
@php
    $tabStatus = [null => 'Semua', 'created' => 'Menunggu pembayaran', 'waiting_approval' => 'Menunggu persetujuan toko', 'paid' => 'Dibayar', 'packed' => 'Dikemas', 'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'];
    $grup = ['Hari ini' => collect(), 'Minggu ini' => collect(), 'Lebih lama' => collect()];
    foreach ($orders as $o) {
        $grup[$o->created_at->isToday() ? 'Hari ini' : ($o->created_at->gte(now()->subDays(7)) ? 'Minggu ini' : 'Lebih lama')]->push($o);
    }
    $alur = \App\Support\StatusPesanan::ALUR;
@endphp
<div class="mx-auto max-w-3xl">
<p class="font-display text-xl font-semibold text-lp-ink">Pesanan Saya</p>
<form method="GET" action="/toko/pesanan" class="mt-3">
    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <div class="flex w-full min-w-0 items-center gap-2">
        <label class="kotak-cari flex min-w-0 flex-1 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-2.5 shadow-sm shadow-slate-100 transition">
            <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/></svg>
            <input id="cari-pesanan" name="q" value="{{ $q ?? '' }}" aria-label="Cari produk, toko, atau nomor pesanan" placeholder="Cari produk, toko, nomor pesanan" class="min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-slate-400">
            @if (($q ?? '') !== '')<a href="/toko/pesanan?{{ http_build_query(array_filter(request()->except(['q','page']))) }}" aria-label="Hapus pencarian" class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-500"><svg class="lp-ikon-x lp-ikon-x-kecil" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></a>@endif
        </label>
        <button class="btn-press shrink-0 rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold whitespace-nowrap text-white hover:bg-lp-deep">Cari</button>
    </div>
    <div class="mt-2.5 flex gap-2">
        <select name="urut" onchange="this.form.submit()" class="min-w-0 flex-1 rounded-full border border-slate-200 bg-white px-3 py-2 text-[13px] font-medium text-slate-600">
            <option value="terbaru" @selected(($urut ?? 'terbaru') === 'terbaru')>Terbaru</option>
            <option value="terlama" @selected(($urut ?? '') === 'terlama')>Terlama</option>
            <option value="total" @selected(($urut ?? '') === 'total')>Total terbesar</option>
        </select>
        <select name="toko" onchange="this.form.submit()" class="min-w-0 flex-1 rounded-full border border-slate-200 bg-white px-3 py-2 text-[13px] font-medium text-slate-600">
            <option value="0">Semua toko</option>
            @foreach (($daftarToko ?? collect()) as $t)<option value="{{ $t->id }}" @selected(($tokoId ?? 0) === $t->id)>{{ $t->name }}</option>@endforeach
        </select>
    </div>
</form>
<div id="tab-status-pesanan" class="sticky top-[104px] z-10 -mx-1 mt-3 flex cursor-grab touch-pan-x snap-x gap-2 overflow-x-auto overscroll-x-contain scroll-smooth bg-lp-bg/95 px-1 py-2 backdrop-blur-md select-none [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden md:top-[68px]" aria-label="Tab status pesanan, geser kanan kiri">
    @foreach ($tabStatus as $kunci => $label)
        <a href="/toko/pesanan?{{ http_build_query(array_filter(array_merge(request()->except(['status','page']), $kunci ? ['status' => $kunci] : []))) }}" data-tab-aktif="{{ ($status ?? null) === $kunci ? '1' : '0' }}" draggable="false" class="tnum shrink-0 snap-start rounded-full border px-3.5 py-1.5 text-xs font-semibold {{ ($status ?? null) === $kunci ? 'border-lp-primary bg-lp-primary text-white shadow-sm shadow-blue-600/20' : 'border-slate-200 bg-white text-slate-600' }}">{{ $label }} <span class="{{ ($status ?? null) === $kunci ? 'text-white/80' : 'text-slate-400' }}">{{ $kunci ? ($hitungStatus[$kunci] ?? 0) : ($totalSemua ?? 0) }}</span></a>
    @endforeach
</div>
<script>
(function(){
var el=document.getElementById('tab-status-pesanan');if(!el)return;
var aktif=el.querySelector('[data-tab-aktif="1"]');
if(aktif)requestAnimationFrame(function(){aktif.scrollIntoView({behavior:'auto',inline:'center',block:'nearest'})});
var turun=false,mulaiX=0,mulaiScroll=0,bergerak=false;
el.addEventListener('pointerdown',function(e){if(e.pointerType!=='mouse')return;turun=true;bergerak=false;mulaiX=e.clientX;mulaiScroll=el.scrollLeft;el.style.cursor='grabbing';el.setPointerCapture(e.pointerId)});
el.addEventListener('pointermove',function(e){if(!turun)return;var dx=e.clientX-mulaiX;if(Math.abs(dx)>4)bergerak=true;el.scrollLeft=mulaiScroll-dx});
function lepas(){turun=false;el.style.cursor='grab';setTimeout(function(){bergerak=false},0)}
el.addEventListener('pointerup',lepas);el.addEventListener('pointercancel',lepas);
el.addEventListener('click',function(e){if(bergerak){e.preventDefault();e.stopPropagation()}},true);
el.addEventListener('dragstart',function(e){e.preventDefault()});
})();
</script>
@foreach ($grup as $judulGrup => $daftar)
    @if ($daftar->isNotEmpty())
    <p class="font-display mt-5 text-sm font-semibold text-lp-ink">{{ $judulGrup }}</p>
    <div class="mt-2.5 space-y-3">
    @foreach ($daftar as $o)
        @php
            $idx = \App\Support\StatusPesanan::indeks($o->status);
            $berikut = $alur[$idx + 1] ?? null;
            $hemat = max(0, (($o->product->price ?? 0) * $o->qty) - $o->final_price);
            $sisaDeal = $o->status === 'created' && ! $o->deal_checkout_at && $o->deal_expires_at && $o->deal_expires_at->isFuture()
                ? now()->diff($o->deal_expires_at) : null;
        @endphp
        <div class="rounded-3xl border border-slate-200/80 bg-white p-4 text-sm shadow-sm shadow-slate-100">
            <div class="flex items-center gap-2">
                @if ($o->store)
                    @include('partials.avatar-toko', ['toko' => $o->store, 'class' => 'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-lp-sidebar text-[11px] font-bold text-lp-sky'])
                    <span class="min-w-0 flex-1 truncate font-semibold text-lp-ink">{{ $o->store->name }} <span class="font-normal text-slate-400">· {{ $o->store->city }}</span></span>
                @endif
                <span class="lp-meta-pesanan {{ $o->status === 'done' ? 'selesai' : '' }}"><span class="tnum lp-meta-pesanan-id">#{{ $o->id }}</span><span class="lp-meta-pesanan-status {{ \App\Support\StatusPesanan::warna($o->status) }}">{{ \App\Support\StatusPesanan::labelPesanan($o) }}</span></span>
            </div>
            <div class="mt-3 flex items-center gap-3">
                @if ($o->product && $o->product->image && \App\Support\MediaProduk::tampil($o->product->image))
                    <img src="{{ $o->product->image }}" alt="{{ $o->product->name }}" class="h-14 w-14 shrink-0 rounded-2xl object-cover">
                @else
                    <div class="lp-thumb-inisial flex h-14 w-14 shrink-0 items-center justify-center text-lg font-bold">{{ substr($o->product->name ?? 'P', 0, 1) }}</div>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="line-clamp-2 leading-snug text-slate-800">{{ $o->product->name ?? 'Produk' }}</p>
                    <p class="tnum mt-0.5 text-[11px] text-slate-400">{{ $o->qty }} pcs · {{ $o->created_at->translatedFormat('d M Y H:i') }}</p>
                    @if ($hemat > 0 && $o->status !== 'done')<p class="tnum mt-1 inline-block rounded-full lp-hemat-nego px-2.5 py-1 text-[11px] font-bold">Hemat nego Rp{{ number_format($hemat, 0, ',', '.') }}</p>@endif
                    @if ($sisaDeal)<p class="tnum mt-1 text-[11px] font-semibold text-lp-deep">Harga deal sisa {{ $sisaDeal->h > 0 ? $sisaDeal->h . ' jam ' : '' }}{{ $sisaDeal->i }} menit</p>@endif
                </div>
            </div>
            @if ($o->status === 'done')
                <div class="lp-selesai-banner" role="img" aria-label="Pesanan selesai{{ $hemat > 0 ? ', hemat nego Rp' . number_format($hemat, 0, ',', '.') : '' }}">
                    <span class="lp-selesai-ikon">@include('partials.ikon-status-pesanan', ['kode' => 'done', 'keadaan' => 'selesai', 'class' => 'h-9 w-9'])</span>
                    <span class="lp-selesai-teks">
                        <b>Pesanan selesai</b>
                        <small>{{ $o->updated_at->translatedFormat('d M Y') }} · {{ $o->updated_at->format('H.i') }} WIB</small>
                    </span>
                    @if ($hemat > 0)
                    <span class="lp-selesai-hemat tnum">
                        <b>Hemat nego Rp{{ number_format($hemat, 0, ',', '.') }}</b>
                        <small>dari harga katalog Rp{{ number_format(($o->product->price ?? 0) * $o->qty, 0, ',', '.') }}</small>
                    </span>
                    @endif
                </div>
            @elseif ($o->status !== 'cancelled')
                @php $persenProgres = max(8, ($idx + 1) * 20); @endphp
                <div class="lp-progres-pesanan" role="img" aria-label="Progres pesanan {{ $persenProgres }} persen, {{ $o->status === 'done' ? 'Pesanan selesai' : 'Berikutnya ' . ($berikut ? \App\Support\StatusPesanan::label($berikut) : 'Selesai') }}">
                    <span class="lp-progres-pesanan-ikon">@include('partials.ikon-status-pesanan', [
                        'kode' => $o->status,
                        'keadaan' => $o->status === 'done' ? 'selesai' : ($o->status === 'waiting_approval' ? 'mendatang' : 'aktif'),
                        'class' => 'h-8 w-8',
                    ])</span>
                    <div class="lp-progres-pesanan-isi">
                        <div class="lp-progres-pesanan-rel"><div class="lp-progres-pesanan-isi-bar {{ $o->status === 'done' ? 'selesai' : '' }}" style="width: {{ $persenProgres }}%"></div></div>
                        <p class="lp-progres-pesanan-label"><span>{{ $o->status === 'done' ? 'Pesanan selesai' : 'Berikutnya: ' . ($berikut ? \App\Support\StatusPesanan::label($berikut) : 'Selesai') }}</span><span class="persen tnum {{ $o->status === 'done' ? 'selesai' : '' }}">{{ $persenProgres }}%</span></p>
                    </div>
                </div>
            @endif
            <div class="lp-aksi-pesanan-baris mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                <div class="leading-tight">
                    <p class="text-[11px] text-slate-400">Total belanja</p>
                    <p class="tnum font-display text-base font-bold text-lp-ink">Rp{{ number_format($o->final_price, 0, ',', '.') }}</p>
                </div>
                <span class="lp-aksi-pesanan-grup ml-auto flex gap-2">
                <a href="/toko/pesanan/{{ $o->id }}" class="btn-press lp-aksi-pesanan lp-aksi-detail"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>Detail</a>
                @if ($o->status === 'created' && ! $o->deal_checkout_at && ! (auth()->user()?->pemilikToko($o->store_id) ?? false))
                    <form method="POST" action="/toko/pesanan/{{ $o->id }}/batal" onsubmit="return confirm('Batalkan pesanan ini? Stok akan kembali.')">@csrf
                        <button class="btn-press lp-aksi-pesanan lp-aksi-detail">Batalkan</button></form>
                    <a href="/toko/pesanan/{{ $o->id }}/checkout" class="btn-press lp-aksi-pesanan lp-aksi-beli">Bayar Sekarang</a>
                @elseif (in_array($o->status, ['paid', 'packed', 'shipped'], true))
                    <a href="/toko/pesanan/{{ $o->id }}" class="btn-press lp-aksi-pesanan lp-aksi-beli">Lacak</a>
                @elseif ($o->status === 'done' && ! (auth()->user()?->pemilikToko($o->store_id) ?? false))
                    <a href="/toko/pesanan/{{ $o->id }}" class="btn-press lp-aksi-pesanan lp-aksi-ulasan"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.6l2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.4l-5.8 3.1 1.1-6.5L2.6 9.4l6.5-.9z"/></svg>Beri ulasan</a>
                    @if ($o->product && $o->product->stock > 0)
                    <form method="POST" action="/toko/keranjang/{{ $o->product->id }}" data-keranjang>@csrf
                        <button class="btn-press lp-aksi-pesanan lp-aksi-beli lp-beli-lagi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 3h2l2.4 12.2a1.5 1.5 0 0 0 1.5 1.2h7.9a1.5 1.5 0 0 0 1.5-1.2L20 7H6"/></svg>Beli lagi</button></form>
                    @endif
                @elseif ($o->status === 'cancelled' && $o->product && $o->product->stock > 0 && ! (auth()->user()?->pemilikToko($o->store_id) ?? false))
                    <form method="POST" action="/toko/keranjang/{{ $o->product->id }}" data-keranjang>@csrf
                        <button class="btn-press lp-aksi-pesanan lp-aksi-beli lp-beli-lagi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 3h2l2.4 12.2a1.5 1.5 0 0 0 1.5 1.2h7.9a1.5 1.5 0 0 0 1.5-1.2L20 7H6"/></svg>Beli lagi</button></form>
                @endif
                </span>
            </div>
        </div>
    @endforeach
    </div>
    @endif
@endforeach
@if (collect($grup)->flatten(1)->isEmpty())
    <div class="mt-4 rounded-3xl border border-slate-200/80 bg-white px-4 py-10 text-center shadow-sm shadow-slate-100">
        <svg class="mx-auto h-14 w-14 text-lp-sky" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8"/></svg>
        <p class="font-display mt-3 font-semibold text-lp-ink">Belum ada pesanan di sini</p>
        <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Tidak ada pesanan yang cocok dengan saringan ini. Coba ganti kata cari atau statusnya, atau mulai belanja dan tawar ke agen toko.</p>
        <a href="/" class="btn-press mt-4 inline-block rounded-full bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-lp-deep">Mulai belanja</a>
    </div>
@endif
</div>
@endsection
