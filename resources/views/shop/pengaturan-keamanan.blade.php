@extends('layouts.shop')
@section('content')
@include('partials.tombol-kembali', ['href' => '/toko/pengaturan', 'label' => 'Pengaturan'])
<p class="font-display mt-2 text-xl font-semibold text-lp-ink">Keamanan akun</p>
@auth
<div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="text-xs font-medium text-slate-500">Email masuk</p>
        <p class="mt-1 truncate text-sm font-semibold text-lp-ink">{{ $user->email ?: 'Belum ada email' }}</p>
        @if ($user->email_verified_at)
            <p class="mt-1 text-xs font-medium text-emerald-600">Sudah terverifikasi</p>
        @else
            <p class="mt-1 text-xs font-medium text-lp-deep">Belum terverifikasi. Persetujuan lewat email disiapkan sebagai fondasi, pengirim email belum aktif.</p>
        @endif
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="text-xs font-medium text-slate-500">Nomor WhatsApp</p>
        <p class="mt-1 truncate text-sm font-semibold text-lp-ink">{{ $user->phone ?: 'Belum ada nomor' }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $user->phone ? 'Bisa dipakai untuk masuk. Ganti nomor menunggu persetujuan email.' : 'Opsional. Tambahkan nomor menunggu persetujuan email.' }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="text-xs font-medium text-slate-500">Verifikasi dua langkah</p>
        <p class="mt-1 text-sm font-semibold text-lp-ink">{{ $user->two_factor_confirmed_at ? 'Aktif' : 'Belum aktif' }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $user->two_factor_confirmed_at ? 'Kode authenticator diminta setiap masuk.' : 'Tambahkan kode authenticator sesudah kata sandi.' }}</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <p class="text-xs font-medium text-slate-500">Peran akun</p>
        <p class="mt-1 text-sm font-semibold text-lp-ink">{{ $user->penjual() ? 'Penjual' : 'Pembeli' }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $user->password_changed_at ? 'Kata sandi diubah ' . $user->password_changed_at->translatedFormat('d M Y H:i') : 'Kata sandi belum pernah diubah dari halaman ini.' }}</p>
    </div>
</div>
@if (session('kode_pemulihan'))
<div class="mt-4 rounded-2xl border border-lp-sky bg-lp-sky/10 p-4">
    <p class="font-display text-sm font-semibold text-lp-ink">Kode pemulihan, hanya ditampilkan sekali</p>
    <p class="mt-1 text-xs text-slate-600">Simpan di tempat aman. Tiap kode hanya bisa dipakai satu kali.</p>
    <div class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm font-semibold text-lp-deep sm:grid-cols-4">
        @foreach (session('kode_pemulihan') as $kode)<span data-kode-pemulihan class="rounded-lg bg-white px-3 py-2 text-center">{{ $kode }}</span>@endforeach
    </div>
    <button type="button" id="unduh-kode-pemulihan" class="btn-press mt-3 rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">Unduh file teks kode pemulihan</button>
    <p class="mt-2 text-xs text-slate-600">File dibuat di browsermu dari kode yang tampil sekarang. Sesudah halaman ini ditinggalkan kode lama tidak ditampilkan lagi, server hanya menyimpan hash-nya.</p>
    <script>
    document.getElementById('unduh-kode-pemulihan').addEventListener('click', function () {
        var kode = Array.from(document.querySelectorAll('[data-kode-pemulihan]')).map(function (e) { return e.textContent.trim(); });
        var isi = 'Kode pemulihan LapakPilot\nSimpan di tempat aman. Tiap kode hanya bisa dipakai satu kali.\n\n' + kode.join('\n') + '\n';
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([isi], { type: 'text/plain' }));
        a.download = 'lapakpilot-kode-pemulihan.txt';
        a.click();
        URL.revokeObjectURL(a.href);
    });
    </script>
</div>
@endif
@if ($errors->any())<p class="mt-4 rounded-xl bg-lp-bg px-3 py-2.5 text-sm font-medium text-lp-deep">{{ $errors->first() }}</p>@endif
<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
    <p class="font-display text-base font-semibold text-lp-ink">Email dan nomor</p>
    <p class="mt-1 text-xs leading-relaxed text-slate-500">Tambah atau ganti email dan nomor tidak langsung berlaku. Permintaan tercatat menunggu persetujuan lewat tautan yang hanya dikirim ke email yang sah, tokennya tidak ditampilkan di halaman ini.
    @unless ($mailerAktif ?? false)<span class="font-semibold text-lp-deep">Pengirim email LapakPilot belum aktif, jadi ini fondasi persiapan: email persetujuan belum terkirim dan perubahan tetap menunggu sampai pengirim aktif.</span>@endunless</p>
    @foreach ($kontakPending ?? [] as $pending)
    <div class="mt-3 flex flex-wrap items-center gap-3 rounded-xl bg-lp-sky/10 px-3.5 py-3 text-sm">
        <span class="min-w-0 flex-1">
            <span class="block font-semibold text-lp-ink">{{ $pending->labelJenis() }} ke {{ $pending->nilai_baru }}</span>
            <span class="block text-xs text-slate-500">Status: menunggu persetujuan email ke {{ $pending->email_tujuan }}, kedaluwarsa {{ $pending->kedaluwarsa_at->translatedFormat('d M Y H:i') }} WIB.
            {{ $pending->status_kirim === 'terkirim' ? 'Email persetujuan sudah dikirim.' : ($pending->status_kirim === 'gagal' ? 'Email persetujuan gagal dikirim dari server.' : 'Menunggu pengirim email aktif, email belum terkirim.') }}</span>
        </span>
        <form method="POST" action="/toko/pengaturan/keamanan/kontak/{{ $pending->id }}/batal">@csrf
            <button class="btn-press shrink-0 rounded-xl border border-lp-primary px-3 py-2 text-xs font-semibold text-lp-deep hover:bg-lp-sky/15">Batalkan permintaan</button>
        </form>
    </div>
    @endforeach
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <form method="POST" action="/toko/pengaturan/keamanan/kontak" class="space-y-2.5">@csrf
            <input type="hidden" name="jenis" value="email">
            <label class="block"><span class="text-xs font-medium text-slate-500">{{ $user->email ? 'Email baru' : 'Tambahkan email' }}</span>
                <input type="email" name="nilai" required placeholder="nama@email.com" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary"></label>
            <input type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi akun" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary">
            <button class="btn-press w-full rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">{{ $user->email ? 'Minta Persetujuan Ganti Email' : 'Minta Persetujuan Tambah Email' }}</button>
        </form>
        <form method="POST" action="/toko/pengaturan/keamanan/kontak" class="space-y-2.5">@csrf
            <input type="hidden" name="jenis" value="nomor">
            <label class="block"><span class="text-xs font-medium text-slate-500">{{ $user->phone ? 'Nomor WhatsApp baru' : 'Tambahkan nomor WhatsApp' }}</span>
                <input name="nilai" required inputmode="tel" placeholder="081234567890" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary"></label>
            <input type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi akun" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary">
            <button class="btn-press w-full rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">{{ $user->phone ? 'Minta Persetujuan Ganti Nomor' : 'Minta Persetujuan Tambah Nomor' }}</button>
        </form>
    </div>
    @if ($user->email && ! $user->email_verified_at)
    <form method="POST" action="/toko/pengaturan/keamanan/kontak" class="mt-4 flex flex-wrap gap-2">@csrf
        <input type="hidden" name="jenis" value="verifikasi_email">
        <input type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi untuk verifikasi email" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary">
        <button class="btn-press shrink-0 rounded-xl border border-lp-primary px-4 py-2.5 text-sm font-semibold text-lp-deep hover:bg-lp-sky/15">Minta Verifikasi Email</button>
    </form>
    @endif
</section>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="font-display text-base font-semibold text-lp-ink">Ubah kata sandi</p>
    <p class="mt-1 text-xs text-slate-500">Minimal 10 karakter, huruf besar dan kecil, dan angka. Mengubah kata sandi mengakhiri sesi perangkat lain.</p>
    <form method="POST" action="/toko/pengaturan/keamanan/sandi" class="mt-4 space-y-3">
        @csrf
        @foreach ([['sandi_lama', 'Kata sandi lama', 'current-password'], ['sandi_baru', 'Kata sandi baru', 'new-password'], ['sandi_baru_confirmation', 'Ulangi kata sandi baru', 'new-password']] as [$nama, $label, $auto])
        <label class="block"><span class="text-xs font-medium text-slate-500">{{ $label }}</span>
            <span class="relative mt-1 block w-full">
                <input type="password" name="{{ $nama }}" id="{{ $nama }}" required autocomplete="{{ $auto }}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 pr-20 text-sm outline-none focus:border-lp-primary">
                <button type="button" data-lihat="{{ $nama }}" style="right:0.5rem" class="absolute top-1/2 -translate-y-1/2 rounded-full px-2 py-1 text-xs font-semibold text-lp-deep hover:bg-lp-sky/20">Lihat</button>
            </span></label>
        @endforeach
        <div>
            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100"><div id="meter-sandi" style="width:0" class="h-full rounded-full bg-lp-primary transition-all"></div></div>
            <p id="label-sandi" class="mt-1.5 text-xs text-slate-500">Kekuatan kata sandi baru akan tampil di sini.</p>
            <ul id="cek-sandi" class="mt-2 space-y-1 text-xs text-slate-500">
                <li data-cek="panjang">Minimal 10 karakter</li><li data-cek="campur">Huruf besar dan kecil</li><li data-cek="angka">Ada angka</li>
            </ul>
        </div>
        <button class="btn-press w-full rounded-xl bg-lp-primary px-4 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">Simpan Kata Sandi Baru</button>
    </form>
</section>
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="font-display text-base font-semibold text-lp-ink">Verifikasi dua langkah (2FA)</p>
    @if ($user->two_factor_confirmed_at)
        <p class="mt-1 text-xs leading-relaxed text-slate-500">Aktif sejak {{ $user->two_factor_confirmed_at->translatedFormat('d M Y H:i') }}. Kode pemulihan tersisa {{ count($user->two_factor_recovery_codes ?? []) }}.</p>
        <form method="POST" action="/toko/pengaturan/keamanan/2fa/nonaktifkan" class="mt-4 space-y-3">@csrf
            <input type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi akun" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary">
            <input name="kode" required autocomplete="one-time-code" placeholder="Kode authenticator atau pemulihan" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary">
            <button class="btn-press w-full rounded-xl border border-lp-primary px-4 py-3 text-sm font-semibold text-lp-deep hover:bg-lp-sky/15">Nonaktifkan 2FA</button>
        </form>
    @elseif ($secretPending)
        <p class="mt-1 text-xs leading-relaxed text-slate-500">Buka aplikasi authenticator, tambah akun manual dengan kunci ini. Kunci tidak dikirim ke layanan QR pihak ketiga.</p>
        <p class="mt-3 break-all rounded-xl bg-lp-bg px-3 py-3 text-center font-mono text-sm font-bold tracking-widest text-lp-deep">{{ trim(chunk_split($secretPending, 4, ' ')) }}</p>
        <a href="{{ \App\Support\Totp::url($user->email, $secretPending) }}" class="mt-2 block text-center text-xs font-semibold text-lp-deep">Buka di aplikasi authenticator perangkat ini</a>
        <form method="POST" action="/toko/pengaturan/keamanan/2fa/konfirmasi" class="mt-4 space-y-3">@csrf
            <input name="kode" required autocomplete="one-time-code" inputmode="numeric" placeholder="Kode 6 digit" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-center text-lg tracking-[0.3em] outline-none focus:border-lp-primary">
            <button class="btn-press w-full rounded-xl bg-lp-primary px-4 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">Konfirmasi dan Aktifkan</button>
        </form>
    @else
        <p class="mt-1 text-xs leading-relaxed text-slate-500">Sesudah kata sandi benar, masuk tetap meminta kode 6 digit dari aplikasi authenticator. Kamu juga menerima 8 kode pemulihan sekali pakai.</p>
        <form method="POST" action="/toko/pengaturan/keamanan/2fa/aktifkan" class="mt-4 space-y-3">@csrf
            <input type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi akun" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary">
            <button class="btn-press w-full rounded-xl bg-lp-primary px-4 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">Siapkan 2FA</button>
        </form>
    @endif
</section>
</div>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="font-display text-base font-semibold text-lp-ink">Perangkat masuk</p>
    <p class="mt-1 text-xs text-slate-500">Sesi perangkat aktif dari tabel sesi server. Akhiri perangkat yang tidak kamu kenali.</p>
    @if (!($sesiTersedia ?? false))
        <p class="mt-3 rounded-xl bg-lp-bg px-3 py-2.5 text-sm text-lp-deep">Driver sesi server saat ini "{{ $driverSesi ?? 'tidak diketahui' }}", bukan database, jadi daftar perangkat masuk tidak tersedia dan tidak ditampilkan karangan. Aktifkan SESSION_DRIVER=database supaya daftar ini asli.</p>
    @else
    <div class="mt-3 divide-y divide-slate-100 text-sm">
        @forelse ($sesi as $s)
        <div class="py-3">
            <div class="flex items-center gap-3"><span class="min-w-0 flex-1">
                <span class="block truncate font-medium text-lp-ink">{{ $s->id === $sesiIni ? 'Perangkat ini' : ($s->label ?? 'Perangkat lain') }}</span>
                <span class="block truncate text-xs text-slate-500">{{ $s->label ?? '' }} · {{ $s->ip_address ?? 'IP tidak tercatat' }} · aktif {{ \Illuminate\Support\Carbon::createFromTimestamp($s->last_activity)->translatedFormat('d M Y H:i') }}</span></span>
                @if ($s->id === $sesiIni)<span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Aktif</span>@endif
            </div>
            @unless ($s->id === $sesiIni)
            <form method="POST" action="/toko/pengaturan/keamanan/sesi/{{ $s->id }}/akhiri" class="mt-2 flex gap-2" onsubmit="return confirm('Akhiri sesi perangkat ini? Perangkat tersebut harus masuk lagi.')">@csrf
                <input type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi untuk konfirmasi" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-lp-primary">
                <button class="btn-press shrink-0 rounded-xl border border-lp-primary px-3 py-2 text-xs font-semibold text-lp-deep hover:bg-lp-sky/15">Akhiri perangkat ini</button>
            </form>
            @endunless
        </div>
        @empty<p class="py-3 text-sm text-slate-500">Belum ada sesi tercatat di tabel sesi untuk akun ini.</p>@endforelse
    </div>
    <form method="POST" action="/toko/pengaturan/keamanan/sesi-lain" class="mt-3 flex gap-2">@csrf
        <input type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi untuk konfirmasi" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary">
        <button class="btn-press shrink-0 rounded-xl border border-lp-primary px-4 py-2.5 text-sm font-semibold text-lp-deep hover:bg-lp-sky/15">Akhiri Semua Sesi Lain</button>
    </form>
    @endif
</section>
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="font-display text-base font-semibold text-lp-ink">Aktivitas keamanan</p>
    <div class="mt-3 divide-y divide-slate-100 text-sm">
        @forelse ($aktivitas as $a)
        <div class="py-3"><p class="font-medium text-lp-ink">{{ $a->jenis }}</p>
        <p class="mt-0.5 text-xs text-slate-500">{{ $a->created_at->translatedFormat('d M Y H:i') }}{{ $a->ip_address ? ' · ' . $a->ip_address : '' }}</p></div>
        @empty<p class="py-3 text-sm text-slate-500">Belum ada aktivitas tercatat. Masuk berikutnya akan muncul di sini.</p>@endforelse
    </div>
</section>
</div>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="font-display text-base font-semibold text-lp-ink">Unduh data akun</p>
    <p class="mt-1 text-xs leading-relaxed text-slate-500">File JSON berisi profil, pesanan, ulasan, wishlist, alamat tersimpan, dan aktivitas keamanan akunmu sendiri.</p>
    <form method="POST" action="/toko/pengaturan/keamanan/unduh-data" class="mt-4 flex gap-2">@csrf
        <input type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi akun" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary">
        <button class="btn-press shrink-0 rounded-xl bg-lp-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">Unduh Data</button>
    </form>
</section>
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <p class="font-display text-base font-semibold text-lp-ink">Hapus akun</p>
    <p class="mt-1 text-xs leading-relaxed text-slate-500">Data pribadi dianonimkan, wishlist dan alamat dihapus, semua sesi diakhiri. Catatan pesanan toko tetap ada tanpa namamu. Akun penjual yang punya toko tidak bisa dihapus dari sini.</p>
    <form method="POST" action="/toko/pengaturan/keamanan/hapus-akun" class="mt-4 space-y-2.5" onsubmit="return confirm('Hapus akun ini? Tindakan ini tidak bisa dibatalkan.')">@csrf
        <input type="password" name="sandi" required autocomplete="current-password" placeholder="Kata sandi akun" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary">
        <input name="konfirmasi" required placeholder="Ketik HAPUS untuk konfirmasi" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-lp-primary">
        <button class="btn-press w-full rounded-xl border border-lp-primary px-4 py-2.5 text-sm font-semibold text-lp-deep hover:bg-lp-sky/15">Hapus Akun Saya</button>
    </form>
</section>
</div>
<p class="mt-4 text-xs leading-relaxed text-slate-400">Keputusan sensitif toko seperti refund selalu menunggu persetujuan pemilik, bukan agen. Kode pemulihan disimpan sebagai hash, kunci authenticator tersimpan terenkripsi. Percobaan masuk gagal 5 kali beruntun mengunci akun sementara 15 menit.</p>
<script>
document.querySelectorAll('[data-lihat]').forEach(function (t) { t.addEventListener('click', function () {
    var i = document.getElementById(t.dataset.lihat); i.type = i.type === 'password' ? 'text' : 'password';
    t.textContent = i.type === 'password' ? 'Lihat' : 'Sembunyikan'; }); });
var baru = document.getElementById('sandi_baru');
if (baru) baru.addEventListener('input', function () { var v = baru.value;
    var cek = { panjang: v.length >= 10, campur: /[a-z]/.test(v) && /[A-Z]/.test(v), angka: /\d/.test(v) };
    var skor = Object.values(cek).filter(Boolean).length + (v.length >= 14 ? 1 : 0) + (/[^A-Za-z0-9]/.test(v) ? 1 : 0);
    document.getElementById('meter-sandi').style.width = (skor / 5 * 100) + '%';
    document.getElementById('label-sandi').textContent = !v ? 'Kekuatan kata sandi baru akan tampil di sini.' : skor <= 2 ? 'Lemah, lengkapi syarat di bawah.' : skor <= 3 ? 'Cukup, masih bisa diperkuat.' : 'Kuat.';
    document.querySelectorAll('#cek-sandi li').forEach(function (li) { li.className = cek[li.dataset.cek] ? 'font-semibold text-emerald-600' : '';
        li.textContent = (cek[li.dataset.cek] ? '✓ ' : '○ ') + li.textContent.replace(/^[✓○] /, ''); }); });
</script>
@else
<div class="mt-6 rounded-2xl border border-slate-200 bg-white px-4 py-8 text-center">
    <p class="font-display font-semibold text-lp-ink">Masuk dulu untuk mengatur keamanan</p>
    <p class="mx-auto mt-1 max-w-xs text-sm text-slate-500">Akun tamu tidak punya kata sandi.</p>
    <a href="/toko/masuk" class="btn-press mt-4 inline-block rounded-xl bg-lp-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 hover:bg-lp-deep">Masuk</a>
</div>
@endauth
@endsection
