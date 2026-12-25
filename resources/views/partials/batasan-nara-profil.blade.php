@php
    $penjualNara = $user->penjual();
    $setelanNara = $penjualNara ? $batasanNara : [
        'preset' => $pref['nara_preset'] ?? 'custom',
        'aktif' => (bool) ($pref['nara_aktif'] ?? true),
        'kemampuan' => [
            'mic' => (bool) ($pref['nara_mic'] ?? true),
            'bacakan' => (bool) ($pref['nara_bacakan'] ?? true),
            'notifikasi' => (bool) ($pref['nara_notifikasi'] ?? true),
        ],
        'mode_jam' => $pref['nara_mode_jam'] ?? 'selalu',
        'jam_mulai' => $pref['nara_jam_mulai'] ?? '07:00',
        'jam_selesai' => $pref['nara_jam_selesai'] ?? '23:00',
        'batas_nominal_persetujuan' => 500000,
    ];
    $statusNara = \App\Support\BatasanNara::status(\App\Support\BatasanNara::normalisasi($setelanNara));
    $lanjutanNara = ($konteksNara ?? 'profil') === 'terpadu' && $penjualNara;
    $grupNara = collect(\App\Support\BatasanNara::KEMAMPUAN)
        ->when(! $penjualNara, fn ($c) => $c->only(['mic', 'bacakan', 'notifikasi']))
        ->groupBy(fn ($info) => $info[2], preserveKeys: true);
@endphp
<section @if ($lanjutanNara) id="pengaturan-lanjutan-nara" @endif class="nara-batas mt-4 {{ $lanjutanNara ? 'nara-batas-lanjutan' : '' }}" aria-labelledby="judul-batasan-nara" data-batasan-nara>
    <div class="nara-batas-kepala">
        <div class="min-w-0">
            <p class="nara-batas-eyebrow">{{ $lanjutanNara ? 'Pengaturan Nara terpadu' : 'Profil pengguna' }}</p>
            <h2 id="judul-batasan-nara" class="font-display">{{ $lanjutanNara ? 'Batasan dan jam aktif Nara' : ($penjualNara ? 'Batasan Nara' : 'Batasan Asisten Belanja') }}</h2>
            <p>{{ $lanjutanNara
                ? 'Preset, saklar kemampuan, jam aktif, batas nominal, dan persetujuan dalam satu tempat. Profil pengguna hanya menautkan ke tab ini, saklar mati ditegakkan server.'
                : ($penjualNara
                    ? 'Atur Nara per toko seperti Izin Asisten AI pembeli. Saklar mati ditegakkan server, bukan hanya disembunyikan di layar.'
                    : 'Matikan asisten, suara, bacakan, dan notifikasi dari profilmu. Izin kemampuan belanja tetap di Izin Asisten AI.') }}</p>
        </div>
        <span class="nara-batas-status {{ $statusNara === 'Nara aktif' ? 'aktif' : '' }}" data-batas-status>
            <span aria-hidden="true"></span>{{ $penjualNara ? $statusNara : ($setelanNara['aktif'] ? 'Asisten aktif' : 'Asisten mati') }}
        </span>
        @if ($lanjutanNara)
            <button type="button" class="nara-panel-tutup-x" data-tutup-pengaturan-nara aria-label="Tutup Pengaturan Nara" title="Tutup Pengaturan Nara">
                <svg class="lp-ikon-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        @endif
    </div>

    <form method="POST" action="/toko/pengaturan/profil/nara" data-batas-form>
        @csrf
        <input type="hidden" name="sumber" value="{{ $lanjutanNara ? 'pengaturan-nara' : 'profil' }}">
        <fieldset class="nara-batas-preset">
            <legend>Preset cepat</legend>
            <div class="nara-batas-preset-grid">
                @foreach (\App\Support\BatasanNara::PRESET as $kunciPreset => $preset)
                    <label class="nara-batas-preset-kartu">
                        <input type="radio" name="preset" value="{{ $kunciPreset }}" data-batas-preset
                            @checked(($setelanNara['preset'] ?? 'custom') === $kunciPreset)>
                        <span class="nara-batas-preset-nama">{{ $preset['label'] }}</span>
                        <span class="nara-batas-preset-sub">{{ $preset['keterangan'] }}</span>
                    </label>
                @endforeach
                <label class="nara-batas-preset-kartu">
                    <input type="radio" name="preset" value="custom" data-batas-preset
                        @checked(($setelanNara['preset'] ?? 'custom') === 'custom')>
                    <span class="nara-batas-preset-nama">Custom</span>
                    <span class="nara-batas-preset-sub">Atur sendiri tiap saklar, jam, dan nominal di bawah.</span>
                </label>
            </div>
        </fieldset>

        <label class="nara-batas-master">
            <span class="min-w-0">
                <strong>{{ $penjualNara ? 'Nara aktif' : 'Asisten Belanja aktif' }}</strong>
                <small>{{ $penjualNara
                    ? 'Mati berarti bundaran status tetap tampil sebagai penanda, chat dan aksi Nara ditolak server, pemilik manual.'
                    : 'Mati berarti menu Asisten disembunyikan dan chat asisten ditolak server.' }}</small>
            </span>
            <input type="hidden" name="aktif" value="0">
            <input type="checkbox" name="aktif" value="1" class="nara-batas-saklar" data-batas-aktif
                role="switch" aria-label="{{ $penjualNara ? 'Nara aktif' : 'Asisten Belanja aktif' }}"
                @checked($setelanNara['aktif'])>
        </label>

        @foreach ($grupNara as $namaGrup => $kemampuanGrup)
            <p class="nara-batas-grup">{{ $namaGrup }}</p>
            <div class="nara-batas-daftar">
                @foreach ($kemampuanGrup as $kunci => [$label, $keterangan])
                    <label class="nara-batas-baris">
                        <span class="min-w-0">
                            <strong>{{ $label }}</strong>
                            <small>{{ $keterangan }}</small>
                        </span>
                        <input type="hidden" name="kemampuan[{{ $kunci }}]" value="0">
                        <input type="checkbox" name="kemampuan[{{ $kunci }}]" value="1" class="nara-batas-saklar"
                            data-batas-kemampuan="{{ $kunci }}" data-batas-label="{{ $label }}"
                            role="switch" aria-label="{{ $label }}"
                            @checked($setelanNara['kemampuan'][$kunci] ?? true)>
                    </label>
                @endforeach
            </div>
        @endforeach
        @unless ($penjualNara)
            @foreach (array_diff(array_keys(\App\Support\BatasanNara::KEMAMPUAN), ['mic','bacakan','notifikasi']) as $kunciLain)
                <input type="hidden" name="kemampuan[{{ $kunciLain }}]" value="1">
            @endforeach
            <a href="/toko/pengaturan/izin-ai" class="nara-batas-tautan">Atur 18 Izin Asisten AI pembeli</a>
        @endunless

        <fieldset class="nara-batas-modejam">
            <legend>Jam aktif Nara</legend>
            <div class="nara-batas-modejam-grid" role="radiogroup" aria-label="Pilihan jam aktif Nara">
                <label class="nara-batas-preset-kartu">
                    <input type="radio" name="mode_jam" value="selalu" data-batas-mode-jam @checked(($setelanNara['mode_jam'] ?? 'selalu') === 'selalu')>
                    <span class="nara-batas-preset-nama">Selalu aktif 24 jam</span>
                    <span class="nara-batas-preset-sub">Bisa dipakai terus, tanpa batas waktu.</span>
                </label>
                <label class="nara-batas-preset-kartu">
                    <input type="radio" name="mode_jam" value="batas" data-batas-mode-jam @checked(($setelanNara['mode_jam'] ?? 'selalu') === 'batas')>
                    <span class="nara-batas-preset-nama">Atur batas waktu</span>
                    <span class="nara-batas-preset-sub">Pilih jam mulai dan selesai di bawah.</span>
                </label>
                <label class="nara-batas-preset-kartu">
                    <input type="radio" name="mode_jam" value="toko" data-batas-mode-jam @checked(($setelanNara['mode_jam'] ?? 'selalu') === 'toko')>
                    <span class="nara-batas-preset-nama">Ikuti jam toko</span>
                    <span class="nara-batas-preset-sub">{{ $penjualNara ? 'Mengikuti jam agen toko ' . str_replace(':', '.', $setelanNara['jam_mulai']) . ' sampai ' . str_replace(':', '.', $setelanNara['jam_selesai']) . ' WIB.' : 'Mengikuti jam aktif yang tersimpan di profilmu.' }}</span>
                </label>
            </div>
        </fieldset>

        <div class="nara-batas-angka">
            <label>
                <span>Jam aktif mulai</span>
                <input type="time" name="jam_mulai" value="{{ $setelanNara['jam_mulai'] }}" required data-batas-jam-mulai>
            </label>
            <label>
                <span>Jam aktif selesai</span>
                <input type="time" name="jam_selesai" value="{{ $setelanNara['jam_selesai'] }}" required data-batas-jam-selesai>
            </label>
            <label class="nara-batas-nominal">
                <span>Batas nominal persetujuan</span>
                <span class="nara-batas-rupiah">Rp
                    <input type="number" name="batas_nominal_persetujuan" min="0" max="500000" step="1000"
                        value="{{ $setelanNara['batas_nominal_persetujuan'] }}" required data-batas-nominal
                        @unless ($penjualNara) readonly aria-describedby="catatan-nominal-pembeli" @endunless>
                </span>
                <small id="catatan-nominal-pembeli">{{ $penjualNara
                    ? 'Keputusan mandiri Nara hanya sampai nominal ini. Di atasnya kembali ke pemilik.'
                    : 'Nominal persetujuan hanya untuk Nara penjual, akun pembeli tidak mengubahnya.' }}</small>
            </label>
        </div>
        <p class="nara-batas-catatan" data-batas-catatan-jam>Selalu aktif berarti Nara bisa dipakai terus. Pada batas waktu, jam selesai lebih awal berarti aktif melewati tengah malam.</p>


        @if ($penjualNara)
        <fieldset class="nara-akses" data-nara-akses>
            <legend>Akses halaman dan aktivitas Nara</legend>
            <p class="nara-akses-sub">Bertahap itu cocok: mulai dari Usul, pemilik yang menyetujui. Naikkan per halaman bila sudah percaya, atau aktifkan kendali semua dengan peringatan di bawah.</p>
            <div class="nara-akses-grid">
                @foreach (\App\Support\BatasanNara::HALAMAN as $kunciHalaman => [$labelHalaman, $keteranganHalaman])
                    <div class="nara-akses-kartu" data-akses-kartu>
                        <label class="nara-akses-kepala">
                            <span class="min-w-0">
                                <strong>{{ $labelHalaman }}</strong>
                                <small>{{ $keteranganHalaman }}</small>
                            </span>
                            <input type="hidden" name="akses_halaman[{{ $kunciHalaman }}]" value="0">
                            <input type="checkbox" name="akses_halaman[{{ $kunciHalaman }}]" value="1" class="nara-batas-saklar"
                                data-akses-halaman="{{ $kunciHalaman }}" role="switch"
                                aria-label="Akses Nara ke halaman {{ $labelHalaman }}"
                                @checked($setelanNara['akses_halaman'][$kunciHalaman] ?? true)>
                        </label>
                        <label class="nara-akses-level">
                            <span>Aktivitas</span>
                            <select name="aktivitas_halaman[{{ $kunciHalaman }}]" data-aktivitas-halaman="{{ $kunciHalaman }}"
                                aria-label="Aktivitas Nara di halaman {{ $labelHalaman }}">
                                @foreach (\App\Support\BatasanNara::AKTIVITAS as $level => $labelLevel)
                                    <option value="{{ $level }}" @selected(($setelanNara['aktivitas_halaman'][$kunciHalaman] ?? 'usul') === $level)>{{ $labelLevel }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                @endforeach
            </div>

            <label class="nara-kendali-semua">
                <span class="min-w-0">
                    <strong>Kendali semua halaman</strong>
                    <small>Nara boleh mengendalikan semua halaman dalam pagar. Halaman Pengaturan Nara tetap lihat saja.</small>
                </span>
                <input type="hidden" name="kendali_semua" value="0">
                <input type="checkbox" name="kendali_semua" value="1" class="nara-batas-saklar" data-kendali-semua
                    role="switch" aria-label="Kendali semua halaman oleh Nara"
                    @checked($setelanNara['kendali_semua'] ?? false)>
            </label>
            <div class="nara-kendali-peringatan" data-kendali-peringatan @unless ($setelanNara['kendali_semua'] ?? false) hidden @endunless role="alert">
                <strong>Peringatan sebelum kendali semua aktif</strong>
                <ul>
                    <li>Nara bisa menjalankan aksi di semua halaman tanpa menunggu usul satu per satu, selama masih di dalam pagar server.</li>
                    <li>Harga lantai tidak pernah ditembus atau dibuka. Batas nominal, refund, komplain, dan nilai di atas Rp500.000 tetap keputusan pemilik.</li>
                    <li>Setiap aksi tercatat di audit label manusia dan bisa dimatikan lagi kapan pun dari halaman ini.</li>
                </ul>
                <label class="nara-batas-paham">
                    <input type="checkbox" name="paham_kendali_semua" value="1" data-paham-kendali
                        @checked($setelanNara['kendali_semua'] ?? false)>
                    <span>Saya paham peringatan kendali semua dan tetap mau mengaktifkannya.</span>
                </label>
            </div>
        </fieldset>

        <fieldset class="nara-perintah" data-nara-perintah>
            <legend>Perintah kustom</legend>
            <p class="nara-akses-sub">Buat perintahmu sendiri, misalnya pemicu "rekap pagi" dengan instruksi gaya ringkasan yang kamu mau. Maksimal {{ \App\Support\BatasanNara::MAKS_PERINTAH_KUSTOM }} perintah. Perintah kustom adalah preferensi cara kerja, tidak bisa mematikan pagar, membuka harga lantai, atau menyetujui refund otomatis.</p>
            <div data-perintah-daftar>
                @forelse (($setelanNara['perintah_kustom'] ?? []) as $i => $perintah)
                    <div class="nara-perintah-baris" data-perintah-baris>
                        <label><span>Nama</span><input type="text" name="perintah_kustom[{{ $i }}][nama]" maxlength="60" value="{{ $perintah['nama'] }}" placeholder="Rekap pagi"></label>
                        <label><span>Pemicu di chat</span><input type="text" name="perintah_kustom[{{ $i }}][pemicu]" maxlength="80" value="{{ $perintah['pemicu'] }}" placeholder="rekap pagi"></label>
                        <label class="nara-perintah-instruksi"><span>Instruksi</span><textarea name="perintah_kustom[{{ $i }}][instruksi]" maxlength="300" rows="2" placeholder="Ringkas omzet dan stok menipis dalam tiga poin pendek.">{{ $perintah['instruksi'] }}</textarea></label>
                        <label class="nara-perintah-aktif">
                            <input type="hidden" name="perintah_kustom[{{ $i }}][aktif]" value="0">
                            <input type="checkbox" name="perintah_kustom[{{ $i }}][aktif]" value="1" @checked($perintah['aktif'] ?? true)> Aktif
                        </label>
                        <button type="button" class="nara-perintah-hapus" data-perintah-hapus>Hapus</button>
                    </div>
                @empty
                    <div class="nara-perintah-baris" data-perintah-baris>
                        <label><span>Nama</span><input type="text" name="perintah_kustom[0][nama]" maxlength="60" placeholder="Rekap pagi"></label>
                        <label><span>Pemicu di chat</span><input type="text" name="perintah_kustom[0][pemicu]" maxlength="80" placeholder="rekap pagi"></label>
                        <label class="nara-perintah-instruksi"><span>Instruksi</span><textarea name="perintah_kustom[0][instruksi]" maxlength="300" rows="2" placeholder="Ringkas omzet dan stok menipis dalam tiga poin pendek."></textarea></label>
                        <label class="nara-perintah-aktif">
                            <input type="hidden" name="perintah_kustom[0][aktif]" value="0">
                            <input type="checkbox" name="perintah_kustom[0][aktif]" value="1" checked> Aktif
                        </label>
                        <button type="button" class="nara-perintah-hapus" data-perintah-hapus>Hapus</button>
                    </div>
                @endforelse
            </div>
            <button type="button" class="nara-perintah-tambah" data-perintah-tambah>Tambah perintah kustom</button>
        </fieldset>
        @endif

        <div class="nara-batas-dampak" aria-live="polite">
            <p class="font-display">Pratinjau dampak sebelum simpan</p>
            <ul data-batas-dampak>
                @foreach (\App\Support\BatasanNara::dampak(\App\Support\BatasanNara::normalisasi($setelanNara)) as $barisDampak)
                    <li>{{ $barisDampak }}</li>
                @endforeach
            </ul>
        </div>

        @if ($lanjutanNara)
            <div class="nara-batas-audit" aria-labelledby="judul-audit-batasan-nara">
                <div class="nara-batas-audit-kepala">
                    <div>
                        <p id="judul-audit-batasan-nara">Audit batasan terbaru</p>
                        <small>Label manusia saja. Nama tugas internal, harga lantai, modal, dan token tidak ditampilkan.</small>
                    </div>
                    <a href="/toko/pengaturan/profil">Kembali ke Profil pengguna</a>
                </div>
                @if (! empty($auditNara) && count($auditNara))
                    <div class="nara-batas-audit-daftar">
                        @foreach ($auditNara as $logAudit)
                            <article class="nara-batas-audit-item">
                                <span class="nara-batas-audit-ikon" aria-hidden="true">{{ \App\Support\JejakAgen::ikon($logAudit) }}</span>
                                <span class="min-w-0">
                                    <strong>{{ \App\Support\JejakAgen::label($logAudit) }}</strong>
                                    <small>{{ \App\Support\JejakAgen::hasil($logAudit) ?: \App\Support\JejakAgen::alasan($logAudit) }}</small>
                                </span>
                                <time datetime="{{ $logAudit->created_at?->toIso8601String() }}">{{ $logAudit->created_at?->timezone('Asia/Jakarta')->format('d M Y · H.i') }} WIB</time>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="nara-batas-audit-kosong">Belum ada perubahan atau penolakan batasan yang tercatat untuk toko ini.</p>
                @endif
            </div>
        @endif

        <label class="nara-batas-paham">
            <input type="checkbox" name="paham_dampak" value="1" required>
            <span>Saya paham dampaknya. Refund, komplain, dan nilai di atas Rp500.000 tetap keputusan pemilik.</span>
        </label>
        @if ($lanjutanNara)
            <div class="nara-batas-aksi">
                <button type="button" class="nara-panel-tutup-teks nara-batas-tutup" data-tutup-pengaturan-nara>Tutup</button>
                <button class="nara-batas-simpan">Simpan pengaturan lanjutan</button>
            </div>
        @else
            <button class="nara-batas-simpan">Simpan batasan</button>
        @endif
    </form>
</section>
<script>
(function () {
    var akar = document.querySelector('[data-batasan-nara]');
    if (!akar) return;
    var preset = @json(\App\Support\BatasanNara::PRESET);
    var form = akar.querySelector('[data-batas-form]');
    var aktif = akar.querySelector('[data-batas-aktif]');
    var jamMulai = akar.querySelector('[data-batas-jam-mulai]');
    var jamSelesai = akar.querySelector('[data-batas-jam-selesai]');
    var nominal = akar.querySelector('[data-batas-nominal]');
    var modeJam = Array.prototype.slice.call(akar.querySelectorAll('[data-batas-mode-jam]'));
    function modeJamAktif() { var r = modeJam.filter(function (x) { return x.checked; })[0]; return r ? r.value : 'selalu'; }
    var dampak = akar.querySelector('[data-batas-dampak]');
    var status = akar.querySelector('[data-batas-status]');
    function rupiah(n) { return 'Rp' + Number(n || 0).toLocaleString('id-ID'); }
    function saklar() { return Array.prototype.slice.call(akar.querySelectorAll('[data-batas-kemampuan]')); }
    function pratinjau() {
        var baris = [];
        if (!aktif.checked) {
            baris = ['Bundaran status Nara tetap tampil di semua tab penjual sebagai penanda mati, tanpa panel chat.',
                'Chat dan aksi Nara ditolak server, pemilik membalas manual.',
                'Keputusan persetujuan tidak didelegasikan.'];
            status.lastChild.textContent = {{ $penjualNara ? "'Nara mati'" : "'Asisten mati'" }};
            status.classList.remove('aktif');
        } else {
            var mati = saklar().filter(function (x) { return !x.checked; }).map(function (x) { return x.dataset.batasLabel; });
            var mode = modeJamAktif();
            jamMulai.readOnly = jamSelesai.readOnly = mode !== 'batas';
            var jam = mode === 'selalu' ? 'selalu aktif 24 jam dan bisa dipakai terus'
                : 'aktif ' + jamMulai.value.replace(':', '.') + ' sampai ' + jamSelesai.value.replace(':', '.') + ' WIB' + (mode === 'toko' ? ' mengikuti jam toko' : '');
            baris = ['Nara ' + jam + '.' + (mode === 'selalu' ? ' Tidak ada batas jam, bundaran chat tetap bisa dipakai kapan pun.' : ' Di luar jam itu server menolak chat dan aksi Nara.'),
                mati.length ? 'Kemampuan mati: ' + mati.join(', ') + '. Server menolaknya walau diminta lewat chat atau tombol.'
                    : 'Semua kemampuan yang tampil nyala.',
                'Keputusan mandiri hanya sampai ' + rupiah(nominal.value) + '. Di atas itu, refund, dan komplain kembali ke pemilik.'];
            var chatSaklar = saklar().filter(function (x) { return x.dataset.batasKemampuan === 'chat'; })[0];
            var chatMati = {{ $penjualNara ? 'true' : 'false' }} && chatSaklar && !chatSaklar.checked;
            status.lastChild.textContent = chatMati ? 'Chat Nara mati' : {{ $penjualNara ? "'Nara aktif'" : "'Asisten aktif'" }};
            status.classList.toggle('aktif', !chatMati);
        }
        var aksesSaklar = Array.prototype.slice.call(akar.querySelectorAll('[data-akses-halaman]'));
        if (aksesSaklar.length && aktif.checked) {
            baris.push('Nara boleh mengakses ' + aksesSaklar.filter(function (x) { return x.checked; }).length
                + ' dari ' + aksesSaklar.length + ' halaman konsol, aktivitas tiap halaman sesuai pilihanmu.');
        }
        var kendaliSaklar = akar.querySelector('[data-kendali-semua]');
        if (kendaliSaklar && kendaliSaklar.checked && aktif.checked) {
            baris.push('Peringatan kendali semua aktif: semua halaman dikendalikan Nara dalam pagar, harga lantai dan keputusan sensitif tetap tidak bisa ditembus.');
        }
        dampak.innerHTML = '';
        baris.forEach(function (teks) {
            var li = document.createElement('li'); li.textContent = teks; dampak.appendChild(li);
        });
    }
    function jadiCustom() {
        var custom = akar.querySelector('[data-batas-preset][value="custom"]');
        if (custom) custom.checked = true;
    }
    akar.querySelectorAll('[data-batas-preset]').forEach(function (radio) {
        // Klik juga, bukan hanya change: preset yang sudah terpilih harus
        // tetap bisa diklik ulang untuk menerapkan ulang semua saklarnya.
        ['change', 'click'].forEach(function (ev) { radio.addEventListener(ev, function () {
            var p = preset[radio.value];
            if (p) {
                aktif.checked = !!p.aktif;
                saklar().forEach(function (x) {
                    if (Object.prototype.hasOwnProperty.call(p.kemampuan, x.dataset.batasKemampuan)) {
                        x.checked = !!p.kemampuan[x.dataset.batasKemampuan];
                    }
                });
                jamMulai.value = p.jam_mulai; jamSelesai.value = p.jam_selesai;
                modeJam.forEach(function (x) { x.checked = x.value === (p.mode_jam || 'batas'); });
                if (!nominal.readOnly) nominal.value = p.batas_nominal_persetujuan;
                // Preset mengatur aktivitas halaman, tidak pernah menyalakan
                // kendali semua. Itu wajib peringatan dan konfirmasi sendiri.
                document.querySelectorAll('[data-aktivitas-halaman]').forEach(function (sel) {
                    sel.value = p.aktivitas_halaman || 'usul';
                });
                document.querySelectorAll('[data-akses-halaman]').forEach(function (x) {
                    x.checked = radio.value !== 'mati';
                });
                var kendaliPreset = akar.querySelector('[data-kendali-semua]');
                if (kendaliPreset) { kendaliPreset.checked = false; kendaliPreset.dispatchEvent(new Event('change')); }
            }
            pratinjau();
        }); });
    });
    function nyalakanChat() {
        aktif.checked = true;
        saklar().forEach(function (x) {
            if (x.dataset.batasKemampuan === 'chat') x.checked = true;
        });
    }
    modeJam.forEach(function (radio) {
        ['change', 'click'].forEach(function (ev) { radio.addEventListener(ev, function () {
            // Selalu aktif berarti bisa dipakai terus, jadi saklar master dan
            // Chat Nara ikut menyala. Tanpa ini status tetap Chat Nara mati
            // walau jamnya 24 jam, persis keluhan pengguna.
            if (radio.checked && radio.value === 'selalu') { nyalakanChat(); jadiCustom(); pratinjau(); }
        }); });
    });
    aktif.addEventListener('change', function () { if (aktif.checked) nyalakanChat(); });
    [aktif, jamMulai, jamSelesai, nominal].concat(modeJam).concat(saklar()).forEach(function (el) {
        el.addEventListener('change', function () { jadiCustom(); pratinjau(); });
        el.addEventListener('input', pratinjau);
    });
    form.addEventListener('submit', pratinjau);
    // Kendali semua: peringatan tampil dulu, konfirmasi wajib, baru simpan.
    var kendaliSemua = akar.querySelector('[data-kendali-semua]');
    var peringatanKendali = akar.querySelector('[data-kendali-peringatan]');
    var pahamKendali = akar.querySelector('[data-paham-kendali]');
    if (kendaliSemua && peringatanKendali) {
        kendaliSemua.addEventListener('change', function () {
            peringatanKendali.hidden = !kendaliSemua.checked;
            if (kendaliSemua.checked) {
                if (pahamKendali) pahamKendali.checked = false;
                akar.querySelectorAll('[data-akses-halaman]').forEach(function (x) { x.checked = true; });
                akar.querySelectorAll('[data-aktivitas-halaman]').forEach(function (sel) {
                    sel.value = sel.dataset.aktivitasHalaman === 'pengaturan' ? 'lihat' : 'kendali';
                });
                jadiCustom();
            }
            pratinjau();
        });
        form.addEventListener('submit', function (ev) {
            if (kendaliSemua.checked && pahamKendali && !pahamKendali.checked) {
                ev.preventDefault();
                peringatanKendali.hidden = false;
                peringatanKendali.scrollIntoView({ behavior: 'smooth', block: 'center' });
                pahamKendali.focus();
            }
        });
    }
    akar.querySelectorAll('[data-akses-halaman],[data-aktivitas-halaman]').forEach(function (el) {
        el.addEventListener('change', function () { jadiCustom(); pratinjau(); });
    });
    // Perintah kustom: tambah, hapus, indeks nama field selalu urut.
    var daftarPerintah = akar.querySelector('[data-perintah-daftar]');
    function indeksUlangPerintah() {
        if (!daftarPerintah) return;
        Array.prototype.slice.call(daftarPerintah.querySelectorAll('[data-perintah-baris]')).forEach(function (baris, i) {
            baris.querySelectorAll('[name]').forEach(function (field) {
                field.name = field.name.replace(/perintah_kustom\[\d+\]/, 'perintah_kustom[' + i + ']');
            });
        });
    }
    if (daftarPerintah) {
        daftarPerintah.addEventListener('click', function (ev) {
            var tombol = ev.target.closest('[data-perintah-hapus]');
            if (!tombol) return;
            var baris = tombol.closest('[data-perintah-baris]');
            if (daftarPerintah.querySelectorAll('[data-perintah-baris]').length <= 1) {
                baris.querySelectorAll('input[type="text"],textarea').forEach(function (f) { f.value = ''; });
            } else { baris.remove(); }
            indeksUlangPerintah(); jadiCustom();
        });
        var tambahPerintah = akar.querySelector('[data-perintah-tambah]');
        if (tambahPerintah) tambahPerintah.addEventListener('click', function () {
            var semua = daftarPerintah.querySelectorAll('[data-perintah-baris]');
            if (semua.length >= 10) return;
            var salinan = semua[semua.length - 1].cloneNode(true);
            salinan.querySelectorAll('input[type="text"],textarea').forEach(function (f) { f.value = ''; });
            salinan.querySelectorAll('input[type="checkbox"]').forEach(function (f) { f.checked = true; });
            daftarPerintah.appendChild(salinan);
            indeksUlangPerintah(); jadiCustom();
            var pertama = salinan.querySelector('input[type="text"]');
            if (pertama) pertama.focus();
        });
    }
    pratinjau();
})();
</script>
