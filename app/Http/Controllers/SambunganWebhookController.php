<?php
namespace App\Http\Controllers;
use App\Models\Approval;
use App\Models\SambunganToko;
use App\Models\User;
use App\Services\Agent\Tools\BuatPesanan;
use App\Services\Sambungan\SambunganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class SambunganWebhookController extends Controller {
    public function telegram(Request $request, SambunganService $svc, ApprovalController $approvalController, BuatPesanan $buatPesanan) {
        $secret = config('services.telegram.webhook_secret');
        if ($secret && ! hash_equals((string) $secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
            return response()->json(['ok' => false], 403);
        }
        $callback = $request->input('callback_query');
        if (is_array($callback)) {
            $chatId = (string) data_get($callback, 'message.chat.id', '');
            $data = (string) ($callback['data'] ?? '');
            $s = SambunganToko::with('store')->where('channel', 'telegram')->where('status', 'terhubung')->where('external_id', $chatId)->first();
            if (! $s || ! preg_match('/^(setuju|tolak):(\d+)$/', $data, $m)) return response()->json(['ok' => true]);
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
                if ($m[1] === 'setuju') $approvalController->approve($approval, $buatPesanan);
                else $approvalController->reject($approval);
            } finally { Auth::logout(); }
            $svc->jurnal($s, 'keputusan_telegram', 'ok', 'Pemilik menekan ' . $m[1] . ' untuk antrean #' . $approval->id . ' dari Telegram.');
            $svc->kirim($s, 'Keputusan tercatat: antrean #' . $approval->id . ' ' . ($m[1] === 'setuju' ? 'disetujui' : 'ditolak') . ' oleh pemilik.');
            return response()->json(['ok' => true]);
        }
        $chatId = (string) $request->input('message.chat.id', '');
        $teks = trim((string) $request->input('message.text', ''));
        if ($chatId === '' || $teks === '') return response()->json(['ok' => true]);
        if (preg_match('/^\/start\s+([A-Za-z0-9-]+)$/', $teks, $m)) {
            $s = $svc->pakaiKode('telegram', $m[1], $chatId, (string) $request->input('message.chat.username', 'Telegram pemilik'));
            if ($s) $svc->kirim($s, "Telegram terhubung ke {$s->store->name}. Perintah: /ringkasan /pesanan /stok /bantuan");
            return response()->json(['ok' => true, 'terhubung' => (bool) $s]);
        }
        $s = SambunganToko::with('store')->where('channel', 'telegram')->where('status', 'terhubung')->where('external_id', $chatId)->first();
        if (! $s) return response()->json(['ok' => true]);
        $balasan = match (strtolower(strtok($teks, ' '))) {
            '/ringkasan' => $svc->teksRingkasan($s->store),
            '/pesanan' => $svc->teksPesanan($s->store),
            '/stok' => $svc->teksStok($s->store),
            default => "Perintah LapakPilot:\n/ringkasan ringkasan toko\n/pesanan pesanan terbaru\n/stok stok menipis\n/bantuan bantuan ini\nKeputusan sensitif hanya lewat tombol Setujui atau Tolak oleh pemilik.",
        };
        $svc->jurnal($s, 'perintah_telegram', 'ok', 'Perintah diterima: ' . strtok($teks, ' '));
        $svc->kirim($s, $balasan);
        return response()->json(['ok' => true]);
    }
    public function whatsappVerifikasi(Request $request) {
        $token = config('services.whatsapp.verify_token');
        if ($token && $request->query('hub_mode') === 'subscribe' && hash_equals((string) $token, (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'));
        }
        return response('Verifikasi WhatsApp belum aktif.', 403);
    }
    public function whatsapp(Request $request, SambunganService $svc) {
        $pesan = data_get($request->all(), 'entry.0.changes.0.value.messages.0', []);
        $dari = (string) ($pesan['from'] ?? '');
        $teks = trim((string) data_get($pesan, 'text.body', ''));
        if ($dari !== '' && preg_match('/^(?:\/start\s+)?([A-Za-z0-9]{4}-[A-Za-z0-9]{4})$/', $teks, $m)) {
            $s = $svc->pakaiKode('whatsapp', $m[1], $dari, 'WhatsApp pemilik');
            return response()->json(['ok' => true, 'demo' => true, 'tercatat' => (bool) $s,
                'pesan' => 'Fondasi demo: WhatsApp Business API belum aktif, belum ada balasan terkirim.']);
        }
        return response()->json(['ok' => true, 'demo' => true,
            'pesan' => 'Fondasi demo: WhatsApp Business API belum aktif.']);
    }
}
