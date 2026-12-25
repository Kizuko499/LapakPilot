@include('pagar._ongkir')
<form method="POST" action="/pagar">
    @csrf
    <section class="nara-seksi" data-lipat-seksi="pagar" aria-labelledby="judul-pagar-nara">
    <div class="nara-seksi-kepala">
        <div class="min-w-0">
            <h3 id="judul-pagar-nara" class="font-display">Pagar harga dan aturan Nara</h3>
            <p>Agen tidak akan pernah melewati pagar ini. Angka final selalu dihitung server, bukan oleh model bahasa.</p>
        </div>
        <button type="button" class="nara-seksi-lipat" data-lipat-tombol aria-expanded="true" aria-controls="isi-pagar-nara" aria-label="Tutup bagian Pagar harga dan aturan Nara">
            <span data-lipat-label>Tutup</span><svg class="nara-seksi-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
        </button>
    </div>
    <div class="nara-seksi-isi" id="isi-pagar-nara"><div class="nara-seksi-isi-dalam">
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium">Diskon maksimum (%)</span>
                <input type="number" name="max_discount_percent" min="0" max="90" value="{{ $guardrail->max_discount_percent }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <p class="rounded-lg bg-lp-bg px-4 py-3 text-xs leading-relaxed text-slate-500">Batas nominal keputusan mandiri Nara diatur satu tempat di Batasan Nara di atas, tidak diulang di sini.</p>
            <label class="block">
                <span class="text-sm font-medium">Biaya platform / marketplace (%)</span>
                <input type="number" name="platform_fee_percent" min="0" max="50" value="{{ $guardrail->platform_fee_percent }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <span class="mt-1 block text-xs text-slate-400">Dipakai Audit Margin dan hitung laba kotor di Rekap.</span>
            </label>
            <label class="block">
                <span class="text-sm font-medium">Margin bersih minimum (%)</span>
                <input type="number" name="min_margin_percent" min="0" max="80" value="{{ $guardrail->min_margin_percent }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <span class="mt-1 block text-xs text-slate-400">Produk di bawah ambang ini akan diusulkan naik harga oleh Nara, menunggu persetujuanmu.</span>
            </label>
            <label class="block">
                <span class="text-sm font-medium">Nada bicara Nara</span>
                <select name="tone" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach (['ramah', 'santai', 'formal'] as $nada)
                        <option value="{{ $nada }}" @selected($lpStore->tone === $nada)>{{ ucfirst($nada) }}</option>
                    @endforeach
                </select>
            </label>
            <p class="rounded-lg bg-lp-bg px-4 py-3 text-xs leading-relaxed text-slate-500 md:col-span-2">Jam aktif Nara, termasuk pilihan selalu aktif 24 jam, diatur satu tempat di Batasan Nara di atas.</p>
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
                <span>Persetujuan semua balasan Nara
                    <span class="block text-xs text-slate-500">Aktif: draf balasan Nara masuk Antrean Persetujuan dan belum dikirim ke pembeli. Pembeli hanya diberi tahu sedang menunggu pemilik. Setujui untuk mengirim draf persis seperti tertulis, tolak untuk membatalkannya. Pagar harga, batas pesanan, refund, dan komplain tetap berlaku.</span>
                </span>
            </label>
        </div>
        <div class="mt-4 flex items-center gap-2 rounded-lg bg-lp-bg px-4 py-3 text-sm">
            <span class="font-semibold text-lp-deep">Menyetujui refund:</span>
            <span>selalu manusia. Izin ini terkunci untuk agen dan tidak bisa dibuka dari halaman ini.</span>
        </div>
        <div class="nara-seksi-aksi"><button type="submit" class="btn-press nara-seksi-simpan">Simpan Pagar</button></div>
    </div></div>
    </section>

    <section class="nara-seksi" data-lipat-seksi="lantai" aria-labelledby="judul-lantai-nara">
    <div class="nara-seksi-kepala">
        <div class="min-w-0">
            <h3 id="judul-lantai-nara" class="font-display">Harga lantai per produk</h3>
            <p>Di bawah angka ini Nara berhenti menawar dan meminta persetujuanmu. Kosongkan lalu matikan nego untuk harga pas.</p>
        </div>
        <button type="button" class="nara-seksi-lipat" data-lipat-tombol aria-expanded="true" aria-controls="isi-lantai-nara" aria-label="Tutup bagian Harga lantai per produk">
            <span data-lipat-label>Tutup</span><svg class="nara-seksi-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
        </button>
    </div>
    <div class="nara-seksi-isi" id="isi-lantai-nara"><div class="nara-seksi-isi-dalam">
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
        <div class="nara-seksi-aksi"><button type="submit" class="btn-press nara-seksi-simpan">Simpan Pagar</button></div>
    </div></div>
    </section>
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
    // Lipat buka Ongkir, Pagar, Harga lantai: animasi halus, pilihan
    // diingat per bagian, anchor pagar dan error validasi membuka lagi.
    document.querySelectorAll('[data-lipat-seksi]').forEach(function (seksi) {
        var tombol = seksi.querySelector('[data-lipat-tombol]');
        var isi = seksi.querySelector('.nara-seksi-isi');
        var label = seksi.querySelector('[data-lipat-label]');
        var kunci = 'lp-lipat-nara-' + seksi.dataset.lipatSeksi;
        function atur(terbuka, simpan) {
            seksi.classList.toggle('terlipat', !terbuka);
            tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            tombol.setAttribute('aria-label', (terbuka ? 'Tutup' : 'Buka') + ' bagian ' + seksi.querySelector('h3').textContent.trim());
            label.textContent = terbuka ? 'Tutup' : 'Buka';
            if ('inert' in isi) isi.inert = !terbuka;
            if (simpan) { try { localStorage.setItem(kunci, terbuka ? 'buka' : 'tutup'); } catch (e) {} }
        }
        var awalBuka = true;
        try { awalBuka = localStorage.getItem(kunci) !== 'tutup'; } catch (e) {}
        if (window.location.hash === '#pagar-harga' && seksi.dataset.lipatSeksi === 'pagar') awalBuka = true;
        if (document.querySelector('[role="alert"]')) awalBuka = true;
        atur(awalBuka, false);
        tombol.addEventListener('click', function () {
            atur(tombol.getAttribute('aria-expanded') !== 'true', true);
        });
    });
</script>
