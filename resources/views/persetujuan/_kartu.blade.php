<article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" data-kartu-antrean>
    <div class="flex flex-wrap items-center gap-2">
        <span class="rounded-full bg-lp-sky/25 px-2.5 py-1 text-xs font-semibold text-lp-deep">{{ \App\Support\AntreanPersetujuan::label($a->type) }}</span>
        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ \App\Support\AntreanPersetujuan::prioritas($a) === 'Mendesak' ? 'bg-lp-deep text-white' : 'bg-slate-100 text-lp-deep' }}">Prioritas {{ \App\Support\AntreanPersetujuan::prioritas($a) }} · skor {{ \App\Support\AntreanPersetujuan::skor($a) }}</span>
        @if (\App\Support\AntreanPersetujuan::sensitif($a))
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-lp-deep">Sensitif, wajib manusia</span>
        @endif
        @if ($a->escalated_at)
            <span class="rounded-full bg-lp-deep px-2.5 py-1 text-xs font-semibold text-white">Dieskalasi</span>
        @endif
        <span class="ml-auto text-xs text-slate-400">{{ $a->created_at->translatedFormat('d M H:i') }}</span>
    </div>
    <p class="mt-3 font-semibold text-slate-800">{{ $a->proposal }}</p>
    <p class="mt-1 text-sm text-slate-500">{{ $a->reason }}</p>
    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
        <span>Umur <b class="text-slate-700">{{ \App\Support\AntreanPersetujuan::umurLabel($a) }}</b></span>
        <span>Batas <b class="text-slate-700">{{ \App\Support\AntreanPersetujuan::batasWaktu($a)->translatedFormat('d M H:i') }}</b> ({{ \App\Support\AntreanPersetujuan::sisaLabel($a) }})</span>
        @if ($a->reminder_count > 0)
            <span>Pengingat terkirim tercatat {{ $a->reminder_count }} kali</span>
        @endif
    </div>

    <div class="mt-3 grid grid-cols-2 gap-2 text-center text-xs sm:grid-cols-3">
        <div class="rounded-xl bg-slate-50 p-2.5"><p class="text-slate-400">Dampak omzet</p><p class="mt-0.5 font-bold text-slate-800">Rp{{ number_format(\App\Support\AntreanPersetujuan::dampak($a)['omzet'], 0, ',', '.') }}</p></div>
        <div class="rounded-xl bg-slate-50 p-2.5"><p class="text-slate-400">Margin</p><p class="mt-0.5 font-bold text-slate-800">Rp{{ number_format(\App\Support\AntreanPersetujuan::dampak($a)['margin_rp'], 0, ',', '.') }}@if (\App\Support\AntreanPersetujuan::dampak($a)['margin_persen'] !== null) ({{ \App\Support\AntreanPersetujuan::dampak($a)['margin_persen'] }}%)@endif</p></div>
        <div class="rounded-xl bg-slate-50 p-2.5"><p class="text-slate-400">Stok sesudah</p><p class="mt-0.5 font-bold text-slate-800">{{ \App\Support\AntreanPersetujuan::dampak($a)['stok_sesudah'] ?? '-' }}@if (\App\Support\AntreanPersetujuan::dampak($a)['stok_sekarang'] !== null) dari {{ \App\Support\AntreanPersetujuan::dampak($a)['stok_sekarang'] }}@endif</p></div>
        <div class="rounded-xl bg-slate-50 p-2.5"><p class="text-slate-400">Hemat pembeli</p><p class="mt-0.5 font-bold text-slate-800">Rp{{ number_format(\App\Support\AntreanPersetujuan::dampak($a)['hemat_pembeli'], 0, ',', '.') }}</p></div>
        <div class="rounded-xl bg-slate-50 p-2.5"><p class="text-slate-400">Nilai keputusan</p><p class="mt-0.5 font-bold text-slate-800">Rp{{ number_format(\App\Support\AntreanPersetujuan::dampak($a)['nilai'], 0, ',', '.') }}</p></div>
        <div class="rounded-xl bg-slate-50 p-2.5"><p class="text-slate-400">Risiko</p><p class="mt-0.5 font-bold text-lp-deep">{{ \App\Support\AntreanPersetujuan::dampak($a)['risiko'] }}</p></div>
    </div>
    <p class="mt-2 text-xs text-slate-500">{{ \App\Support\AntreanPersetujuan::dampak($a)['alasan_risiko'] }}
        @if (\App\Support\AntreanPersetujuan::dampak($a)['harga_lantai'])
            Harga lantai toko Rp{{ number_format(\App\Support\AntreanPersetujuan::dampak($a)['harga_lantai'], 0, ',', '.') }}, hanya untuk penjual.
        @endif
    </p>

    @if (\App\Support\AntreanPersetujuan::konteks($a)['pembeli'] || \App\Support\AntreanPersetujuan::konteks($a)['produk'])
        <div class="mt-3 rounded-xl bg-lp-bg p-3 text-xs text-slate-600">
            <p><b class="text-slate-800">Konteks:</b>
                @if (\App\Support\AntreanPersetujuan::konteks($a)['pembeli']) Pembeli {{ \App\Support\AntreanPersetujuan::konteks($a)['pembeli'] }} · {{ \App\Support\AntreanPersetujuan::konteks($a)['riwayat_pembeli'] }} pesanan tercatat · total Rp{{ number_format(\App\Support\AntreanPersetujuan::konteks($a)['total_belanja'] ?? 0, 0, ',', '.') }}. @endif
                @if (\App\Support\AntreanPersetujuan::konteks($a)['produk']) Produk {{ \App\Support\AntreanPersetujuan::konteks($a)['produk'] }}@if (\App\Support\AntreanPersetujuan::konteks($a)['kategori']) ({{ \App\Support\AntreanPersetujuan::konteks($a)['kategori'] }})@endif · stok {{ \App\Support\AntreanPersetujuan::konteks($a)['stok'] ?? '-' }} · terjual {{ \App\Support\AntreanPersetujuan::konteks($a)['terjual'] ?? 0 }}. @endif
                @if (\App\Support\AntreanPersetujuan::konteks($a)['pesanan_id']) Pesanan #{{ \App\Support\AntreanPersetujuan::konteks($a)['pesanan_id'] }} status {{ \App\Support\AntreanPersetujuan::konteks($a)['pesanan_status'] }}. @endif
            </p>
            @if (\App\Support\AntreanPersetujuan::konteks($a)['pesan_terakhir'])
                <p class="mt-1">Pesan terakhir pembeli: "{{ \App\Support\AntreanPersetujuan::konteks($a)['pesan_terakhir'] }}"</p>
            @endif
        </div>
    @endif

    @if ($a->type === 'agent_reply' && $a->payload)
        <div class="mt-3 space-y-2 text-sm">
            <div class="rounded-xl bg-slate-50 p-3"><p class="font-semibold text-slate-500">Pesan pembeli</p><p class="mt-1 whitespace-pre-line">{{ $a->payload['buyer_text'] ?? '' }}</p></div>
            <div class="rounded-xl border border-lp-sky/60 bg-lp-bg p-3"><p class="font-semibold text-lp-deep">Draf balasan Nara, belum terkirim</p><p class="mt-1 whitespace-pre-line">{{ $a->payload['body'] ?? '' }}</p></div>
        </div>
    @endif
    @if ($a->type === 'margin' && $a->payload)
        <p class="mt-2 text-sm">Harga sekarang <b>Rp{{ number_format($a->payload['old_price'] ?? 0, 0, ',', '.') }}</b> menjadi usul <b class="text-lp-deep">Rp{{ number_format($a->payload['new_price'] ?? 0, 0, ',', '.') }}</b></p>
    @endif
    @if ($a->type === 'catalog' && $a->payload)
        <div class="mt-2 grid grid-cols-1 gap-2 text-xs">
            <div class="rounded-xl bg-slate-50 p-3"><p class="font-semibold text-slate-500">Sebelum</p><p class="mt-1 whitespace-pre-line">{{ $a->payload['before'] ?? '(kosong)' }}</p></div>
            <div class="rounded-xl bg-lp-bg p-3"><p class="font-semibold text-lp-deep">Sesudah (usul Nara)</p><p class="mt-1 whitespace-pre-line">{{ $a->payload['after'] ?? '' }}</p></div>
        </div>
    @endif
    @if ($a->type === 'restock' && !empty($a->payload['alternatives']))
        <div class="mt-2 text-xs">
            <p class="font-semibold text-slate-500">Perbandingan pemasok</p>
            <ul class="mt-1 space-y-1">
                @foreach ($a->payload['alternatives'] as $alt)
                    <li>{{ $alt['name'] }}: Rp{{ number_format($alt['unit_price'], 0, ',', '.') }}/pcs · MOQ {{ $alt['moq'] }} · total Rp{{ number_format($alt['total'], 0, ',', '.') }}@if (($a->payload['supplier_id'] ?? null) === $alt['supplier_id']) <span class="font-semibold text-lp-deep">(pilihan Nara)</span>@endif</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($a->status === 'pending')
        <form method="POST" action="/persetujuan/{{ $a->id }}/setujui" class="mt-4" data-form-setujui>
            @csrf
            @if (!empty($fokusMode))<input type="hidden" name="kembali" value="fokus">@endif
            <details class="rounded-xl border border-slate-200 p-3">
                <summary class="cursor-pointer text-sm font-semibold text-lp-deep">Edit sebelum setujui, syarat, counter, catatan</summary>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @if (in_array($a->type, ['below_floor', 'over_limit', 'margin'], true))
                        <label class="text-xs font-semibold text-slate-500">Harga edit (Rp)
                            <input type="number" name="edit_harga" min="1000" step="500" placeholder="{{ \App\Support\AntreanPersetujuan::hargaSatuan($a) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                    @endif
                    @if (in_array($a->type, ['below_floor', 'over_limit', 'restock'], true))
                        <label class="text-xs font-semibold text-slate-500">Jumlah edit
                            <input type="number" name="edit_qty" min="1" max="10000" placeholder="{{ \App\Support\AntreanPersetujuan::qty($a) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                    @endif
                    @if (in_array($a->type, ['below_floor', 'over_limit', 'deal_approval'], true))
                        <label class="text-xs font-semibold text-slate-500">Counter harga (Rp), isi bila menawar balik
                            <input type="number" name="counter_harga" min="1000" step="500" placeholder="Kosongkan bila setuju apa adanya" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                    @endif
                    <label class="text-xs font-semibold text-slate-500">Syarat untuk pembeli
                        <input type="text" name="syarat" maxlength="300" placeholder="Mis. berlaku hari ini, satu pcs per pembeli" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    <label class="text-xs font-semibold text-slate-500 sm:col-span-2">Catatan internal, tidak dikirim ke pembeli
                        <input type="text" name="catatan" maxlength="500" placeholder="Alasan keputusan untuk riwayat toko" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    @if ($a->type === 'agent_reply')
                        <label class="text-xs font-semibold text-slate-500 sm:col-span-2">Edit draf balasan
                            <textarea name="edit_body" rows="3" maxlength="2000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $a->payload['body'] ?? '' }}</textarea>
                        </label>
                    @endif
                    @if ($a->type === 'catalog')
                        <label class="text-xs font-semibold text-slate-500 sm:col-span-2">Edit deskripsi
                            <textarea name="edit_deskripsi" rows="4" maxlength="3000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $a->payload['after'] ?? '' }}</textarea>
                        </label>
                    @endif
                </div>
            </details>
            <div class="mt-3 flex flex-wrap gap-2">
                <button class="btn-press rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white hover:bg-lp-deep" data-tombol-setujui>Setujui</button>
                <a href="/persetujuan/{{ $a->id }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">Detail</a>
                @if ($a->conversation)
                    <button type="submit" form="ambil-alih-{{ $a->id }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">Ambil alih chat</button>
                @endif
            </div>
        </form>
        <form method="POST" action="/persetujuan/{{ $a->id }}/tolak" class="mt-3" data-form-tolak>
            @csrf
            @if (!empty($fokusMode))<input type="hidden" name="kembali" value="fokus">@endif
            <details class="rounded-xl border border-slate-200 p-3">
                <summary class="cursor-pointer text-sm font-semibold text-lp-deep">Alasan tolak cepat dan pola</summary>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($alasanCepat as $alasan)
                        <button type="button" class="rounded-full border border-slate-300 px-3 py-1.5 text-xs" onclick="this.closest('form').querySelector('[name=alasan]').value=this.textContent.trim()">{{ $alasan }}</button>
                    @endforeach
                    @foreach ($pola as $p)
                        <button type="button" class="rounded-full bg-lp-sky/25 px-3 py-1.5 text-xs font-semibold text-lp-deep" onclick="this.closest('form').querySelector('[name=alasan]').value=@js($p->template);this.closest('form').querySelector('[name=pola_id]').value={{ $p->id }}">{{ $p->label }} ({{ $p->use_count }}x)</button>
                    @endforeach
                </div>
                <input type="hidden" name="pola_id" value="">
                <input type="text" name="alasan" maxlength="300" placeholder="Alasan yang dikirim sopan ke pembeli" class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <label class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                    <input type="checkbox" name="simpan_pola" value="1" class="h-4 w-4"> Simpan alasan ini sebagai pola toko
                </label>
            </details>
            <button class="btn-press mt-3 rounded-lg border border-lp-deep px-4 py-2 text-sm font-semibold text-lp-deep" data-tombol-tolak>Tolak</button>
        </form>
        @if ($a->conversation)
            <form id="ambil-alih-{{ $a->id }}" method="POST" action="/persetujuan/{{ $a->id }}/ambil-alih">@csrf</form>
        @endif
    @else
        <div class="mt-3 rounded-xl bg-slate-50 p-3 text-sm">
            <p><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $a->status === 'approved' ? 'bg-lp-green/30 text-lp-deep' : 'bg-lp-sky/25 text-lp-deep' }}">{{ $a->status === 'approved' ? 'Disetujui' : 'Ditolak' }}</span>
            <span class="text-slate-500">{{ $a->decided_by }} · {{ $a->decided_at?->translatedFormat('d M H:i') }} · lewat {{ $a->decided_via ?? 'manual' }}</span></p>
            @if ($a->outcome)<p class="mt-2"><b>Hasil:</b> {{ $a->outcome }}</p>@endif
            @if ($a->conditions)<p class="mt-1"><b>Syarat:</b> {{ $a->conditions }}</p>@endif
            @if ($a->counter_price)<p class="mt-1"><b>Counter:</b> Rp{{ number_format($a->counter_price, 0, ',', '.') }}</p>@endif
            @if ($a->reject_reason)<p class="mt-1"><b>Alasan tolak:</b> {{ $a->reject_reason }}</p>@endif
            @if ($a->decision_note)<p class="mt-1 text-slate-500"><b>Catatan internal:</b> {{ $a->decision_note }}</p>@endif
            @if ($a->edited_payload)<p class="mt-1 text-slate-500">Diedit sebelum diputuskan: {{ collect($a->edited_payload)->map(fn ($v, $k) => $k . ' = ' . $v)->implode(', ') }}</p>@endif
        </div>
    @endif
</article>
