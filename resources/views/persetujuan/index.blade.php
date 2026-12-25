@extends('layouts.console')
@section('content')
<div class="rise rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-start gap-3">
        <div class="min-w-0 flex-1">
            <p class="font-display text-lg font-bold text-lp-deep">Antrean Persetujuan</p>
            <p class="mt-1 text-sm text-slate-500">Nara berhenti pada hal sensitif sampai kamu memutuskan. Urutan bawaan prioritas dari umur, batas waktu, jenis, dan nilai, semua dihitung server.</p>
        </div>
        <a href="/persetujuan?mode=fokus" class="btn-press rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Mode fokus</a>
    </div>
        @include('partials.nara-pintu', ['perintah' => 'Status persetujuan Nara', 'teks' => 'Nara merangkum antrean dan alasan keputusan di chat. Keputusan sensitif tetap kamu yang menekan setuju atau tolak.'])
    <div class="mt-4 grid grid-cols-2 gap-2 text-center text-xs sm:grid-cols-5">
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-slate-400">Menunggu</p><p class="mt-1 text-lg font-bold text-slate-800">{{ $statistik['menunggu'] }}</p></div>
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-slate-400">Mendesak</p><p class="mt-1 text-lg font-bold text-lp-deep">{{ $statistik['mendesak'] }}</p></div>
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-slate-400">Lewat batas</p><p class="mt-1 text-lg font-bold text-lp-deep">{{ $statistik['lewat_batas'] }}</p></div>
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-slate-400">Sensitif manusia</p><p class="mt-1 text-lg font-bold text-slate-800">{{ $statistik['sensitif'] }}</p></div>
        <div class="rounded-xl bg-slate-50 p-3 col-span-2 sm:col-span-1"><p class="text-slate-400">Nilai menunggu</p><p class="mt-1 text-lg font-bold text-slate-800">Rp{{ number_format($statistik['nilai'], 0, ',', '.') }}</p></div>
    </div>
    <form method="GET" action="/persetujuan" class="mt-4 grid grid-cols-2 gap-2 lg:grid-cols-6">
        <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari pembeli atau usul" class="col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="jenis" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua jenis</option>
            @foreach (\App\Support\AntreanPersetujuan::LABEL as $kunci => $label)
                <option value="{{ $kunci }}" @selected($jenis === $kunci)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="prioritas" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua prioritas</option>
            @foreach (['Mendesak', 'Tinggi', 'Sedang', 'Rendah'] as $p)
                <option value="{{ $p }}" @selected($prioritas === $p)>{{ $p }}</option>
            @endforeach
        </select>
        <select name="umur" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua umur</option>
            <option value="baru" @selected($umur === 'baru')>Baru, di bawah 1 jam</option>
            <option value="hari" @selected($umur === 'hari')>Di atas 1 hari</option>
            <option value="lewat" @selected($umur === 'lewat')>Lewat batas waktu</option>
        </select>
        <select name="urut" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="prioritas" @selected($urut === 'prioritas')>Urut prioritas</option>
            <option value="batas" @selected($urut === 'batas')>Batas terdekat</option>
            <option value="terlama" @selected($urut === 'terlama')>Terlama dulu</option>
            <option value="terbaru" @selected($urut === 'terbaru')>Terbaru dulu</option>
            <option value="nilai" @selected($urut === 'nilai')>Nilai terbesar</option>
        </select>
        <div class="col-span-2 flex gap-2 lg:col-span-6">
            <button class="rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Saring</button>
            <a href="/persetujuan" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Atur ulang</a>
            <span class="ml-auto self-center text-xs text-slate-400">{{ $pending->count() }} tampil dari {{ $semuaPending->count() }} menunggu</span>
        </div>
    </form>
</div>

@if ($pending->count())
<form method="POST" action="/persetujuan/bulk" class="rise mt-4 rounded-2xl bg-white p-4 shadow-sm" onsubmit="return confirm('Jalankan keputusan bulk untuk yang dicentang? Yang sensitif dilewati pada bulk setujui.')">
    @csrf
    <p class="text-sm font-semibold text-lp-deep">Keputusan bulk</p>
    <p class="mt-1 text-xs text-slate-500">Centang kartu di bawah, pilih aksi, lalu konfirmasi. Bulk setujui tidak pernah menyentuh refund, komplain, bawah lantai, pesanan besar, atau nilai di atas Rp500.000.</p>
    <div class="mt-3 flex flex-wrap items-center gap-2">
        <select name="aksi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="setujui">Setujui yang dicentang</option>
            <option value="tolak">Tolak yang dicentang</option>
        </select>
        <input type="text" name="alasan" maxlength="300" placeholder="Alasan tolak bulk, opsional" class="min-w-52 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <label class="flex items-center gap-2 text-xs font-semibold text-slate-600">
            <input type="checkbox" name="konfirmasi" value="1" required class="h-4 w-4"> Saya konfirmasi
        </label>
        <button class="btn-press rounded-lg bg-lp-deep px-4 py-2 text-sm font-semibold text-white">Jalankan bulk</button>
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach ($pending as $a)
            <label class="flex items-center gap-2 rounded-full border border-slate-200 px-3 py-1.5 text-xs">
                <input type="checkbox" name="ids[]" value="{{ $a->id }}" class="h-4 w-4">
                #{{ $a->id }} {{ \App\Support\AntreanPersetujuan::label($a->type) }} · {{ \App\Support\AntreanPersetujuan::prioritas($a) }}
            </label>
        @endforeach
    </div>
</form>
@endif

<div class="antrean-grid mt-4">
    @forelse ($pending as $a)
        @include('persetujuan._ringkas', ['a' => $a])
    @empty
        @include('partials.kosong', ['judul' => 'Tidak ada yang menunggu', 'teks' => 'Semua chat sedang ditangani agen di dalam pagar, atau saringanmu terlalu sempit. Keputusan baru muncul di sini begitu ada hal sensitif.'])
    @endforelse
</div>

<div id="latar-detail-antrean" class="antrean-latar" hidden>
    <div class="antrean-popup-grid" role="presentation">
        @foreach ($pending as $a)
            <section class="antrean-popup" id="detail-antrean-{{ $a->id }}" role="dialog" aria-modal="false"
                aria-label="Detail persetujuan {{ $a->id }}" hidden>
                <div class="antrean-popup-kepala">
                    <p>Detail persetujuan #{{ $a->id }}</p>
                    <button type="button" data-tutup-detail-antrean="{{ $a->id }}" aria-label="Tutup detail"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                </div>
                <div class="antrean-popup-isi">
                    @include('persetujuan._kartu', ['a' => $a, 'pola' => $pola, 'alasanCepat' => $alasanCepat, 'fokusMode' => false])
                </div>
            </section>
        @endforeach
    </div>
</div>
<script>
(function () {
    var latar = document.getElementById('latar-detail-antrean');
    if (!latar) return;
    function segarkan() {
        var terbuka = latar.querySelectorAll('.antrean-popup:not([hidden])').length;
        latar.hidden = terbuka === 0;
        document.body.style.overflow = terbuka ? 'hidden' : '';
    }
    document.querySelectorAll('[data-buka-detail-antrean]').forEach(function (b) {
        b.addEventListener('click', function () {
            var panel = document.getElementById('detail-antrean-' + b.dataset.bukaDetailAntrean);
            if (panel) { panel.hidden = false; segarkan(); panel.querySelector('[data-tutup-detail-antrean]').focus(); }
        });
    });
    document.querySelectorAll('[data-tutup-detail-antrean]').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('detail-antrean-' + b.dataset.tutupDetailAntrean).hidden = true;
            segarkan();
        });
    });
    latar.addEventListener('click', function (e) {
        if (e.target === latar || e.target.classList.contains('antrean-popup-grid')) {
            latar.querySelectorAll('.antrean-popup').forEach(function (p) { p.hidden = true; });
            segarkan();
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !latar.hidden) {
            latar.querySelectorAll('.antrean-popup').forEach(function (p) { p.hidden = true; });
            segarkan();
        }
    });
})();
</script>

<div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-2">
    <section class="rise rounded-2xl bg-white p-5 shadow-sm">
        <p class="font-semibold text-lp-deep">Aturan otomatis di dalam pagar</p>
        <p class="mt-1 text-xs text-slate-500">Hanya audit margin, rapikan katalog, pesanan ulang stok, dan persetujuan deal yang boleh otomatis. Bawah lantai, refund, komplain, pesanan besar, dan nilai di atas Rp500.000 selalu manusia, apa pun isi aturannya.</p>
        <form method="POST" action="/persetujuan/aturan" class="mt-3 grid grid-cols-2 gap-2">
            @csrf
            <input type="text" name="name" required maxlength="80" placeholder="Nama aturan" class="col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach (\App\Support\AntreanPersetujuan::BOLEH_OTOMATIS as $kunci)
                    <option value="{{ $kunci }}">{{ \App\Support\AntreanPersetujuan::label($kunci) }}</option>
                @endforeach
            </select>
            <select name="action" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="approve">Setujui otomatis</option>
                <option value="reject">Tolak otomatis</option>
            </select>
            <label class="text-xs font-semibold text-slate-500">Batas nilai (Rp, maks 500.000)
                <input type="number" name="max_amount" required min="0" max="500000" step="10000" value="500000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="text-xs font-semibold text-slate-500">Margin minimum %
                <input type="number" name="min_margin_percent" min="0" max="90" value="10" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <button class="col-span-2 rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Simpan aturan</button>
        </form>
        <form method="POST" action="/persetujuan/aturan/jalankan" class="mt-3">
            @csrf
            <button class="rounded-lg border border-lp-deep px-4 py-2 text-sm font-semibold text-lp-deep">Jalankan aturan sekarang</button>
        </form>
        <div class="mt-3 space-y-2 text-sm">
            @forelse ($aturan as $r)
                <div class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 p-3">
                    <span class="font-semibold">{{ $r->name }}</span>
                    <span class="text-xs text-slate-500">{{ \App\Support\AntreanPersetujuan::label($r->type) }} · {{ $r->action === 'approve' ? 'setujui' : 'tolak' }} · maks Rp{{ number_format($r->max_amount, 0, ',', '.') }} · margin min {{ $r->min_margin_percent }}% · jalan {{ $r->run_count }}x</span>
                    <span class="ml-auto flex gap-2">
                        <form method="POST" action="/persetujuan/aturan/{{ $r->id }}/saklar">@csrf<button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold">{{ $r->active ? 'Matikan' : 'Aktifkan' }}</button></form>
                        <form method="POST" action="/persetujuan/aturan/{{ $r->id }}" onsubmit="return confirm('Hapus aturan ini?')">@csrf @method('DELETE')<button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold">Hapus</button></form>
                    </span>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada aturan otomatis. Semua keputusan masih manual.</p>
            @endforelse
        </div>
    </section>

    <section class="rise rounded-2xl bg-white p-5 shadow-sm">
        <p class="font-semibold text-lp-deep">Pengingat dan eskalasi</p>
        <p class="mt-1 text-xs text-slate-500">Antrean yang menua dicatat sebagai pengingat lalu eskalasi di jurnal Nara dan jurnal sambungan. Kanal luar mengikuti Pusat Sambungan. Fondasi yang belum aktif tidak diklaim terkirim.</p>
        <form method="POST" action="/persetujuan/pengingat" class="mt-3 grid grid-cols-2 gap-2">
            @csrf
            <label class="text-xs font-semibold text-slate-500">Pengingat sesudah (jam)
                <input type="number" name="approval_reminder_hours" required min="1" max="72" value="{{ $guardrail->approval_reminder_hours ?? 4 }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="text-xs font-semibold text-slate-500">Eskalasi sesudah (jam)
                <input type="number" name="approval_escalation_hours" required min="2" max="168" value="{{ $guardrail->approval_escalation_hours ?? 12 }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="col-span-2 flex items-center gap-2 text-sm">
                <input type="checkbox" name="approval_reminders_active" value="1" @checked($guardrail->approval_reminders_active ?? true) class="h-4 w-4"> Pengingat aktif
            </label>
            <button class="col-span-2 rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Simpan pengingat</button>
        </form>
        <p class="mt-5 font-semibold text-lp-deep">Pola alasan tolak toko</p>
        <form method="POST" action="/persetujuan/pola" class="mt-2 grid grid-cols-1 gap-2">
            @csrf
            <input type="text" name="label" required maxlength="80" placeholder="Label pola, mis. Stok terbatas" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="template" required maxlength="300" placeholder="Kalimat alasan yang dikirim ke pembeli" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button class="rounded-lg border border-lp-deep px-4 py-2 text-sm font-semibold text-lp-deep">Simpan pola</button>
        </form>
        <div class="mt-3 space-y-2 text-sm">
            @forelse ($pola as $p)
                <div class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 p-3">
                    <span class="font-semibold">{{ $p->label }}</span>
                    <span class="text-xs text-slate-500">{{ $p->template }} · dipakai {{ $p->use_count }}x</span>
                    <form method="POST" action="/persetujuan/pola/{{ $p->id }}" class="ml-auto" onsubmit="return confirm('Nonaktifkan pola ini?')">@csrf @method('DELETE')<button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold">Nonaktifkan</button></form>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada pola tersimpan. Alasan cepat bawaan tetap tersedia di tiap kartu.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="rise mt-4 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-center gap-3">
        <div>
            <p class="font-semibold text-lp-deep">Riwayat Keputusan</p>
            <p class="text-xs text-slate-500">Klik satu baris untuk detail sebelum, sesudah, alasan, dan hasil. Saring berjalan otomatis.</p>
        </div>
        <div class="ml-auto flex gap-2">
            <a href="/persetujuan/riwayat/ekspor.xlsx" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold">Excel</a>
            <a href="/persetujuan/riwayat/ekspor.pdf" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold">PDF</a>
        </div>
    </div>
    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
        @foreach ([['Disetujui', $riwayatStatistik['disetujui']], ['Ditolak', $riwayatStatistik['ditolak']], ['Rata rata diputuskan', $riwayatStatistik['rata_label'] ?? 'belum tercatat'], ['Omzet diselamatkan', 'Rp' . number_format($riwayatStatistik['omzet_diselamatkan'], 0, ',', '.')]] as [$label, $nilai])
            <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-500">{{ $label }}</p><p class="mt-0.5 font-bold text-lp-deep">{{ $nilai }}</p></div>
        @endforeach
    </div>
    <div class="mt-4 grid grid-cols-2 gap-2 lg:grid-cols-5">
        <input id="riwayat-cari" type="search" placeholder="Cari judul, produk, alasan" class="col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm lg:col-span-1">
        <select id="riwayat-status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Semua status</option><option value="approved">Disetujui</option><option value="rejected">Ditolak</option></select>
        <select id="riwayat-jenis" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Semua jenis</option>@foreach ($riwayat->pluck('type')->unique() as $jenisRiwayat)<option value="{{ $jenisRiwayat }}">{{ \App\Support\AntreanPersetujuan::label($jenisRiwayat) }}</option>@endforeach</select>
        <select id="riwayat-tanggal" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Semua tanggal</option><option value="hari-ini">Hari ini</option><option value="7-hari">7 hari terakhir</option><option value="30-hari">30 hari terakhir</option></select>
        <select id="riwayat-prioritas" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Semua prioritas</option><option>Mendesak</option><option>Tinggi</option><option>Normal</option><option>Rendah</option></select>
    </div>
    @php $kelompokTerakhir = null; @endphp
    <div class="mt-3 space-y-1.5" id="daftar-riwayat">
        @forelse ($riwayat as $a)
            @php
                $dampak = \App\Support\AntreanPersetujuan::dampak($a);
                $konteks = \App\Support\AntreanPersetujuan::konteks($a);
                $prioritas = \App\Support\AntreanPersetujuan::prioritas($a);
                $waktu = $a->decided_at ?? $a->updated_at;
                $kelompok = $waktu->isToday() ? 'Hari ini' : ($waktu->isYesterday() ? 'Kemarin' : ($waktu->gt(now()->subDays(7)) ? '7 hari terakhir' : 'Lebih lama'));
                $ikonJenis = ['tawaran_bawah_lantai' => 'percent', 'pesanan_besar' => 'cart', 'refund' => 'refresh', 'komplain' => 'chat', 'kupon_otomatis' => 'ticket', 'restock' => 'box', 'katalog' => 'tag'][$a->type] ?? 'check';
            @endphp
            @if ($kelompok !== $kelompokTerakhir)
                <p class="riwayat-kelompok pt-3 text-xs font-bold uppercase tracking-wide text-slate-400" data-kelompok="{{ $kelompok }}">{{ $kelompok }}</p>
                @php $kelompokTerakhir = $kelompok; @endphp
            @endif
            <button type="button" data-riwayat-baris data-status="{{ $a->status }}" data-jenis="{{ $a->type }}" data-prioritas="{{ $prioritas }}"
                data-tanggal="{{ $waktu->timestamp }}" data-kelompok="{{ $kelompok }}"
                data-cari="{{ Str::lower($a->proposal . ' ' . ($konteks['produk'] ?? '') . ' ' . $a->reason . ' ' . $a->reject_reason) }}"
                data-detail="riwayat-detail-{{ $a->id }}"
                class="flex w-full items-center gap-3 rounded-xl border border-slate-100 px-3 py-2.5 text-left transition hover:border-sky-200 hover:bg-sky-50">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full {{ $a->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-sky-100 text-lp-deep' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">@if ($a->status === 'approved')<path d="M4 12.5 9.5 18 20 6"/>@else<path d="M6 6l12 12M18 6 6 18"/>@endif</svg></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold text-slate-800">{{ $konteks['produk'] ?? $a->proposal }}</span>
                    <span class="block truncate text-xs text-slate-500">{{ \App\Support\AntreanPersetujuan::label($a->type) }} · {{ $prioritas }} · diputuskan {{ $a->decided_by ?? 'penjual' }}</span>
                </span>
                @if ($dampak['omzet'] != 0)<span class="hidden shrink-0 text-xs font-semibold text-lp-deep sm:block">Rp{{ number_format(abs($dampak['omzet']), 0, ',', '.') }}</span>@endif
                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $a->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-sky-100 text-lp-deep' }}">{{ $a->status === 'approved' ? 'Disetujui' : 'Ditolak' }}</span>
                <span class="hidden shrink-0 text-xs text-slate-400 md:block">{{ $waktu->translatedFormat('d M H.i') }}</span>
            </button>
        @empty
            <p class="text-sm text-slate-400">Belum ada keputusan tercatat.</p>
        @endforelse
        <p id="riwayat-kosong" class="hidden py-4 text-center text-sm text-slate-400">Tidak ada riwayat yang cocok dengan saringan.</p>
    </div>
</section>

<div id="latar-riwayat" class="latar-detail-antrean hidden" aria-hidden="true">
    <div class="antrean-popup-grid">
        @foreach ($riwayat as $a)
            <section id="riwayat-detail-{{ $a->id }}" class="detail-antrean hidden" role="dialog" aria-modal="false" aria-label="Detail riwayat keputusan">
                <div class="sticky top-0 z-10 flex items-center gap-2 rounded-t-2xl bg-white/95 px-4 py-3 backdrop-blur">
                    <p class="min-w-0 flex-1 truncate font-bold text-lp-deep">{{ \App\Support\AntreanPersetujuan::label($a->type) }} · {{ $a->status === 'approved' ? 'Disetujui' : 'Ditolak' }}</p>
                    <button type="button" data-tutup-riwayat class="grid h-9 w-9 place-items-center rounded-full bg-slate-100 text-lg" aria-label="Tutup detail"><svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                </div>
                <div class="px-4 pb-4">
                    <ol class="mb-3 space-y-2 border-l-2 border-sky-100 pl-4 text-sm">
                        <li><span class="font-semibold">Diajukan</span> <span class="text-slate-500">{{ $a->created_at->translatedFormat('d M Y H.i') }} WIB</span></li>
                        @if ($a->escalated_at)<li><span class="font-semibold">Dieskalasi ke penjual</span> <span class="text-slate-500">{{ $a->escalated_at->translatedFormat('d M Y H.i') }} WIB</span></li>@endif
                        <li><span class="font-semibold">Diputuskan {{ $a->status === 'approved' ? 'disetujui' : 'ditolak' }}</span> <span class="text-slate-500">{{ optional($a->decided_at)->translatedFormat('d M Y H.i') }} WIB oleh {{ $a->decided_by ?? 'penjual' }}</span></li>
                        @if ($a->outcome)<li><span class="font-semibold">Hasil</span> <span class="text-slate-600">{{ $a->outcome }}</span></li>@endif
                    </ol>
                    @include('persetujuan._kartu', ['a' => $a, 'pola' => $pola, 'alasanCepat' => $alasanCepat, 'fokusMode' => false])
                </div>
            </section>
        @endforeach
    </div>
</div>
<script>
(function () {
    var latar = document.getElementById('latar-riwayat');
    function tutupSemua() {
        latar.querySelectorAll('.detail-antrean').forEach(function (d) { d.classList.add('hidden'); });
        latar.classList.add('hidden'); latar.setAttribute('aria-hidden', 'true');
        if (document.getElementById('latar-detail-antrean')?.classList.contains('hidden')) document.body.style.overflow = '';
    }
    document.querySelectorAll('[data-riwayat-baris]').forEach(function (baris) {
        baris.addEventListener('click', function () {
            var detail = document.getElementById(baris.dataset.detail);
            detail.classList.remove('hidden');
            latar.classList.remove('hidden'); latar.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        });
    });
    latar.querySelectorAll('[data-tutup-riwayat]').forEach(function (t) {
        t.addEventListener('click', function () {
            t.closest('.detail-antrean').classList.add('hidden');
            if (!latar.querySelector('.detail-antrean:not(.hidden)')) tutupSemua();
        });
    });
    latar.addEventListener('click', function (e) { if (e.target === latar) tutupSemua(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !latar.classList.contains('hidden')) tutupSemua(); });
    var saring = ['riwayat-cari', 'riwayat-status', 'riwayat-jenis', 'riwayat-tanggal', 'riwayat-prioritas']
        .map(function (id) { return document.getElementById(id); });
    function terapkan() {
        var cari = saring[0].value.trim().toLowerCase();
        var batas = saring[3].value === 'hari-ini' ? Date.now() / 1000 - 86400
            : saring[3].value === '7-hari' ? Date.now() / 1000 - 7 * 86400
            : saring[3].value === '30-hari' ? Date.now() / 1000 - 30 * 86400 : 0;
        var tampak = 0, kelompokTampak = {};
        document.querySelectorAll('[data-riwayat-baris]').forEach(function (baris) {
            var cocok = (!cari || baris.dataset.cari.indexOf(cari) >= 0)
                && (!saring[1].value || baris.dataset.status === saring[1].value)
                && (!saring[2].value || baris.dataset.jenis === saring[2].value)
                && (!saring[4].value || baris.dataset.prioritas === saring[4].value)
                && Number(baris.dataset.tanggal) >= batas;
            baris.classList.toggle('hidden', !cocok);
            if (cocok) { tampak++; kelompokTampak[baris.dataset.kelompok] = true; }
        });
        document.querySelectorAll('.riwayat-kelompok').forEach(function (judul) {
            judul.classList.toggle('hidden', !kelompokTampak[judul.dataset.kelompok]);
        });
        document.getElementById('riwayat-kosong').classList.toggle('hidden', tampak > 0);
    }
    saring.forEach(function (el) { el.addEventListener('input', terapkan); el.addEventListener('change', terapkan); });
})();
</script>
@endsection
