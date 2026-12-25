{{-- QRIS manual, refund/retur, resi dan linimasa manual untuk penjual pemilik toko. --}}
<section class="rounded-3xl border border-slate-200/80 bg-white p-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-display text-sm font-bold text-lp-ink">Pembayaran, refund, pengiriman</h3>
        <a href="/pesanan/{{ $o->id }}/label" class="btn-press rounded-full border border-lp-primary px-3.5 py-1.5 text-xs font-semibold text-lp-deep">Cetak label kirim PDF</a>
    </div>
    <dl class="mt-3 space-y-2 text-sm">
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Ongkir tercatat</dt><dd class="tnum font-medium text-lp-ink">Rp{{ number_format($o->shipping_fee ?? 0, 0, ',', '.') }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Total wajib bayar</dt><dd class="tnum font-display font-bold text-lp-ink">Rp{{ number_format(\App\Support\PembayaranQris::totalBayar($o), 0, ',', '.') }}</dd></div>
        @if ($o->payment_method === 'qris_manual')
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Kode unik QRIS</dt><dd class="tnum font-medium text-lp-ink">{{ $o->payment_unique_code }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Status pembayaran</dt><dd class="text-right font-semibold text-lp-deep">{{ \App\Support\PembayaranQris::labelStatusBayar($o) }}</dd></div>
        @endif
    </dl>
    @include('partials.rincian-ongkir')

    @if ($o->payment_method === 'qris_manual' && $o->payment_proof_path)
        <div class="mt-4 rounded-2xl border border-slate-200 bg-lp-bg/60 p-3.5">
            <p class="text-sm font-semibold text-lp-ink">Bukti bayar pembeli</p>
            <p class="mt-0.5 text-xs text-slate-500">Periksa nominal persis Rp{{ number_format(\App\Support\PembayaranQris::totalBayar($o), 0, ',', '.') }}, nama penerima, dan waktu transfer di mutasi QRIS tokomu sebelum menerima.</p>
            <a href="/pesanan/{{ $o->id }}/bukti-bayar" target="_blank" rel="noopener" class="mt-3 block">
                <img src="/pesanan/{{ $o->id }}/bukti-bayar" alt="Bukti bayar pesanan {{ $o->id }}" class="max-h-72 w-full rounded-2xl border border-slate-200 bg-white object-contain">
            </a>
            @if ($o->payment_status === 'menunggu_verifikasi')
                <form method="POST" action="/pesanan/{{ $o->id }}/bukti-bayar/putuskan" class="mt-3 space-y-2.5">
                    @csrf
                    <textarea name="alasan" rows="2" maxlength="500" placeholder="Alasan bila ditolak, misalnya nominal kurang atau nama penerima berbeda." class="w-full rounded-2xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-lp-primary"></textarea>
                    <div class="flex gap-2">
                        <button name="keputusan" value="terima" class="btn-press flex-1 rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Terima bukti, tandai Dibayar</button>
                        <button name="keputusan" value="tolak" class="btn-press flex-1 rounded-full border border-lp-deep bg-white px-4 py-2.5 text-sm font-semibold text-lp-deep">Tolak bukti</button>
                    </div>
                </form>
            @elseif ($o->payment_status === 'ditolak' && $o->payment_rejection_reason)
                <p class="mt-2 text-[13px] text-slate-600">Ditolak dengan alasan: {{ $o->payment_rejection_reason }}</p>
            @elseif ($o->payment_status === 'terverifikasi')
                <p class="mt-2 text-[13px] font-medium text-lp-deep">Sudah kamu verifikasi{{ $o->payment_verified_at ? ' ' . $o->payment_verified_at->translatedFormat('d M Y H:i') : '' }}.</p>
            @endif
        </div>
    @elseif ($o->payment_method === 'qris_manual')
        <p class="mt-3 rounded-2xl bg-lp-sky/15 px-3.5 py-2.5 text-[13px] font-medium text-lp-deep">Pembeli belum mengunggah bukti bayar. Pesanan belum boleh dikemas sebelum bukti kamu terima.</p>
    @endif

    @foreach ($o->pengajuanRefund as $p)
        <div class="mt-4 rounded-2xl border border-slate-200 bg-lp-bg/60 p-3.5 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold text-lp-ink">Pengajuan {{ $p->jenis }} Rp{{ number_format($p->nominal, 0, ',', '.') }}</p>
                <span class="rounded-full bg-lp-sky/25 px-2.5 py-1 text-[11px] font-bold text-lp-deep">{{ $p->labelStatus() }}</span>
            </div>
            <p class="mt-1.5 leading-relaxed text-slate-600">{{ $p->alasan }}</p>
            <p class="tnum mt-1 text-[11px] text-slate-400">Diajukan {{ $p->created_at->translatedFormat('d M Y H:i') }} · nominal dari server, tidak melebihi yang dibayar</p>
            @if ($p->bukti_path)
                <a href="/refund/{{ $p->id }}/bukti" target="_blank" rel="noopener" class="mt-2 block">
                    <img src="/refund/{{ $p->id }}/bukti" alt="Bukti pengajuan {{ $p->jenis }}" class="max-h-56 w-full rounded-2xl border border-slate-200 bg-white object-contain">
                </a>
            @endif
            @if ($p->catatan_penjual)<p class="mt-2 text-[13px] text-slate-600">Catatanmu: {{ $p->catatan_penjual }}</p>@endif
            @if ($p->retur_resi)<p class="tnum mt-1 text-[13px] text-slate-600">Resi retur: {{ $p->retur_kurir }} {{ $p->retur_resi }}</p>@endif
            @if ($p->status === 'diajukan')
                <form method="POST" action="/refund/{{ $p->id }}/putuskan" class="mt-3 space-y-2.5">
                    @csrf
                    <textarea name="catatan" rows="2" maxlength="500" placeholder="Catatan untuk pembeli, wajib bila ditolak." class="w-full rounded-2xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-lp-primary"></textarea>
                    <div class="flex gap-2">
                        <button name="keputusan" value="setujui" class="btn-press flex-1 rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Setujui {{ $p->jenis }}</button>
                        <button name="keputusan" value="tolak" class="btn-press flex-1 rounded-full border border-lp-deep bg-white px-4 py-2.5 text-sm font-semibold text-lp-deep">Tolak</button>
                    </div>
                </form>
            @elseif ($p->status === 'disetujui')
                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($p->jenis === 'retur' && $p->retur_resi && ! $p->retur_diterima_pada)
                        <form method="POST" action="/refund/{{ $p->id }}/retur-diterima">@csrf
                            <button class="btn-press rounded-full border border-lp-primary bg-white px-4 py-2.5 text-sm font-semibold text-lp-deep">Barang retur sudah diterima</button>
                        </form>
                    @endif
                    @if ($p->jenis === 'refund' || $p->retur_diterima_pada)
                        <form method="POST" action="/refund/{{ $p->id }}/selesai-manual" onsubmit="return confirm('Catat dana Rp{{ number_format($p->nominal, 0, ',', '.') }} sudah kamu kembalikan manual ke pembeli? Sistem tidak mengirim uang otomatis.')">@csrf
                            <button class="btn-press rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Dana sudah dikembalikan manual</button>
                        </form>
                    @endif
                </div>
                <p class="mt-2 text-xs text-slate-400">Tombol selesai hanya mencatat pengembalian dana manual olehmu, bukan bukti transfer otomatis.</p>
            @endif
        </div>
    @endforeach

    <div class="mt-5 border-t border-slate-100 pt-4">
        <p class="text-sm font-semibold text-lp-ink">Kurir dan nomor resi</p>
        <p class="mt-0.5 text-xs leading-relaxed text-slate-400">Linimasa pembeli diisi manual olehmu, bukan API kurir. Pembeli juga mendapat tautan cek resi resmi kurir bila kurirnya dikenal.</p>
        @if (in_array($o->status, ['paid', 'packed', 'shipped'], true))
            <form method="POST" action="/pesanan/{{ $o->id }}/resi" class="mt-3 grid gap-2.5 sm:grid-cols-2">
                @csrf
                <label class="block text-xs font-semibold text-slate-500">Kurir
                    <select name="courier" required class="mt-1 w-full rounded-2xl border border-slate-200 bg-lp-bg px-3.5 py-2.5 text-sm outline-none focus:border-lp-primary">
                        @foreach (array_keys(\App\Support\PembayaranQris::KURIR) as $kurir)
                            <option value="{{ $kurir }}" @selected($o->courier === $kurir)>{{ $kurir }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-semibold text-slate-500">Nomor resi
                    <input name="tracking_number" required maxlength="60" value="{{ $o->tracking_number }}" placeholder="Contoh: JX1234567890" class="tnum mt-1 w-full rounded-2xl border border-slate-200 bg-lp-bg px-3.5 py-2.5 text-sm outline-none focus:border-lp-primary">
                </label>
                <button class="btn-press rounded-full bg-lp-deep px-4 py-2.5 text-sm font-semibold text-white sm:col-span-2">Simpan kurir dan resi</button>
            </form>
        @elseif ($o->tracking_number)
            <p class="tnum mt-2 text-sm text-slate-600">{{ $o->courier }} · {{ $o->tracking_number }}</p>
        @else
            <p class="mt-2 text-[13px] text-slate-500">Resi bisa diisi sesudah pesanan Dibayar.</p>
        @endif
        @if (\App\Support\PembayaranQris::tautanResi($o->courier, $o->tracking_number))
            <a href="{{ \App\Support\PembayaranQris::tautanResi($o->courier, $o->tracking_number) }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-lp-deep">Cek resi di situs {{ $o->courier }}</a>
        @endif
        @if ($o->peristiwaPengiriman->isNotEmpty())
            <ol class="mt-4 space-y-2.5 text-sm">
                @foreach ($o->peristiwaPengiriman as $ev)
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-lp-deep text-[10px] font-bold text-white">✓</span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium text-slate-700">{{ $ev->judul }}</span>
                            @if ($ev->keterangan)<span class="block text-xs text-slate-500">{{ $ev->keterangan }}</span>@endif
                        </span>
                        <span class="tnum shrink-0 text-[11px] text-slate-400">{{ $ev->created_at->translatedFormat('d M H:i') }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
        @if (in_array($o->status, ['paid', 'packed', 'shipped', 'done'], true))
            <form method="POST" action="/pesanan/{{ $o->id }}/linimasa-kirim" class="mt-3 space-y-2.5">
                @csrf
                <input name="judul" required maxlength="120" placeholder="Judul kabar, misalnya Paket tiba di kota tujuan" class="w-full rounded-2xl border border-slate-200 bg-lp-bg px-3.5 py-2.5 text-sm outline-none focus:border-lp-primary">
                <textarea name="keterangan" rows="2" maxlength="500" placeholder="Keterangan tambahan untuk pembeli (opsional)" class="w-full rounded-2xl border border-slate-200 bg-lp-bg px-3.5 py-2.5 text-sm outline-none focus:border-lp-primary"></textarea>
                <button class="btn-press rounded-full border border-lp-primary bg-white px-4 py-2 text-sm font-semibold text-lp-deep">Tambah kabar pengiriman</button>
            </form>
        @endif
    </div>

    @if (! empty($o->auditPembayaran) && $o->auditPembayaran->isNotEmpty())
        <div class="mt-5 border-t border-slate-100 pt-4">
            <p class="text-sm font-semibold text-lp-ink">Riwayat keputusan</p>
            <ul class="mt-2 space-y-1.5 text-[13px] leading-relaxed text-slate-500">
                @foreach ($o->auditPembayaran as $log)
                    <li><span class="tnum text-slate-400">{{ $log->created_at->translatedFormat('d M H:i') }}</span> · {{ $log->reason }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
