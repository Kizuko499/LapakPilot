<?php
namespace App\Services\Sambungan;

use App\Models\Approval;
use App\Models\SambunganToko;
use Illuminate\Support\Facades\Http;

/**
 * Fitur lanjutan Telegram di atas command pemilik yang sudah ada:
 * daftar command saat mengetik /, menu tombol inline, notifikasi kaya,
 * dan balasan command yang tidak tertahan saklar notifikasi.
 * Semua callback tetap diverifikasi chat pribadi pemilik di webhook.
 */
trait SambunganTelegramLanjutan {
    public function telegramPengaturan(SambunganToko $s): array {
        $p = $s->pengaturan ?? [];
        return [
            'menu_inline' => (bool) ($p['telegram_menu_inline'] ?? true),
            'notifikasi_kaya' => (bool) ($p['telegram_notifikasi_kaya'] ?? true),
            'file_jadwal' => (bool) ($p['telegram_file_jadwal'] ?? true),
            'tombol_persetujuan' => (bool) ($p['telegram_tombol_persetujuan'] ?? true),
            'menu_tersinkron_pada' => $p['telegram_menu_tersinkron_pada'] ?? null,
            'menu_jumlah' => (int) ($p['telegram_menu_jumlah'] ?? 0),
        ];
    }

    /** Definisi lengkap untuk setMyCommands, deskripsi Bahasa Indonesia. */
    public function definisiCommandTelegram(): array {
        return collect(PerintahPemilik::TELEGRAM_DAFTAR)
            ->map(fn ($ket, $nama) => [
                'command' => $nama,
                'description' => mb_substr($ket, 0, 256),
            ])->values()->all();
    }

    /**
     * Daftarkan daftar command supaya langsung muncul saat pemilik
     * mengetik / di Telegram, plus tombol menu chat berisi commands.
     * Dipanggil saat hubungkan, uji bot, chat pemilik terhubung, dan
     * tombol Sinkronkan di web, jadi bot lama ikut terbarui tanpa
     * harus menghubungkan ulang token.
     */
    public function sinkronkanMenuTelegram(SambunganToko $s, ?string $tokenOverride = null): array {
        $token = $tokenOverride ?: $this->tokenTelegram($s);
        if (! $token) return ['ok' => false, 'pesan' => 'Bot Telegram belum dihubungkan.'];
        $commands = $this->definisiCommandTelegram();
        try {
            $scope = [['type' => 'all_private_chats']];
            if ($s->external_id && preg_match('/^\d+$/', (string) $s->external_id)) {
                $scope[] = ['type' => 'chat', 'chat_id' => (int) $s->external_id];
            }
            foreach ($scope as $satuScope) {
                $res = Http::timeout(10)->post('https://api.telegram.org/bot' . $token . '/setMyCommands', [
                    'commands' => $commands,
                    'scope' => $satuScope,
                    'language_code' => 'id',
                ]);
                if (! $res->successful() || ! $res->json('ok')) {
                    throw new \RuntimeException('Telegram HTTP ' . $res->status());
                }
            }
            // Tombol menu di samping kotak ketik membuka daftar command.
            try {
                Http::timeout(8)->post('https://api.telegram.org/bot' . $token . '/setChatMenuButton', [
                    'menu_button' => ['type' => 'commands'],
                ]);
                if ($s->external_id && preg_match('/^\d+$/', (string) $s->external_id)) {
                    Http::timeout(8)->post('https://api.telegram.org/bot' . $token . '/setChatMenuButton', [
                        'chat_id' => (int) $s->external_id,
                        'menu_button' => ['type' => 'commands'],
                    ]);
                }
            } catch (\Throwable) {}
            $pengaturan = $s->pengaturan ?? [];
            $pengaturan['telegram_menu_tersinkron_pada'] = now()->toIso8601String();
            $pengaturan['telegram_menu_jumlah'] = count($commands);
            $s->update(['pengaturan' => $pengaturan]);
            $this->jurnal($s, 'menu_telegram', 'ok',
                count($commands) . ' command Telegram terdaftar, muncul saat mengetik garis miring.');
            return ['ok' => true, 'jumlah' => count($commands),
                'pesan' => count($commands) . ' command Telegram terdaftar. Ketik / di chat bot, daftar lengkap langsung muncul.'];
        } catch (\Throwable) {
            $this->jurnal($s, 'menu_telegram', 'gagal', 'Daftar command Telegram belum berhasil didaftarkan.');
            return ['ok' => false, 'pesan' => 'Telegram menolak pendaftaran daftar command. Periksa token bot lalu coba lagi.'];
        }
    }

    /** Keyboard menu utama pemilik. */
    public function keyboardMenuTelegram(): array {
        return ['inline_keyboard' => [
            [['text' => 'Status toko', 'callback_data' => 'menu:status'],
             ['text' => 'Ringkasan', 'callback_data' => 'menu:ringkasan']],
            [['text' => 'Pesanan', 'callback_data' => 'menu:pesanan'],
             ['text' => 'Stok menipis', 'callback_data' => 'menu:stok']],
            [['text' => 'Persetujuan', 'callback_data' => 'menu:persetujuan'],
             ['text' => 'Nego', 'callback_data' => 'menu:nego']],
            [['text' => 'Rekap', 'callback_data' => 'menu:rekap'],
             ['text' => 'File CSV', 'callback_data' => 'menu:file']],
            [['text' => 'Jadwal rekap', 'callback_data' => 'menu:jadwal'],
             ['text' => 'Buka konsol', 'url' => url('/konsol')]],
        ]];
    }

    /** Tombol lanjutan sesudah jawaban command, sesuai konteksnya. */
    public function keyboardTelegram(SambunganToko $s, ?string $jenis = null,
        ?Approval $approval = null, ?array $tombol = null): ?array {
        $atur = $this->telegramPengaturan($s);
        if (! $atur['menu_inline'] && ! $approval) return null;
        $baris = [];
        if ($approval && $atur['tombol_persetujuan']) {
            $baris[] = [
                ['text' => 'Lihat detail', 'callback_data' => 'detail:' . $approval->id],
            ];
            $baris[] = [
                ['text' => 'Setujui', 'callback_data' => 'setuju:' . $approval->id],
                ['text' => 'Tolak', 'callback_data' => 'tolak:' . $approval->id],
            ];
        }
        foreach (($tombol ?? []) as $satu) {
            if (is_array($satu) && $satu !== []) $baris[] = $satu;
        }
        if ($atur['menu_inline']) {
            $tautan = match ($jenis) {
                'pesanan' => ['Lihat pesanan', url('/pesanan')],
                'deal', 'nego' => ['Buka persetujuan', url('/persetujuan')],
                'stok' => ['Buka katalog', url('/katalog')],
                'rekap' => ['Buka rekap', url('/rekap-optimasi')],
                'ulasan' => ['Buka ulasan', url('/ulasan')],
                'chat' => ['Buka Kotak Masuk', url('/kotak-masuk')],
                default => ['Buka konsol', url('/konsol')],
            };
            $baris[] = [
                ['text' => 'Menu', 'callback_data' => 'menu:utama'],
                ['text' => $tautan[0], 'url' => $tautan[1]],
            ];
        }
        return $baris === [] ? null : ['inline_keyboard' => $baris];
    }

    /** Format kaya aman: semua teks di-escape, baris pertama ditebalkan. */
    public function teksTelegramKaya(string $teks): string {
        $aman = htmlspecialchars($teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $bagian = explode("\n", $aman, 2);
        $kepala = trim($bagian[0]);
        if ($kepala !== '' && mb_strlen($kepala) <= 120) {
            $aman = '<b>' . $kepala . '</b>' . (isset($bagian[1]) ? "\n" . $bagian[1] : '');
        }
        return $aman;
    }

    /**
     * Kirim langsung ke chat pemilik terhubung. Dipakai balasan command
     * dan menu, jadi tidak tertahan saklar notifikasi, jam tenang, atau
     * throttle yang memang hanya untuk kabar otomatis.
     */
    public function kirimBalasanTelegram(SambunganToko $s, string $teks,
        ?array $keyboard = null): array {
        $token = $this->tokenTelegram($s);
        if (! $token || ! $s->external_id) {
            return ['ok' => false, 'pesan' => 'Bot Telegram belum terhubung ke chat pemilik.'];
        }
        $atur = $this->telegramPengaturan($s);
        $payload = ['chat_id' => $s->external_id, 'text' => mb_substr($teks, 0, 4096),
            'link_preview_options' => ['is_disabled' => true]];
        if ($atur['notifikasi_kaya']) {
            $payload['text'] = $this->teksTelegramKaya($payload['text']);
            $payload['parse_mode'] = 'HTML';
        }
        if ($keyboard) $payload['reply_markup'] = $keyboard;
        try {
            $res = Http::timeout(10)->post('https://api.telegram.org/bot' . $token . '/sendMessage', $payload);
            if (! $res->successful() || ! $res->json('ok')) {
                // Format kaya ditolak, ulangi teks polos supaya balasan tetap sampai.
                if (isset($payload['parse_mode'])) {
                    unset($payload['parse_mode']);
                    $payload['text'] = mb_substr($teks, 0, 4096);
                    $res = Http::timeout(10)->post('https://api.telegram.org/bot' . $token . '/sendMessage', $payload);
                }
            }
            return ($res->successful() && $res->json('ok'))
                ? ['ok' => true, 'pesan' => 'Pesan terkirim ke Telegram.']
                : ['ok' => false, 'pesan' => 'Telegram menolak pesan balasan.'];
        } catch (\Throwable) {
            return ['ok' => false, 'pesan' => 'Gagal menghubungi Telegram.'];
        }
    }

    public function jawabCallbackTelegram(SambunganToko $s, string $callbackId, string $teks): void {
        $token = $this->tokenTelegram($s);
        if (! $token || $callbackId === '') return;
        try {
            Http::timeout(5)->post('https://api.telegram.org/bot' . $token . '/answerCallbackQuery', [
                'callback_query_id' => $callbackId, 'text' => mb_substr($teks, 0, 200),
            ]);
        } catch (\Throwable) {}
    }

    /** Hapus tombol pesan lama sesudah keputusan, supaya tidak ditekan dua kali. */
    public function bersihkanTombolTelegram(SambunganToko $s, ?int $messageId): void {
        $token = $this->tokenTelegram($s);
        if (! $token || ! $s->external_id || ! $messageId) return;
        try {
            Http::timeout(5)->post('https://api.telegram.org/bot' . $token . '/editMessageReplyMarkup', [
                'chat_id' => $s->external_id, 'message_id' => $messageId,
                'reply_markup' => ['inline_keyboard' => []],
            ]);
        } catch (\Throwable) {}
    }
}
