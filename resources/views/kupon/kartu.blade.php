        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <p class="font-display font-bold text-lp-ink">{{ $k->kode }}</p>
                <span class="rounded-md bg-lp-sky/20 px-2 py-0.5 text-xs font-semibold text-lp-deep">{{ $k->jenisLabel() }}</span>
                <span class="rounded-md bg-lp-bg px-2 py-0.5 text-xs font-semibold text-lp-deep">{{ $k->statusLabel() }}</span>
                @if ($k->sumber === 'agen')
                    <span class="rounded-md bg-lp-green/15 px-2 py-0.5 text-xs font-semibold text-lp-deep ring-1 ring-lp-green/40">Dibuat Nara dalam pagar pemilik</span>
                @endif
                <span class="text-xs text-slate-500">{{ $k->syaratTeks() }}</span>
            </div>
            @if ($k->catatan_pagar)
                <p class="mt-1 text-[11px] text-slate-400">{{ $k->catatan_pagar }}</p>
            @endif
            <p class="tnum mt-2 text-xs text-slate-500">
                Dilihat {{ $k->statistik['dilihat'] }} · klaim {{ $k->statistik['klaim'] }} · dipakai {{ $k->statistik['pakai'] }}
                · konversi {{ $k->statistik['konversi'] === null ? 'belum ada klaim' : $k->statistik['konversi'] . '%' }}
                · potongan Rp{{ number_format($k->statistik['potongan'], 0, ',', '.') }}
                · omzet Rp{{ number_format($k->statistik['omzet'], 0, ',', '.') }}
                @if ($k->kuota_total !== null)
                    · sisa kuota {{ max(0, $k->kuota_total - $k->terpakai_count) }} dari {{ $k->kuota_total }}
                @endif
            </p>
            @include('partials.catatan-terkait', ['jenis' => 'kupon', 'targetId' => $k->id, 'storeId' => $k->store_id])
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" class="btn-press rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-lp-deep" data-salin-kode="{{ $k->kode }}">Salin kode</button>
                <a href="/kupon/{{ $k->id }}/pratinjau" class="btn-press rounded-xl border border-lp-primary px-3 py-1.5 text-xs font-semibold text-lp-deep">Pratinjau pembeli + QR</a>
                <a href="/kupon?ubah={{ $k->id }}" class="btn-press rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-lp-deep">Ubah</a>
                <form method="POST" action="/kupon/{{ $k->id }}/duplikat">@csrf
                    <button class="btn-press rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-lp-deep">Duplikat</button>
                </form>
                <form method="POST" action="/kupon/{{ $k->id }}/saklar">@csrf
                    <button class="btn-press rounded-xl border border-lp-primary px-3 py-1.5 text-xs font-semibold text-lp-deep">{{ $k->berlaku() ? 'Matikan' : 'Aktifkan' }}</button>
                </form>
                <form method="POST" action="/catatan/cepat">@csrf
                    <input type="hidden" name="jenis" value="kupon"><input type="hidden" name="target_id" value="{{ $k->id }}">
                    <button class="btn-press rounded-xl border border-lp-primary px-3 py-1.5 text-xs font-semibold text-lp-deep">+ Catatan cepat</button>
                </form>
                <form method="POST" action="/kupon/{{ $k->id }}/hapus" onsubmit="return confirm('Hapus kupon {{ $k->kode }}? Riwayat pesanan tetap tercatat.')">@csrf
                    <button class="btn-press rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600">Hapus</button>
                </form>
            </div>
        </div>
