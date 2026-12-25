@php
    $alamatDetail = \App\Support\PesananPenjual::alamat($o);
    $peringatanDetail = \App\Support\PesananPenjual::peringatan($o);
    $hematDetail = \App\Support\PesananPenjual::hemat($o);
    $hargaNormal = $o->product ? (int) $o->product->price * (int) $o->qty : (int) $o->final_price;
    $aksiDetail = \App\Support\PesananPenjual::aksiUtama($o);
    $riwayatNegoData = $o->riwayatNegoData ?? ['saringNego' => ['q' => '', 'status' => 'semua', 'urut' => 'terbaru', 'halaman' => 1], 'riwayatNego' => null];
@endphp
<div class="space-y-5">
    <div>@include('partials.tombol-kembali', ['href' => '/pesanan', 'label' => 'Pesanan'])</div>
    <div>
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Pesanan #{{ $o->id }}</p>
                <h2 class="font-display mt-1 truncate text-xl font-bold text-lp-ink">{{ $o->product->name ?? 'Produk' }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $o->qty }} pcs · {{ $o->buyer_name }} · {{ $o->created_at->translatedFormat('d M Y H:i') }} · umur {{ \App\Support\PesananPenjual::umur($o) }}</p>
            </div>
            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold whitespace-nowrap {{ \App\Support\StatusPesanan::warna($o->status) }}">{{ \App\Support\StatusPesanan::labelPesanan($o) }}</span>
        </div>
        @include('partials.linimasa-pesanan', ['order' => $o])
        @if ($peringatanDetail)
            <div class="mt-3 space-y-1.5">
                @foreach ($peringatanDetail as $p)
                    <p class="rounded-2xl bg-lp-deep px-3.5 py-2.5 text-[13px] font-medium text-white">Perlu perhatian: {{ $p['teks'] }}.</p>
                @endforeach
            </div>
        @endif
        @if ($o->status === 'waiting_approval')
            <a href="/persetujuan" class="btn-press mt-4 block rounded-full bg-lp-primary px-4 py-2.5 text-center text-sm font-semibold text-white">Putuskan di Antrean Persetujuan</a>
        @elseif ($aksiDetail)
            <form method="POST" action="/pesanan/{{ $o->id }}/status" class="mt-4">@csrf
                <input type="hidden" name="status" value="{{ $aksiDetail['status'] }}">
                <button class="btn-press w-full rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep">{{ $aksiDetail['label'] }}</button>
            </form>
        @endif
    </div>

    <section class="rounded-3xl border border-slate-200/80 bg-white p-4">
        <h3 class="font-display text-sm font-bold text-lp-ink">Alamat kirim</h3>
        @if ($alamatDetail['teks'])
            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $o->buyer_name }}<br>{{ $alamatDetail['teks'] }}</p>
        @else
            <p class="mt-2 text-sm text-slate-500">Alamat belum tercatat untuk pesanan ini.</p>
        @endif
        <p class="mt-2 text-xs text-slate-400">{{ $alamatDetail['asal'] }}.@if ($alamatDetail['telepon']) Telepon pembeli {{ $alamatDetail['telepon'] }}.@endif</p>
    </section>

    <section class="rounded-3xl border border-slate-200/80 bg-white p-4">
        <h3 class="font-display text-sm font-bold text-lp-ink">Pembayaran</h3>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Harga normal {{ $o->qty }} pcs</dt><dd class="tnum font-medium text-lp-ink">Rp{{ number_format($hargaNormal, 0, ',', '.') }}</dd></div>
            @if ($hematDetail > 0)
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Hemat dari nego dan kupon</dt><dd class="tnum font-semibold text-lp-deep">-Rp{{ number_format($hematDetail, 0, ',', '.') }}</dd></div>
            @endif
            @if ($o->kupon_kode)
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Kupon {{ $o->kupon_kode }}</dt><dd class="tnum font-medium text-lp-ink">-Rp{{ number_format((int) $o->diskon_kupon, 0, ',', '.') }}</dd></div>
            @endif
            <div class="flex justify-between gap-4 border-t border-slate-100 pt-2"><dt class="font-semibold text-lp-ink">Total dibayar pembeli</dt><dd class="tnum font-display font-bold text-lp-ink">Rp{{ number_format($o->final_price, 0, ',', '.') }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Metode</dt><dd class="font-medium text-lp-ink">{{ \App\Support\PesananPenjual::labelMetode($o->payment_method) }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Sumber pesanan</dt><dd class="font-medium text-lp-ink">{{ \App\Support\PesananPenjual::labelSumber($o) }}</dd></div>
            @if ($o->deal_expires_at)
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Batas checkout deal</dt><dd class="font-medium text-lp-ink">{{ $o->deal_expires_at->translatedFormat('d M Y H:i') }}</dd></div>
            @endif
        </dl>
        @if ($o->payment_method === 'qris_manual')
            <p class="mt-3 text-xs leading-relaxed text-slate-400">QRIS manual: uang masuk langsung ke QRIS tokomu, kamu memverifikasi bukti bayar pembeli di bawah ini.</p>
        @elseif ($o->payment_method === 'cod')
            <p class="mt-3 text-xs leading-relaxed text-slate-400">COD: pembeli membayar di tempat saat barang tiba.</p>
        @else
            <p class="mt-3 text-xs leading-relaxed text-slate-400">Metode pembayaran ini masih simulasi demo, belum ada transaksi uang sungguhan.</p>
        @endif
    </section>

    @include('pesanan._pembayaran-pengiriman')

    <section class="rounded-3xl border border-slate-200/80 bg-white p-4">
        <h3 class="font-display text-sm font-bold text-lp-ink">Catatan internal penjual</h3>
        <p class="mt-1 text-xs text-slate-400">Hanya terlihat penjual, tidak pernah dibuka ke pembeli.</p>
        <form method="POST" action="/pesanan/{{ $o->id }}/catatan" class="mt-3">@csrf
            <textarea name="seller_note" rows="3" maxlength="1000" placeholder="Contoh: pembeli minta dibungkus kado, cek stok gudang dulu."
                class="w-full rounded-2xl border border-slate-200 bg-lp-bg px-3.5 py-2.5 text-sm text-lp-ink outline-none focus:border-lp-primary">{{ $o->seller_note }}</textarea>
            <button class="btn-press mt-2 rounded-full bg-lp-deep px-4 py-2 text-sm font-semibold text-white">Simpan catatan</button>
        </form>
    </section>

    <section class="rounded-3xl border border-slate-200/80 bg-white p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                @include('partials.tombol-kembali', ['href' => '/pesanan', 'label' => 'Pesanan'])
                <h3 class="font-display text-sm font-bold text-lp-ink">Riwayat nego dan chat</h3>
            </div>
            @if ($o->conversation_id)
                <a href="/kotak-masuk/{{ $o->conversation_id }}" class="shrink-0 text-xs font-semibold text-lp-deep hover:underline">Buka chat penuh</a>
            @endif
        </div>
        @include('partials.catatan-terkait', ['jenis' => 'pesanan', 'targetId' => $o->id, 'storeId' => $o->store_id])
        @if ($o->conversation_id)
            <p class="mt-1 text-xs text-slate-400">
                @if ($o->conversation->status === 'human')
                    Chat sedang kamu ambil alih, Agen AI berhenti membalas otomatis.
                @elseif ($o->conversation->status === 'waiting_human')
                    Chat menunggu keputusanmu di Antrean Persetujuan.
                @else
                    Chat dilayani Agen AI di dalam pagar pemilik.
                @endif
            </p>
            @include('pesanan._riwayat-chat', $riwayatNegoData)
            @if ($o->conversation->status !== 'human')
                <form method="POST" action="/kotak-masuk/{{ $o->conversation_id }}/ambil-alih" class="mt-3">@csrf
                    <button class="btn-press w-full rounded-full border border-lp-primary px-4 py-2.5 text-sm font-semibold text-lp-deep">Ambil alih chat dari Agen AI</button>
                </form>
            @else
                <form method="POST" action="/kotak-masuk/{{ $o->conversation_id }}/kembalikan" class="mt-3">@csrf
                    <button class="btn-press w-full rounded-full border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600">Serahkan chat kembali ke Agen AI</button>
                </form>
            @endif
        @else
            <p class="mt-2 text-sm text-slate-500">Pesanan checkout langsung, tidak ada riwayat nego atau chat untuk pesanan ini.</p>
        @endif
    </section>
</div>
