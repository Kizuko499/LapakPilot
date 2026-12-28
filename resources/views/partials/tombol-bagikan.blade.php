@php
    $urlBagikan = url('/toko/produk/' . $p->id);
    $judulBagikan = $p->name . ' di ' . ($p->store->name ?? 'LapakPilot');
    $teksBagikan = $p->name . ' Rp' . number_format($p->price, 0, ',', '.') . ($p->negotiable ? ', bisa nego ke agen AI.' : '.');
    $gambarBagikan = ($p->image && \App\Support\MediaProduk::tampil($p->image)) ? url($p->image) : '';
@endphp
<button type="button" data-bagikan data-url="{{ $urlBagikan }}" data-judul="{{ $judulBagikan }}" data-teks="{{ $teksBagikan }}"
    data-nama="{{ $p->name }}" data-harga="Rp{{ number_format($p->price, 0, ',', '.') }}"
    data-toko="{{ $p->store->name ?? 'LapakPilot' }}" data-gambar="{{ $gambarBagikan }}"
    class="{{ $class ?? 'btn-press inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600' }}"
    aria-haspopup="dialog" aria-label="Bagikan {{ $p->name }}">
    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="12" r="2.5"/><circle cx="17.5" cy="5.5" r="2.5"/><circle cx="17.5" cy="18.5" r="2.5"/><path d="m8.2 10.8 7-4M8.2 13.2l7 4"/></svg>
    <span data-bagikan-label>Bagikan</span>
</button>
