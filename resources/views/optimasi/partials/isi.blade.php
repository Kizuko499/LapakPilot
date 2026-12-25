@php
    $bagianOptimasi = $bagianOptimasi ?? 'semua';
    $rp = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
    $kelasKartu = 'min-w-0 rounded-2xl bg-white p-4 shadow-sm sm:p-5';
    $kelasTombol = 'inline-flex min-h-11 items-center justify-center rounded-xl bg-lp-primary px-4 py-2 text-sm font-semibold text-white';
    $kelasTombolLembut = 'inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-lp-deep';
@endphp
<style>
.opt-wrap{max-width:100%;overflow-x:clip}
.opt-wrap *{box-sizing:border-box}
.opt-chip{display:inline-flex;align-items:center;min-height:40px;padding:.45rem .8rem;border:1px solid #dbeafe;border-radius:999px;background:#fff;color:#1e40af;font-size:.82rem;font-weight:650;white-space:nowrap}
.opt-tab{display:flex;gap:2px;width:fit-content;max-width:100%;overflow-x:auto;padding:4px;border:1px solid #dbeafe;border-radius:999px;background:#eff6ff;scroll-padding-inline:12px}
.opt-tab .opt-chip{flex:none;min-height:38px;border-color:transparent;background:transparent}
.opt-tab .opt-chip:hover{background:rgb(125 211 252/.22)}
.opt-tab.lp-thumb-siap .opt-chip.aktif-seg{background:transparent;color:#fff}
.opt-swipe{display:flex;gap:.85rem;overflow-x:auto;scroll-snap-type:x mandatory;padding:.25rem .1rem .8rem;scrollbar-width:thin}
.opt-task{flex:0 0 min(86vw,340px);scroll-snap-align:start}
.opt-skeleton{height:118px;border-radius:1rem;background:linear-gradient(100deg,#e2e8f0 40%,#f8fafc 50%,#e2e8f0 60%);background-size:200% 100%;animation:opt-shimmer 1.2s infinite}
@keyframes opt-shimmer{to{background-position:-200% 0}}
@media (prefers-reduced-motion:reduce){.opt-skeleton{animation:none}}
.opt-bar{height:8px;border-radius:999px;background:#e2e8f0;overflow:hidden}
.opt-bar>span{display:block;height:100%;border-radius:999px;background:#1d4ed8}
.opt-bawah{display:none}
@media (max-width:767px){
  .opt-wrap{padding-bottom:92px}
  .opt-bawah{position:fixed;left:12px;right:92px;bottom:calc(12px + env(safe-area-inset-bottom));z-index:40;display:grid;grid-template-columns:repeat(4,1fr);gap:6px;padding:8px;border:1px solid #dbeafe;border-radius:20px;background:rgba(255,255,255,.96);box-shadow:0 14px 36px rgba(23,37,84,.22)}
  .opt-bawah a{display:flex;min-height:52px;align-items:center;justify-content:center;border-radius:14px;color:#1e40af;font-size:.8rem;font-weight:750;text-align:center}
  .opt-bawah .lp-thumb{top:8px;bottom:8px;border-radius:14px}
  .opt-bawah.lp-thumb-siap a.aktif-seg{color:#fff}
}
html.gelap .opt-chip{background:#16233c;border-color:#24365a;color:#7dd3fc}
html.gelap .opt-skeleton{background:linear-gradient(100deg,#16233c 40%,#1d2e4e 50%,#16233c 60%);background-size:200% 100%}
html.gelap .opt-bar{background:#24365a}
html.gelap .opt-bawah{background:rgba(18,31,56,.97);border-color:#24365a}
html.gelap .opt-tab{background:#0e1b33;border-color:#24406f}
html.gelap .opt-tab .opt-chip{background:transparent;border-color:transparent;color:#7dd3fc}
html.gelap .opt-tab .opt-chip:hover{background:#1e3a5f}
html.gelap .opt-bawah a{color:#7dd3fc}
</style>
<div class="opt-wrap min-w-0">
    @if ($bagianOptimasi !== 'staf')
    <div id="opt-skeleton" class="opt-skeleton mb-4" aria-hidden="true"></div>
    <section class="{{ $kelasKartu }}">
        <p class="text-xs font-bold tracking-wide text-lp-primary uppercase">Pusat tugas hari ini</p>
        <h2 class="font-display mt-1 text-xl font-bold break-words text-slate-900 sm:text-2xl">{{ $bagianOptimasi === 'tugas' ? 'Tugas Optimasi' : 'Optimasi' }} {{ $toko->name }}</h2>
        <p class="mt-1 max-w-3xl text-sm break-words text-slate-500">Prioritas diurutkan dari data toko ini saja: persetujuan, pesanan macet, stok, harga, nego, dan pantauan server. Geser kartu tugas di HP, tombol utama ada di bawah layar.</p>
        <nav class="opt-tab lp-segmented mt-4" data-segmented data-segmented-grup="optimasi" aria-label="Tab bagian optimasi">
            <a class="opt-chip" href="#tugas">Tugas</a>
            <a class="opt-chip" href="#katalog">Katalog</a>
            <a class="opt-chip" href="#pesanan">Pesanan cepat</a>
            <a class="opt-chip" href="#nego">Nego</a>
            <a class="opt-chip" href="#kecepatan">Kecepatan</a>
            <a class="opt-chip" href="#keamanan">Keamanan</a>
            <a class="opt-chip" href="#onboarding">Onboarding</a>
            <a class="opt-chip" href="#pantauan">Pantauan</a>
            <a class="opt-chip" href="{{ $bagianOptimasi === 'semua' ? '#staf' : '/rekap-optimasi?tab=staf' }}">Staf</a>
        </nav>
        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-xl bg-lp-sky/15 p-3"><p class="tnum text-xl font-bold text-lp-deep">{{ $ringkas['persetujuan'] }}</p><p class="text-xs text-slate-500">persetujuan menunggu</p></div>
            <div class="rounded-xl bg-lp-sky/15 p-3"><p class="tnum text-xl font-bold text-lp-deep">{{ $ringkas['pesananLama'] }}</p><p class="text-xs text-slate-500">pesanan macet 24 jam</p></div>
            <div class="rounded-xl bg-lp-sky/15 p-3"><p class="tnum text-xl font-bold text-lp-deep">{{ $ringkas['stokHabis'] }}</p><p class="text-xs text-slate-500">stok habis</p></div>
            <div class="rounded-xl bg-lp-sky/15 p-3"><p class="tnum text-xl font-bold text-lp-deep">{{ $ringkas['stokMenipis'] }}</p><p class="text-xs text-slate-500">stok menipis</p></div>
            <div class="rounded-xl bg-lp-sky/15 p-3"><p class="tnum text-xl font-bold text-lp-deep">{{ $ringkas['hargaTidakSehat'] }}</p><p class="text-xs text-slate-500">harga tidak sehat</p></div>
            <div class="rounded-xl bg-lp-sky/15 p-3"><p class="tnum text-xl font-bold text-lp-deep">{{ $ringkas['tidakLaku'] }}</p><p class="text-xs text-slate-500">tidak laku 30 hari</p></div>
        </div>
        <div class="mt-4 rounded-xl border border-lp-sky/60 bg-lp-sky/10 p-3 text-sm break-words text-slate-600">
            @if ($geminiTerisi)
                <b class="text-lp-deep">Gemini terbaca di server.</b> Nilai kuncinya tidak ditampilkan di halaman ini. Angka harga, stok, dan pesanan tetap dari server toko.
            @else
                <b class="text-lp-deep">Gemini belum aktif di server ini.</b> Kunci Gemini belum diisi, isi sendiri lewat dashboard Kosting pada environment toko ini, jangan kirim lewat chat. Selama belum terisi, mesin lokal yang bekerja dari data toko.
            @endif
        </div>
    </section>

    <section id="tugas" class="mt-5 min-w-0 scroll-mt-24">
        <div class="flex items-end justify-between gap-3">
            <h3 class="font-display text-lg font-bold text-slate-900">Tugas prioritas</h3>
            <p class="text-xs text-slate-500">geser untuk melihat berikutnya</p>
        </div>
        <div class="opt-swipe mt-2" aria-label="Kartu tugas, bisa digeser">
            @foreach ($tugas as $t)
                <article class="opt-task rounded-2xl bg-white p-4 shadow-sm">
                    <span class="inline-flex rounded-full bg-lp-sky/25 px-2.5 py-1 text-xs font-bold text-lp-deep">{{ $t['level'] }}</span>
                    <h4 class="mt-3 font-semibold break-words text-slate-900">{{ $t['judul'] }}</h4>
                    <p class="mt-1 text-sm break-words text-slate-500">{{ $t['detail'] }}</p>
                    <a href="{{ $t['url'] }}" class="{{ $kelasTombol }} mt-4 w-full">{{ $t['aksi'] }}</a>
                </article>
            @endforeach
        </div>
    </section>

    <section id="katalog" class="{{ $kelasKartu }} mt-5 scroll-mt-24">
        <h3 class="font-display text-lg font-bold text-slate-900">Katalog dan aksi massal</h3>
        <p class="mt-1 text-sm break-words text-slate-500">Aksi massal katalog yang sudah ada tetap dipakai dari halaman Katalog: centang produk lalu aktifkan, nonaktifkan, arsipkan, pindah kategori, atau ekspor terpilih.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <a href="/katalog" class="{{ $kelasTombol }}">Buka aksi massal katalog</a>
            <a href="/katalog/ekspor.xlsx" class="{{ $kelasTombolLembut }}">Ekspor Excel katalog</a>
            <a href="/katalog/ekspor.csv" class="{{ $kelasTombolLembut }}">Ekspor CSV</a>
            <a href="/katalog/template-impor.csv" class="{{ $kelasTombolLembut }}">Template impor</a>
        </div>

        <div id="impor" class="mt-5 scroll-mt-24 rounded-2xl border border-slate-200 p-4">
            <h4 class="font-semibold text-slate-900">Impor CSV atau XLSX dengan pratinjau</h4>
            <p class="mt-1 text-sm break-words text-slate-500">Unggah dulu untuk melihat baris valid dan error per baris. Produk baru ditulis hanya setelah kamu menekan Terapkan baris valid. Kepala kolom mengikuti template, hasil ekspor Excel katalog juga bisa dipakai.</p>
            <form method="POST" action="/optimasi/impor/pratinjau" enctype="multipart/form-data" class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                @csrf
                <input type="file" name="berkas" required accept=".csv,.txt,.xlsx" class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2.5 text-sm" aria-label="Berkas impor katalog CSV atau XLSX">
                <button class="{{ $kelasTombol }}">Pratinjau impor</button>
            </form>
            @if ($impor)
                <div class="mt-4 rounded-xl bg-lp-sky/10 p-3 text-sm break-words text-slate-600">
                    Berkas <b>{{ $impor['berkas'] }}</b>: {{ count($impor['valid']) }} baris valid, {{ count($impor['error']) }} baris bermasalah. Pratinjau berlaku 15 menit untuk sesi ini.
                </div>
                @if ($impor['valid'])
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[560px] text-left text-sm">
                            <thead><tr class="border-b border-slate-200 text-xs text-slate-500"><th class="py-2 pr-3">Baris</th><th class="py-2 pr-3">Produk</th><th class="py-2 pr-3">Harga</th><th class="py-2 pr-3">Stok</th><th class="py-2">Status</th></tr></thead>
                            <tbody>
                            @foreach (array_slice($impor['valid'], 0, 20) as $v)
                                <tr class="border-b border-slate-100"><td class="py-2 pr-3">{{ $v['baris'] }}</td><td class="py-2 pr-3 break-words">{{ $v['name'] }}</td><td class="tnum py-2 pr-3">{{ $rp($v['price']) }}</td><td class="tnum py-2 pr-3">{{ $v['stock'] }}</td><td class="py-2">{{ $v['is_active'] ? 'Aktif' : 'Nonaktif' }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (count($impor['valid']) > 20)
                        <p class="mt-2 text-xs text-slate-500">Menampilkan 20 baris valid pertama dari {{ count($impor['valid']) }}.</p>
                    @endif
                @endif
                @if ($impor['error'])
                    <h5 class="mt-4 font-semibold text-lp-deep">Error per baris</h5>
                    <ul class="mt-2 space-y-1.5 text-sm break-words text-slate-600">
                        @foreach (array_slice($impor['error'], 0, 30) as $e)
                            <li class="rounded-lg bg-slate-50 px-3 py-2">Baris {{ $e['baris'] }}@if ($e['nama']) ({{ $e['nama'] }})@endif: {{ $e['pesan'] }}</li>
                        @endforeach
                    </ul>
                @endif
                @if ($impor['valid'])
                    <form method="POST" action="/optimasi/impor/terapkan" class="mt-4">
                        @csrf
                        <input type="hidden" name="token" value="{{ $impor['token'] }}">
                        <button class="{{ $kelasTombol }} w-full sm:w-auto">Terapkan {{ count($impor['valid']) }} baris valid</button>
                    </form>
                @endif
            @endif
        </div>

        <div class="mt-5 grid min-w-0 gap-4 lg:grid-cols-3">
            <div class="min-w-0">
                <h4 class="font-semibold text-slate-900">Peringatan stok</h4>
                @forelse ($stokDaftar as $p)
                    <a href="/katalog/{{ $p->id }}/ubah" class="mt-2 flex min-w-0 items-center gap-3 rounded-xl bg-slate-50 p-3">
                        @if ($p->image)
                            <img src="{{ $p->image }}" alt="{{ $p->name }}" loading="lazy" decoding="async" class="h-11 w-11 shrink-0 rounded-lg object-cover">
                        @endif
                        <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold text-slate-800">{{ $p->name }}</span><span class="text-xs text-slate-500">stok {{ $p->stock }}, terjual {{ $p->sold_count }}</span></span>
                    </a>
                @empty
                    <p class="mt-2 text-sm text-slate-500">Tidak ada produk aktif dengan stok 3 atau kurang.</p>
                @endforelse
            </div>
            <div class="min-w-0">
                <h4 class="font-semibold text-slate-900">Harga di bawah modal atau batas aman</h4>
                @forelse ($hargaTidakSehat as $p)
                    <a href="/katalog/{{ $p->id }}/ubah" class="mt-2 block min-w-0 rounded-xl bg-slate-50 p-3">
                        <span class="block truncate text-sm font-semibold text-slate-800">{{ $p->name }}</span>
                        <span class="tnum block text-xs text-slate-500">jual {{ $rp($p->price) }}@if ($bolehKelolaStaf && $p->cost_price) · modal {{ $rp($p->cost_price) }}@endif</span>
                        <span class="block text-xs break-words text-lp-deep">{{ $p->alasan_tidak_sehat }}</span>
                    </a>
                @empty
                    <p class="mt-2 text-sm text-slate-500">Tidak ada harga tidak sehat menurut modal dan pagar margin toko.</p>
                @endforelse
            </div>
            <div class="min-w-0">
                <h4 class="font-semibold text-slate-900">Tidak laku 30 hari</h4>
                @forelse ($tidakLaku as $p)
                    <a href="/katalog/{{ $p->id }}/pratinjau" class="mt-2 flex min-w-0 items-center gap-3 rounded-xl bg-slate-50 p-3">
                        @if ($p->image)
                            <img src="{{ $p->image }}" alt="{{ $p->name }}" loading="lazy" decoding="async" class="h-11 w-11 shrink-0 rounded-lg object-cover">
                        @endif
                        <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold text-slate-800">{{ $p->name }}</span><span class="tnum text-xs text-slate-500">{{ $rp($p->price) }} · stok {{ $p->stock }} · terjual {{ $p->sold_count }}</span></span>
                    </a>
                @empty
                    <p class="mt-2 text-sm text-slate-500">Tidak ada produk lama berstok yang sepi pesanan 30 hari.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section id="pesanan" class="{{ $kelasKartu }} mt-5 scroll-mt-24">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="font-display text-lg font-bold text-slate-900">Pesanan cepat prioritas</h3>
                <p class="mt-1 text-sm break-words text-slate-500">Urutan: menunggu persetujuan, menunggu pembayaran atau konfirmasi, dibayar, lalu dikemas. Yang paling lama tidak bergerak tampil lebih dulu.</p>
            </div>
            <a href="/pesanan" class="{{ $kelasTombolLembut }}">Semua pesanan</a>
        </div>
        @if ($pesananPrioritas->isEmpty())
            <p class="mt-4 rounded-xl bg-lp-green/15 p-3 text-sm text-slate-600">Tidak ada pesanan aktif yang menunggu proses.</p>
        @else
            <form method="POST" action="/optimasi/alamat" class="mt-4">
                @csrf
                <div class="space-y-2">
                    @foreach ($pesananPrioritas as $o)
                        <label class="flex min-w-0 cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3">
                            <input type="checkbox" name="ids[]" value="{{ $o->id }}" class="mt-1 h-5 w-5 shrink-0" aria-label="Pilih pesanan {{ $o->id }}">
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <b class="text-sm text-slate-900">#{{ $o->id }} · {{ $o->buyer_name }}</b>
                                    <span class="rounded-full bg-lp-sky/25 px-2 py-0.5 text-xs font-bold text-lp-deep">{{ \App\Support\StatusPesanan::labelPesanan($o) }}</span>
                                    @if ($o->pengingat)
                                        <span class="rounded-full bg-lp-deep px-2 py-0.5 text-xs font-bold text-white">{{ $o->pengingat }}</span>
                                    @endif
                                </span>
                                <span class="mt-0.5 block truncate text-sm text-slate-600">{{ $o->product->name ?? 'Produk' }} x{{ $o->qty }} · <span class="tnum">{{ $rp($o->final_price) }}</span> · {{ $o->umur_jam }} jam di status ini</span>
                                <span class="block truncate text-xs text-slate-500">{{ filled($o->shipping_address) ? $o->shipping_address : 'Alamat belum tercatat' }}</span>
                            </span>
                            <a href="/pesanan?detail={{ $o->id }}" class="shrink-0 text-sm font-semibold text-lp-primary">Detail</a>
                        </label>
                    @endforeach
                </div>
                <div class="mt-4 grid gap-3 lg:grid-cols-[1fr_auto] lg:items-end">
                    <div class="min-w-0">
                        <label for="opt-status-massal" class="text-sm font-semibold text-slate-800">Kirim massal, ubah status terpilih</label>
                        <select id="opt-status-massal" name="status" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm">
                            <option value="paid">Tandai Dibayar</option>
                            <option value="packed">Mulai Kemas</option>
                            <option value="shipped" selected>Tandai Dikirim</option>
                            <option value="done">Tandai Selesai</option>
                            <option value="cancelled">Batalkan terpilih</option>
                        </select>
                        <label class="mt-2 flex items-start gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="konfirmasi" value="1" class="mt-0.5 h-5 w-5 shrink-0">
                            <span>Saya sudah memeriksa pesanan terpilih. Transisi yang tidak sah akan dilewati server.</span>
                        </label>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button name="jenis" value="label" formaction="/pesanan/cetak" class="{{ $kelasTombolLembut }}">Label kirim PDF</button>
                        <button name="jenis" value="invoice" formaction="/pesanan/cetak" class="{{ $kelasTombolLembut }}">Invoice PDF</button>
                        <button class="{{ $kelasTombolLembut }}">Unduh alamat teks</button>
                        <button formaction="/pesanan/bulk-status" class="{{ $kelasTombol }}">Terapkan status massal</button>
                    </div>
                </div>
            </form>
            <div class="mt-4">
                <label for="opt-alamat-salin" class="text-sm font-semibold text-slate-800">Salin alamat massal pesanan prioritas</label>
                <textarea id="opt-alamat-salin" readonly rows="5" class="mt-1 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm break-words">@foreach ($pesananPrioritas as $o)Pesanan #{{ $o->id }} · {{ $o->buyer_name }}
{{ $o->product->name ?? 'Produk' }} x{{ $o->qty }}
{{ filled($o->shipping_address) ? $o->shipping_address : 'Alamat belum tercatat di pesanan ini.' }}

@endforeach</textarea>
                <button type="button" id="opt-salin-alamat" class="{{ $kelasTombolLembut }} mt-2">Salin semua alamat di atas</button>
                <span id="opt-salin-status" class="ml-2 text-sm text-slate-500" role="status"></span>
            </div>
        @endif
    </section>

    <section id="nego" class="{{ $kelasKartu }} mt-5 scroll-mt-24">
        <h3 class="font-display text-lg font-bold text-slate-900">Nego, peluang deal, dan kupon penyelamat</h3>
        <p class="mt-1 text-sm break-words text-slate-500">Skor dihitung dari riwayat pembeli di toko ini, aktivitas chat, kedekatan tawaran, dan stok. Saran counter dihitung server agar tetap di atas batas aman toko, batas itu tidak ditulis di saran untuk pembeli.</p>
        @if ($negoDaftar->isEmpty())
            <p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-500">Belum ada chat nego aktif.</p>
        @else
            <div class="mt-4 grid min-w-0 gap-3 lg:grid-cols-2">
                @foreach ($negoDaftar as $c)
                    <article class="min-w-0 rounded-2xl border border-slate-200 p-4">
                        <div class="flex min-w-0 items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h4 class="truncate font-semibold text-slate-900">{{ $c->buyer_name }}</h4>
                                <p class="truncate text-sm text-slate-500">{{ $c->product->name ?? 'Produk belum terhubung' }}@if ($c->product) · <span class="tnum">{{ $rp($c->product->price) }}</span> · stok {{ $c->product->stock }}@endif</p>
                            </div>
                            <span class="tnum shrink-0 rounded-full bg-lp-sky/25 px-2.5 py-1 text-sm font-bold text-lp-deep">{{ $c->skor_deal }}%</span>
                        </div>
                        <div class="opt-bar mt-3" aria-label="Skor peluang deal {{ $c->skor_deal }} persen"><span style="width:{{ $c->skor_deal }}%"></span></div>
                        <p class="mt-2 text-xs break-words text-slate-500">Faktor: {{ implode(', ', $c->faktor_deal) }}.</p>
                        <p class="tnum mt-2 text-sm break-words text-slate-600">Riwayat di toko ini: {{ $c->riwayat_pembeli['pesanan'] }} pesanan, {{ $c->riwayat_pembeli['selesai'] }} selesai, total {{ $rp($c->riwayat_pembeli['total']) }}, {{ $c->riwayat_pembeli['chat'] }} chat.</p>
                        @if ($c->tawaran)
                            <p class="tnum mt-1 text-sm text-slate-600">Tawaran tercatat: {{ $rp($c->tawaran) }}</p>
                        @endif
                        @if ($c->counter_aman)
                            <p class="mt-2 rounded-xl bg-lp-sky/10 p-3 text-sm break-words text-slate-700">Saran counter aman: <b class="tnum text-lp-deep">{{ $rp($c->counter_aman) }}</b>. Sampaikan sebagai penawaran terbaik toko, tanpa menyebut batas internal.</p>
                        @else
                            <p class="mt-2 rounded-xl bg-slate-50 p-3 text-sm break-words text-slate-600">Saran counter belum aman dihitung. Periksa harga, modal, dan pagar produk ini dulu.</p>
                        @endif
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="/kotak-masuk/{{ $c->id }}" class="{{ $kelasTombol }}">Buka chat</a>
                            <a href="/persetujuan" class="{{ $kelasTombolLembut }}">Antrean keputusan</a>
                            @if ($c->kupon_persen_aman)
                                <form method="POST" action="/optimasi/kupon-penyelamat/{{ $c->id }}">
                                    @csrf
                                    <button class="{{ $kelasTombolLembut }}">Buat kupon penyelamat {{ $c->kupon_persen_aman }}% nonaktif</button>
                                </form>
                            @endif
                        </div>
                        @if ($c->kupon_persen_aman)
                            <p class="mt-2 text-xs break-words text-slate-500">Kupon hanya dibuat bila kamu mengklik tombol itu, lahir sebagai draft nonaktif kuota 1, dan persennya sudah dibatasi margin aman.</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section id="rekap" class="{{ $kelasKartu }} mt-5 scroll-mt-24">
        <h3 class="font-display text-lg font-bold text-slate-900">Angka toko ada di tab rekap</h3>
        <p class="mt-1 text-sm break-words text-slate-500">Produk paling untung, jam ramai, pembeli berulang, dan kupon paling efektif sekarang dibaca dari satu sumber angka server di tab rekap, tidak dihitung ulang di sini supaya tidak ada dua angka berbeda untuk hal yang sama.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <a href="/rekap-optimasi?tab=ringkasan" class="{{ $kelasTombolLembut }}">Ringkasan</a>
            <a href="/rekap-optimasi?tab=penjualan" class="{{ $kelasTombolLembut }}">Penjualan dan pelanggan</a>
            <a href="/rekap-optimasi?tab=produk" class="{{ $kelasTombolLembut }}">Produk paling untung</a>
            <a href="/rekap-optimasi?tab=nara&bab=kupon" class="{{ $kelasTombolLembut }}">Kupon</a>
        </div>
    </section>

    <section id="kecepatan" class="{{ $kelasKartu }} mt-5 scroll-mt-24">
        <h3 class="font-display text-lg font-bold text-slate-900">Kecepatan halaman</h3>
        <div class="mt-4 grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl bg-slate-50 p-3"><p class="font-semibold text-slate-800">Foto WebP</p><p class="mt-1 text-sm break-words text-slate-500">@if ($kecepatan['webpPersen'] === null) Belum ada foto media produk tercatat. @else {{ $kecepatan['webp'] }} dari {{ $kecepatan['totalFoto'] }} foto media adalah WebP ({{ $kecepatan['webpPersen'] }}%). @endif @if ($kecepatan['ukuranRataKb']) Rata-rata {{ $kecepatan['ukuranRataKb'] }} KB per foto. @endif</p></div>
            <div class="rounded-xl bg-slate-50 p-3"><p class="font-semibold text-slate-800">Lazy loading gambar</p><p class="mt-1 text-sm break-words text-slate-500">Aktif di katalog dan daftar produk halaman ini. Gambar di bawah layar dimuat belakangan.</p></div>
            <div class="rounded-xl bg-slate-50 p-3"><p class="font-semibold text-slate-800">Skeleton</p><p class="mt-1 text-sm break-words text-slate-500">Aktif di halaman ini saat isi sedang disiapkan browser, lalu hilang sendiri.</p></div>
            <div class="rounded-xl bg-slate-50 p-3"><p class="font-semibold text-slate-800">Pagination dan batas daftar</p><p class="mt-1 text-sm break-words text-slate-500">Pesanan memakai pagination 10 per halaman. Halaman ini membatasi tiap daftar agar tidak memuat semua data sekaligus.</p></div>
            <div class="rounded-xl bg-slate-50 p-3"><p class="font-semibold text-slate-800">Cache server</p><p class="mt-1 text-sm break-words text-slate-500">Driver cache terbaca: <b>{{ $kecepatan['cache'] }}</b>. Nilai konfigurasi rahasia tidak ditampilkan.</p></div>
            <div class="rounded-xl bg-slate-50 p-3"><p class="font-semibold text-slate-800">Antrean latar</p><p class="mt-1 text-sm break-words text-slate-500">Driver antrean terbaca: <b>{{ $kecepatan['antrean'] }}</b>. Kegagalan antrean dipantau di bagian Pantauan.</p></div>
        </div>
    </section>

    <section id="keamanan" class="{{ $kelasKartu }} mt-5 scroll-mt-24">
        <h3 class="font-display text-lg font-bold text-slate-900">Keamanan, sesi, dan backup{{ $bagianOptimasi === 'semua' ? ', dan staf' : '' }}</h3>
        <div class="mt-4 grid min-w-0 gap-4 lg:grid-cols-2">
            <div class="min-w-0">
                <h4 class="font-semibold text-slate-900">Sesi perangkat akun ini</h4>
                @forelse ($keamanan['sesi'] as $s)
                    <div class="mt-2 flex min-w-0 items-center justify-between gap-3 rounded-xl bg-slate-50 p-3">
                        <span class="min-w-0"><span class="block truncate text-sm font-semibold text-slate-800">{{ $s['perangkat'] }}@if ($s['ini']) · sesi ini @endif</span><span class="block truncate text-xs text-slate-500">{{ $s['ip'] ?? 'IP tidak tercatat' }} · terakhir {{ $s['terakhir'] ? $s['terakhir']->translatedFormat('d M Y H.i') . ' WIB' : 'tidak tercatat' }}</span></span>
                        @if ($s['ini'])
                            <span class="shrink-0 rounded-full bg-lp-green/25 px-2 py-1 text-xs font-bold text-lp-deep">Aktif di sini</span>
                        @endif
                    </div>
                @empty
                    <p class="mt-2 text-sm break-words text-slate-500">Sesi perangkat belum terbaca dari tabel sesi server ini. Riwayat login di bawah tetap ditampilkan bila tercatat.</p>
                @endforelse
                <form method="POST" action="/optimasi/sesi/cabut-lain" class="mt-3">
                    @csrf
                    <label class="flex items-start gap-2 text-sm text-slate-600"><input type="checkbox" name="konfirmasi" value="1" class="mt-0.5 h-5 w-5 shrink-0"><span>Cabut semua sesi lain akun ini. Sesi yang sedang dipakai tidak ikut dicabut.</span></label>
                    <button class="{{ $kelasTombol }} mt-3 w-full sm:w-auto">Cabut sesi lain</button>
                </form>
                <p class="mt-3 text-sm break-words text-slate-500">Verifikasi dua langkah akun ini: <b>{{ $keamanan['duaFaktor'] ? 'aktif' : 'belum aktif' }}</b>. Atur dari pengaturan keamanan akun.</p>
                @if ($bolehKelolaStaf)
                    <a href="/optimasi/backup.json" class="{{ $kelasTombolLembut }} mt-3">Unduh backup JSON toko</a>
                    <p class="mt-2 text-xs break-words text-slate-500">Backup berisi toko, pagar, produk, pesanan, kupon, dan izin staf toko ini. Tanpa kata sandi, token, atau kunci API. Hanya pemilik dan Admin.</p>
                @endif
            </div>
            <div class="min-w-0">
                <h4 class="font-semibold text-slate-900">Riwayat login dan keamanan</h4>
                @forelse ($keamanan['riwayat'] as $r)
                    <div class="mt-2 rounded-xl bg-slate-50 p-3"><p class="text-sm font-semibold break-words text-slate-800">{{ $r->jenis }}</p><p class="truncate text-xs text-slate-500">{{ $r->created_at?->translatedFormat('d M Y H.i') }} WIB · {{ $r->ip_address ?? 'IP tidak tercatat' }}</p></div>
                @empty
                    <p class="mt-2 text-sm text-slate-500">Belum ada riwayat keamanan tercatat untuk akun ini.</p>
                @endforelse
            </div>
        </div>

        @if ($bagianOptimasi === 'semua')
            @include('optimasi.partials.staf')
        @endif
    </section>

    <section id="onboarding" class="{{ $kelasKartu }} mt-5 scroll-mt-24">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-display text-lg font-bold text-slate-900">Checklist onboarding toko</h3>
            <span class="tnum rounded-full bg-lp-sky/25 px-3 py-1 text-sm font-bold text-lp-deep">{{ $onboardingSelesai }} dari {{ count($onboarding) }} selesai</span>
        </div>
        <div class="opt-bar mt-3"><span style="width:{{ count($onboarding) ? (int) round($onboardingSelesai * 100 / count($onboarding)) : 0 }}%"></span></div>
        <div class="mt-4 grid min-w-0 gap-3 md:grid-cols-2">
            @foreach ($onboarding as $item)
                <a href="{{ $item['url'] }}" class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 p-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $item['selesai'] ? 'bg-lp-green/30 text-lp-deep' : 'bg-lp-sky/25 text-lp-deep' }}" aria-hidden="true">{{ $item['selesai'] ? '✓' : '…' }}</span>
                    <span class="min-w-0"><span class="block font-semibold break-words text-slate-800">{{ $item['judul'] }}</span><span class="block text-sm break-words text-slate-500">{{ $item['detail'] }}</span><span class="text-xs font-bold text-lp-primary">{{ $item['selesai'] ? 'Selesai, tetap bisa ditinjau' : 'Belum selesai, ketuk untuk kerjakan' }}</span></span>
                </a>
            @endforeach
        </div>
    </section>

    <section id="pantauan" class="{{ $kelasKartu }} mt-5 scroll-mt-24">
        <h3 class="font-display text-lg font-bold text-slate-900">Pantauan checkout, antrean, dan error</h3>
        <div class="mt-4 grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl bg-slate-50 p-3"><p class="tnum text-xl font-bold text-lp-deep">{{ $checkout['lambat'] }}</p><p class="text-sm break-words text-slate-500">checkout lambat, sudah checkout tetapi menunggu lebih dari 24 jam</p></div>
            <div class="rounded-xl bg-slate-50 p-3"><p class="tnum text-xl font-bold text-lp-deep">{{ $checkout['menunggu'] }}</p><p class="text-sm break-words text-slate-500">pesanan menunggu pembayaran atau konfirmasi</p></div>
            <div class="rounded-xl bg-slate-50 p-3"><p class="tnum text-xl font-bold text-lp-deep">{{ $checkout['rataJam'] === null ? 'belum ada data' : $checkout['rataJam'] . ' jam' }}</p><p class="text-sm break-words text-slate-500">rata-rata dari pesanan dibuat sampai checkout tercatat, sampel {{ $checkout['sampel'] }} pesanan 30 hari</p></div>
            <div class="rounded-xl bg-slate-50 p-3"><p class="tnum text-xl font-bold text-lp-deep">{{ $gagalAntrean['jumlah'] }}</p><p class="text-sm break-words text-slate-500">pekerjaan antrean gagal tercatat{{ $gagalAntrean['siap'] ? '' : ', tabel antrean gagal belum terbaca di server ini' }}</p></div>
        </div>
        <h4 class="mt-5 font-semibold text-slate-900">Error dalam bahasa manusia</h4>
        @forelse ($errorManusia as $e)
            <div class="mt-2 rounded-xl bg-slate-50 p-3"><p class="text-sm break-words text-slate-700">{{ $e['pesan'] }}</p><p class="mt-1 text-xs break-words text-slate-500">{{ $e['sumber'] }}@if ($e['waktu']) · {{ \Illuminate\Support\Carbon::parse($e['waktu'])->translatedFormat('d M Y H.i') }} WIB @endif</p></div>
        @empty
            <p class="mt-2 rounded-xl bg-lp-green/15 p-3 text-sm text-slate-600">Tidak ada error antrean atau agen yang tercatat untuk ditampilkan.</p>
        @endforelse
        <div class="mt-4 rounded-xl border border-lp-sky/60 bg-lp-sky/10 p-3 text-sm break-words text-slate-600">
            @if ($geminiTerisi)
                <b class="text-lp-deep">Status Gemini: kunci terbaca di server.</b> Halaman ini tidak menampilkan nilainya dan tidak menguji panggilan berbayar.
            @else
                <b class="text-lp-deep">Status Gemini: belum aktif.</b> Kunci belum diisi di server ini. User mengisi sendiri lewat dashboard Kosting, jangan lewat chat. Mesin lokal tetap menjawab dari data toko dan pagar server.
            @endif
        </div>
    </section>

    @endif

    @if ($bagianOptimasi === 'staf')
    <section class="{{ $kelasKartu }} scroll-mt-24">
        <p class="text-xs font-bold tracking-wide text-lp-primary uppercase">Akses konsol</p>
        <h2 class="font-display mt-1 text-xl font-bold break-words text-slate-900 sm:text-2xl">Staf {{ $toko->name }}</h2>
        <p class="mt-1 max-w-3xl text-sm break-words text-slate-500">Peran dan izin menu staf toko ini. Staf tetap bisa masuk konsol dengan akunnya sendiri sesuai izin yang kamu berikan, kelola daftarnya hanya pemilik atau Admin.</p>
        <div class="mt-4">
            @include('optimasi.partials.staf')
        </div>
    </section>
    @endif

    @if ($bagianOptimasi !== 'staf')
    <nav class="opt-bawah lp-segmented" data-segmented data-segmented-grup="optimasi" aria-label="Tab optimasi satu tangan">
        <a href="#tugas">Tugas</a>
        <a href="#pesanan">Pesanan</a>
        <a href="#katalog">Katalog</a>
        <a href="#nego">Nego</a>
    </nav>
    @endif
</div>
<script>
(function () {
    var skeleton = document.getElementById('opt-skeleton');
    if (skeleton) window.setTimeout(function () { skeleton.remove(); }, 250);
    var salinUndangan = document.getElementById('opt-salin-undangan');
    var kotakUndangan = document.getElementById('opt-undangan-staf');
    if (salinUndangan && kotakUndangan) {
        salinUndangan.addEventListener('click', function () {
            kotakUndangan.select();
            var selesai = function () { var st = document.getElementById('opt-salin-undangan-status'); if (st) st.textContent = 'Tautan undangan tersalin.'; };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(kotakUndangan.value).then(selesai).catch(function () { document.execCommand('copy'); selesai(); });
            } else { document.execCommand('copy'); selesai(); }
        });
    }
    var tombol = document.getElementById('opt-salin-alamat');
    var kotak = document.getElementById('opt-alamat-salin');
    var status = document.getElementById('opt-salin-status');
    if (!tombol || !kotak) return;
    tombol.addEventListener('click', function () {
        kotak.select();
        var selesai = function () { if (status) status.textContent = 'Alamat tersalin.'; };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(kotak.value).then(selesai).catch(function () {
                document.execCommand('copy'); selesai();
            });
        } else {
            document.execCommand('copy'); selesai();
        }
    });
})();
</script>
