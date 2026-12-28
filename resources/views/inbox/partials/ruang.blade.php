{{-- Ruang kerja Kotak Masuk penjual: daftar, chat, konteks kanan.
     Di HP panel bergantian, daftar dulu lalu chat, konteks di bawah chat. --}}
<div class="lp-kotak" data-panel="{{ $terpilihEksplisit ? 'chat' : 'daftar' }}">
    <section class="lp-kotak-stat" aria-label="Statistik respons dan konversi chat">
        <div class="lp-stat-mini"><dt>Belum dibaca</dt><dd class="tnum">{{ $hitungFolder['belum'] }} chat</dd></div>
        <div class="lp-stat-mini"><dt>Menunggu pemilik</dt><dd class="tnum">{{ $hitungFolder['menunggu'] }} chat</dd></div>
        <div class="lp-stat-mini"><dt>Median respons pertama</dt><dd class="tnum">{{ $statistik['median_respons_label'] }}</dd></div>
        <div class="lp-stat-mini"><dt>Dibalas maks 1 jam</dt><dd class="tnum">{{ $statistik['respons_sejam_persen'] }}%</dd></div>
        <div class="lp-stat-mini"><dt>Konversi chat ke pesanan</dt><dd class="tnum">{{ $statistik['konversi_persen'] }}% · {{ $statistik['chat_berpesanan'] }}/{{ $statistik['total_chat'] }}</dd></div>
        <div class="lp-stat-mini"><dt>Omzet dari chat 30 hari</dt><dd class="tnum">{{ \App\Support\Uang::ringkas($statistik['omzet_dari_chat']) }}</dd></div>
    </section>
    <p class="mt-1.5 text-xs text-slate-500">Statistik 30 hari dari chat toko kamu sendiri, simulasi dan spam tidak dihitung. Balasan Nara {{ $statistik['balasan_agen'] }}, balasan penjual {{ $statistik['balasan_penjual'] }}.</p>

    <nav class="lp-kotak-folder" aria-label="Folder kotak masuk">
        @foreach (\App\Support\KotakMasukPenjual::FOLDER as $kunci => $label)
            <a href="/kotak-masuk?folder={{ $kunci }}" class="{{ ($saringan['folder'] ?? 'aktif') === $kunci ? 'aktif' : '' }}">
                {{ $label }} <span class="tnum">{{ $hitungFolder[$kunci] ?? 0 }}</span>
            </a>
        @endforeach
        @if ($hitungFolder['pengingat_jatuh_tempo'] > 0)
            <span class="lp-kotak-jatuh-tempo">{{ $hitungFolder['pengingat_jatuh_tempo'] }} pengingat jatuh tempo</span>
        @endif
    </nav>

    <div class="lp-kotak-toolbar" role="group" aria-label="Panel Kotak Masuk">
        <span class="lp-kotak-toolbar-label">Panel</span>
        @foreach (['daftar' => 'Daftar chat', 'chat' => 'Percakapan', 'detail' => 'Detail'] as $panelKunci => $panelLabel)
            <button type="button" class="lp-kotak-panel-toggle aktif" data-kotak-toggle="{{ $panelKunci }}" aria-pressed="true" aria-controls="kotak-panel-{{ $panelKunci }}">
                <span aria-hidden="true">✓</span> {{ $panelLabel }}
            </button>
        @endforeach
        <span class="lp-kotak-toolbar-petunjuk">Klik untuk tutup atau buka. Seret garis antar panel untuk mengubah lebar.</span>
        <span class="sr-only" aria-live="polite" data-kotak-status></span>
    </div>

    <div class="lp-kotak-grid" data-kotak-grid>
        {{-- Kolom 1: daftar chat --}}
        <aside class="lp-kotak-panel lp-kotak-daftar" id="kotak-panel-daftar" data-kotak-panel="daftar" aria-label="Daftar percakapan">
            <form method="GET" action="/kotak-masuk" class="lp-kotak-saring" role="search">
                <input type="hidden" name="folder" value="{{ $saringan['folder'] }}">
                <input name="q" value="{{ $saringan['q'] }}" placeholder="Cari pembeli, produk, isi pesan..." aria-label="Cari percakapan" class="lp-kotak-input">
                <div class="lp-kotak-saring-grid">
                    <select name="status" aria-label="Saring status" class="lp-kotak-input">
                        <option value="">Semua status</option>
                        @foreach (\App\Support\KotakMasukPenjual::STATUS as $kunci => $label)
                            <option value="{{ $kunci }}" @selected($saringan['status'] === $kunci)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="prioritas" aria-label="Saring prioritas" class="lp-kotak-input">
                        <option value="">Semua prioritas</option>
                        <option value="tinggi" @selected($saringan['prioritas'] === 'tinggi')>Prioritas tinggi</option>
                        <option value="sedang" @selected($saringan['prioritas'] === 'sedang')>Prioritas sedang</option>
                        <option value="rendah" @selected($saringan['prioritas'] === 'rendah')>Prioritas rendah</option>
                    </select>
                    <select name="channel" aria-label="Saring kanal" class="lp-kotak-input">
                        <option value="">Semua kanal</option>
                        @foreach ($channels as $kanal)
                            <option value="{{ $kanal }}" @selected($saringan['channel'] === $kanal)>{{ $kanal }}</option>
                        @endforeach
                    </select>
                    <select name="urut" aria-label="Urutkan" class="lp-kotak-input">
                        <option value="prioritas" @selected($saringan['urut'] === 'prioritas')>Prioritas dulu</option>
                        <option value="terbaru" @selected($saringan['urut'] === 'terbaru')>Pesan terbaru</option>
                        <option value="terlama_menunggu" @selected($saringan['urut'] === 'terlama_menunggu')>Paling lama menunggu</option>
                        <option value="belum_dibaca" @selected($saringan['urut'] === 'belum_dibaca')>Belum dibaca terbanyak</option>
                    </select>
                </div>
                <button class="lp-kotak-tombol-sekunder">Terapkan cari dan saring</button>
            </form>

            <form method="POST" action="/kotak-masuk/bulk" id="form-bulk-kotak">
                @csrf
                <div class="lp-kotak-bulk">
                    <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                        <input type="checkbox" id="pilih-semua-kotak"> Semua
                    </label>
                    <select name="aksi" aria-label="Aksi massal" class="lp-kotak-input min-w-0 flex-1">
                        <option value="dibaca">Tandai dibaca</option>
                        <option value="belum_dibaca">Tandai belum dibaca</option>
                        <option value="tandai">Tandai tindak lanjut</option>
                        <option value="pengingat">Pengingat 24 jam</option>
                        <option value="arsip">Arsipkan</option>
                        <option value="spam">Tandai spam</option>
                        <option value="pulihkan">Pulihkan</option>
                        <option value="ambil_alih">Ambil alih</option>
                        <option value="serahkan_agen">Serahkan ke agen</option>
                    </select>
                    <input type="hidden" name="pengingat_jam" value="24">
                    <button class="lp-kotak-tombol-kecil">Bulk</button>
                </div>
                <div class="lp-kotak-list">
                    @forelse ($conversations as $c)
                        @php
                            $statusLabel = \App\Support\KotakMasukPenjual::STATUS[$c->status] ?? $c->status;
                            $prioritasLabel = ['tinggi' => 'Prioritas tinggi', 'sedang' => 'Prioritas sedang', 'rendah' => 'Prioritas rendah'][$c->prioritas] ?? 'Prioritas ' . $c->prioritas;
                            $alasan = trim((string) $c->alasan_prioritas);
                            $alasanTampil = $alasan !== '' && $alasan !== 'tidak ada tanda mendesak'
                                && ! preg_match('/^\d+ pesan belum dibaca$/', $alasan);
                            $tanda = collect([
                                $c->flagged_at ? 'Ditandai' : null,
                                $c->reminder_at ? 'Pengingat ' . $c->reminder_at->translatedFormat('d M H.i') : null,
                                $c->archived_at ? 'Arsip' : null,
                                $c->spam_at ? 'Spam' : null,
                                $c->simulasi() ? 'Simulasi' : null,
                            ])->filter()->implode(' · ');
                        @endphp
                        <article class="lp-kotak-item prio-{{ $c->prioritas }} {{ $conversation && $c->id === $conversation->id ? 'terpilih' : '' }} {{ ($c->belum_dibaca ?? 0) > 0 ? 'belum' : '' }}">
                            <input type="checkbox" name="ids[]" value="{{ $c->id }}" class="lp-kotak-centang" aria-label="Pilih chat {{ $c->buyer_name }}">
                            <a href="/kotak-masuk/{{ $c->id }}" class="lp-kotak-item-tautan" aria-label="Buka chat {{ $c->buyer_name }}, {{ $prioritasLabel }}, {{ $statusLabel }}{{ ($c->belum_dibaca ?? 0) > 0 ? ', ' . $c->belum_dibaca . ' belum dibaca' : '' }}">
                                <span class="lp-kotak-item-kepala">
                                    <span class="lp-kotak-avatar" aria-hidden="true">{{ strtoupper(substr($c->buyer_name, 0, 1)) }}</span>
                                    <span class="lp-kotak-identitas">
                                        <span class="lp-kotak-nama">{{ $c->buyer_name }}</span>
                                        <span class="lp-kotak-produk">{{ $c->product->name ?? 'Belum memilih produk' }}</span>
                                        <span class="lp-kotak-kanal">{{ ucfirst($c->channel) }}</span>
                                    </span>
                                    <span class="lp-kotak-waktu">
                                        <span class="tnum">{{ $c->umur_singkat }}</span>
                                        @if (($c->belum_dibaca ?? 0) > 0)
                                            <span class="lp-kotak-badge tnum" aria-hidden="true">{{ $c->belum_dibaca }} baru</span>
                                        @endif
                                    </span>
                                </span>
                                <span class="lp-kotak-pratinjau">{{ $c->pesan_terakhir ?: 'Belum ada pesan.' }}</span>
                                <span class="lp-kotak-meta">
                                    <span class="lp-kotak-prioritas prio-{{ $c->prioritas }}"><span aria-hidden="true"></span>{{ $prioritasLabel }}</span>
                                    <span class="lp-kotak-status">{{ $statusLabel }}</span>
                                </span>
                                @if ($alasanTampil)
                                    <span class="lp-kotak-alasan">{{ $alasan }}</span>
                                @endif
                                @if ($tanda !== '')
                                    <span class="lp-kotak-tanda">{{ $tanda }}</span>
                                @endif
                            </a>
                        </article>
                    @empty
                        <p class="p-4 text-sm text-slate-500">Tidak ada percakapan pada folder dan saringan ini. Coba folder Aktif atau longgarkan saringannya.</p>
                    @endforelse
                </div>
            </form>
        </aside>

        <div class="lp-kotak-resizer" data-kotak-resizer="daftar" role="separator" aria-label="Ubah lebar daftar chat" aria-orientation="vertical" aria-valuemin="260" aria-valuemax="420" aria-valuenow="320" tabindex="0"></div>

        {{-- Kolom 2: chat --}}
        <section class="lp-kotak-panel lp-kotak-chat" id="kotak-panel-chat" data-kotak-panel="chat" aria-label="Isi percakapan">
            @if (! $conversation)
                <div class="p-6 text-center">
                    <p class="font-display font-bold text-lp-deep">Belum ada percakapan</p>
                    <p class="mt-1 text-sm text-slate-500">Chat pembeli akan tampil di sini. Kamu juga bisa menguji pagar lewat Mode Uji di panel konteks.</p>
                </div>
            @else
                <div class="lp-kotak-nav-hp">
                    <a href="/kotak-masuk?folder={{ $saringan['folder'] }}">Daftar</a>
                    <span class="aktif">Chat</span>
                    <a href="#konteks-kotak">Konteks</a>
                </div>
                <header class="lp-kotak-kepala">
                    @include('partials.tombol-kembali', ['href' => '/kotak-masuk?folder=' . $saringan['folder'], 'label' => 'Kotak Masuk'])
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-display text-base font-bold text-lp-deep">{{ $conversation->buyer_name }}
                            @if ($conversation->simulasi())
                                <span class="lp-kotak-chip simulasi">SIMULASI</span>
                            @endif
                        </p>
                        <p class="truncate text-xs text-slate-500">{{ $conversation->product->name ?? 'Belum memilih produk' }} · {{ $conversation->channel }} · pesan pembeli {{ $conversation->umur_singkat ?? $conversation->umur_label }}</p>
                    </div>
                    <span class="lp-kotak-chip {{ $conversation->status === 'waiting_human' ? 'prio-tinggi' : 'prio-rendah' }}">{{ \App\Support\KotakMasukPenjual::STATUS[$conversation->status] ?? $conversation->status }}</span>
                </header>

                @if ($conversation->simulasi())
                    <p class="lp-kotak-banner-simulasi">Mode uji simulasi. Pesan di chat ini tidak terkirim ke pembeli nyata, tidak membuat pesanan, dan tidak membuat persetujuan.</p>
                @endif
                @if (! empty($hasilSimulasi))
                    <div class="lp-kotak-hasil-simulasi">
                        <p class="text-sm font-bold text-lp-deep">Hasil simulasi pagar: {{ $hasilSimulasi['label'] }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $hasilSimulasi['penjelasan'] }}</p>
                        <p class="mt-2 text-xs text-slate-500">Pesan uji: {{ $hasilSimulasi['teks_pembeli'] }}</p>
                        <p class="mt-1 text-sm text-slate-700">Balasan Nara pada simulasi: {{ $hasilSimulasi['balasan'] }}</p>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    @if ($conversation->status === 'human')
                        <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/kembalikan">@csrf
                            <button class="lp-kotak-tombol-utama">Serahkan ke Agen AI</button>
                        </form>
                        <p class="text-xs text-slate-500">Kamu yang membalas. Agen diam sampai diserahkan kembali.</p>
                    @else
                        <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/ambil-alih">@csrf
                            <button class="lp-kotak-tombol-garis">Ambil alih chat</button>
                        </form>
                        <p class="text-xs text-slate-500">Agen menangani di dalam pagar. Ambil alih untuk membalas sendiri.</p>
                    @endif
                    <details class="lp-kotak-aksi-menu">
                        <summary>Tandai, arsip, spam, pengingat</summary>
                        <div class="lp-kotak-aksi-isi">
                            @foreach ([
                                ['tandai', 'Tandai tindak lanjut'], ['lepas_tandai', 'Lepas tanda'],
                                ['arsip', 'Arsipkan'], ['spam', 'Tandai spam'],
                                ['pulihkan', 'Pulihkan dari arsip atau spam'],
                                ['belum_dibaca', 'Tandai belum dibaca'],
                            ] as $aksi)
                                <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/aksi">
                                    @csrf
                                    <input type="hidden" name="aksi" value="{{ $aksi[0] }}">
                                    <button>{{ $aksi[1] }}</button>
                                </form>
                            @endforeach
                            <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/aksi" class="lp-kotak-pengingat-form">
                                @csrf
                                <input type="hidden" name="aksi" value="pengingat">
                                <select name="pengingat_jam" aria-label="Pengingat dalam jam" class="lp-kotak-input">
                                    <option value="1">1 jam lagi</option>
                                    <option value="4">4 jam lagi</option>
                                    <option value="24" selected>Besok, 24 jam</option>
                                    <option value="72">3 hari lagi</option>
                                </select>
                                <input name="pengingat_catatan" maxlength="200" placeholder="Catatan pengingat, opsional" class="lp-kotak-input">
                                <button>Pasang pengingat</button>
                            </form>
                            @if ($conversation->reminder_at)
                                <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/aksi">
                                    @csrf
                                    <input type="hidden" name="aksi" value="hapus_pengingat">
                                    <button>Hapus pengingat {{ $conversation->reminder_at->translatedFormat('d M Y H.i') }}</button>
                                </form>
                            @endif
                            <p class="text-[11px] text-slate-400">Arsip dan spam hanya penanda. Riwayat chat tidak pernah dihapus permanen dari sini.</p>
                        </div>
                    </details>
                </div>

                <div class="lp-kotak-ringkasan">
                    <p class="text-sm font-bold text-lp-deep">Ringkasan Nara</p>
                    <p class="mt-1 text-sm text-slate-700">Pembeli {{ $ringkasan['maksud'] }}@if ($ringkasan['produk']) soal {{ $ringkasan['produk'] }}@endif.
                        @if ($ringkasan['tawaran_agen_terakhir'])
                            Tawaran agen terakhir {{ \App\Support\Uang::penuh($ringkasan['tawaran_agen_terakhir']) }} dari katalog {{ \App\Support\Uang::penuh((int) $ringkasan['harga_katalog']) }}.
                        @endif
                        @if ($ringkasan['persetujuan_menunggu'])
                            Ada persetujuan {{ $ringkasan['persetujuan_menunggu'] }} menunggu pemilik.
                        @endif
                    </p>
                    <p class="mt-1 text-xs font-semibold text-slate-600">Langkah berikut: {{ $ringkasan['langkah_berikut'] }}</p>
                </div>

                <div class="lp-kotak-pesan">
                    @forelse ($conversation->messages as $m)
                        @if ($m->sender === 'system')
                            <div class="lp-kotak-kartu-pesan">
                                <p>{{ $m->body }}</p>
                                <p class="tnum mt-1 text-[11px] text-slate-400">Pemberitahuan toko · {{ $m->created_at->translatedFormat('d M H.i') }}</p>
                            </div>
                        @else
                            <div class="flex {{ $m->sender === 'buyer' ? 'justify-start' : 'justify-end' }}">
                                <div class="lp-kotak-gelembung {{ $m->sender }}">
                                    <p>{{ $m->body }}</p>
                                    <p class="tnum mt-1 text-right text-[11px] opacity-70">{{ ['buyer' => 'Pembeli', 'agent' => 'Agen AI', 'owner' => 'Penjual (kamu)'][$m->sender] ?? $m->sender }} · {{ $m->created_at->translatedFormat('d M H.i') }}</p>
                                </div>
                            </div>
                        @endif
                    @empty
                        <p class="py-2 text-sm text-slate-500">Belum ada pesan pada percakapan ini.</p>
                    @endforelse
                </div>

                @if (! $conversation->simulasi())
                    <div class="lp-kotak-kartu-aksi lp-balas-kartu" aria-label="Kirim kartu ke chat">
                        <span class="lp-balas-label">Kirim kartu</span>
                        <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/kartu">
                            @csrf
                            <input type="hidden" name="jenis" value="produk">
                            <input type="hidden" name="product_id" value="{{ $conversation->product_id }}">
                            <button title="Kirim kartu produk ke chat">Produk</button>
                        </form>
                        @if ($kupons->isNotEmpty())
                            <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/kartu" class="lp-balas-kupon">
                                @csrf
                                <input type="hidden" name="jenis" value="kupon">
                                <select name="kupon_id" aria-label="Pilih kupon berlaku" class="lp-kotak-input">
                                    @foreach ($kupons as $kupon)
                                        <option value="{{ $kupon->id }}">{{ $kupon->kode }} · {{ $kupon->jenisLabel() }}</option>
                                    @endforeach
                                </select>
                                <button title="Kirim kartu kupon ke chat">Kupon</button>
                            </form>
                        @else
                            <button type="button" disabled title="Belum ada kupon berlaku">Kupon belum ada</button>
                        @endif
                        <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/kartu">
                            @csrf
                            <input type="hidden" name="jenis" value="checkout">
                            <button title="Kirim kartu checkout ke chat">Checkout</button>
                        </form>
                        <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/kartu">
                            @csrf
                            <input type="hidden" name="jenis" value="status">
                            <button title="Kirim kartu status pesanan ke chat">Status pesanan</button>
                        </form>
                    </div>
                @endif

                <div class="lp-kotak-balas lp-balas-panel">
                    <div class="lp-balas-kepala">
                        <div class="min-w-0">
                            <p class="lp-balas-judul">Balas sebagai penjual</p>
                            <p class="lp-balas-sub">Usulan dan template hanya mengisi kotak. Kamu yang menekan kirim.</p>
                        </div>
                        <span class="lp-balas-manual"><span aria-hidden="true"></span>Manual</span>
                    </div>

                    <div class="lp-kotak-usulan lp-balas-usulan">
                        <div class="lp-balas-usulan-kepala">
                            <img src="/images/maskot-agen.png" alt="" class="lp-balas-avatar" loading="lazy">
                            <div class="min-w-0">
                                <p class="lp-balas-usulan-label">Usulan Nara, edit dulu sebelum kirim</p>
                                <p class="lp-balas-usulan-note">Belum terkirim. Periksa dulu, lalu sesuaikan dengan gayamu.</p>
                            </div>
                        </div>
                        <p class="lp-balas-usulan-teks">{{ $usulanAgen }}</p>
                        <div class="lp-balas-usulan-kaki">
                            <p>Usulan Nara tidak terkirim tanpa kamu menekan Kirim sebagai penjual.</p>
                            <button type="button" id="pakai-usulan-agen" data-template="{{ $usulanAgen }}" class="lp-balas-pakai">Pakai usulan</button>
                        </div>
                    </div>

                    <div class="lp-balas-cepat">
                        <div class="lp-balas-baris-label">
                            <p>{{ $isKomplain ? 'Balasan cepat komplain' : 'Balasan cepat' }}</p>
                            <span>Ketuk untuk mengisi. Template tidak terkirim sendiri.</span>
                        </div>
                        <div class="lp-balas-chip-list" aria-label="Pilihan balasan cepat">
                            @foreach ($balasanCepat as $template)
                                <button type="button" data-balasan-cepat data-template="{{ $template['teks'] }}" class="lp-kotak-chip-tombol lp-balas-chip">{{ $template['label'] }}</button>
                            @endforeach
                            @foreach ($balasanTersimpan as $template)
                                <span class="lp-kotak-chip-tersimpan lp-balas-chip-tersimpan">
                                    <button type="button" data-balasan-cepat data-balasan-id="{{ $template->id }}" data-template="{{ $template->body }}">{{ $template->label }}</button>
                                    <form method="POST" action="/kotak-masuk/balasan-cepat/{{ $template->id }}" onsubmit="return confirm('Hapus balasan cepat ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button aria-label="Hapus balasan cepat {{ $template->label }}"><svg class="lp-ikon-x lp-ikon-x-kecil" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                                    </form>
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <details class="lp-balas-lipat">
                        <summary><span aria-hidden="true">+</span> Simpan balasan cepat baru</summary>
                        <form method="POST" action="/kotak-masuk/balasan-cepat" class="lp-balas-template-form">
                            @csrf
                            <label>
                                <span>Label</span>
                                <input name="label" required maxlength="60" placeholder="Mis. Info ukuran" class="lp-kotak-input">
                            </label>
                            <label>
                                <span>Isi balasan</span>
                                <textarea name="body" required maxlength="1000" rows="2" placeholder="Tulis template yang sering kamu pakai" class="lp-kotak-input"></textarea>
                            </label>
                            <button class="lp-kotak-tombol-sekunder">Simpan balasan cepat</button>
                        </form>
                    </details>

                    <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/balasan-pemilik" class="lp-balas-composer">
                        @csrf
                        <input type="hidden" name="balasan_id" id="balasan-id-kotak" value="">
                        <label for="balasan-pemilik" class="sr-only">Balasan pemilik toko</label>
                        <textarea id="balasan-pemilik" name="body" required rows="3" maxlength="1000" placeholder="Tulis balasan untuk pembeli..." class="lp-kotak-input lp-balas-textarea"></textarea>
                        <div class="lp-balas-composer-kaki">
                            <p><span class="lp-balas-titik" aria-hidden="true"></span>{{ $conversation->simulasi() ? 'Chat simulasi, balasan tidak terkirim nyata.' : ($conversation->status === 'human' ? 'Chat sedang kamu tangani, Nara diam.' : 'Mengirim balasan ini mengambil alih chat dari Nara.') }}</p>
                            <span class="lp-balas-hitung tnum" id="hitung-balasan-pemilik" aria-live="polite">0/1000</span>
                            <button class="lp-kotak-tombol-utama lp-balas-kirim">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.4 19.6 21 12 4.4 4.4l-.01 6.1L15 12 4.39 13.5z"/></svg>
                                Kirim sebagai penjual
                            </button>
                        </div>
                    </form>
                </div>

                <details class="lp-kotak-simulasi-pesan lp-balas-simulasi">
                    <summary><span>Simulasi pesan pembeli</span><small>Uji Nara tanpa kiriman nyata</small></summary>
                    <form method="POST" action="/kotak-masuk/{{ $conversation->id }}/pesan" class="lp-balas-simulasi-form">
                        @csrf
                        <input name="body" required maxlength="1000" placeholder="Pesan uji, mis. 180rb bisa?" class="lp-kotak-input min-w-0 flex-1">
                        <button class="lp-kotak-tombol-garis shrink-0">Jalankan simulasi</button>
                    </form>
                    <p>Tombol ini hanya menjalankan evaluator simulasi berlabel, tidak membuat pesanan atau persetujuan.</p>
                </details>
            @endif
        </section>

        <div class="lp-kotak-resizer" data-kotak-resizer="detail" role="separator" aria-label="Ubah lebar detail" aria-orientation="vertical" aria-valuemin="260" aria-valuemax="420" aria-valuenow="300" tabindex="0"></div>

        {{-- Kolom 3: konteks kanan --}}
        <aside class="lp-kotak-panel lp-kotak-konteks" id="kotak-panel-detail" data-kotak-panel="detail" aria-label="Konteks pembeli dan toko"><span id="konteks-kotak"></span>
            @if ($conversation)
                <section class="lp-kotak-blok">
                    <h2>Pembeli</h2>
                    <p class="text-sm font-bold text-slate-800">{{ $conversation->buyer_name }}</p>
                    <p class="text-xs text-slate-500">
                        {{ $conversation->user?->city ? 'Kota ' . $conversation->user->city : 'Kota belum tercatat' }}
                        · kanal {{ $conversation->channel }}
                        · {{ $pesananPembeli->count() }} pesanan terkait
                    </p>
                    @if ($conversation->flagged_at || $conversation->reminder_at || $conversation->archived_at || $conversation->spam_at)
                        <p class="mt-1 flex flex-wrap gap-1">
                            @if ($conversation->flagged_at)
                                <span class="lp-kotak-chip">Ditandai</span>
                            @endif
                            @if ($conversation->reminder_at)
                                <span class="lp-kotak-chip">Pengingat {{ $conversation->reminder_at->translatedFormat('d M Y H.i') }}{{ $conversation->reminder_note ? ' · ' . $conversation->reminder_note : '' }}</span>
                            @endif
                            @if ($conversation->archived_at)
                                <span class="lp-kotak-chip">Arsip</span>
                            @endif
                            @if ($conversation->spam_at)
                                <span class="lp-kotak-chip">Spam</span>
                            @endif
                        </p>
                    @endif
                </section>

                <section class="lp-kotak-blok">
                    <h2>Produk dibahas</h2>
                    @if ($conversation->product)
                        <p class="text-sm font-bold text-slate-800">{{ $conversation->product->name }}</p>
                        <p class="tnum text-sm text-slate-600">{{ \App\Support\Uang::penuh((int) $conversation->product->price) }} · stok {{ (int) $conversation->product->stock }} pcs · {{ $conversation->product->negotiable ? 'bisa nego di dalam pagar' : 'harga pas' }}</p>
                        <a href="/katalog/{{ $conversation->product->id }}/ubah" class="lp-kotak-tautan">Ubah produk di katalog</a>
                    @else
                        <p class="text-sm text-slate-500">Pembeli belum memilih produk.</p>
                    @endif
                </section>

                <section class="lp-kotak-blok">
                    <h2>Pesanan pembeli</h2>
                    @forelse ($pesananPembeli as $order)
                        <a href="/pesanan/{{ $order->id }}/detail" class="lp-kotak-baris">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold text-slate-800">#{{ $order->id }} · {{ $order->product->name ?? 'Produk' }}</span>
                                <span class="block text-xs text-slate-500">{{ \App\Support\StatusPesanan::labelPesanan($order) }}</span>
                            </span>
                            <span class="tnum shrink-0 text-xs font-bold text-lp-deep">{{ \App\Support\Uang::ringkas((int) $order->final_price * max(1, (int) $order->qty)) }}</span>
                        </a>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada pesanan dari pembeli ini di toko kamu.</p>
                    @endforelse
                    @if ($persetujuanMenunggu->isNotEmpty())
                        <p class="mt-2 text-xs font-bold text-lp-deep">{{ $persetujuanMenunggu->count() }} persetujuan menunggu pemilik</p>
                        <a href="/persetujuan" class="lp-kotak-tautan">Buka Antrean Persetujuan</a>
                    @endif
                </section>

                <section class="lp-kotak-blok">
                    <h2>Kupon berlaku</h2>
                    @forelse ($kupons->take(4) as $kupon)
                        <p class="lp-kotak-baris">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold text-slate-800">{{ $kupon->kode }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $kupon->syaratTeks() }}</span>
                            </span>
                            <span class="shrink-0 text-xs font-bold text-lp-deep">{{ $kupon->jenisLabel() }}</span>
                        </p>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada kupon berlaku. <a href="/kupon" class="lp-kotak-tautan">Buat di Kupon Promo</a></p>
                    @endforelse
                </section>
            @endif

            <section class="lp-kotak-blok">
                <h2>Mode uji skenario pagar</h2>
                <p class="text-xs text-slate-500">Berlabel SIMULASI. Tidak membuat pesanan, persetujuan, atau kiriman nyata.</p>
                <form method="POST" action="/kotak-masuk/simulasi" class="mt-2 grid gap-2">
                    @csrf
                    <select name="product_id" aria-label="Produk simulasi" class="lp-kotak-input">
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}" @selected($conversation && $conversation->product_id === $p->id)>{{ $p->name }} · {{ \App\Support\Uang::ringkas((int) $p->price) }}</option>
                        @endforeach
                    </select>
                    <select name="skenario" aria-label="Skenario pagar" class="lp-kotak-input">
                        @foreach (\App\Support\KotakMasukPenjual::SKENARIO as $kunci => $skenario)
                            <option value="{{ $kunci }}">{{ $skenario[0] }}</option>
                        @endforeach
                    </select>
                    <input name="body" maxlength="1000" placeholder="Atau tulis pesan uji sendiri, opsional" class="lp-kotak-input">
                    <button class="lp-kotak-tombol-utama">Jalankan simulasi pagar</button>
                </form>
                <ul class="mt-2 space-y-1 text-[11px] text-slate-400">
                    @foreach (\App\Support\KotakMasukPenjual::SKENARIO as $skenario)
                        <li>{{ $skenario[0] }}: {{ $skenario[1] }}</li>
                    @endforeach
                </ul>
            </section>

            <section class="lp-kotak-blok">
                <h2>Notifikasi sambungan</h2>
                <p class="text-xs text-slate-500">Pilih jalur pemberitahuan chat baru dan chat menunggu pemilik. Jalur belum terhubung tidak diklaim terkirim.</p>
                <div class="mt-2 space-y-2">
                    @foreach ($sambungan as $s)
                        <div class="lp-kotak-sambungan">
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold capitalize text-slate-800">{{ $s->channel }}</span>
                                <span class="block truncate text-[11px] text-slate-500">{{ $s->labelStatus() }}{{ $s->external_label ? ' · ' . $s->external_label : '' }}{{ $s->jam_tenang_mulai ? ' · jam tenang ' . substr($s->jam_tenang_mulai, 0, 5) . ' sampai ' . substr((string) $s->jam_tenang_selesai, 0, 5) : '' }}</span>
                            </span>
                            <form method="POST" action="/kotak-masuk/notifikasi/{{ $s->channel }}">
                                @csrf
                                <input type="hidden" name="aktif" value="{{ $s->saklar('kotak_masuk', true) ? 0 : 1 }}">
                                <button class="lp-kotak-saklar {{ $s->saklar('kotak_masuk', true) ? 'aktif' : '' }}" aria-pressed="{{ $s->saklar('kotak_masuk', true) ? 'true' : 'false' }}">
                                    {{ $s->saklar('kotak_masuk', true) ? 'Aktif' : 'Mati' }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
                <a href="/sambungan" class="lp-kotak-tautan">Kelola di Pusat Sambungan</a>
            </section>

            @if ($conversation)
                <section class="lp-kotak-blok">
                    <h2>Jejak Nara</h2>
                    <div class="space-y-2">
                        @forelse ($logs->take(8) as $log)
                            <div class="lp-kotak-log">@include('partials.jejak-agen', ['log' => $log])</div>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada aktivitas Nara pada chat ini.</p>
                        @endforelse
                    </div>
                </section>
            @endif
        </aside>
    </div>
</div>
<script>
(function () {
    var kotak = document.getElementById('balasan-pemilik');
    var idKotak = document.getElementById('balasan-id-kotak');
    var hitung = document.getElementById('hitung-balasan-pemilik');
    function perbaruiHitung() {
        if (hitung && kotak) hitung.textContent = kotak.value.length + '/1000';
    }
    function isi(teks, id, sumber) {
        if (!kotak) return;
        kotak.value = teks || '';
        if (idKotak) idKotak.value = id || '';
        document.querySelectorAll('[data-balasan-cepat].aktif, #pakai-usulan-agen.aktif').forEach(function (tombol) {
            tombol.classList.remove('aktif');
            tombol.removeAttribute('aria-pressed');
        });
        if (sumber) {
            sumber.classList.add('aktif');
            sumber.setAttribute('aria-pressed', 'true');
        }
        perbaruiHitung();
        kotak.focus();
        kotak.setSelectionRange(kotak.value.length, kotak.value.length);
    }
    document.querySelectorAll('[data-balasan-cepat]').forEach(function (tombol) {
        tombol.addEventListener('click', function () { isi(tombol.dataset.template, tombol.dataset.balasanId, tombol); });
    });
    var usulan = document.getElementById('pakai-usulan-agen');
    if (usulan) usulan.addEventListener('click', function () { isi(usulan.dataset.template, '', usulan); });
    if (kotak) kotak.addEventListener('input', perbaruiHitung);
    perbaruiHitung();
    var semua = document.getElementById('pilih-semua-kotak');
    if (semua) semua.addEventListener('change', function () {
        document.querySelectorAll('.lp-kotak-centang').forEach(function (c) { c.checked = semua.checked; });
    });
    // Tata letak tiga panel: tutup/buka, resize lebar desktop, preferensi tersimpan.
    var gridKotak = document.querySelector('[data-kotak-grid]');
    if (gridKotak) {
        var kunciLayout = 'lp-kotak-layout-v1';
        var layout = { terbuka: { daftar: true, chat: true, detail: true }, lebar: { daftar: 320, detail: 300 } };
        try {
            var tersimpan = JSON.parse(localStorage.getItem(kunciLayout) || 'null');
            if (tersimpan && tersimpan.terbuka && tersimpan.lebar) layout = tersimpan;
        } catch (e) {}
        ['daftar','chat','detail'].forEach(function(k){ if (typeof layout.terbuka[k] !== 'boolean') layout.terbuka[k] = true; });
        layout.lebar.daftar = Math.min(420, Math.max(260, Number(layout.lebar.daftar) || 320));
        layout.lebar.detail = Math.min(420, Math.max(260, Number(layout.lebar.detail) || 300));
        if (!layout.terbuka.daftar && !layout.terbuka.chat && !layout.terbuka.detail) layout.terbuka.chat = true;
        var statusLayout = document.querySelector('[data-kotak-status]');
        var panelHp = document.querySelector('.lp-kotak')?.dataset.panel === 'chat' ? 'chat' : 'daftar';
        function simpanLayout(){ try { localStorage.setItem(kunciLayout, JSON.stringify(layout)); } catch(e){} }
        function terapkanLayout() {
            var hp = window.matchMedia('(max-width: 900px)').matches;
            document.querySelectorAll('[data-kotak-panel]').forEach(function(panel){
                var kunci = panel.dataset.kotakPanel;
                panel.hidden = hp ? kunci !== panelHp : !layout.terbuka[kunci];
            });
            document.querySelectorAll('[data-kotak-toggle]').forEach(function(tombol){
                var kunci = tombol.dataset.kotakToggle;
                var aktif = hp ? kunci === panelHp : layout.terbuka[kunci];
                tombol.classList.toggle('aktif', aktif);
                tombol.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                tombol.querySelector('span').textContent = aktif ? '✓' : '+';
                tombol.title = hp ? 'Tampilkan panel ini' : (aktif ? 'Tutup panel ini' : 'Buka kembali panel ini');
            });
            document.querySelectorAll('[data-kotak-resizer]').forEach(function(garis){
                var kunci = garis.dataset.kotakResizer;
                garis.hidden = hp || !layout.terbuka[kunci] || !layout.terbuka.chat;
                garis.setAttribute('aria-valuenow', String(Math.round(layout.lebar[kunci])));
            });
            if (hp) { gridKotak.style.gridTemplateColumns = 'minmax(0,1fr)'; return; }
            var trek = [];
            if (layout.terbuka.daftar) trek.push(layout.lebar.daftar + 'px');
            if (layout.terbuka.daftar && layout.terbuka.chat) trek.push('10px');
            if (layout.terbuka.chat) trek.push('minmax(340px,1fr)');
            if (layout.terbuka.chat && layout.terbuka.detail) trek.push('10px');
            if (layout.terbuka.detail) trek.push(layout.terbuka.chat ? layout.lebar.detail + 'px' : 'minmax(280px,1fr)');
            gridKotak.style.gridTemplateColumns = trek.join(' ');
        }
        document.querySelectorAll('[data-kotak-toggle]').forEach(function(tombol){
            tombol.addEventListener('click', function(){
                var kunci = tombol.dataset.kotakToggle;
                if (window.matchMedia('(max-width: 900px)').matches) {
                    panelHp = kunci;
                    if (statusLayout) statusLayout.textContent = 'Panel ' + tombol.textContent.trim() + ' ditampilkan';
                } else {
                    var jumlahTerbuka = Object.values(layout.terbuka).filter(Boolean).length;
                    if (layout.terbuka[kunci] && jumlahTerbuka === 1) {
                        if (statusLayout) statusLayout.textContent = 'Satu panel harus tetap terbuka';
                        return;
                    }
                    layout.terbuka[kunci] = !layout.terbuka[kunci];
                    simpanLayout();
                    if (statusLayout) statusLayout.textContent = 'Panel ' + tombol.textContent.trim() + (layout.terbuka[kunci] ? ' dibuka' : ' ditutup');
                }
                terapkanLayout();
            });
        });
        document.querySelectorAll('[data-kotak-resizer]').forEach(function(garis){
            var kunci = garis.dataset.kotakResizer;
            function ubahLebar(nilai){
                layout.lebar[kunci] = Math.min(420, Math.max(260, Math.round(nilai)));
                simpanLayout(); terapkanLayout();
            }
            garis.addEventListener('pointerdown', function(ev){
                if (window.matchMedia('(max-width: 900px)').matches) return;
                ev.preventDefault(); garis.setPointerCapture(ev.pointerId);
                var awalX = ev.clientX, awalLebar = layout.lebar[kunci];
                function gerak(e){ ubahLebar(awalLebar + (kunci === 'daftar' ? e.clientX - awalX : awalX - e.clientX)); }
                function selesai(){ garis.removeEventListener('pointermove', gerak); garis.removeEventListener('pointerup', selesai); garis.removeEventListener('pointercancel', selesai); }
                garis.addEventListener('pointermove', gerak);
                garis.addEventListener('pointerup', selesai);
                garis.addEventListener('pointercancel', selesai);
            });
            garis.addEventListener('keydown', function(ev){
                var langkah = ev.shiftKey ? 24 : 8, arah = kunci === 'daftar' ? 1 : -1;
                if (ev.key === 'ArrowRight') { ev.preventDefault(); ubahLebar(layout.lebar[kunci] + langkah * arah); }
                if (ev.key === 'ArrowLeft') { ev.preventDefault(); ubahLebar(layout.lebar[kunci] - langkah * arah); }
                if (ev.key === 'Home') { ev.preventDefault(); ubahLebar(260); }
                if (ev.key === 'End') { ev.preventDefault(); ubahLebar(420); }
            });
            garis.addEventListener('dblclick', function(){ ubahLebar(kunci === 'daftar' ? 320 : 300); });
        });
        window.addEventListener('resize', terapkanLayout);
        terapkanLayout();
    }

})();
</script>
