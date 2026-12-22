@php
    $alur = \App\Support\StatusPesanan::ALUR;
    $labelLangkah = ['created' => 'Menunggu bayar', 'paid' => 'Dibayar', 'packed' => 'Dikemas', 'shipped' => 'Dikirim', 'done' => 'Selesai'];
    $indeks = \App\Support\StatusPesanan::indeks($o->status);
    $persen = $o->status === 'done' ? 100 : ($indeks >= 0 ? (int) round($indeks / (count($alur) - 1) * 100) : 0);
    $keteranganPenjual = match ($o->status) {
        'waiting_approval' => 'Deal dari agen menunggu keputusanmu di Antrean Persetujuan.',
        'created' => 'Pesanan masuk, menunggu pembayaran pembeli sebelum diproses.',
        'paid' => 'Pembayaran diterima. Pesanan sedang diproses, siapkan pengemasannya.',
        'packed' => 'Pesanan sedang dikemas. Tandai Dikirim sesudah diserahkan ke kurir.',
        'shipped' => 'Pesanan sedang dikirim ke alamat pembeli.',
        'done' => 'Pesanan selesai diterima pembeli.',
        'cancelled' => 'Pesanan dibatalkan dan stok sudah dikembalikan.',
        default => 'Pesanan sedang diproses.',
    };
    $berikut = $indeks >= 0 ? ($alur[$indeks + 1] ?? null) : null;
    $labelAksi = ['paid' => 'Tandai Dibayar', 'packed' => 'Mulai Kemas', 'shipped' => 'Tandai Dikirim', 'done' => 'Tandai Selesai'];
@endphp
<article class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm shadow-slate-100">
    <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-lp-sky/15">
            @include('partials.logo', ['class' => 'h-7 w-7'])
        </span>
        <span class="min-w-0 flex-1 leading-tight">
            <span class="font-display block text-sm font-semibold whitespace-nowrap text-lp-ink">Status Pesanan</span>
            <span class="tnum block text-xs text-slate-400">Order ID #{{ $o->id }} · {{ $o->created_at->translatedFormat('d M Y H:i') }}</span>
        </span>
        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap sm:text-xs {{ \App\Support\StatusPesanan::warna($o->status) }}">{{ \App\Support\StatusPesanan::labelPesanan($o) }}</span>
    </div>
    <div class="px-4 py-4 sm:px-5">
        <div class="flex items-center gap-3">
            @if ($o->product?->image && \App\Support\MediaProduk::tampil($o->product->image))
                <img src="{{ $o->product->image }}" alt="{{ $o->product->name }}" class="h-14 w-14 shrink-0 rounded-2xl object-cover" loading="lazy">
            @else
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-lp-sky/20 font-display text-lg font-bold text-lp-deep">{{ substr($o->product->name ?? 'P', 0, 1) }}</span>
            @endif
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block truncate font-semibold text-lp-ink">{{ $o->product->name ?? 'Produk' }}</span>
                <span class="mt-0.5 block text-[13px] text-slate-500">{{ $o->qty }} pcs · pembeli {{ $o->buyer_name }}</span>
                <span class="mt-0.5 block text-[11px] font-medium text-slate-400">{{ $o->source === 'agent' ? 'Pesanan oleh agen AI toko' : ($o->conversation_id ? 'Pesanan sesudah persetujuanmu' : 'Checkout langsung pembeli') }}</span>
            </span>
            <span class="shrink-0 text-right leading-tight">
                <span class="block text-[11px] text-slate-400">Total</span>
                <span class="tnum font-display block text-base font-bold text-lp-ink">Rp{{ number_format($o->final_price, 0, ',', '.') }}</span>
            </span>
        </div>

        <div class="mt-5" role="img" aria-label="Linimasa status pesanan, progres pesanan {{ $persen }} persen, status {{ \App\Support\StatusPesanan::labelPesanan($o) }}">
            <div class="relative mx-2">
                <span class="absolute top-[17px] right-[10%] left-[10%] h-1 rounded-full bg-lp-sky/40"></span>
                <span class="absolute top-[17px] left-[10%] h-1 rounded-full {{ $o->status === 'cancelled' ? 'bg-slate-300' : 'bg-lp-primary' }}" style="width: {{ $persen * 0.8 }}%"></span>
                <ol class="relative flex justify-between">
                    @foreach ($alur as $i => $langkah)
                        <li class="flex flex-1 flex-col items-center text-center">
                            @include('partials.ikon-status-pesanan', [
                                'kode' => $langkah,
                                'keadaan' => $o->status === 'cancelled' ? 'batal' : ($o->status === 'done' && $i === 4 ? 'selesai' : ($indeks > $i || $o->status === 'done' ? 'lewat' : ($indeks === $i ? 'aktif' : 'mendatang'))),
                                'class' => 'h-9 w-9 rounded-full ring-4 ' . ($indeks === $i && $o->status !== 'done' ? 'ring-lp-sky/50' : 'ring-white'),
                            ])
                            <span class="mt-1.5 text-[10px] leading-tight {{ $indeks === $i ? 'font-bold text-lp-deep' : 'font-medium text-slate-400' }}">{{ $labelLangkah[$langkah] }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="mt-3 flex items-center gap-3">
                <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                    <span class="block h-full rounded-full {{ $o->status === 'done' ? 'bg-lp-green' : ($o->status === 'cancelled' ? 'bg-slate-300' : 'bg-lp-primary') }}" style="width: {{ $persen }}%"></span>
                </span>
                <span class="tnum shrink-0 text-xs font-bold text-lp-deep">{{ $persen }}%</span>
            </div>
        </div>
        <p class="mt-3 rounded-2xl bg-lp-sky/10 px-3.5 py-2.5 text-[13px] leading-relaxed text-slate-600">{{ $keteranganPenjual }}</p>

        @if ($aksi ?? true)
            @if ($o->status === 'waiting_approval')
                <a href="/persetujuan" class="btn-press mt-3 block rounded-full bg-lp-primary px-4 py-2.5 text-center text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">Putuskan di Antrean Persetujuan</a>
            @elseif (! in_array($o->status, ['done', 'cancelled'], true))
                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($berikut)
                        <form method="POST" action="/pesanan/{{ $o->id }}/status" class="flex-1">@csrf
                            <input type="hidden" name="status" value="{{ $berikut }}">
                            <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">{{ $labelAksi[$berikut] ?? 'Majukan status' }}</button>
                        </form>
                    @endif
                    <form method="POST" action="/pesanan/{{ $o->id }}/status" onsubmit="return confirm('Batalkan pesanan ini? Stok dikembalikan.')">@csrf
                        <input type="hidden" name="status" value="cancelled">
                        <button class="btn-press rounded-full border border-slate-300 px-4 py-2.5 text-sm font-semibold whitespace-nowrap text-slate-600">Batalkan</button>
                    </form>
                </div>
            @endif
        @else
            <a href="/pesanan" class="mt-3 block text-center text-xs font-semibold text-lp-deep">Kelola di menu Pesanan ›</a>
        @endif
    </div>
</article>
