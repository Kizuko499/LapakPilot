{{-- QRIS manual, refund/retur, dan pelacakan manual untuk pembeli pemilik pesanan. --}}
@if ($o->payment_method === 'qris_manual')
<div class="mt-4 rounded-3xl border border-lp-sky bg-white p-5">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <p class="font-display font-bold text-lp-ink">Bayar QRIS manual</p>
        <span class="rounded-full bg-lp-sky/20 px-2.5 py-1 text-[11px] font-bold text-lp-deep">{{ \App\Support\PembayaranQris::labelStatusBayar($o) }}</span>
    </div>
    @if ($o->payment_status === 'terverifikasi')
        <p class="mt-2 text-sm leading-relaxed text-slate-600">Pembayaran Rp{{ number_format(\App\Support\PembayaranQris::totalBayar($o), 0, ',', '.') }} sudah diverifikasi toko{{ $o->payment_verified_at ? ' pada ' . $o->payment_verified_at->translatedFormat('d M Y H:i') : '' }}. Pesananmu diproses penjual.</p>
    @else
        <div class="mt-4 grid gap-4 sm:grid-cols-[180px_1fr] sm:items-start">
            <img src="/toko/pesanan/{{ $o->id }}/qris" alt="Kode QRIS {{ $o->store->name }}" class="mx-auto w-44 rounded-2xl border border-slate-200 bg-white p-2 sm:mx-0">
            <div class="text-sm leading-relaxed text-slate-600">
                <p>Pindai QRIS toko dengan aplikasi bank atau e-wallet, lalu bayar <b class="tnum text-lp-ink">nominal persis Rp{{ number_format(\App\Support\PembayaranQris::totalBayar($o), 0, ',', '.') }}</b>.</p>
                <dl class="mt-3 space-y-1.5">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Nama penerima</dt><dd class="text-right font-semibold text-lp-ink">{{ $o->store->qris_receiver_name }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Harga barang dan ongkir</dt><dd class="tnum text-right font-medium">Rp{{ number_format($o->final_price + ($o->shipping_fee ?? 0), 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Kode unik</dt><dd class="tnum text-right font-medium">{{ $o->payment_unique_code }}</dd></div>
                    <div class="flex justify-between gap-4 border-t border-slate-100 pt-1.5"><dt class="font-semibold text-lp-ink">Total transfer</dt><dd class="tnum text-right font-display font-bold text-lp-ink">Rp{{ number_format(\App\Support\PembayaranQris::totalBayar($o), 0, ',', '.') }}</dd></div>
                </dl>
                <p class="mt-2 text-xs text-slate-400">Kode unik membantu toko mengenali transfermu. Pastikan nama penerima sama sebelum membayar. Ini QRIS manual toko, bukan payment gateway, jadi toko memeriksa bukti bayarmu sendiri.</p>
            </div>
        </div>
        @if ($o->payment_status === 'ditolak' && $o->payment_rejection_reason)
            <p class="mt-4 rounded-2xl bg-lp-deep px-4 py-3 text-sm font-medium text-white">Bukti bayar ditolak toko: {{ $o->payment_rejection_reason }} Unggah bukti baru di bawah ini.</p>
        @endif
        @if ($o->payment_status === 'menunggu_verifikasi')
            <p class="mt-4 rounded-2xl bg-lp-sky/15 px-4 py-3 text-sm font-medium text-lp-deep">Bukti bayar sudah terkirim{{ $o->payment_proof_uploaded_at ? ' ' . $o->payment_proof_uploaded_at->translatedFormat('d M Y H:i') : '' }} dan sedang diperiksa toko. Kamu tidak perlu membayar lagi.</p>
            <a href="/toko/pesanan/{{ $o->id }}/bukti-bayar" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-lp-deep">Lihat bukti bayar yang kamu unggah</a>
        @elseif ($o->status === 'created')
            <form method="POST" action="/toko/pesanan/{{ $o->id }}/bukti-bayar" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <label class="block text-sm font-semibold text-lp-ink">Unggah bukti bayar
                    <input type="file" name="bukti" required accept="image/jpeg,image/png,image/webp" capture="environment" class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-lp-sky/30 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-lp-deep">
                </label>
                <p class="text-[11px] text-slate-400">Screenshot bukti transfer JPG, PNG, atau WebP maksimal 3 MB. Bukti ini privat, hanya kamu dan pemilik toko yang bisa melihatnya.</p>
                @error('bukti')<p class="text-sm font-medium text-lp-deep">{{ $message }}</p>@enderror
                <button class="btn-press w-full rounded-2xl bg-lp-primary py-3 font-semibold text-white">Kirim bukti bayar</button>
            </form>
        @endif
    @endif
</div>
@endif

@if ($o->courier || $o->tracking_number || $o->peristiwaPengiriman->isNotEmpty())
<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <p class="font-display font-bold text-lp-ink">Pelacakan pengiriman</p>
        <span class="rounded-full bg-lp-sky/20 px-2.5 py-1 text-[11px] font-bold text-lp-deep">Diisi manual penjual</span>
    </div>
    @if ($o->tracking_number)
        <p class="tnum mt-2 text-sm text-slate-600">{{ $o->courier }} · nomor resi <b class="text-lp-ink">{{ $o->tracking_number }}</b></p>
        @if (\App\Support\PembayaranQris::tautanResi($o->courier, $o->tracking_number))
            <a href="{{ \App\Support\PembayaranQris::tautanResi($o->courier, $o->tracking_number) }}" target="_blank" rel="noopener" class="btn-press mt-3 inline-block rounded-full bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Cek resi di situs {{ $o->courier }}</a>
        @endif
    @endif
    <p class="mt-2 text-xs leading-relaxed text-slate-400">Linimasa di bawah diisi manual oleh penjual, bukan data API kurir. Untuk posisi paket paling baru, cek nomor resi di situs kurir.</p>
    @if ($o->peristiwaPengiriman->isNotEmpty())
        <ol class="mt-4 space-y-0 text-sm">
            @foreach ($o->peristiwaPengiriman as $ev)
            <li class="relative flex gap-3 pb-4 last:pb-0">
                <span class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-lp-deep text-[11px] font-bold text-white">✓</span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-slate-800">{{ $ev->judul }}</span>
                    @if ($ev->keterangan)<span class="block text-xs leading-relaxed text-slate-500">{{ $ev->keterangan }}</span>@endif
                </span>
                <span class="tnum shrink-0 text-right text-[11px] text-slate-400">{{ $ev->created_at->translatedFormat('d M H:i') }}</span>
            </li>
            @endforeach
        </ol>
    @endif
</div>
@endif

@if (\App\Support\PembayaranQris::bolehRefund($o) || $o->pengajuanRefund->isNotEmpty())
<div class="mt-4 rounded-3xl border border-slate-200 bg-white p-5">
    <p class="font-display font-bold text-lp-ink">Refund dan retur</p>
    <p class="mt-1 text-xs leading-relaxed text-slate-500">Keputusan refund dan retur selalu di tangan pemilik toko, bukan agen. Dana dikembalikan manual oleh toko sesudah disetujui, tidak ada transfer otomatis dari sistem.</p>
    @foreach ($o->pengajuanRefund as $p)
        <div class="mt-3 rounded-2xl border border-slate-200 bg-lp-bg/60 p-4 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold text-lp-ink">{{ ucfirst($p->jenis) }} Rp{{ number_format($p->nominal, 0, ',', '.') }}</p>
                <span class="rounded-full bg-lp-sky/25 px-2.5 py-1 text-[11px] font-bold text-lp-deep">{{ $p->labelStatus() }}</span>
            </div>
            <p class="mt-1.5 leading-relaxed text-slate-600">{{ $p->alasan }}</p>
            <p class="tnum mt-1 text-[11px] text-slate-400">Diajukan {{ $p->created_at->translatedFormat('d M Y H:i') }}</p>
            @if ($p->catatan_penjual)<p class="mt-2 rounded-xl bg-white px-3 py-2 text-[13px] text-slate-600">Catatan toko: {{ $p->catatan_penjual }}</p>@endif
            @if ($p->bukti_path)<a href="/toko/refund/{{ $p->id }}/bukti" target="_blank" rel="noopener" class="mt-2 inline-block text-[13px] font-semibold text-lp-deep">Lihat bukti yang kamu unggah</a>@endif
            @if ($p->jenis === 'retur' && $p->status === 'disetujui' && ! $p->retur_diterima_pada)
                @if ($p->retur_resi)
                    <p class="tnum mt-2 text-[13px] text-slate-600">Resi retur: {{ $p->retur_kurir }} {{ $p->retur_resi }}</p>
                @endif
                <form method="POST" action="/toko/refund/{{ $p->id }}/retur-resi" class="mt-3 grid gap-2 sm:grid-cols-2">
                    @csrf
                    <label class="block text-xs font-semibold text-slate-500">Kurir retur
                        <select name="retur_kurir" required class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            @foreach (array_keys(\App\Support\PembayaranQris::KURIR) as $kurir)
                                <option value="{{ $kurir }}" @selected($p->retur_kurir === $kurir)>{{ $kurir }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-slate-500">Nomor resi retur
                        <input name="retur_resi" required maxlength="60" value="{{ $p->retur_resi }}" class="tnum mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    </label>
                    <button class="btn-press rounded-2xl bg-lp-primary py-2.5 text-sm font-semibold text-white sm:col-span-2">Simpan resi retur</button>
                </form>
            @endif
        </div>
    @endforeach
    @if (\App\Support\PembayaranQris::bolehRefund($o) && ! $o->pengajuanRefund->contains(fn ($p) => in_array($p->status, ['diajukan', 'disetujui'], true)))
        <form method="POST" action="/toko/pesanan/{{ $o->id }}/refund" enctype="multipart/form-data" class="mt-4 space-y-3">
            @csrf
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block text-sm font-semibold text-lp-ink">Jenis pengajuan
                    <select name="jenis" required class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                        <option value="refund">Refund, dana kembali</option>
                        <option value="retur">Retur, barang dikembalikan</option>
                    </select>
                </label>
                <label class="block text-sm font-semibold text-lp-ink">Nominal diminta (Rp)
                    <input type="number" name="nominal" min="1" max="{{ \App\Support\PembayaranQris::sisaRefund($o) }}" value="{{ \App\Support\PembayaranQris::sisaRefund($o) }}" class="tnum mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                </label>
            </div>
            <p class="text-[11px] text-slate-400">Maksimal Rp{{ number_format(\App\Support\PembayaranQris::sisaRefund($o), 0, ',', '.') }}, yaitu nominal yang sudah kamu bayar menurut server.</p>
            <label class="block text-sm font-semibold text-lp-ink">Alasan
                <textarea name="alasan" required minlength="10" maxlength="1000" rows="3" placeholder="Jelaskan masalahnya, misalnya barang rusak atau tidak sesuai pesanan." class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm"></textarea>
            </label>
            <label class="block text-sm font-semibold text-lp-ink">Foto bukti <span class="font-normal text-slate-400">(opsional, maks 3 MB)</span>
                <input type="file" name="bukti" accept="image/jpeg,image/png,image/webp" capture="environment" class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-lp-sky/30 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-lp-deep">
            </label>
            @error('alasan')<p class="text-sm font-medium text-lp-deep">{{ $message }}</p>@enderror
            @error('nominal')<p class="text-sm font-medium text-lp-deep">{{ $message }}</p>@enderror
            @error('bukti')<p class="text-sm font-medium text-lp-deep">{{ $message }}</p>@enderror
            <button class="btn-press w-full rounded-2xl border border-lp-primary bg-white py-3 font-semibold text-lp-deep">Ajukan ke toko</button>
        </form>
    @endif
</div>
@endif
