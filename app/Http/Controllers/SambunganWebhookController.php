<?php
namespace App\Http\Controllers;
use App\Models\Approval;
use App\Models\SambunganToko;
use App\Models\User;
use App\Services\Persetujuan\KeputusanPersetujuan;
use App\Services\Sambungan\PerintahPemilik;
use App\Services\Sambungan\SambunganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class SambunganWebhookController extends Controller {
    public function telegram(Request $request, SambunganService $svc, KeputusanPersetujuan $keputusan) {
        $headerSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
        $kandidat = SambunganToko::with('store')->where('channel', 'telegram')->get()
            ->filter(function ($s) use ($svc, $headerSecret) {
                $secret = (string) ($svc->secretTelegram($s) ?? '');
                return $secret !== '' && $headerSecret !== '' && hash_equals($secret, $headerSecret);
            });
        if ($kandidat->isEmpty()) {
            return response()->json(['ok' => false, 'pesan' => 'Webhook secret belum diatur atau tidak valid.'], 403);
        }
        $idsSah = $kandidat->pluck('id');
        $callback = $request->input('callback_query');
        if (is_array($callback)) {
            $chatId = (string) data_get($callback, 'message.chat.id', '');
            $tipeChat = (string) data_get($callback, 'message.chat.type', '');
            $dariId = (string) data_get($callback, 'from.id', '');
            $data = (string) ($callback['data'] ?? '');
            // Tombol keputusan hanya sah dari chat pribadi pemilik
            // terhubung: tipe private dan pengirim sama dengan chat
            // pemilik. Anggota grup yang melihat tombol tidak bisa
            // menekan Setujui atau Tolak atas nama pemilik.
            if ($tipeChat !== 'private' || $dariId === '' || $dariId !== $chatId) {
                return response()->json(['ok' => true]);
            }
            $s = SambunganToko::with('store')->where('channel', 'telegram')->whereIn('id', $idsSah)->where('status', 'terhubung')->where('external_id', $chatId)->first();
            if (! $s) return response()->json(['ok' => true]);
            $callbackId = (string) ($callback['id'] ?? '');
            // Menu inline dan tombol lanjutan, hanya chat pribadi pemilik
            // terhubung yang sudah diverifikasi di atas.
            if (preg_match('/^(menu|rekap|file|detail|pesanan):([a-z0-9:_-]+)$/', $data, $cb)) {
                if ($penolakan = \App\Support\BatasanNara::penolakan($s->store, 'sambungan')) {
                    $svc->jawabCallbackTelegram($s, $callbackId, 'Ditahan Batasan Nara pemilik.');
                    $svc->kirimBalasanTelegram($s, $penolakan);
                    return response()->json(['ok' => true]);
                }
                $svc->jawabCallbackTelegram($s, $callbackId, 'Membuka menu LapakPilot.');
                $perintahCb = null; $argumenCb = '';
                if ($cb[1] === 'menu') {
                    if ($cb[2] === 'utama') {
                        $svc->kirimBalasanTelegram($s,
                            app(PerintahPemilik::class)->menuTeks($s->store),
                            $svc->telegramPengaturan($s)['menu_inline'] ? $svc->keyboardMenuTelegram() : null);
                        return response()->json(['ok' => true]);
                    }
                    $perintahCb = $cb[2] === 'file' ? 'file' : $cb[2];
                } elseif ($cb[1] === 'rekap') {
                    $perintahCb = 'rekap'; $argumenCb = $cb[2];
                } elseif ($cb[1] === 'file') {
                    $perintahCb = 'file';
                    $argumenCb = str_replace(':', ' ', $cb[2]);
                } elseif ($cb[1] === 'pesanan') {
                    $perintahCb = 'pesanan'; $argumenCb = $cb[2];
                } elseif ($cb[1] === 'detail') {
                    $approvalDetail = Approval::where('store_id', $s->store_id)->find((int) $cb[2]);
                    if (! $approvalDetail || $approvalDetail->status !== 'pending') {
                        $svc->kirimBalasanTelegram($s, 'Antrean tidak ditemukan atau sudah diputuskan.');
                        return response()->json(['ok' => true]);
                    }
                    $svc->kirimBalasanTelegram($s,
                        'Detail antrean #' . $approvalDetail->id . "\n"
                        . \Illuminate\Support\Str::limit(\App\Support\JejakAgen::redaksi((string) $approvalDetail->proposal), 1200)
                        . "\nKeputusan tetap di tangan pemilik. Harga lantai dan modal tidak ditampilkan.",
                        $svc->keyboardTelegram($s, 'deal', $approvalDetail));
                    return response()->json(['ok' => true]);
                }
                if ($perintahCb && in_array($perintahCb, ['status','ringkasan','pesanan','stok','nego','persetujuan','rekap','file','jadwal'], true)) {
                    $hasilCb = app(PerintahPemilik::class)->jalankan($s->store, $perintahCb, $argumenCb);
                    $svc->jurnal($s, 'perintah_telegram', 'ok', 'Tombol menu diterima: /' . $perintahCb);
                    $svc->kirimBalasanTelegram($s, $hasilCb['teks'],
                        $svc->keyboardTelegram($s, null, null, $hasilCb['tombol'] ?? []));
                    if ($hasilCb['file']) {
                        $fileCb = $svc->kirimFilePemilik($s, $hasilCb['file'], true);
                        if (! $fileCb['ok']) $svc->kirimBalasanTelegram($s, $fileCb['pesan']);
                    }
                }
                return response()->json(['ok' => true]);
            }
            if (! preg_match('/^(setuju|tolak):(\d+)$/', $data, $m)) return response()->json(['ok' => true]);
            if ($penolakan = \App\Support\BatasanNara::penolakan($s->store, 'sambungan')) {
                $svc->jurnal($s, 'keputusan_telegram', 'ditolak', 'Tombol keputusan ditahan Batasan Nara.');
                $svc->kirimBalasanTelegram($s, $penolakan);
                return response()->json(['ok' => true]);
            }
            $approval = Approval::where('store_id', $s->store_id)->find((int) $m[2]);
            if (! $approval || $approval->status !== 'pending') {
                $svc->jurnal($s, 'keputusan_telegram', 'ditolak', 'Antrean tidak ditemukan atau sudah diputuskan.');
                return response()->json(['ok' => true]);
            }
            $pemilik = User::where('store_id', $s->store_id)->where('role', 'seller')->first();
            if (! $pemilik) return response()->json(['ok' => true]);
            // Tombol hanya sah dari chat pemilik terhubung. Keputusan sensitif
            // tetap manusia, agen tidak memutuskan sendiri.
            Auth::login($pemilik);
            try {
                if ($m[1] === 'setuju') $keputusan->setujui($approval, ['via' => 'telegram']);
                else $keputusan->tolak($approval, ['via' => 'telegram']);
            } finally { Auth::logout(); }
            $svc->jurnal($s, 'keputusan_telegram', 'ok', 'Pemilik menekan ' . $m[1] . ' untuk antrean #' . $approval->id . ' dari Telegram.');
            $svc->jawabCallbackTelegram($s, (string) ($callback['id'] ?? ''), 'Keputusan tercatat.');
            $svc->bersihkanTombolTelegram($s, (int) data_get($callback, 'message.message_id', 0) ?: null);
            $svc->kirimBalasanTelegram($s, 'Keputusan tercatat: antrean #' . $approval->id . ' ' . ($m[1] === 'setuju' ? 'disetujui' : 'ditolak') . ' oleh pemilik.',
                $svc->keyboardTelegram($s, 'deal'));
            return response()->json(['ok' => true]);
        }
        $chatId = (string) $request->input('message.chat.id', '');
        $tipeChat = (string) $request->input('message.chat.type', '');
        $dariId = (string) $request->input('message.from.id', '');
        $teks = trim((string) $request->input('message.text', ''));
        if ($chatId === '' || $teks === '') return response()->json(['ok' => true]);
        // Perintah dan pemasangan kode hanya dari chat pribadi pemilik,
        // bukan grup atau channel.
        if ($tipeChat !== 'private' || $dariId === '' || $dariId !== $chatId) {
            return response()->json(['ok' => true]);
        }
        if (preg_match('/^\/start\s+([A-Za-z0-9-]+)$/', $teks, $m)) {
            $calon = SambunganToko::with('store')->where('channel', 'telegram')
                ->whereIn('id', $idsSah)
                ->where('kode_hash', hash('sha256', strtoupper(trim($m[1]))))
                ->where('kode_kedaluwarsa_at', '>', now())->first();
            if ($calon && \App\Support\BatasanNara::penolakan($calon->store, 'sambungan')) {
                $svc->jurnal($calon, 'terhubung', 'ditahan', 'Pemasangan Telegram ditahan Batasan Nara pemilik.');
                return response()->json(['ok' => true, 'terhubung' => false]);
            }
            // Kode hanya sah untuk toko pemilik bot yang secret-nya cocok,
            // bukan kode toko lain yang kebetulan diketahui pengirim.
            $s = $svc->pakaiKode('telegram', $m[1], $chatId, (string) $request->input('message.chat.username', 'Telegram pemilik'), $idsSah->all());
            if ($s) {
                $svc->sinkronkanMenuTelegram($s->fresh());
                $svc->kirimBalasanTelegram($s->fresh(),
                    "Telegram terhubung ke {$s->store->name}.\n"
                    . "Ketik / untuk melihat daftar command lengkap, atau pilih menu di bawah.\n"
                    . app(PerintahPemilik::class)->bantuan($s->store),
                    $svc->telegramPengaturan($s)['menu_inline'] ? $svc->keyboardMenuTelegram() : null);
            }
            return response()->json(['ok' => true, 'terhubung' => (bool) $s]);
        }
        $s = SambunganToko::with('store')->where('channel', 'telegram')->whereIn('id', $idsSah)->where('status', 'terhubung')->where('external_id', $chatId)->first();
        if (! $s) return response()->json(['ok' => true]);
        if ($penolakan = \App\Support\BatasanNara::penolakan($s->store, 'sambungan')) {
            $svc->jurnal($s, 'perintah_telegram', 'ditahan', 'Perintah Telegram ditahan Batasan Nara pemilik.');
            $svc->kirim($s, $penolakan);
            return response()->json(['ok' => true]);
        }
        if (str_starts_with($teks, '/')) {
            $bagian = preg_split('/\s+/', $teks, 2);
            $perintah = strtolower(explode('@', trim($bagian[0], '/'))[0]);
            $argumen = trim($bagian[1] ?? '');
        } else {
            // Chat bebas adalah chat Nara pemilik, tetap baca dan usul saja.
            $perintah = 'nara';
            $argumen = $teks;
        }
        if ($perintah === 'nara' && ($penolakanChat = \App\Support\BatasanNara::penolakan($s->store, 'chat'))) {
            $svc->jurnal($s, 'perintah_telegram', 'ditahan', 'Chat Nara Telegram ditahan Batasan Nara pemilik.');
            $svc->kirim($s, $penolakanChat);
            return response()->json(['ok' => true]);
        }
        // /setujui ID dan /tolak ID tidak langsung memutuskan: detail
        // dan tombol konfirmasi dikirim dulu, keputusan tetap tombol pemilik.
        if (in_array($perintah, ['setujui', 'tolak'], true) && preg_match('/^#?(\d+)$/', $argumen, $mm)) {
            $approvalTeks = Approval::where('store_id', $s->store_id)->find((int) $mm[1]);
            $svc->jurnal($s, 'perintah_telegram', 'ok', 'Perintah diterima: /' . $perintah);
            if (! $approvalTeks || $approvalTeks->status !== 'pending') {
                $svc->kirimBalasanTelegram($s, 'Antrean tidak ditemukan atau sudah diputuskan.');
            } else {
                $svc->kirimBalasanTelegram($s,
                    'Konfirmasi ' . $perintah . ' antrean #' . $approvalTeks->id . "\n"
                    . \Illuminate\Support\Str::limit(\App\Support\JejakAgen::redaksi((string) $approvalTeks->proposal), 1200)
                    . "\nTekan tombol di bawah untuk memutuskan.",
                    $svc->keyboardTelegram($s, 'deal', $approvalTeks));
            }
            return response()->json(['ok' => true]);
        }
        $hasil = app(PerintahPemilik::class)->jalankan($s->store, $perintah, $argumen);
        $svc->jurnal($s, 'perintah_telegram', 'ok', 'Perintah diterima: /' . $perintah);
        $keyboardHasil = in_array($perintah, ['menu', 'start', 'bantuan', 'help'], true)
            && $svc->telegramPengaturan($s)['menu_inline']
            ? $svc->keyboardMenuTelegram()
            : $svc->keyboardTelegram($s, null, null, $hasil['tombol'] ?? []);
        $svc->kirimBalasanTelegram($s, $hasil['teks'], $keyboardHasil);
        if ($hasil['file']) {
            $file = $svc->kirimFilePemilik($s, $hasil['file'], true);
            if (! $file['ok']) $svc->kirimBalasanTelegram($s, $file['pesan']);
        }
        return response()->json(['ok' => true]);
    }
    public function discord(Request $request, SambunganService $svc, KeputusanPersetujuan $keputusan) {
        $mentah = $request->getContent();
        $data = json_decode($mentah, true);
        if (! is_array($data)) return response()->json(['ok' => false], 400);
        $s = $svc->sambunganDiscordDariApplication((string) ($data['application_id'] ?? ''));
        if (! $s || ! $svc->tandaTanganDiscordSah($s,
            (string) $request->header('X-Signature-Ed25519', ''),
            (string) $request->header('X-Signature-Timestamp', ''), $mentah)) {
            return response()->json(['ok' => false, 'pesan' => 'Tanda tangan Discord tidak valid.'], 401);
        }
        $tipe = (int) ($data['type'] ?? 0);
        if ($tipe === 1) return response()->json(['type' => 1]);
        $balas = fn (string $teks, array $komponen = []) => response()->json([
            'type' => 4,
            'data' => ['content' => mb_substr($teks, 0, 1900), 'flags' => 64,
                'allowed_mentions' => ['parse' => []],
                'components' => $komponen],
        ]);
        $komponenMenu = fn () => collect([
            [['Ringkasan','cmd:ringkasan'],['Pesanan','cmd:pesanan'],['Stok','cmd:stok']],
            [['Persetujuan','cmd:persetujuan'],['Rekap','cmd:rekap'],['Omzet','cmd:omzet']],
            [['File rekap','cmd:file'],['Jadwal','cmd:jadwal'],['Bantuan','cmd:bantuan']],
        ])->map(fn ($baris) => ['type' => 1, 'components' => collect($baris)
            ->map(fn ($b) => ['type' => 2, 'style' => 1, 'label' => $b[0],
                'custom_id' => $b[1]])->all()])->all();
        // Semua command dan tombol hanya DM bot. Server atau channel
        // bersama tidak pernah menerima data toko pemilik.
        if (! empty($data['guild_id'])) {
            return $balas('Server ini hanya untuk notifikasi LapakPilot. Command dan data toko hanya lewat DM bot untuk pemilik terhubung, buka DM bot lalu ketik /.');
        }
        $userId = (string) data_get($data, 'user.id', data_get($data, 'member.user.id', ''));
        $username = (string) data_get($data, 'user.username', data_get($data, 'member.user.username', 'Discord pemilik'));
        if ($userId === '') return $balas('Akun Discord tidak terbaca.');

        if ($tipe === 3) {
            $custom = (string) data_get($data, 'data.custom_id', '');
            if ($s->status !== 'terhubung' || (string) $s->external_id !== $userId) {
                return $balas('Tombol hanya sah untuk pemilik Discord terhubung.');
            }
            if (preg_match('/^cmd:([a-z]+)$/', $custom, $cm)
                && in_array($cm[1], array_keys(PerintahPemilik::DAFTAR), true)) {
                if ($penolakan = \App\Support\BatasanNara::penolakan($s->store, 'sambungan')) {
                    return $balas($penolakan);
                }
                $hasil = app(PerintahPemilik::class)->jalankan($s->store, $cm[1],
                    $cm[1] === 'file' ? 'rekap minggu' : '', 'discord');
                $svc->jurnal($s, 'perintah_discord', 'ok', 'Tombol menu diterima: /' . $cm[1]);
                if ($hasil['file']) {
                    $file = $svc->kirimFilePemilik($s, $hasil['file'], true);
                    return $balas($hasil['teks'] . "\n" . $file['pesan'], $komponenMenu());
                }
                return $balas($hasil['teks'], $komponenMenu());
            }
            if (! preg_match('/^(setuju|tolak):(\d+)$/', $custom, $m)) {
                return $balas('Tombol hanya sah untuk pemilik Discord terhubung.');
            }
            if ($penolakan = \App\Support\BatasanNara::penolakan($s->store, 'sambungan')) {
                $svc->jurnal($s, 'keputusan_discord', 'ditolak', 'Tombol keputusan ditahan Batasan Nara.');
                return $balas($penolakan);
            }
            $approval = Approval::where('store_id', $s->store_id)->find((int) $m[2]);
            if (! $approval || $approval->status !== 'pending') {
                $svc->jurnal($s, 'keputusan_discord', 'ditolak', 'Antrean tidak ditemukan atau sudah diputuskan.');
                return $balas('Antrean tidak ditemukan atau sudah diputuskan.');
            }
            $pemilik = User::where('store_id', $s->store_id)->where('role', 'seller')->first();
            if (! $pemilik) return $balas('Pemilik toko tidak ditemukan.');
            Auth::login($pemilik);
            try {
                if ($m[1] === 'setuju') $keputusan->setujui($approval, ['via' => 'discord']);
                else $keputusan->tolak($approval, ['via' => 'discord']);
            } finally { Auth::logout(); }
            $svc->jurnal($s, 'keputusan_discord', 'ok',
                'Pemilik menekan ' . $m[1] . ' untuk antrean #' . $approval->id . ' dari Discord.');
            return response()->json(['type' => 7, 'data' => [
                'content' => 'Keputusan tercatat: antrean #' . $approval->id . ' '
                    . ($m[1] === 'setuju' ? 'disetujui' : 'ditolak') . ' oleh pemilik.',
                'components' => [], 'allowed_mentions' => ['parse' => []],
            ]]);
        }

        if ($tipe !== 2) return $balas('Interaksi Discord belum didukung.');
        $perintah = strtolower((string) data_get($data, 'data.name', ''));
        $opsi = collect(data_get($data, 'data.options', []))
            ->mapWithKeys(fn ($o) => [(string) ($o['name'] ?? '') => $o['value'] ?? null])->all();
        if ($perintah === 'hubung') {
            if (\App\Support\BatasanNara::penolakan($s->store, 'sambungan')) {
                $svc->jurnal($s, 'terhubung', 'ditahan', 'Pemasangan Discord ditahan Batasan Nara pemilik.');
                return $balas('Pemasangan Discord ditahan Batasan Nara pemilik.');
            }
            $terhubung = $svc->pakaiKode('discord', (string) ($opsi['kode'] ?? ''),
                $userId, $username, $s->id);
            return $balas($terhubung
                ? "Discord terhubung ke {$terhubung->store->name}.\n"
                    . app(PerintahPemilik::class)->bantuan($terhubung->store)
                : 'Kode tidak sah atau kedaluwarsa. Buat kode baru di panel Discord LapakPilot.');
        }
        if ($s->status !== 'terhubung' || (string) $s->external_id !== $userId) {
            return $balas('Akun Discord ini belum terhubung sebagai pemilik. Buat kode di LapakPilot lalu kirim /hubung KODE lewat DM bot.');
        }
        if ($penolakan = \App\Support\BatasanNara::penolakan($s->store, 'sambungan')) {
            $svc->jurnal($s, 'perintah_discord', 'ditahan', 'Perintah Discord ditahan Batasan Nara pemilik.');
            return $balas($penolakan);
        }
        if ($perintah === 'nara'
            && ($penolakanChat = \App\Support\BatasanNara::penolakan($s->store, 'chat'))) {
            $svc->jurnal($s, 'perintah_discord', 'ditahan', 'Chat Nara Discord ditahan Batasan Nara pemilik.');
            return $balas($penolakanChat);
        }
        $argumen = (string) ($opsi['pertanyaan'] ?? $opsi['nama'] ?? $opsi['jenis']
            ?? $opsi['periode'] ?? $opsi['id'] ?? '');
        $hasil = app(PerintahPemilik::class)->jalankan($s->store, $perintah, $argumen, 'discord');
        $svc->jurnal($s, 'perintah_discord', 'ok', 'Perintah diterima: /' . $perintah);
        if ($hasil['file']) {
            $file = $svc->kirimFilePemilik($s, $hasil['file'], true);
            return $balas($hasil['teks'] . "\n" . $file['pesan'], $komponenMenu());
        }
        return $balas($hasil['teks'],
            in_array($perintah, ['menu', 'bantuan', 'start'], true) ? $komponenMenu() : []);
    }

    public function whatsappVerifikasi(Request $request, SambunganService $svc) {
        $token = (string) $request->query('hub_verify_token', '');
        if ($request->query('hub_mode') === 'subscribe' && $token !== '') {
            $s = $svc->sambunganWhatsappDariVerifyToken($token);
            if ($s) {
                $svc->tandaiWebhookWhatsapp($s);
                return response((string) $request->query('hub_challenge'));
            }
            // Env server hanya untuk toko pemiliknya, bukan semua penjual.
            $envSambungan = $svc->sambunganEnvWhatsapp();
            $envToken = $envSambungan ? (string) config('services.whatsapp.verify_token', '') : '';
            if ($envToken !== '' && hash_equals($envToken, $token)) {
                $svc->tandaiWebhookWhatsapp($envSambungan);
                return response((string) $request->query('hub_challenge'));
            }
        }
        return response('Verifikasi WhatsApp belum aktif.', 403);
    }
    public function whatsapp(Request $request, SambunganService $svc, KeputusanPersetujuan $keputusan) {
        // Fail-closed per toko: payload harus menunjuk phone number ID toko
        // yang kredensialnya tersimpan dan tanda tangan app secret-nya sah.
        // Kiriman anonim dari internet tidak pernah diproses.
        $values = collect($request->input('entry', []))
            ->flatMap(fn ($entry) => collect($entry['changes'] ?? [])->map(fn ($c) => $c['value'] ?? []));
        $phoneId = (string) ($values->map(fn ($v) => data_get($v, 'metadata.phone_number_id'))->filter()->first() ?? '');
        $s = $svc->sambunganWhatsappDariPhoneId($phoneId);
        $appSecret = $s ? (string) ($s->kredensialTerenkripsi()['app_secret'] ?? '') : '';
        if (! $s && $phoneId !== '' && $phoneId === (string) config('services.whatsapp.phone_number_id', '')) {
            $s = $svc->sambunganEnvWhatsapp();
            $appSecret = $s ? (string) config('services.whatsapp.app_secret', '') : '';
        }
        if ($appSecret === '') {
            return response()->json(['ok' => false,
                'pesan' => 'WhatsApp belum terhubung untuk nomor bisnis ini, webhook ditolak.'], 403);
        }
        $tanda = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);
        if (! hash_equals($tanda, (string) $request->header('X-Hub-Signature-256', ''))) {
            return response()->json(['ok' => false, 'pesan' => 'Tanda tangan webhook WhatsApp tidak valid.'], 403);
        }
        if (! $s) return response()->json(['ok' => true]);
        $s->loadMissing('store');
        // Satu payload bisa memuat beberapa nomor bisnis. Hanya value
        // untuk phone number ID yang tanda tangannya diverifikasi yang
        // diproses, value nomor lain tidak ikut atas nama toko ini.
        $values = $values->filter(fn ($v) =>
            (string) data_get($v, 'metadata.phone_number_id', '') === $phoneId);
        foreach ($values as $value) {
            foreach (($value['messages'] ?? []) as $pesan) {
                $dari = preg_replace('/\D+/', '', (string) ($pesan['from'] ?? ''));
                $teks = trim((string) data_get($pesan, 'text.body', ''));
                if ($dari === '' || $teks === '') continue;
                if (preg_match('/^(?:\/start\s+)?([A-Za-z0-9]{4}-[A-Za-z0-9]{4})$/', $teks, $m)) {
                    if (\App\Support\BatasanNara::penolakan($s->store, 'sambungan')) {
                        $svc->jurnal($s, 'terhubung', 'ditahan', 'Pemasangan WhatsApp ditahan Batasan Nara pemilik.');
                        continue;
                    }
                    $terhubung = $svc->pakaiKode('whatsapp', $m[1], $dari, 'WhatsApp pemilik', $s->id);
                    if ($terhubung) {
                        $pengaturan = $terhubung->pengaturan ?? [];
                        $pengaturan['whatsapp_mode'] = 'resmi';
                        $terhubung->update(['pengaturan' => $pengaturan]);
                        $svc->kirimWhatsapp($terhubung,
                            "WhatsApp Business terhubung ke {$terhubung->store->name}.\n"
                            . app(PerintahPemilik::class)->bantuan($terhubung->store), true);
                    }
                    continue;
                }
                // Perintah hanya sah dari nomor pemilik terhubung. Chat
                // pembeli tidak diproses agen dari webhook ini.
                if ($s->status !== 'terhubung' || preg_replace('/\D+/', '', (string) $s->external_id) !== $dari) continue;
                if ($penolakan = \App\Support\BatasanNara::penolakan($s->store, 'sambungan')) {
                    $svc->jurnal($s, 'perintah_whatsapp', 'ditahan', 'Perintah WhatsApp ditahan Batasan Nara pemilik.');
                    $svc->kirimWhatsapp($s, $penolakan, true);
                    continue;
                }
                if (preg_match('/^\/(setujui|tolak)\s+(\d+)$/i', $teks, $m)) {
                    $approval = Approval::where('store_id', $s->store_id)->find((int) $m[2]);
                    if (! $approval || $approval->status !== 'pending') {
                        $svc->kirimWhatsapp($s, 'Antrean tidak ditemukan atau sudah diputuskan.', true);
                        continue;
                    }
                    $pemilik = User::where('store_id', $s->store_id)->where('role', 'seller')->first();
                    if (! $pemilik) continue;
                    Auth::login($pemilik);
                    try {
                        if (strtolower($m[1]) === 'setujui') $keputusan->setujui($approval, ['via' => 'whatsapp_resmi']);
                        else $keputusan->tolak($approval, ['via' => 'whatsapp_resmi']);
                    } finally { Auth::logout(); }
                    $svc->jurnal($s, 'keputusan_whatsapp', 'ok',
                        'Pemilik memutuskan antrean #' . $approval->id . ' dari WhatsApp Business.');
                    $svc->kirimWhatsapp($s, 'Keputusan tercatat: antrean #' . $approval->id . ' '
                        . (strtolower($m[1]) === 'setujui' ? 'disetujui' : 'ditolak') . ' oleh pemilik.', true);
                    continue;
                }
                if (str_starts_with($teks, '/')) {
                    $bagian = preg_split('/\s+/', $teks, 2);
                    $perintah = strtolower(explode('@', trim($bagian[0], '/'))[0]);
                    $argumen = trim($bagian[1] ?? '');
                } else {
                    $perintah = 'nara';
                    $argumen = $teks;
                }
                if ($perintah === 'nara' && ($penolakanChat = \App\Support\BatasanNara::penolakan($s->store, 'chat'))) {
                    $svc->kirimWhatsapp($s, $penolakanChat, true);
                    continue;
                }
                $hasil = app(PerintahPemilik::class)->jalankan($s->store, $perintah, $argumen);
                $svc->jurnal($s, 'perintah_whatsapp', 'ok', 'Perintah diterima: /' . $perintah);
                $svc->kirimWhatsapp($s, $hasil['teks'], true);
                if ($hasil['file']) {
                    $file = $svc->kirimFilePemilik($s, $hasil['file'], true);
                    if (! $file['ok']) $svc->kirimWhatsapp($s, $file['pesan'], true);
                }
            }
        }
        return response()->json(['ok' => true]);
    }
}
