<?php
namespace App\Http\Controllers;
use App\Models\JurnalSambungan;
use App\Services\Sambungan\SambunganService;
use App\Services\Sambungan\WhatsappTautService;
use Illuminate\Http\Request;
class SambunganController extends Controller {
    private function tolakBatasan(string $kemampuan = 'sambungan') {
        $penolakan = \App\Support\BatasanNara::tolakDanAudit($this->tokoAktif(), $kemampuan);
        return $penolakan ? back()->with('gagal', $penolakan) : null;
    }
    public function index(\Illuminate\Http\Request $request, SambunganService $svc) {
        $toko = $this->tokoAktif();
        $saringChannel = in_array($request->query('jurnal_channel'), SambunganService::CHANNEL, true)
            ? $request->query('jurnal_channel') : null;
        $saringStatus = in_array($request->query('jurnal_status'), ['ok', 'gagal', 'persiapan', 'demo', 'ditahan'], true)
            ? $request->query('jurnal_status') : null;
        return view('sambungan.index', ['title' => 'Sambungan', 'toko' => $toko,
            'sambungan' => $svc->semua($toko),
            'kesehatan' => $svc->kesehatan($toko),
            'auditLayanan' => $svc->auditTerbaru($toko),
            'saringChannel' => $saringChannel, 'saringStatus' => $saringStatus,
            'jurnal' => JurnalSambungan::where('store_id', $toko->id)
                ->when($saringChannel, fn ($q) => $q->where('channel', $saringChannel))
                ->when($saringStatus, fn ($q) => $q->where('status', $saringStatus))
                ->latest()->take(30)->get(),
            'telegramSiap' => $svc->telegramSiap($svc->semua($toko)['telegram']),
            'whatsappSiap' => $svc->whatsappSiap($svc->semua($toko)['whatsapp']),
            'whatsappMode' => $svc->whatsappMode($svc->semua($toko)['whatsapp']),
            'whatsappTaut' => app(WhatsappTautService::class)->payloadPenjual($toko),
            'whatsappWebhookUrl' => $svc->webhookWhatsappUrl(),
            'discordBotSiap' => $svc->discordBotSiap($svc->semua($toko)['discord']),
            'discordEndpoint' => $svc->endpointDiscord(),
            'discordUndang' => $svc->tautanUndangDiscord($svc->semua($toko)['discord']),
            // Verify token memang harus tampil untuk dipasang pemilik di
            // Meta, hanya untuk toko pemilik kredensial itu. Kredensial
            // env toko lain tidak pernah tampil di sini. Access token dan
            // app secret tidak pernah ditampilkan.
            'whatsappVerifyToken' => $svc->kredensialWhatsapp($svc->semua($toko)['whatsapp'])['verify_token'] ?? null,
            'kesiapan' => $svc->kesiapanServer($toko),
            'emailSiap' => $svc->emailSiap($svc->semua($toko)['email']),
            'driveSiap' => $svc->driveOauthSiap($svc->semua($toko)['drive']),
            'driveRedirect' => $svc->redirectDrive(),
            'drivePrivacy' => rtrim((string) config('app.url'), '/') . '/privacy',
            'driveTerms' => rtrim((string) config('app.url'), '/') . '/terms']);
    }
    public function kode(Request $request, string $channel, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $s = $svc->satu($this->tokoAktif(), $channel);
        // Membuat kode adalah niat eksplisit menghubungkan lagi.
        if (in_array($channel, ['telegram', 'whatsapp', 'discord'], true)) $svc->aktifkanEnvLagi($s);
        if ($channel === 'telegram' && ! $svc->telegramSiap($s)) {
            return back()->with('gagal', 'Hubungkan bot Telegram dulu, isi token bot di panel Telegram.');
        }
        if ($channel === 'discord' && ! $svc->discordBotSiap($s)) {
            return back()->with('gagal', 'Hubungkan bot Discord dulu, isi application ID, public key, dan bot token di panel Discord.');
        }
        if ($channel === 'whatsapp' && $svc->whatsappMode($s) === 'taut') {
            return back()->with('gagal', 'Mode perangkat tertaut memakai QR dan kode nomor pribadi di opsi Perangkat tertaut, bukan kode Business API.');
        }
        if ($channel === 'whatsapp' && ! $svc->whatsappSiap($s)) {
            return back()->with('gagal', 'Hubungkan WhatsApp Business dulu, isi kredensial Meta di opsi Business API resmi dan pasang webhook-nya.');
        }
        $kode = $svc->buatKode($s);
        return back()->with('kode_sambungan', ['channel' => $channel, 'kode' => $kode])
            ->with('sukses', 'Kode sekali pakai dibuat, berlaku 10 menit dan hanya tampil sekali ini.');
    }
    public function telegram(Request $request, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $data = $request->validate([
            'bot_token' => ['required', 'string', 'min:20', 'max:200'],
            'webhook_secret' => ['nullable', 'string', 'min:16', 'max:256', 'regex:/^[A-Za-z0-9_-]+$/'],
        ], [
            'bot_token.required' => 'Token bot wajib diisi.',
            'webhook_secret.min' => 'Webhook secret minimal 16 karakter, atau kosongkan untuk dibuatkan otomatis.',
            'webhook_secret.regex' => 'Webhook secret hanya boleh huruf, angka, garis bawah, dan tanda hubung.',
        ]);
        $hasil = $svc->hubungkanTelegram($svc->satu($this->tokoAktif(), 'telegram'),
            $data['bot_token'], $data['webhook_secret'] ?? null);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function telegramMenu(SambunganService $svc) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $hasil = $svc->sinkronkanMenuTelegram($svc->satu($this->tokoAktif(), 'telegram'));
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function whatsapp(Request $request, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $s = $svc->satu($this->tokoAktif(), 'whatsapp');
        $sudahAda = (bool) $s->kredensial_encrypted;
        $data = $request->validate([
            'phone_number_id' => [$sudahAda ? 'nullable' : 'required', 'string', 'regex:/^\d{5,30}$/'],
            'access_token' => [$sudahAda ? 'nullable' : 'required', 'string', 'min:20', 'max:1000'],
            'app_secret' => [$sudahAda ? 'nullable' : 'required', 'string', 'min:16', 'max:500'],
            'verify_token' => ['nullable', 'string', 'min:8', 'max:200', 'regex:/^[A-Za-z0-9_-]+$/'],
        ], [
            'phone_number_id.required' => 'Phone number ID dari Meta wajib diisi.',
            'phone_number_id.regex' => 'Phone number ID hanya angka, salin dari WhatsApp API Setup di Meta.',
            'access_token.required' => 'Access token Meta wajib diisi.',
            'app_secret.required' => 'App secret Meta wajib diisi.',
            'verify_token.regex' => 'Verify token hanya boleh huruf, angka, garis bawah, dan tanda hubung.',
        ]);
        $hasil = $svc->hubungkanWhatsapp($s, $data);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function whatsappMode(Request $request, SambunganService $svc, WhatsappTautService $taut) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $data = $request->validate(['mode' => ['required', 'in:taut,resmi']]);
        $taut->pilihMode($svc->satu($this->tokoAktif(), 'whatsapp'), $data['mode']);
        return back()->with('sukses', $data['mode'] === 'taut'
            ? 'Mode WhatsApp perangkat tertaut nomor tumbal dipilih. Jalur ini tidak resmi.'
            : 'Mode WhatsApp Business API resmi dipilih.');
    }
    public function whatsappTautMulai(Request $request, SambunganService $svc, WhatsappTautService $taut) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $hasil = $taut->mulai($svc->satu($this->tokoAktif(), 'whatsapp'),
            $request->boolean('paham_risiko'));
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function whatsappTautStatus(SambunganService $svc, WhatsappTautService $taut) {
        $toko = $this->tokoAktif();
        return response()->json([
            'mode' => $svc->whatsappMode($svc->satu($toko, 'whatsapp')),
            'taut' => $taut->payloadPenjual($toko),
        ])->header('Cache-Control', 'no-store, private');
    }
    public function whatsappTautKode(SambunganService $svc, WhatsappTautService $taut) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $hasil = $taut->buatKodePemilik($svc->satu($this->tokoAktif(), 'whatsapp'));
        if (! $hasil['ok']) return back()->with('gagal', $hasil['pesan']);
        return back()->with('kode_sambungan', ['channel' => 'whatsapp', 'kode' => $hasil['kode']])
            ->with('sukses', $hasil['pesan']);
    }
    public function whatsappTautPutuskan(SambunganService $svc, WhatsappTautService $taut) {
        // Putuskan selalu boleh pemilik walau Batasan Nara mati.
        $taut->putuskan($svc->satu($this->tokoAktif(), 'whatsapp'));
        return back()->with('sukses',
            'Perangkat tertaut diputuskan dan sesi dihapus dari LapakPilot. Untuk cabut penuh, hapus juga perangkat tertaut LapakPilot dari WhatsApp di HP nomor tumbal.');
    }
    public function discord(Request $request, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $s = $svc->satu($this->tokoAktif(), 'discord');
        $data = $request->validate([
            'webhook_url' => [$s->webhook_url_encrypted ? 'nullable' : 'required', 'string', 'max:500'],
        ], [
            'webhook_url.required' => 'URL webhook Discord wajib diisi, salin dari Pengaturan Channel, Integrasi, Webhook.',
        ]);
        $hasil = $svc->hubungkanDiscord($s, $data['webhook_url'] ?? null);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function discordBot(Request $request, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $s = $svc->satu($this->tokoAktif(), 'discord');
        $sudahAda = $svc->discordBotSiap($s);
        $data = $request->validate([
            'application_id' => [$sudahAda ? 'nullable' : 'required', 'string', 'regex:/^\d{5,30}$/'],
            'public_key' => [$sudahAda ? 'nullable' : 'required', 'string', 'regex:/^[A-Fa-f0-9]{64}$/'],
            'bot_token' => [$sudahAda ? 'nullable' : 'required', 'string', 'min:20', 'max:500'],
            'guild_id' => ['nullable', 'string', 'regex:/^\d{5,30}$/'],
        ], [
            'application_id.required' => 'Application ID Discord wajib diisi.',
            'application_id.regex' => 'Application ID Discord hanya angka.',
            'public_key.required' => 'Public key Discord wajib diisi.',
            'public_key.regex' => 'Public key Discord harus 64 karakter heksadesimal.',
            'bot_token.required' => 'Bot token Discord wajib diisi.',
            'guild_id.regex' => 'Guild ID Discord hanya angka, atau kosongkan.',
        ]);
        $hasil = $svc->hubungkanDiscordBot($s, $data);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }

    public function discordMenu(SambunganService $svc) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $hasil = $svc->sinkronCommandDiscord($svc->satu($this->tokoAktif(), 'discord'));
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }

    public function putuskan(string $channel, SambunganService $svc) {
        // Memutuskan sambungan adalah kendali pemilik, bukan aksi Nara:
        // selalu boleh walau saklar Sambungan atau Drive mati dan walau
        // di luar jam aktif, supaya pemilik tidak pernah terkunci.

        $svc->putuskan($svc->satu($this->tokoAktif(), $channel));
        return back()->with('sukses', 'Sambungan ' . ucfirst($channel) . ' diputuskan.');
    }
    public function pengaturan(Request $request, string $channel, SambunganService $svc) {
        // Saklar notifikasi dan jam tenang adalah kendali pemilik untuk
        // menahan kabar, jadi selalu boleh diubah pemilik.

        $data = $request->validate([
            'jam_tenang_mulai' => ['nullable', 'date_format:H:i'],
            'jam_tenang_selesai' => ['nullable', 'date_format:H:i'],
            'throttle_jeda_menit' => ['nullable', 'integer', 'in:' . implode(',', SambunganService::THROTTLE_JEDA_MENIT)],
            'throttle_maks_per_jam' => ['nullable', 'integer', 'in:' . implode(',', SambunganService::THROTTLE_MAKS_PER_JAM)],
            'jadwal_jenis' => ['nullable', 'in:' . implode(',', array_keys(SambunganService::JADWAL_JENIS))],
            'jadwal_jam' => ['nullable', 'date_format:H:i'],
            'jadwal_hari' => ['nullable', 'integer', 'min:1', 'max:7'],
        ], [
            'throttle_jeda_menit.in' => 'Jeda throttle pilih dari opsi yang tersedia.',
            'throttle_maks_per_jam.in' => 'Batas throttle per jam pilih dari opsi yang tersedia.',
        ]);
        if ((bool) ($data['jam_tenang_mulai'] ?? null) !== (bool) ($data['jam_tenang_selesai'] ?? null)) {
            return back()->with('gagal', 'Jam tenang butuh jam mulai dan jam selesai, atau kosongkan keduanya untuk mematikan.');
        }
        $s = $svc->satu($this->tokoAktif(), $channel);
        $pengaturan = $s->pengaturan ?? [];
        if (in_array($channel, SambunganService::CHANNEL_NOTIFIKASI, true)) {
            $pengaturan['throttle_jeda_menit'] = (int) ($data['throttle_jeda_menit'] ?? 0);
            $pengaturan['throttle_maks_per_jam'] = (int) ($data['throttle_maks_per_jam'] ?? 0);
            $pengaturan['jam_tenang_pengecualian'] = $request->boolean('jam_tenang_pengecualian');
            $pengaturan['jadwal_aktif'] = $request->boolean('jadwal_aktif');
            $pengaturan['jadwal_jenis'] = $data['jadwal_jenis'] ?? 'rekap_harian';
            $pengaturan['jadwal_jam'] = $data['jadwal_jam'] ?? '21:00';
            $pengaturan['jadwal_hari'] = (int) ($data['jadwal_hari'] ?? 1);
            if ($channel === 'telegram') {
                $pengaturan['telegram_menu_inline'] = $request->boolean('telegram_menu_inline');
                $pengaturan['telegram_notifikasi_kaya'] = $request->boolean('telegram_notifikasi_kaya');
                $pengaturan['telegram_file_jadwal'] = $request->boolean('telegram_file_jadwal');
                $pengaturan['telegram_tombol_persetujuan'] = $request->boolean('telegram_tombol_persetujuan');
            }
        }
        if (in_array($channel, SambunganService::CHANNEL_NOTIFIKASI, true)) {
            foreach (array_keys(SambunganService::JENIS_NOTIFIKASI) as $jenis) {
                $pengaturan['jenis_' . $jenis] = $request->boolean('jenis.' . $jenis);
            }
        }
        if ($channel === 'drive') {
            foreach (array_keys(\App\Services\Sambungan\SambunganService::SAKLAR_DRIVE) as $saklar) {
                $pengaturan[$saklar] = $request->boolean('saklar.' . $saklar);
            }
            // Tulis, ubah, dan hapus berkas selalu wajib persetujuan penjual.
            $pengaturan['tulis_perlu_persetujuan'] = true;
        }
        $s->update(['pengaturan' => $pengaturan,
            'notifikasi_aktif' => $channel === 'drive' ? $s->notifikasi_aktif : $request->boolean('notifikasi_aktif'),
            'jam_tenang_mulai' => $data['jam_tenang_mulai'] ?? null,
            'jam_tenang_selesai' => $data['jam_tenang_selesai'] ?? null]);
        $svc->jurnal($s, 'pengaturan', 'ok', $channel === 'drive'
            ? 'Opsi lanjutan Drive diperbarui pemilik, izin AI dan jam tenang tersimpan.'
            : 'Opsi lanjutan diperbarui pemilik, notifikasi, jam tenang, dan throttle tersimpan.');
        return back()->with('sukses', 'Opsi lanjutan ' . ucfirst($channel) . ' tersimpan.');
    }
    public function ujiSemua(SambunganService $svc) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $hasil = $svc->ujiSemua($this->tokoAktif());
        $adaGagal = collect($hasil)->contains(fn ($h) => ! $h['ok']);
        return back()->with($adaGagal ? 'gagal' : 'sukses', SambunganService::ringkasanUjiSemua($hasil));
    }
    public function jamTenangBersama(Request $request, SambunganService $svc) {
        // Jam tenang bersama kendali pemilik, selalu boleh diubah.

        $data = $request->validate(['jam_tenang_mulai' => ['nullable', 'date_format:H:i'],
            'jam_tenang_selesai' => ['nullable', 'date_format:H:i']]);
        $mulai = $data['jam_tenang_mulai'] ?? null;
        $selesai = $data['jam_tenang_selesai'] ?? null;
        if ((bool) $mulai !== (bool) $selesai) {
            return back()->with('gagal', 'Jam tenang bersama butuh jam mulai dan jam selesai, atau kosongkan keduanya untuk mematikan.');
        }
        $svc->jamTenangBersama($this->tokoAktif(), $mulai, $selesai);
        return back()->with('sukses', $mulai
            ? "Jam tenang bersama {$mulai} sampai {$selesai} diterapkan ke semua layanan."
            : 'Jam tenang bersama dimatikan untuk semua layanan.');
    }
    public function uji(string $channel, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan($channel === 'drive' ? 'drive' : 'sambungan')) return $tolak;
        $hasil = $svc->uji($svc->satu($this->tokoAktif(), $channel));
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function email(Request $request, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $s = $svc->satu($this->tokoAktif(), 'email');
        $provider = (string) $request->input('email_provider', '');
        $preset = SambunganService::PRESET_EMAIL[$provider] ?? null;
        $adaSmtp = $preset !== null || collect(['smtp_host','smtp_username','smtp_password','from_address'])
            ->contains(fn ($k) => trim((string) $request->input($k, '')) !== '');
        $manual = $adaSmtp && (! $preset || $provider === 'custom');
        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:190'],
            'email_provider' => ['nullable', 'in:' . implode(',', array_keys(SambunganService::PRESET_EMAIL))],
            'smtp_host' => [$manual ? 'required' : 'nullable', 'string', 'max:190'],
            'smtp_port' => [$manual ? 'required' : 'nullable', 'integer', 'in:465,587,2525'],
            'smtp_encryption' => [$manual ? 'required' : 'nullable', 'in:tls,ssl'],
            'smtp_username' => [$manual ? 'nullable' : 'nullable', 'string', 'max:190'],
            'smtp_password' => ['nullable', 'string', 'max:500'],
            'from_address' => [$adaSmtp ? 'required' : 'nullable', 'email', 'max:190'],
            'from_name' => ['nullable', 'string', 'max:100'],
        ], [
            'smtp_host.required' => 'Host SMTP provider lain wajib diisi.',
            'smtp_port.in' => 'Port SMTP hanya 465, 587, atau 2525.',
            'smtp_encryption.in' => 'Enkripsi SMTP pilih TLS atau SSL.',
            'from_address.required' => 'Email pengirim wajib diisi.',
            'from_address.email' => 'Email pengirim harus alamat email yang sah.',
        ]);
        $tujuan = strtolower(trim((string) ($data['email'] ?? ''))) ?: strtolower(trim((string) ($data['from_address'] ?? '')));
        if ($tujuan === '') {
            return back()->withInput($request->except('smtp_password'))
                ->with('gagal', 'Isi email pengirim, alamat tujuan boleh sama dan akan terisi otomatis.');
        }
        $smtp = null;
        if ($adaSmtp) {
            if (trim((string) ($data['smtp_password'] ?? '')) === '' && ! $s->token_encrypted) {
                return back()->withInput($request->except('smtp_password'))
                    ->with('gagal', 'Password aplikasi wajib diisi sekali saat pertama menghubungkan.');
            }
            $from = strtolower(trim($data['from_address']));
            $smtp = [
                'provider' => $preset ? $provider : 'custom',
                'host' => $preset && $provider !== 'custom' ? $preset['host'] : $data['smtp_host'],
                'port' => $preset && $provider !== 'custom' ? $preset['port'] : $data['smtp_port'],
                'encryption' => $preset && $provider !== 'custom' ? $preset['encryption'] : $data['smtp_encryption'],
                'username' => trim((string) ($data['smtp_username'] ?? '')) ?: $from,
                'password' => $data['smtp_password'] ?? '', 'from_address' => $from,
                'from_name' => $data['from_name'] ?? null,
            ];
        }
        $hasil = $svc->hubungkanEmail($s, $tujuan, $smtp);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function verifikasiEmail(Request $request, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan()) return $tolak;
        $data = $request->validate(['kode' => ['required', 'string', 'max:12']]);
        $hasil = $svc->verifikasiEmail($svc->satu($this->tokoAktif(), 'email'), $data['kode']);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function pilihanDrive(Request $request, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan('drive')) return $tolak;
        $data = $request->validate(['lingkup' => ['nullable', 'in:folder'],
            'folder_nama' => ['nullable', 'string', 'max:190'],
            'folder_id' => ['nullable', 'string', 'max:190']]);
        $hasil = $svc->simpanPilihanDrive($svc->satu($this->tokoAktif(), 'drive'), 'folder',
            $data['folder_nama'] ?? null, $data['folder_id'] ?? null);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function driveKredensial(Request $request, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan('drive')) return $tolak;
        $s = $svc->satu($this->tokoAktif(), 'drive');
        $sudahAda = (bool) $s->kredensial_encrypted;
        $data = $request->validate([
            'client_id' => [$sudahAda ? 'nullable' : 'required', 'string', 'max:255',
                'regex:/^[A-Za-z0-9._-]+\.apps\.googleusercontent\.com$/'],
            'client_secret' => [$sudahAda ? 'nullable' : 'required', 'string', 'min:10', 'max:500'],
        ], [
            'client_id.required' => 'Client ID OAuth Google wajib diisi.',
            'client_id.regex' => 'Client ID harus berakhiran .apps.googleusercontent.com dari Google Cloud Console.',
            'client_secret.required' => 'Client secret OAuth Google wajib diisi.',
        ]);
        $hasil = $svc->simpanKredensialDrive($s, $data['client_id'] ?? null, $data['client_secret'] ?? null);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function oauthDrive(Request $request, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan('drive')) return $tolak;
        $s = $svc->satu($this->tokoAktif(), 'drive');
        $svc->aktifkanEnvLagi($s);
        $state = bin2hex(random_bytes(24));
        $url = $svc->urlOauthDrive($s, $state);
        if (! $url) {
            $svc->jurnal($s, 'oauth', 'persiapan', 'OAuth Drive belum bisa dimulai, client ID dan secret Google belum diisi di panel.');
            return back()->with('gagal', 'Isi client ID dan secret OAuth Google di panel Google Drive dulu, Drive belum terhubung.');
        }
        $request->session()->put('drive_oauth_state', hash('sha256', $state));
        $s->update(['status' => $s->status === 'terhubung' ? 'terhubung' : 'menunggu_oauth']);
        return redirect()->away($url);
    }
    public function callbackDrive(Request $request, SambunganService $svc) {
        if ($tolak = $this->tolakBatasan('drive')) return $tolak;
        $s = $svc->satu($this->tokoAktif(), 'drive');
        if ($request->query('error')) {
            $request->session()->forget('drive_oauth_state');
            $svc->jurnal($s, 'oauth', 'gagal', 'Persetujuan OAuth Google Drive dibatalkan atau ditolak pengguna.');
            return redirect('/sambungan')->with('gagal', 'Persetujuan Google Drive dibatalkan atau ditolak, Drive belum terhubung.');
        }
        $state = (string) $request->query('state', '');
        $tersimpan = (string) $request->session()->pull('drive_oauth_state', '');
        if (! $tersimpan || ! hash_equals($tersimpan, hash('sha256', $state)) || ! $request->query('code')) {
            $svc->jurnal($s, 'oauth', 'gagal', 'Callback OAuth Drive ditolak, state tidak cocok atau kode kosong.');
            return redirect('/sambungan')->with('gagal', 'OAuth Google Drive ditolak, coba hubungkan lagi dari Pusat Sambungan.');
        }
        $hasil = $svc->selesaikanOauthDrive($s, (string) $request->query('code'));
        return redirect('/sambungan')->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }

    /** Uji Gemini live dari konsol penjual, tanpa menampilkan kunci. */
    public function geminiUji() {
        if ($penolakan = \App\Support\BatasanNara::tolakDanAudit($this->tokoAktif(), 'chat')) {
            return response()->json(['ok' => false, 'pesan' => $penolakan, 'batasan_nara' => true], 403);
        }
        $kunci = \App\Support\GeminiApi::kunci();
        $model = \App\Support\GeminiApi::model();
        if ($kunci === '') {
            return response()->json(['ok' => false, 'model' => $model,
                'pesan' => 'Gemini belum terhubung, agen memakai mesin lokal.'], 503);
        }
        try {
            $res = \App\Support\GeminiApi::http(15)->post('https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent',
                    ['contents' => [['parts' => [['text' => 'Balas satu kata: halo']]]]]);
            if (! $res->ok()) {
                return response()->json(['ok' => false, 'model' => $model, 'http' => $res->status(),
                    'pesan' => 'Gemini menolak: ' . ($res->json('error.message') ?? 'tanpa pesan')], 502);
            }
            $niat = (new \App\Services\Agent\GeminiIntentService())->detect('Sepatu Runner X 180rb bisa?');
            return response()->json(['ok' => true, 'model' => $model, 'http' => $res->status(),
                'function_calling' => $niat !== null,
                'niat' => $niat['type'] ?? null, 'tawaran' => $niat['offer'] ?? null,
                'pesan' => 'Gemini live menjawab, angka final tetap diputuskan server.']);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'model' => $model,
                'pesan' => 'Gagal menghubungi Gemini, agen jatuh ke mesin lokal. ' . \App\Support\GeminiApi::diagnosisKoneksi($e)], 502);
        }
    }
}
