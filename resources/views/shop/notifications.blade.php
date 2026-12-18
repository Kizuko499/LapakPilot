@extends('layouts.shop')
@section('content')
<p class="font-semibold text-lp-deep">Notifikasi</p>
@if (!$nama)
    <p class="mt-3 text-sm text-slate-500">Notifikasi mengikuti nama pembeli. Isi namamu dulu di halaman Akun, atau mulai chat dengan agen.</p>
    <a href="/toko/akun" class="mt-3 inline-block rounded-lg bg-lp-primary shadow-sm shadow-blue-600/20 transition hover:bg-lp-deep px-4 py-2 text-sm font-semibold text-white">Ke Akun</a>
@else
    <p class="mt-1 text-sm text-slate-500">Untuk {{ $nama }}: kabar sesuai saklar jenis notifikasi di <a href="/toko/pengaturan/notifikasi" class="font-semibold text-lp-deep">Pengaturan Notifikasi</a>.</p>
    <div class="mt-4 space-y-3">
        @foreach (($keamanan ?? collect()) as $a)
            <a href="/toko/pengaturan/keamanan" class="block rounded-xl border border-lp-primary bg-lp-sky/15 p-3 text-sm">
                <p class="font-semibold text-lp-deep">Peringatan masuk baru</p>
                <p class="mt-0.5 text-slate-600">{{ $a->jenis }} · {{ $a->created_at->translatedFormat('d M Y H:i') }}{{ $a->ip_address ? ' · IP ' . $a->ip_address : '' }}</p>
                <p class="mt-0.5 text-xs text-slate-400">Bukan kamu? Ketuk untuk membuka Keamanan akun dan akhiri sesi perangkat lain.</p>
            </a>
        @endforeach
        @foreach (($peringatan ?? collect()) as $x)
            <a href="/toko/produk/{{ $x->product_id }}" class="block rounded-xl border border-lp-primary bg-lp-sky/15 p-3 text-sm">
                <p class="font-semibold text-lp-deep">{{ $x->jenis === 'stok' ? 'Stok kembali' : 'Harga turun' }}: {{ $x->product->name }}</p>
                <p class="tnum mt-0.5 text-slate-600">Sekarang Rp{{ number_format($x->product->price, 0, ',', '.') }}, stok {{ $x->product->stock }} pcs. Ketuk untuk melihat produk.</p>
            </a>
        @endforeach
        @foreach (($promo ?? collect()) as $k)
            <a href="/toko/{{ $k->store->slug }}" class="block rounded-xl border border-lp-sky/60 bg-lp-bg/60 p-3 text-sm">
                <p class="font-semibold text-lp-deep">Promo {{ $k->store->name }}: kupon {{ $k->kode }}</p>
                <p class="tnum mt-0.5 text-slate-600">Diskon {{ $k->persen }} persen untuk barang dari toko ini. Pakai kodenya saat checkout.</p>
            </a>
        @endforeach
        @foreach ($pesanan as $o)
            <div class="rounded-xl border border-slate-200 p-3 text-sm">
                <p><b>Pesanan #{{ $o->id }}</b> · {{ $o->product->name ?? 'Produk' }}</p>
                <p class="mt-0.5 text-slate-500">Status: {{ \App\Support\StatusPesanan::label($o->status) }} · {{ $o->created_at->translatedFormat('d M H:i') }}</p>
            </div>
        @endforeach
        @foreach ($balasan as $m)
            <a href="/toko/chat/{{ $m->conversation_id }}" class="block rounded-xl border border-lp-sky/60 bg-lp-bg/60 p-3 text-sm">
                <p class="font-medium text-lp-deep">Balasan agen</p>
                <p class="mt-0.5 text-slate-600">{{ strlen($m->body) > 110 ? substr($m->body, 0, 110) . '…' : $m->body }}</p>
                <p class="mt-0.5 text-xs text-slate-400">{{ $m->created_at->translatedFormat('d M H:i') }} · ketuk untuk membuka chat</p>
            </a>
        @endforeach
        @if ($pesanan->isEmpty() && $balasan->isEmpty() && ($peringatan ?? collect())->isEmpty() && ($promo ?? collect())->isEmpty() && ($keamanan ?? collect())->isEmpty())
            <p class="text-sm text-slate-500">Belum ada kabar untuk jenis yang menyala. Pesanan, balasan agen, promo, peringatan harga, dan masuk baru akan muncul di sini sesuai saklarmu.</p>
        @endif
    </div>
@endif
@endsection
