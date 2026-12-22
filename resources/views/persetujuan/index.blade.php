@extends('layouts.console')
@section('content')
<div class="rise rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-start gap-3">
        <div class="min-w-0 flex-1">
            <p class="font-display text-lg font-bold text-lp-deep">Antrean Persetujuan</p>
            <p class="mt-1 text-sm text-slate-500">Agen berhenti pada hal sensitif sampai kamu memutuskan. Urutan bawaan prioritas dari umur, batas waktu, jenis, dan nilai, semua dihitung server.</p>
        </div>
        <a href="/persetujuan?mode=fokus" class="btn-press rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Mode fokus</a>
    </div>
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

<div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-2">
    @forelse ($pending as $a)
        @include('persetujuan._kartu', ['a' => $a, 'pola' => $pola, 'alasanCepat' => $alasanCepat, 'fokusMode' => false])
    @empty
        <div class="xl:col-span-2">@include('partials.kosong', ['judul' => 'Tidak ada yang menunggu', 'teks' => 'Semua chat sedang ditangani agen di dalam pagar, atau saringanmu terlalu sempit. Keputusan baru muncul di sini begitu ada hal sensitif.'])</div>
    @endforelse
</div>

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
        <p class="mt-1 text-xs text-slate-500">Antrean yang menua dicatat sebagai pengingat lalu eskalasi di jurnal agen dan jurnal sambungan. Kanal luar mengikuti Pusat Sambungan. Fondasi yang belum aktif tidak diklaim terkirim.</p>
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
        <p class="font-semibold text-lp-deep">Riwayat keputusan dan hasil</p>
        <form method="GET" action="/persetujuan" class="ml-auto flex gap-2">
            <select name="hasil" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua hasil</option>
                <option value="approved" @selected($hasilFilter === 'approved')>Disetujui</option>
                <option value="rejected" @selected($hasilFilter === 'rejected')>Ditolak</option>
            </select>
            <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Saring</button>
        </form>
    </div>
    <div class="mt-3 space-y-3">
        @forelse ($riwayat as $a)
            @include('persetujuan._kartu', ['a' => $a, 'pola' => $pola, 'alasanCepat' => $alasanCepat, 'fokusMode' => false])
        @empty
            <p class="text-sm text-slate-400">Belum ada keputusan tercatat untuk saringan ini.</p>
        @endforelse
    </div>
</section>
@endsection
