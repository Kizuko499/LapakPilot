@extends('layouts.console')
@section('content')
@if ($errors->any())
    <div class="mb-4 rounded-lg border border-lp-deep/40 bg-white px-4 py-3 text-sm font-medium text-lp-deep" role="alert">
        {{ $errors->first() }}
    </div>
@endif
<nav class="lp-segmented mb-4 flex gap-1 overflow-x-auto rounded-full bg-white p-1 shadow-sm" data-segmented aria-label="Pengaturan agen">
    @foreach ([['/pagar', 'Pagar'], ['/asisten', 'Asisten Pemilik'], ['/statistik-agen', 'Statistik Agen'], ['/margin', 'Audit Margin'], ['/pemasok', 'Pemasok']] as [$urlSeg, $labelSeg])
        <a href="{{ $urlSeg }}" class="shrink-0 rounded-full px-4 py-2 text-[13px] font-semibold whitespace-nowrap {{ request()->is(ltrim($urlSeg, '/')) ? 'aktif-seg bg-lp-primary text-white' : 'text-lp-deep' }}"
           @if (request()->is(ltrim($urlSeg, '/'))) aria-current="page" @endif>{{ $labelSeg }}</a>
    @endforeach
</nav>
<div class="mb-4 rounded-xl bg-white p-6 shadow-sm">
    <p class="font-semibold text-lp-deep">Profil toko</p>
    <p class="mt-1 text-sm text-slate-500">Nama, kota, dan ongkir flat toko. Ongkir ini yang dikutip agen ke pembeli dan yang tampil di checkout.</p>
    <form method="POST" action="/profil-toko" class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
        @csrf
        <label class="block">
            <span class="text-sm font-medium">Nama toko</span>
            <input name="name" required value="{{ $lpStore->name }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">Kota</span>
            <input name="city" required value="{{ $lpStore->city }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">Ongkir dalam kota (Rp)</span>
            <input type="number" name="shipping_local_fee" required min="0" step="500" value="{{ $lpStore->shipping_local_fee }}" data-rp="rp-local" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            <span class="mt-1 block text-xs text-slate-400">Terbaca: <span id="rp-local" class="tnum font-medium text-lp-deep">Rp{{ number_format($lpStore->shipping_local_fee, 0, ',', '.') }}</span></span>
        </label>
        <label class="block">
            <span class="text-sm font-medium">Ongkir luar kota (Rp)</span>
            <input type="number" name="shipping_outside_fee" required min="0" step="500" value="{{ $lpStore->shipping_outside_fee }}" data-rp="rp-luar" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            <span class="mt-1 block text-xs text-slate-400">Terbaca: <span id="rp-luar" class="tnum font-medium text-lp-deep">Rp{{ number_format($lpStore->shipping_outside_fee, 0, ',', '.') }}</span></span>
        </label>
        <div><button class="btn-press rounded-lg bg-lp-primary px-5 py-2.5 font-semibold text-white hover:bg-lp-deep">Simpan profil</button></div>
    </form>
</div>
<form method="POST" action="/pagar">
    @csrf
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <p class="font-semibold text-lp-deep">Aturan umum agen</p>
        <p class="mt-1 text-sm text-slate-500">Agen tidak akan pernah melewati pagar ini. Angka final selalu dihitung server, bukan oleh model bahasa.</p>
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium">Diskon maksimum (%)</span>
                <input type="number" name="max_discount_percent" min="0" max="90" value="{{ $guardrail->max_discount_percent }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="block">
                <span class="text-sm font-medium">Batas pesanan mandiri (Rp)</span>
                <input type="number" name="auto_order_limit" min="0" step="1000" value="{{ $guardrail->auto_order_limit }}" data-rp="rp-batas" class="tnum mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <span class="mt-1 block text-xs text-slate-400">Terbaca: <span id="rp-batas" class="tnum font-medium text-lp-deep">Rp{{ number_format($guardrail->auto_order_limit, 0, ',', '.') }}</span></span>
            </label>
            <label class="block">
                <span class="text-sm font-medium">Biaya platform / marketplace (%)</span>
                <input type="number" name="platform_fee_percent" min="0" max="50" value="{{ $guardrail->platform_fee_percent }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <span class="mt-1 block text-xs text-slate-400">Dipakai Audit Margin dan hitung laba kotor di Rekap.</span>
            </label>
            <label class="block">
                <span class="text-sm font-medium">Margin bersih minimum (%)</span>
                <input type="number" name="min_margin_percent" min="0" max="80" value="{{ $guardrail->min_margin_percent }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <span class="mt-1 block text-xs text-slate-400">Produk di bawah ambang ini akan diusulkan naik harga oleh agen, menunggu persetujuanmu.</span>
            </label>
            <label class="block">
                <span class="text-sm font-medium">Nada bicara agen</span>
                <select name="tone" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach (['ramah', 'santai', 'formal'] as $nada)
                        <option value="{{ $nada }}" @selected($lpStore->tone === $nada)>{{ ucfirst($nada) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="grid grid-cols-2 gap-3">
                <label class="block">
                    <span class="text-sm font-medium">Jam kerja agen mulai (WIB)</span>
                    <input type="time" name="agent_open_time" value="{{ substr($lpStore->agent_open_time, 0, 5) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
                <label class="block">
                    <span class="text-sm font-medium">Jam kerja agen selesai (WIB)</span>
                    <input type="time" name="agent_close_time" value="{{ substr($lpStore->agent_close_time, 0, 5) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
            </div>
            <p class="text-xs leading-relaxed text-slate-500 md:col-span-2">Di luar jam ini agen tidak memproses chat. Pesan pembeli tetap tercatat dan pembeli menerima pemberitahuan jam aktif. Jam selesai lebih awal dari jam mulai berarti agen aktif melewati tengah malam. Jam mulai dan selesai yang sama berarti aktif 24 jam.</p>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="allow_orders" value="1" @checked($guardrail->allow_orders) class="h-4 w-4 rounded">
                Agen boleh membuat pesanan sendiri
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="allow_restock_proposals" value="1" @checked($guardrail->allow_restock_proposals) class="h-4 w-4 rounded">
                Agen boleh mengusulkan pesanan ulang stok
            </label>
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="deal_approval" value="1" @checked($guardrail->deal_approval ?? false) class="mt-0.5 h-4 w-4 rounded">
                <span>Persetujuan deal nego
                    <span class="block text-xs text-slate-500">Aktif: setiap deal di chat nego masuk Antrean Persetujuan dulu. Pesanan menunggu keputusanmu, setuju lanjut, tolak batal dan stok kembali. Mati: deal langsung jadi pesanan seperti sekarang.</span>
                </span>
            </label>
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="reply_approval" value="1" @checked($guardrail->reply_approval ?? false) class="mt-0.5 h-4 w-4 rounded">
                <span>Persetujuan semua balasan agen
                    <span class="block text-xs text-slate-500">Aktif: draf balasan agen masuk Antrean Persetujuan dan belum dikirim ke pembeli. Pembeli hanya diberi tahu sedang menunggu pemilik. Setujui untuk mengirim draf persis seperti tertulis, tolak untuk membatalkannya. Pagar harga, batas pesanan, refund, dan komplain tetap berlaku.</span>
                </span>
            </label>
        </div>
        <div class="mt-4 flex items-center gap-2 rounded-lg bg-lp-bg px-4 py-3 text-sm">
            <span class="font-semibold text-lp-deep">Menyetujui refund:</span>
            <span>selalu manusia. Izin ini terkunci untuk agen dan tidak bisa dibuka dari halaman ini.</span>
        </div>
    </div>

    <div class="mt-4 rounded-xl bg-white p-6 shadow-sm">
        <p class="font-semibold text-lp-deep">Harga lantai per produk</p>
        <p class="mt-1 text-sm text-slate-500">Di bawah angka ini agen berhenti menawar dan meminta persetujuanmu. Kosongkan lalu matikan nego untuk harga pas.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-lp-sky/50 text-left text-slate-500">
                        <th class="py-2 pr-3 font-medium">Produk</th>
                        <th class="py-2 pr-3 font-medium">Harga jual</th>
                        <th class="py-2 pr-3 font-medium">Harga lantai (Rp)</th>
                        <th class="py-2 pr-3 font-medium">Stok</th>
                        <th class="py-2 font-medium">Bisa nego</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $p)
                        <tr class="border-b border-slate-200">
                            <td class="py-3 pr-3 font-medium">{{ $p->name }}</td>
                            <td class="py-3 pr-3">Rp{{ number_format($p->price, 0, ',', '.') }}</td>
                            <td class="py-3 pr-3">
                                <input type="number" name="floor[{{ $p->id }}]" min="0" step="1000" value="{{ $p->floor_price }}" placeholder="Harga pas" class="w-36 rounded-lg border border-slate-300 px-3 py-1.5">
                            </td>
                            <td class="py-3 pr-3">{{ $p->stock }}</td>
                            <td class="py-3">
                                <input type="checkbox" name="negotiable[{{ $p->id }}]" value="1" @checked($p->negotiable) class="h-4 w-4 rounded">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="submit" class="mt-5 rounded-lg bg-lp-primary px-5 py-2.5 font-semibold text-white hover:bg-lp-deep">Simpan Pagar</button>
    </div>
</form>
<script>
    // Pratinjau Rupiah langsung di bawah input angka, supaya jumlah nol tidak salah dibaca.
    document.querySelectorAll('[data-rp]').forEach(function (input) {
        var target = document.getElementById(input.dataset.rp);
        if (!target) return;
        input.addEventListener('input', function () {
            var n = parseInt(input.value.replace(/\D/g, ''), 10);
            target.textContent = isNaN(n) ? 'Rp0' : 'Rp' + n.toLocaleString('id-ID');
        });
    });
</script>
@endsection
