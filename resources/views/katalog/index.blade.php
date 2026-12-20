@extends('layouts.console')
@section('content')
<div class="rise rounded-xl bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="font-semibold text-lp-deep">Katalog produk</p>
            <p class="mt-1 text-sm text-slate-500">Agen hanya boleh menyebut produk, harga, dan stok dari tabel ini.</p>
        </div>
        <a href="/katalog/baru" class="shrink-0 rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold whitespace-nowrap text-white hover:bg-lp-deep">+ Tambah produk</a>
    </div>
    @if($products->isEmpty())
        <div class="mt-4">
            @include('partials.kosong', ['judul' => 'Katalogmu masih kosong', 'teks' => 'Tambahkan produk pertama dan agen bisa mulai melayani pembeli dari katalog ini.', 'aksiUrl' => '/katalog/baru', 'aksiLabel' => '+ Tambah produk'])
        </div>
    @else
    <div class="mt-4 overflow-x-auto">
        <table class="tnum w-full text-sm">
            <thead>
                <tr class="border-b border-lp-sky/50 text-left text-slate-500">
                    <th class="py-2 pr-3 font-medium">Produk</th>
                    <th class="py-2 pr-3 font-medium">Harga jual</th>
                    <th class="py-2 pr-3 font-medium">Harga lantai</th>
                    <th class="py-2 pr-3 font-medium">Stok</th>
                    <th class="py-2 pr-3 font-medium">Terjual</th>
                    <th class="py-2 pr-3 font-medium">Status</th>
                    <th class="py-2 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $p)
                    <tr class="border-b border-slate-200 {{ $p->is_active ? '' : 'opacity-50' }}">
                        <td class="py-3 pr-3 font-medium">{{ $p->name }}</td>
                        <td class="py-3 pr-3">Rp{{ number_format($p->price, 0, ',', '.') }}</td>
                        <td class="py-3 pr-3">{{ $p->floor_price ? 'Rp' . number_format($p->floor_price, 0, ',', '.') : 'Harga pas' }}</td>
                        <td class="py-3 pr-3 whitespace-nowrap">
                            <span class="{{ $p->stock <= 3 ? 'font-semibold text-lp-deep' : '' }}">{{ $p->stock }}</span>
                            @if ($p->stock <= 3)<span class="ml-1 rounded-full bg-lp-sky/20 px-2 py-0.5 text-xs font-medium text-lp-deep">kritis</span>@endif
                        </td>
                        <td class="py-3 pr-3">{{ $p->sold_count }}</td>
                        <td class="py-3 pr-3">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="py-3 whitespace-nowrap">
                            <a href="/katalog/{{ $p->id }}/ubah" class="font-medium text-lp-primary hover:underline">Ubah</a>
                                <form method="POST" action="/katalog/{{ $p->id }}/rapikan" class="inline">@csrf
                                    <button class="ml-2 font-medium text-lp-primary hover:underline">Rapikan deskripsi</button>
                                </form>
                            @if ($p->is_active)
                                <form method="POST" action="/katalog/{{ $p->id }}" class="inline" onsubmit="return confirm('Nonaktifkan produk ini?')">
                                    @csrf @method('DELETE')
                                    <button class="ml-2 font-medium text-lp-deep hover:underline">Nonaktifkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    @include('partials.pagination', ['paginator' => $products])
</div>
@endsection
