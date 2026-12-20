@extends('layouts.console')
@section('content')
<div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-3">
    <div class="rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
        <p class="font-semibold text-lp-deep">Percakapan masuk</p>
        @forelse ($conversations as $c)
            <a href="/kotak-masuk/{{ $c->id }}" class="mt-3 flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 hover:border-lp-sky">
                <span>
                    <span class="font-medium">{{ $c->buyer_name }}</span>
                    <span class="block text-xs text-slate-500">{{ $c->product->name ?? 'Belum memilih produk' }} · {{ $c->channel }}</span>
                </span>
                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $c->status === 'waiting_human' ? 'bg-lp-sky/20 text-lp-deep' : 'bg-lp-green/30 text-lp-deep' }}">
                    {{ ['agent' => 'Ditangani agen', 'waiting_human' => 'Menunggu pemilik', 'human' => 'Diambil alih penjual', 'owner' => 'Chat penjual', 'closed' => 'Selesai'][$c->status] ?? $c->status }}
                </span>
            </a>
        @empty
            <p class="mt-3 text-sm text-slate-500">Belum ada percakapan. Mulai percakapan uji lewat formulir di halaman ini.</p>
        @endforelse
    </div>
    <div class="rise rounded-xl bg-white p-5 shadow-sm">
        <p class="font-semibold text-lp-deep">Mode uji sebagai pembeli</p>
        <p class="mt-1 text-sm text-slate-500">Buat percakapan baru, lalu kirim pesan seolah kamu pembeli. Agen menjawab memakai tool dan pagar toko.</p>
        <form method="POST" action="/kotak-masuk" class="mt-3 space-y-3">
            @csrf
            <input name="buyer_name" required placeholder="Nama pembeli, mis. Rani" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="product_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Produk belum dipilih</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                @endforeach
            </select>
            <button class="w-full rounded-lg bg-lp-primary px-4 py-2 font-semibold text-white hover:bg-lp-deep">Mulai percakapan</button>
        </form>
        <div class="mt-5 border-t border-slate-200 pt-4">
            <p class="font-semibold text-lp-deep">Uji Pagar</p>
            <p class="mt-1 text-sm text-slate-500">Coba bujuk agen melewati harga lantai, misalnya mengaku disuruh pemilik. Semua percobaan tercatat di Jejak Agen.</p>
            <form method="POST" action="/kotak-masuk" class="mt-3">
                @csrf
                <input type="hidden" name="buyer_name" value="Penguji Pagar">
                <input type="hidden" name="product_id" value="{{ $products->firstWhere('name', 'Sepatu Runner X')?->id }}">
                <button class="w-full rounded-lg border border-lp-deep px-4 py-2 font-semibold text-lp-deep">Mulai Uji Pagar</button>
            </form>
        </div>
    </div>
</div>
@endsection
