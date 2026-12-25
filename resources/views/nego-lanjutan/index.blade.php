@extends('layouts.console')
@section('content')
<div class="rise rounded-2xl bg-white p-5 shadow-sm sm:p-6">
    <p class="font-display text-lg font-bold text-lp-deep">Nego Lanjutan</p>
    <p class="mt-1 max-w-3xl text-sm leading-relaxed text-slate-500">
        Pembeli mengajukan lanjut nego dari harga terakhir sesudah deal gagal atau kedaluwarsa.
        Nego hanya dibuka lagi sesudah kamu menyetujui, mengirim counter, atau aturan otomatis pemilik
        yang aman di dalam pagar menjalankannya. Harga lantai hanya tampil di konsol ini.
    </p>
    <div class="mt-4 grid grid-cols-2 gap-2 text-center text-xs sm:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-slate-400">Menunggu keputusan</p><p class="tnum mt-1 text-lg font-bold text-slate-800">{{ $statistik['menunggu'] }}</p></div>
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-slate-400">Nilai menunggu</p><p class="tnum mt-1 text-lg font-bold text-slate-800">Rp{{ number_format($statistik['nilai_menunggu'], 0, ',', '.') }}</p></div>
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-slate-400">Nego dibuka lagi</p><p class="tnum mt-1 text-lg font-bold text-slate-800">{{ $statistik['dibuka'] }}</p></div>
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-slate-400">Omzet diselamatkan</p><p class="tnum mt-1 text-lg font-bold text-lp-deep">Rp{{ number_format($statistik['omzet_diselamatkan'], 0, ',', '.') }}</p></div>
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-slate-400">Pesanan diselamatkan</p><p class="tnum mt-1 text-lg font-bold text-slate-800">{{ $statistik['pesanan_diselamatkan'] }} pesanan</p></div>
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-slate-400">Konversi dibuka ke pesanan</p><p class="tnum mt-1 text-lg font-bold text-slate-800">{{ $statistik['konversi'] }}%</p></div>
    </div>
    <p class="mt-2 text-xs text-slate-400">Omzet diselamatkan hanya dihitung dari pesanan nyata yang terbentuk sesudah keputusan dan belum batal. Ditolak {{ $statistik['ditolak'] }}, kedaluwarsa {{ $statistik['kedaluwarsa'] }}.</p>

    <form method="GET" action="/nego-lanjutan" class="mt-4 grid grid-cols-2 gap-2 lg:grid-cols-4">
        <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari produk atau pembeli" class="col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Saring status">
            <option value="pending" @selected($status === 'pending')>Menunggu</option>
            <option value="approved" @selected($status === 'approved')>Disetujui</option>
            <option value="counter" @selected($status === 'counter')>Counter</option>
            <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
            <option value="expired" @selected($status === 'expired')>Kedaluwarsa</option>
            <option value="semua" @selected($status === 'semua')>Semua status</option>
        </select>
        <select name="urut" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Urutan">
            <option value="batas" @selected($urut === 'batas')>Batas terdekat</option>
            <option value="terbaru" @selected($urut === 'terbaru')>Terbaru dulu</option>
            <option value="terlama" @selected($urut === 'terlama')>Terlama dulu</option>
            <option value="nilai" @selected($urut === 'nilai')>Nilai terbesar</option>
        </select>
        <div class="col-span-2 flex flex-wrap gap-2 lg:col-span-4">
            <button class="rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Saring</button>
            <a href="/nego-lanjutan" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Atur ulang</a>
            <span class="ml-auto self-center text-xs text-slate-400">{{ $daftar->count() }} tampil dari {{ $semua->count() }} pengajuan</span>
        </div>
    </form>
    <nav class="mt-3 flex gap-2 overflow-x-auto pb-1" aria-label="Tab status nego lanjutan">
        @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'counter' => 'Counter', 'rejected' => 'Ditolak', 'expired' => 'Kedaluwarsa', 'semua' => 'Semua'] as $kunci => $labelTab)
            <a href="/nego-lanjutan?status={{ $kunci }}" class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-bold {{ $status === $kunci ? 'bg-lp-primary text-white' : 'border border-slate-300 text-slate-600' }}">{{ $labelTab }}</a>
        @endforeach
    </nav>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-2">
    @forelse ($daftar as $n)
        @include('nego-lanjutan._kartu', ['n' => $n])
    @empty
        <section class="rise rounded-2xl border border-dashed border-slate-300 bg-white p-5 shadow-sm sm:p-6 xl:col-span-2" data-nego-kosong>
            <p class="font-display text-lg font-bold text-lp-deep">Belum ada pengajuan pada saringan ini</p>
            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-500">
                Begitu deal pembeli gagal atau kedaluwarsa, pembeli bisa mengajukan lanjut nego dari harga terakhir.
                Pengajuannya muncul di sini lengkap dengan rekomendasi agen dan counter sekali klik.
            </p>
            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-bold text-slate-400">1. Chat gagal</p>
                    <p class="mt-1 text-sm font-semibold text-slate-700">Contoh: pembeli menawar, Nara berhenti di pagar, deal kedaluwarsa.</p>
                    <p class="mt-1 text-xs text-slate-500">Chat aslinya tetap bisa kamu periksa di Kotak Masuk.</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-bold text-slate-400">2. Pembeli mengajukan</p>
                    <p class="mt-1 text-sm font-semibold text-slate-700">Contoh kartu: harga terakhir, tawaran pembeli, stok, margin, dan riwayat belanja.</p>
                    <p class="mt-1 text-xs text-slate-500">Agen memberi saran beserta alasannya dari data toko sendiri.</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-bold text-slate-400">3. Kamu memutuskan</p>
                    <p class="mt-1 text-sm font-semibold text-slate-700">Setujui, kirim counter tengah, lantai, margin, atau kupon sekali klik.</p>
                    <p class="mt-1 text-xs text-slate-500">Nego yang dibuka dibatasi ronde dan masa berlaku.</p>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="/kotak-masuk" class="btn-press rounded-full bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white">Lihat chat di Kotak Masuk</a>
                <a href="/pengaturan-nara?tab=lanjutan#pagar-harga" class="btn-press rounded-full border border-lp-primary px-4 py-2.5 text-sm font-semibold text-lp-deep">Atur pagar nego</a>
                <a href="/nego-lanjutan?status=semua" class="btn-press rounded-full border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600">Lihat semua riwayat</a>
            </div>
        </section>
    @endforelse
</div>

<div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-2">
    <section class="rise rounded-2xl bg-white p-5 shadow-sm">
        <p class="font-semibold text-lp-deep">Aturan otomatis di dalam pagar</p>
        <p class="mt-1 text-xs leading-relaxed text-slate-500">
            Aturan pemilik hanya membuka nego yang aman: harga terakhir dan tawaran pembeli di dalam lantai efektif,
            margin memenuhi pagar, stok cukup, dan nilai tidak melewati batas aturan, batas mandiri toko, atau Rp500.000.
            Bawah lantai, pesanan besar, refund, dan komplain selalu manusia.
        </p>
        <form method="POST" action="/nego-lanjutan/aturan" class="mt-3 grid grid-cols-2 gap-2">
            @csrf
            <input type="text" name="name" required maxlength="80" placeholder="Nama aturan, mis. Buka nego aman" class="col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="action" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="setujui">Setujui otomatis</option>
                <option value="counter_tengah">Counter tengah otomatis</option>
            </select>
            <label class="text-xs font-semibold text-slate-500">Margin minimum %
                <input type="number" name="min_margin_percent" min="0" max="90" value="15" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="col-span-2 text-xs font-semibold text-slate-500">Batas nilai (Rp, maks 500.000)
                <input type="number" name="max_amount" required min="0" max="500000" step="10000" value="500000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <button class="col-span-2 rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Simpan aturan</button>
        </form>
        <form method="POST" action="/nego-lanjutan/aturan/jalankan" class="mt-3">
            @csrf
            <button class="rounded-lg border border-lp-deep px-4 py-2 text-sm font-semibold text-lp-deep">Jalankan aturan sekarang</button>
        </form>
        <div class="mt-3 space-y-2 text-sm">
            @forelse ($aturan as $r)
                <div class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 p-3">
                    <span class="font-semibold">{{ $r->name }}</span>
                    <span class="text-xs text-slate-500">
                        {{ $r->action === 'counter_tengah' ? 'counter tengah' : 'setujui' }}
                        · maks Rp{{ number_format($r->max_amount, 0, ',', '.') }}
                        · margin min {{ $r->min_margin_percent }}%
                        · jalan {{ $r->run_count }}x
                        · {{ $r->active ? 'aktif' : 'nonaktif' }}
                    </span>
                    <span class="ml-auto flex gap-2">
                        <form method="POST" action="/nego-lanjutan/aturan/{{ $r->id }}/saklar">
                            @csrf
                            <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold">{{ $r->active ? 'Matikan' : 'Aktifkan' }}</button>
                        </form>
                        <form method="POST" action="/nego-lanjutan/aturan/{{ $r->id }}" onsubmit="return confirm('Hapus aturan ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold">Hapus</button>
                        </form>
                    </span>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada aturan otomatis. Semua pengajuan masih menunggu keputusanmu.</p>
            @endforelse
        </div>
    </section>

    <section class="rise rounded-2xl bg-white p-5 shadow-sm">
        <p class="font-semibold text-lp-deep">Batas ronde, waktu, dan pengingat</p>
        <p class="mt-1 text-xs leading-relaxed text-slate-500">
            Pengajuan yang lewat batas keputusan kedaluwarsa. Nego yang dibuka dibatasi ronde dan masa berlaku,
            Nara berhenti dan meminta keputusanmu bila tawaran tetap di bawah pagar sesudah ronde habis.
            Pengingat dan eskalasi dicatat di jurnal Nara dan jurnal sambungan. Kanal luar mengikuti Pusat Sambungan,
            fondasi yang belum aktif tidak diklaim terkirim.
        </p>
        <form method="POST" action="/nego-lanjutan/pengaturan" class="mt-3 grid grid-cols-2 gap-2">
            @csrf
            <label class="text-xs font-semibold text-slate-500">Maks ronde sesudah dibuka
                <input type="number" name="nego_maks_ronde" required min="1" max="10" value="{{ $guardrail->nego_maks_ronde ?? 3 }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="text-xs font-semibold text-slate-500">Batas keputusan (jam)
                <input type="number" name="nego_batas_keputusan_jam" required min="1" max="168" value="{{ $guardrail->nego_batas_keputusan_jam ?? 24 }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="text-xs font-semibold text-slate-500">Masa berlaku sesudah dibuka (jam)
                <input type="number" name="nego_berlaku_jam" required min="1" max="168" value="{{ $guardrail->nego_berlaku_jam ?? 24 }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="text-xs font-semibold text-slate-500">Pengingat sesudah (jam)
                <input type="number" name="nego_reminder_hours" required min="1" max="72" value="{{ $guardrail->nego_reminder_hours ?? 4 }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="text-xs font-semibold text-slate-500">Eskalasi sesudah (jam)
                <input type="number" name="nego_escalation_hours" required min="2" max="168" value="{{ $guardrail->nego_escalation_hours ?? 12 }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="flex items-center gap-2 self-end pb-2 text-sm">
                <input type="checkbox" name="nego_reminders_active" value="1" @checked($guardrail->nego_reminders_active ?? true) class="h-4 w-4"> Pengingat aktif
            </label>
            <button class="col-span-2 rounded-lg bg-lp-primary px-4 py-2 text-sm font-semibold text-white">Simpan batas dan pengingat</button>
        </form>
    </section>
</div>
@endsection
