@php
    $k = \App\Support\NegoLanjutanPenjual::konteks($n);
    $lantai = \App\Support\NegoLanjutanPenjual::lantaiEfektif($n);
    $tawaran = \App\Support\NegoLanjutanPenjual::tawaranPembeli($n);
    $qty = \App\Support\NegoLanjutanPenjual::qty($n);
    $ronde = \App\Support\NegoLanjutanPenjual::ronde($n);
    $margin = \App\Support\NegoLanjutanPenjual::marginPersen($n, (int) $n->harga_terakhir);
    $rekomendasi = \App\Support\NegoLanjutanPenjual::rekomendasi($n);
    $opsiCounter = $n->status === 'pending' ? \App\Support\NegoLanjutanPenjual::opsiCounter($n) : [];
    $sensitif = \App\Support\NegoLanjutanPenjual::sensitif($n);
    $riwayat = \App\Support\NegoLanjutanPenjual::riwayat($n);
    $warnaStatus = match ($n->status) {
        'approved', 'counter' => 'bg-lp-green/20 text-lp-deep',
        'rejected', 'expired' => 'bg-slate-100 text-slate-500',
        default => 'bg-lp-sky/25 text-lp-deep',
    };
@endphp
<article class="rise rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" data-nego-kartu="{{ $n->id }}">
    <div class="flex flex-wrap items-start gap-3">
        <div class="min-w-0 flex-1">
            <p class="font-display font-bold text-slate-800">{{ $k['produk'] }}</p>
            <p class="mt-0.5 text-xs text-slate-500">
                Pembeli {{ $k['pembeli'] }} · {{ $qty }} pcs · diajukan {{ $n->created_at->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y H.i') }} WIB
                · umur {{ \App\Support\NegoLanjutanPenjual::umurLabel($n) }}
            </p>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $warnaStatus }}">
            {{ \App\Support\NegoLanjutanPenjual::label($n->status) }}
        </span>
    </div>

    @if ($n->status === 'pending')
        <p class="mt-2 text-xs font-semibold text-lp-deep">
            Batas keputusan {{ \App\Support\NegoLanjutanPenjual::batasKeputusan($n)->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y H.i') }} WIB
            · {{ \App\Support\NegoLanjutanPenjual::sisaLabel(\App\Support\NegoLanjutanPenjual::batasKeputusan($n)) }}
            @if ($n->escalated_at)
                · dieskalasi ke pemilik
            @elseif ($n->reminded_at)
                · pengingat terkirim tercatat {{ $n->reminder_count }}x
            @endif
        </p>
    @endif
    @if (in_array($n->status, ['approved', 'counter'], true) && $n->berlaku_sampai_at)
        <p class="mt-2 text-xs font-semibold text-lp-deep">
            Berlaku sampai {{ $n->berlaku_sampai_at->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y H.i') }} WIB
            · {{ \App\Support\NegoLanjutanPenjual::sisaLabel($n->berlaku_sampai_at) }}
            · maks {{ $n->maks_ronde }} ronde
            · diputuskan {{ ($n->keputusan_via ?? 'manual') === 'otomatis' ? 'aturan otomatis pemilik' : 'manual oleh penjual' }}
        </p>
    @endif
    @if ($sensitif && $n->status === 'pending')
        <p class="mt-2 rounded-xl bg-lp-bg px-3 py-2 text-xs font-semibold text-lp-deep">{{ $sensitif }} Aturan otomatis tidak akan menyentuh pengajuan ini.</p>
    @endif

    <div class="mt-3 grid grid-cols-2 gap-2 text-center text-xs sm:grid-cols-4">
        <div class="rounded-xl bg-slate-50 p-3">
            <p class="text-slate-400">Harga katalog</p>
            <p class="tnum mt-1 font-bold text-slate-800">{{ $k['harga_katalog'] ? 'Rp' . number_format($k['harga_katalog'], 0, ',', '.') : '-' }}</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <p class="text-slate-400">Harga terakhir</p>
            <p class="tnum mt-1 font-bold text-lp-deep">Rp{{ number_format($n->harga_terakhir, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <p class="text-slate-400">Tawaran pembeli</p>
            <p class="tnum mt-1 font-bold text-slate-800">{{ $tawaran ? 'Rp' . number_format($tawaran, 0, ',', '.') : 'Belum menyebut' }}</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <p class="text-slate-400">Lantai efektif, khusus penjual</p>
            <p class="tnum mt-1 font-bold text-slate-800">Rp{{ number_format($lantai, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <p class="text-slate-400">Margin harga terakhir</p>
            <p class="tnum mt-1 font-bold text-slate-800">{{ $margin !== null ? $margin . '%' : 'Modal belum tercatat' }}</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <p class="text-slate-400">Stok dan terjual</p>
            <p class="tnum mt-1 font-bold text-slate-800">{{ $k['stok'] ?? '-' }} pcs · {{ $k['terjual'] ?? 0 }} terjual</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <p class="text-slate-400">Ronde tercatat</p>
            <p class="tnum mt-1 font-bold text-slate-800">{{ $ronde }} ronde · {{ $k['jumlah_pesan'] }} pesan</p>
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <p class="text-slate-400">Nilai pengajuan</p>
            <p class="tnum mt-1 font-bold text-slate-800">Rp{{ number_format(\App\Support\NegoLanjutanPenjual::nilai($n), 0, ',', '.') }}</p>
        </div>
    </div>

    <p class="mt-3 text-xs leading-relaxed text-slate-500">
        Riwayat pembeli di toko ini: {{ $k['pesanan_pembeli'] }} pesanan, {{ $k['pesanan_selesai'] }} selesai,
        total belanja Rp{{ number_format($k['total_belanja'], 0, ',', '.') }}.
        Pengajuan lanjut nego sebelumnya {{ $k['pengajuan_sebelumnya'] }}x.
        @if ($k['kategori'])
            Kategori {{ $k['kategori'] }}.
        @endif
    </p>
    @if ($k['pesan_terakhir'])
        <blockquote class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600">
            Pesan terakhir pembeli: {{ $k['pesan_terakhir'] }}
        </blockquote>
    @endif

    <div class="mt-3 rounded-xl border border-lp-sky/50 bg-lp-bg px-3 py-3">
        <p class="text-sm font-bold text-lp-deep">{{ $rekomendasi['label'] }}</p>
        <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs leading-relaxed text-slate-600">
            @foreach ($rekomendasi['alasan'] as $alasan)
                <li>{{ $alasan }}</li>
            @endforeach
        </ul>
        <p class="mt-1 text-xs text-slate-400">Rekomendasi dihitung server dari data toko sendiri. Keputusan tetap di tanganmu, kecuali aturan otomatis pemilik yang aman di dalam pagar.</p>
    </div>

    @if ($n->counter_harga)
        <p class="mt-3 text-sm font-semibold text-slate-700">
            Counter terkirim Rp{{ number_format($n->counter_harga, 0, ',', '.') }}
            @if ($n->counterKupon)
                dengan kupon {{ $n->counterKupon->kode }} hemat Rp{{ number_format($n->counter_diskon_kupon, 0, ',', '.') }} saat deal terbentuk
            @endif
        </p>
    @endif
    @if ($n->omzet_diselamatkan > 0)
        <p class="mt-2 rounded-xl bg-lp-green/15 px-3 py-2 text-sm font-bold text-lp-deep">
            Omzet diselamatkan Rp{{ number_format($n->omzet_diselamatkan, 0, ',', '.') }} dari pesanan #{{ $n->pesanan_diselamatkan_id }}
        </p>
    @endif
    @if ($n->catatan_internal)
        <p class="mt-2 text-xs text-slate-500">Catatan internal, tidak dikirim ke pembeli: {{ $n->catatan_internal }}</p>
    @endif

    <details class="mt-3">
        <summary class="cursor-pointer text-xs font-bold text-lp-deep">Riwayat ringkas</summary>
        <ol class="mt-2 space-y-1.5 border-l-2 border-lp-sky/50 pl-3 text-xs leading-relaxed text-slate-600">
            @foreach ($riwayat as $baris)
                <li>
                    @if ($baris['waktu'])
                        <span class="tnum font-semibold text-slate-500">{{ $baris['waktu']->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M H.i') }}</span>
                    @endif
                    {{ $baris['teks'] }}
                </li>
            @endforeach
        </ol>
    </details>

    @if ($n->status === 'pending')
        <div class="mt-4 space-y-3">
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="/nego-lanjutan/{{ $n->id }}/putuskan">
                    @csrf
                    <input type="hidden" name="keputusan" value="setuju">
                    <button class="btn-press rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Setujui, buka nego lagi</button>
                </form>
                <a href="/kotak-masuk/{{ $n->conversation_id }}" class="btn-press inline-flex items-center rounded-full border border-lp-primary px-4 py-2.5 text-sm font-semibold text-lp-deep">Lihat chat gagal</a>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-500">Counter sekali klik, harga dihitung server di dalam pagar</p>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($opsiCounter as $opsi)
                        <form method="POST" action="/nego-lanjutan/{{ $n->id }}/putuskan" class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            @csrf
                            <input type="hidden" name="keputusan" value="counter_{{ $opsi['jenis'] }}">
                            <p class="text-sm font-bold text-slate-800">{{ $opsi['label'] }}</p>
                            <p class="tnum mt-0.5 text-lg font-bold text-lp-deep">
                                Rp{{ number_format($opsi['harga'], 0, ',', '.') }}
                                @if (! empty($opsi['net_per_unit']))
                                    <span class="text-xs font-semibold text-slate-500">net Rp{{ number_format($opsi['net_per_unit'], 0, ',', '.') }} sesudah kupon</span>
                                @endif
                            </p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $opsi['keterangan'] }}</p>
                            <p class="mt-1 text-xs text-slate-400">Margin {{ $opsi['margin'] !== null ? $opsi['margin'] . '%' : 'belum tercatat' }}</p>
                            <button class="btn-press mt-2 rounded-full bg-lp-deep px-4 py-2 text-xs font-bold text-white">Kirim counter ini</button>
                        </form>
                    @endforeach
                </div>
            </div>
            <form method="POST" action="/nego-lanjutan/{{ $n->id }}/putuskan" class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                @csrf
                <input type="hidden" name="keputusan" value="tolak">
                <input type="text" name="alasan" maxlength="300" placeholder="Alasan tolak ke pembeli, opsional" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input type="text" name="catatan" maxlength="500" placeholder="Catatan internal, tidak dikirim" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button class="btn-press justify-self-start rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">Tolak pengajuan</button>
            </form>
        </div>
    @else
        <div class="mt-3">
            <a href="/kotak-masuk/{{ $n->conversation_id }}" class="btn-press inline-flex items-center rounded-full border border-lp-primary px-4 py-2 text-xs font-semibold text-lp-deep">Lihat chat</a>
        </div>
    @endif
</article>
