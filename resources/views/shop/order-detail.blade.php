@extends('layouts.shop')
@section('content')
@include('partials.tombol-kembali', ['href' => '/toko/pesanan', 'label' => 'Pesanan Saya'])
<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5 md:p-6">
    <div class="flex items-center justify-between gap-3">
        <p class="font-display text-lg font-bold text-lp-ink">{{ \App\Support\StatusPesanan::labelPesanan($o) }}</p>
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ \App\Support\StatusPesanan::warna($o->status) }}">Pesanan #{{ $o->id }}</span>
    </div>
    <p class="tnum mt-1 text-sm text-slate-500">Tanggal pembelian {{ $o->created_at->translatedFormat('d M Y H:i') }}</p>
    @if (\App\Support\StatusPesanan::keterangan($o))
        <p class="mt-2 rounded-xl bg-lp-sky/15 px-3 py-2 text-xs font-medium text-lp-deep">{{ \App\Support\StatusPesanan::keterangan($o) }}@if ($o->status === 'created' && ! $o->deal_checkout_at && $o->deal_expires_at) Harga deal berlaku sampai {{ $o->deal_expires_at->translatedFormat('d M Y H:i') }}.@endif</p>
    @endif
    @include('partials.linimasa-pesanan', ['order' => $o])
</div>

<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <div class="flex items-center justify-between gap-3">
        <p class="font-display font-bold text-lp-ink">Detail produk</p>
        @if ($o->store)
            <a href="/toko/{{ $o->store->slug }}" class="flex min-w-0 items-center gap-2 text-sm font-semibold text-lp-deep">
                @include('partials.avatar-toko', ['toko' => $o->store, 'class' => 'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-lp-sidebar text-xs font-bold text-lp-sky'])
                <span class="truncate">{{ $o->store->name }}</span>
            </a>
        @endif
    </div>
    <div class="mt-3 flex items-center gap-4">
        @if ($o->product && $o->product->image && \App\Support\MediaProduk::tampil($o->product->image))
            <img src="{{ $o->product->image }}" alt="{{ $o->product->name }}" style="width:88px;height:88px" class="shrink-0 rounded-2xl object-cover">
        @else
            <div style="width:88px;height:88px" class="flex shrink-0 items-center justify-center rounded-2xl bg-lp-bg text-2xl font-bold text-lp-deep">{{ substr($o->product->name ?? 'P', 0, 1) }}</div>
        @endif
        <div class="min-w-0">
            <p class="font-semibold leading-snug text-slate-800">{{ $o->product->name ?? 'Produk' }}</p>
            <p class="mt-1 flex flex-wrap gap-1.5 text-[11px] font-semibold">
                <span class="rounded-full border border-lp-sky px-2 py-0.5 text-lp-deep">{{ $o->product && $o->product->negotiable ? 'Bisa nego ke agen' : 'Harga pas' }}</span>
                <span class="rounded-full border border-lp-sky px-2 py-0.5 text-lp-deep">Dikirim dari {{ $o->store->city ?? '-' }}</span>
            </p>
            <p class="tnum mt-1.5 text-sm text-slate-600">{{ $o->qty }} x Rp{{ number_format($o->qty > 0 ? intdiv($o->final_price, $o->qty) : $o->final_price, 0, ',', '.') }}</p>
        </div>
    </div>
    @if ($o->product && $o->product->description)
        <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $o->product->description }}</p>
    @endif
</div>

<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <p class="font-display font-bold text-lp-ink">Info pengiriman</p>
    <dl class="mt-3 space-y-2 text-sm">
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Pengiriman</dt><dd class="text-right font-medium text-slate-800">Standar dari {{ $o->store->city ?? '-' }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Sumber pesanan</dt><dd class="text-right font-medium text-slate-800">{{ $o->source === 'agent' ? 'Agen AI sesudah nego' : ($o->conversation_id ? 'Persetujuan pemilik' : 'Checkout langsung') }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Pembeli</dt><dd class="text-right font-medium text-slate-800">{{ $o->buyer_name }}</dd></div>
    </dl>
</div>

<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <p class="flex items-center gap-2 font-display font-bold text-lp-ink">@include('partials.ikon-pengaturan', ['nama' => 'bantuan', 'class' => 'h-8 w-8'])Bantuan</p>
    <div class="mt-2 divide-y divide-slate-100 text-sm">
        @if ($o->product)<a href="/toko/produk/{{ $o->product->id }}" class="flex items-center justify-between py-3 font-medium text-slate-700">Lihat halaman produk <span class="text-slate-400">›</span></a>@endif
        <a href="/toko/asisten" class="flex items-center justify-between py-3 font-medium text-slate-700">Tanya Asisten Belanja <span class="text-slate-400">›</span></a>
        @if (! (auth()->user()?->pemilikToko($o->store_id) ?? false))
        <form method="POST" action="/toko/pesanan/{{ $o->id }}/chat-penjual">@csrf
            <button class="flex w-full items-center justify-between py-3 text-left font-medium text-slate-700">Chat penjual untuk komplain <span class="text-slate-400">›</span></button></form>
        <p class="pb-3 text-[11px] text-slate-400">Chat penjual langsung ke pemilik toko, terpisah dari chat agen nego.</p>
        @endif
        <a href="/toko/pesanan/{{ $o->id }}/invoice" class="flex items-center justify-between py-3 font-medium text-slate-700">Unduh invoice PDF <span class="text-slate-400">›</span></a>
        <a href="/cara-pakai" class="flex items-center justify-between py-3 font-medium text-slate-700">Cara pakai LapakPilot <span class="text-slate-400">›</span></a>
    </div>
</div>

<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <p class="font-display font-bold text-lp-ink">Rincian pembayaran</p>
    <dl class="mt-3 space-y-2 text-sm">
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Subtotal harga produk</dt><dd class="tnum font-medium text-slate-800">Rp{{ number_format($o->final_price + ($o->diskon_kupon ?? 0), 0, ',', '.') }}</dd></div>
        @if (($o->diskon_kupon ?? 0) > 0)
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Diskon kupon {{ $o->kupon_kode }}</dt><dd class="tnum font-medium text-lp-deep">minus Rp{{ number_format($o->diskon_kupon, 0, ',', '.') }}</dd></div>
        @endif
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Total ongkos kirim</dt><dd class="tnum font-medium text-slate-800">{{ ($o->shipping_fee ?? 0) > 0 || $o->payment_total !== null ? 'Rp' . number_format($o->shipping_fee ?? 0, 0, ',', '.') : 'Dihitung saat checkout' }}</dd></div>
        @if ($o->payment_unique_code)
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Kode unik QRIS</dt><dd class="tnum font-medium text-slate-800">{{ $o->payment_unique_code }}</dd></div>
        @endif
    </dl>
    @include('partials.rincian-ongkir')
    <dl class="mt-3 space-y-2 text-sm">
        <div class="flex justify-between gap-4 border-t border-slate-100 pt-3 text-base"><dt class="font-bold text-lp-ink">Total belanja</dt><dd class="tnum font-display font-bold text-lp-ink">Rp{{ number_format(\App\Support\PembayaranQris::totalBayar($o), 0, ',', '.') }}</dd></div>
    </dl>
    @if ($o->payment_method === 'qris_manual')
        <p class="mt-2 text-xs text-slate-400">QRIS manual toko: uang masuk langsung ke QRIS penjual dan bukti bayar diverifikasi penjual, tanpa payment gateway.</p>
    @elseif ($o->payment_method === 'cod')
        <p class="mt-2 text-xs text-slate-400">Bayar di tempat saat barang tiba.</p>
    @else
        <p class="mt-2 text-xs text-slate-400">Pembayaran metode ini masih simulasi demo, belum ada transaksi uang sungguhan.</p>
    @endif
</div>

@include('shop._pembayaran-pengiriman')


@if (session('sukses'))<p class="mt-4 rounded-2xl bg-lp-positif/10 px-4 py-3 text-sm font-semibold text-lp-positif">{{ session('sukses') }}</p>@endif

@php $hargaKatalog = ($o->product->price ?? 0) * $o->qty; $hemat = max(0, $hargaKatalog - $o->final_price); @endphp
@if ($hemat > 0)
<div class="mt-4 rounded-3xl border border-lp-sky bg-lp-bg p-5">
    <p class="font-display font-bold text-lp-ink">Kamu hemat Rp{{ number_format($hemat, 0, ',', '.') }} dari nego</p>
    <p class="tnum mt-1 text-sm text-slate-600">Harga katalog <s>Rp{{ number_format($hargaKatalog, 0, ',', '.') }}</s>, harga final Rp{{ number_format($o->final_price, 0, ',', '.') }}.</p>
</div>
@endif

<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <p class="font-display font-bold text-lp-ink">Lacak pengiriman</p>
        <span class="rounded-full bg-lp-sky/20 px-2.5 py-1 text-[11px] font-bold text-lp-deep">Perkiraan, bukan data kurir</span>
    </div>
    <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $lacak['label'] }}</p>
    <p class="tnum mt-2 text-sm font-semibold text-lp-deep">Estimasi tiba {{ $lacak['etaAwal']->translatedFormat('d M Y') }} sampai {{ $lacak['etaAkhir']->translatedFormat('d M Y') }}</p>
    <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $lacak['progres'] }}" aria-valuemin="0" aria-valuemax="100"><div class="h-full rounded-full bg-lp-primary" style="width:{{ $lacak['progres'] }}%"></div></div>
    <ol class="mt-4 space-y-0 text-sm">
        @foreach ($lacak['events'] as $ev)
        <li class="relative flex gap-3 pb-4 last:pb-0">
            <span class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $ev['selesai'] ? 'bg-lp-deep text-white' : ($ev['aktif'] ? 'bg-lp-primary text-white ring-4 ring-lp-sky/30' : 'bg-slate-100 text-slate-400') }}">{{ $ev['selesai'] ? '✓' : '·' }}</span>
            <span class="min-w-0 flex-1">
                <span class="block {{ $ev['aktif'] || $ev['selesai'] ? 'font-semibold text-slate-800' : 'text-slate-400' }}">{{ $ev['judul'] }}</span>
                <span class="block text-xs text-slate-500">{{ $ev['isi'] }}</span>
            </span>
            <span class="tnum shrink-0 text-right text-[11px] text-slate-400">
                @if ($ev['waktu']){{ $ev['waktu']->translatedFormat('d M H:i') }}
                @elseif ($ev['perkiraan'])perkiraan {{ $ev['perkiraan']->translatedFormat('d M') }}@endif
            </span>
        </li>
        @endforeach
    </ol>
</div>

@if ($o->conversation && $o->conversation->messages->isNotEmpty())
<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <p class="font-display font-bold text-lp-ink">Riwayat nego</p>
    <div class="mt-3 space-y-2 text-sm">
        @foreach ($o->conversation->messages->take(-8) as $m)
            <p class="{{ $m->sender === 'buyer' ? 'text-right' : '' }}"><span class="inline-block max-w-[85%] rounded-2xl px-3 py-2 text-left {{ $m->sender === 'buyer' ? 'bg-lp-primary text-white' : 'bg-lp-bg text-slate-700' }}">{{ $m->body }}</span></p>
        @endforeach
    </div>
</div>
@endif

@if ($o->status === 'done' && $o->product && ($ulasanSaya ?? null))
<div class="mt-4 rounded-3xl border border-lp-sky bg-lp-bg p-5">
    <p class="font-display font-bold text-lp-ink">Ulasanmu sudah terkirim</p>
    <p class="tnum mt-2 text-sm font-semibold text-lp-deep">{{ $ulasanSaya->rating }} bintang</p>
    <p class="mt-1 text-sm text-slate-600">{{ $ulasanSaya->body }}</p>
    @if ($ulasanSaya->fotoUrl())<img src="{{ $ulasanSaya->fotoUrl() }}" alt="Foto ulasanmu" class="mt-2.5 aspect-square w-28 rounded-xl border border-slate-200 object-cover">@endif
    <p class="mt-2 text-[11px] text-slate-400">Ulasan hanya bisa dikirim satu kali untuk pesanan yang sudah Selesai.</p>
</div>
@elseif ($o->status === 'done' && $o->product && ! (auth()->user()?->pemilikToko($o->store_id) ?? false))
<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <p class="font-display font-bold text-lp-ink">Beri ulasan</p>
    <form method="POST" action="/toko/pesanan/{{ $o->id }}/ulasan" enctype="multipart/form-data" class="mt-3 space-y-3">@csrf
        @include('partials.rating-bintang', ['nama' => 'rating', 'awalan' => 'rating-ulasan', 'terpilih' => 5, 'legenda' => 'Rating produk'])
        <textarea name="body" required maxlength="500" rows="3" placeholder="Bagaimana produknya?" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
        <label class="block text-sm font-semibold text-lp-ink">Foto ulasan <span class="font-normal text-slate-400">(opsional, maks 2 MB)</span>
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" capture="environment" data-foto-ulasan class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-lp-sky/30 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-lp-deep">
        </label>
        <img data-pratinjau-foto alt="Pratinjau foto ulasan" class="hidden aspect-square w-28 rounded-xl border border-slate-200 object-cover">
        <p class="text-[11px] text-slate-400">Foto JPG, PNG, atau WebP maksimal 2 MB. Di HP bisa ambil foto langsung dari kamera.</p>
        <button class="btn-press w-full rounded-2xl bg-lp-primary py-3 font-semibold text-white">Kirim ulasan</button>
        <script>document.querySelector('[data-foto-ulasan]')?.addEventListener('change',function(e){var f=e.target.files[0],img=document.querySelector('[data-pratinjau-foto]');if(!f||!img)return;img.src=URL.createObjectURL(f);img.classList.remove('hidden')});</script>
    </form>
</div>
@endif

@if ($rekomendasi->isNotEmpty())
    <p class="font-display mt-6 text-lg font-bold text-lp-ink">Mungkin kamu suka ini</p>
    <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($rekomendasi as $r)
            <a href="/toko/produk/{{ $r->id }}" class="overflow-hidden rounded-3xl border border-slate-200 bg-white">
                @if ($r->image && \App\Support\MediaProduk::tampil($r->image))
                    <img src="{{ $r->image }}" alt="{{ $r->name }}" class="aspect-square w-full object-cover">
                @else
                    <div class="flex aspect-square w-full items-center justify-center bg-lp-bg text-3xl font-bold text-lp-deep">{{ substr($r->name, 0, 1) }}</div>
                @endif
                <div class="p-3">
                <p class="line-clamp-2 text-sm font-semibold leading-snug text-slate-800">{{ $r->name }}</p>
                <p class="tnum font-display mt-1 font-bold text-lp-ink">Rp{{ number_format($r->price, 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400">{{ $r->store->name }} · {{ $r->negotiable ? 'bisa nego' : 'harga pas' }}</p>
                </div>
            </a>
        @endforeach
    </div>
@endif

<div class="mt-6 flex flex-col items-stretch gap-3 sm:flex-row">
    @if ($o->product && ! (auth()->user()?->pemilikToko($o->store_id) ?? false))
        <form method="POST" action="/toko/chat" class="min-w-0 flex-1">@csrf
            <input type="hidden" name="buyer_name" value="{{ auth()->user()->name }}">
            <input type="hidden" name="product_id" value="{{ $o->product->id }}">
            @once
            <style>
            .lp-chat-bila{position:relative;width:100%;min-height:76px;border:0;cursor:pointer;text-align:left;display:flex;align-items:center;gap:14px;overflow:hidden;border-radius:24px;padding:12px 16px 12px 12px;color:#fff;background:linear-gradient(100deg,#172554 0%,#1e40af 38%,#1d4ed8 68%,#38bdf8 115%);box-shadow:0 18px 36px rgb(29 78 216/.42),inset 0 1px 0 rgb(255 255 255/.45)}
            .lp-chat-bila::after{content:"";position:absolute;inset:0;background:linear-gradient(115deg,transparent 30%,rgb(255 255 255/.28) 47%,transparent 62%);pointer-events:none}
            .lp-chat-bila .bila-avatar{border:3px solid rgb(255 255 255/.9);box-shadow:0 8px 18px rgb(2 6 23/.35)}
            .lp-chat-bila-teks{flex:1;min-width:0}
            .lp-chat-bila-judul{display:block;font-size:18px;font-weight:900;letter-spacing:-.01em;line-height:1.15}
            .lp-chat-bila-ket{display:flex;align-items:center;gap:6px;margin-top:3px;font-size:12.5px;font-weight:700;opacity:.92}
            .lp-chat-bila-dot{width:8px;height:8px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 3px rgb(74 222 128/.35);flex:none}
            .lp-chat-bila-aksi{width:46px;height:46px;border-radius:50%;background:rgb(255 255 255/.20);border:1px solid rgb(255 255 255/.55);display:grid;place-items:center;color:#fff;flex:none;backdrop-filter:blur(4px)}
            @media(max-width:520px){.lp-chat-bila-judul{font-size:17px}.lp-chat-bila .bila-avatar{width:52px!important;height:52px!important}}
            </style>
            @endonce
            <button class="btn-press lp-chat-bila" aria-label="Chat Bila, Teman Belanja">
                @include('partials.bila-avatar', ['ukuran' => 58])
                <span class="lp-chat-bila-teks">
                    <span class="lp-chat-bila-judul">Chat Bila</span>
                    <span class="lp-chat-bila-ket"><span class="lp-chat-bila-dot"></span>Teman Belanja, tanya pesanan ini</span>
                </span>
                <span class="lp-chat-bila-aksi" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg></span>
            </button>
        </form>
    @endif
    @if ($o->status === 'created' && ! $o->deal_checkout_at && ! (auth()->user()?->pemilikToko($o->store_id) ?? false))
        <a href="/toko/pesanan/{{ $o->id }}/checkout" class="btn-press flex min-h-[76px] flex-1 items-center justify-center rounded-2xl bg-lp-primary px-4 py-3.5 text-center font-semibold text-white">Bayar Sekarang</a>
    @elseif (in_array($o->status, ['done', 'cancelled'], true) && $o->product && $o->product->stock > 0 && ! (auth()->user()?->pemilikToko($o->store_id) ?? false))
        <form method="POST" action="/toko/keranjang/{{ $o->product->id }}" data-keranjang class="min-w-0 flex-1">@csrf
            <button class="btn-press flex min-h-[76px] w-full items-center justify-center rounded-2xl bg-lp-primary px-4 py-3.5 font-semibold text-white">Beli lagi</button>
        </form>
    @endif
</div>
@if ($o->status === 'created' && ! (auth()->user()?->pemilikToko($o->store_id) ?? false))
    <form method="POST" action="/toko/pesanan/{{ $o->id }}/batal" class="mt-3" onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.')">@csrf
        <button class="btn-press w-full rounded-2xl border border-slate-300 bg-white py-3 font-semibold text-slate-600">Batalkan pesanan</button>
    </form>
@endif
@endsection
