@php
    $aksiUtama = \App\Support\PesananPenjual::aksiUtama($o);
    $peringatanKartu = \App\Support\PesananPenjual::peringatan($o);
    $hematKartu = \App\Support\PesananPenjual::hemat($o);
    $indeksKartu = \App\Support\StatusPesanan::indeks($o->status);
    $persenKartu = $o->status === 'done' ? 100 : ($indeksKartu >= 0 ? (int) round($indeksKartu / 4 * 100) : 0);
@endphp
<article class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-100 transition hover:shadow-md sm:p-5">
    <div class="flex items-start gap-3">
        <input type="checkbox" name="ids[]" value="{{ $o->id }}" form="form-bulk-pesanan"
            class="pilih-pesanan mt-1.5 h-4 w-4 shrink-0 accent-blue-700" aria-label="Pilih pesanan #{{ $o->id }} untuk aksi massal">
        @if ($o->product?->image && \App\Support\MediaProduk::tampil($o->product->image))
            <img src="{{ $o->product->image }}" alt="{{ $o->product->name }}" class="h-12 w-12 shrink-0 rounded-2xl object-cover" loading="lazy">
        @else
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-lp-sky/20 font-display text-base font-bold text-lp-deep">{{ substr($o->product->name ?? 'P', 0, 1) }}</span>
        @endif
        <div class="min-w-0 flex-1">
            <div class="flex items-start justify-between gap-3">
                <p class="min-w-0 truncate font-semibold text-lp-ink">{{ $o->product->name ?? 'Produk' }}</p>
                <p class="tnum shrink-0 font-display text-base font-bold text-lp-ink">Rp{{ number_format($o->final_price, 0, ',', '.') }}</p>
            </div>
            <p class="mt-0.5 truncate text-[13px] text-slate-500">#{{ $o->id }} · {{ $o->buyer_name }} · {{ $o->qty }} pcs · umur {{ \App\Support\PesananPenjual::umur($o) }}</p>
            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap {{ \App\Support\StatusPesanan::warna($o->status) }}">{{ \App\Support\StatusPesanan::labelPesanan($o) }}</span>
                <span class="rounded-full bg-lp-bg px-2.5 py-1 text-[11px] font-medium whitespace-nowrap text-slate-500">{{ \App\Support\PesananPenjual::labelSumber($o) }}</span>
                @if ($o->payment_method)
                    <span class="rounded-full bg-lp-bg px-2.5 py-1 text-[11px] font-medium whitespace-nowrap text-slate-500">{{ \App\Support\PesananPenjual::labelMetode($o->payment_method) }}</span>
                @endif
                @if ($hematKartu > 0)
                    <span class="rounded-full bg-lp-green/20 px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap text-lp-deep">Hemat Rp{{ number_format($hematKartu, 0, ',', '.') }}</span>
                @endif
                @if ($o->seller_note)
                    <span class="rounded-full bg-lp-sky/20 px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap text-lp-deep">Ada catatan internal</span>
                @endif
            </div>
            @if ($peringatanKartu)
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ($peringatanKartu as $p)
                        <span class="rounded-full bg-lp-deep px-2.5 py-1 text-[11px] font-semibold text-white">Perlu perhatian: {{ $p['teks'] }}</span>
                    @endforeach
                </div>
            @endif
            <div class="mt-3 flex items-center gap-2" role="img" aria-label="Progres pesanan {{ $persenKartu }} persen, status {{ \App\Support\StatusPesanan::labelPesanan($o) }}">
                @include('partials.ikon-status-pesanan', [
                    'kode' => $o->status,
                    'keadaan' => $o->status === 'cancelled' ? 'batal' : ($o->status === 'done' ? 'selesai' : ($o->status === 'waiting_approval' ? 'mendatang' : 'aktif')),
                    'class' => 'h-7 w-7',
                ])
                <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-lp-sky/30">
                    <span class="block h-full rounded-full {{ $o->status === 'done' ? 'bg-lp-green' : ($o->status === 'cancelled' ? 'bg-slate-300' : 'bg-lp-primary') }}" style="width: {{ $persenKartu }}%"></span>
                </span>
                <span class="tnum text-[11px] font-bold text-slate-400">{{ $persenKartu }}%</span>
            </div>
        </div>
    </div>
    <div class="mt-4 flex items-center gap-2">
        @if ($o->status === 'waiting_approval')
            <a href="/persetujuan" class="btn-press flex-1 rounded-full bg-lp-primary px-4 py-2.5 text-center text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Putuskan di Antrean Persetujuan</a>
        @elseif ($aksiUtama)
            <form method="POST" action="/pesanan/{{ $o->id }}/status" class="flex-1">@csrf
                <input type="hidden" name="status" value="{{ $aksiUtama['status'] }}">
                <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">{{ $aksiUtama['label'] }}</button>
            </form>
        @else
            <button type="button" data-detail-pesanan="{{ $o->id }}" class="btn-press flex-1 rounded-full bg-lp-bg px-4 py-2.5 text-sm font-semibold text-lp-deep">Lihat detail</button>
        @endif
        <button type="button" data-detail-pesanan="{{ $o->id }}" title="Detail pesanan" aria-label="Detail pesanan #{{ $o->id }}"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 text-lp-deep transition hover:bg-lp-sky/15">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
        @if ($o->conversation_id)
            <a href="/kotak-masuk/{{ $o->conversation_id }}" title="Chat pembeli" aria-label="Chat pembeli pesanan #{{ $o->id }}"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 text-lp-deep transition hover:bg-lp-sky/15">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 01-8.5 8.5 8.5 8.5 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 018.5-8.5 8.38 8.38 0 013.8.9l.7.3a8.38 8.38 0 013 2.4 8.4 8.4 0 011 5.5z"/></svg>
            </a>
        @endif
        @if (! in_array($o->status, ['done', 'cancelled', 'waiting_approval'], true))
            <form method="POST" action="/pesanan/{{ $o->id }}/status" onsubmit="return confirm('Batalkan pesanan #{{ $o->id }}? Stok dan jumlah terjual dikembalikan.')">@csrf
                <input type="hidden" name="status" value="cancelled">
                <button title="Batalkan pesanan" aria-label="Batalkan pesanan #{{ $o->id }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:bg-lp-sky/15">
                    <svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </form>
        @endif
    </div>
</article>
