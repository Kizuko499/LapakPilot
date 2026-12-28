<?php

namespace App\Http\Controllers;

use App\Models\WebPushLangganan;
use App\Services\Push\PushNotifikasi;
use App\Services\Push\WebPushService;
use Illuminate\Http\Request;

/**
 * Endpoint Web Push privat per pengguna yang sudah masuk.
 * Langganan hanya bisa dibuat, dilihat hitungannya, dan dihapus oleh
 * pemilik akunnya. Endpoint dan kunci langganan tidak pernah dikembalikan.
 */
class PushController extends Controller
{
    public function __construct(
        private WebPushService $push,
        private PushNotifikasi $notifikasi,
    ) {}

    /** Konfigurasi panel: public key VAPID, saklar jenis, jumlah perangkat. */
    public function konfigurasi(Request $request)
    {
        $pengguna = $request->user();

        return response()->json([
            // Token untuk service worker saat langganan diganti browser.
            'csrf' => csrf_token(),
            'public_key' => $this->push->publicKey(),
            'jenis' => collect(PushNotifikasi::JENIS)
                ->map(fn (array $x, string $kunci) => [
                    'kunci' => $kunci,
                    'label' => $x[0],
                    'keterangan' => $x[1],
                ])->values(),
            'saklar' => PushNotifikasi::saklar($pengguna),
            'perangkat' => WebPushLangganan::where('user_id', $pengguna->id)->count(),
            'peran' => $pengguna->store_id ? 'penjual' : 'pembeli',
        ])->header('Cache-Control', 'no-store');
    }

    /** Simpan langganan perangkat ini sesudah izin eksplisit di browser. */
    public function langganan(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:120'],
            'keys.auth' => ['required', 'string', 'max:64'],
        ]);
        abort_unless(WebPushService::endpointSah($data['endpoint']), 422, 'Endpoint push tidak dikenal.');
        // Kunci harus base64url dengan panjang yang benar.
        try {
            $p256dh = WebPushService::b64urlDecode($data['keys']['p256dh']);
            $auth = WebPushService::b64urlDecode($data['keys']['auth']);
        } catch (\Throwable) {
            abort(422, 'Kunci langganan tidak sah.');
        }
        abort_unless(strlen($p256dh) === 65 && $p256dh[0] === "\x04" && strlen($auth) >= 16, 422, 'Kunci langganan tidak sah.');

        $pengguna = $request->user();
        $hash = hash('sha256', $data['endpoint']);
        $pertama = ! WebPushLangganan::where('user_id', $pengguna->id)->exists();
        // Batas perangkat per akun: endpoint palsu tak terbatas bisa
        // memenuhi database dan memperbesar kiriman uji ke layanan push.
        $sudahMilik = WebPushLangganan::where('user_id', $pengguna->id)
            ->where('endpoint_hash', $hash)->exists();
        abort_if(! $sudahMilik
            && WebPushLangganan::where('user_id', $pengguna->id)->count() >= 20,
            422, 'Batas 20 perangkat notifikasi tercapai. Matikan notifikasi di perangkat lama dulu.');

        // Endpoint yang sama di perangkat yang berganti akun berpindah ke
        // akun yang sedang masuk, supaya push tidak nyasar ke pemilik lama.
        $langganan = WebPushLangganan::updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'user_id' => $pengguna->id,
                'endpoint' => $data['endpoint'],
                'p256dh' => $data['keys']['p256dh'],
                'auth' => $data['keys']['auth'],
                'peran' => $pengguna->store_id ? 'penjual' : 'pembeli',
                'perangkat' => mb_substr((string) $request->userAgent(), 0, 160),
                'gagal_beruntun' => 0,
            ]
        );

        if ($pertama) {
            $this->notifikasi->tandaiDasar($pengguna);
        }

        return response()->json([
            'ok' => true,
            'perangkat' => WebPushLangganan::where('user_id', $pengguna->id)->count(),
        ])->header('Cache-Control', 'no-store');
    }

    /** Matikan push di perangkat ini. Hanya langganan milik sendiri. */
    public function hapusLangganan(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:1000'],
        ]);
        $dihapus = WebPushLangganan::where('user_id', $request->user()->id)
            ->where('endpoint_hash', hash('sha256', $data['endpoint']))
            ->delete();

        return response()->json([
            'ok' => true,
            'dihapus' => $dihapus,
            'perangkat' => WebPushLangganan::where('user_id', $request->user()->id)->count(),
        ])->header('Cache-Control', 'no-store');
    }

    /** Simpan saklar jenis notifikasi push. */
    public function jenis(Request $request)
    {
        $data = $request->validate([
            'jenis' => ['required', 'array'],
            'jenis.*' => ['boolean'],
        ]);

        return response()->json([
            'ok' => true,
            'saklar' => PushNotifikasi::simpanSaklar($request->user(), $data['jenis']),
        ])->header('Cache-Control', 'no-store');
    }

    /** Kirim notifikasi uji ke perangkat sendiri, hasil dilaporkan jujur. */
    public function uji(Request $request)
    {
        $hasil = $this->notifikasi->ujiKirim($request->user());
        abort_if($hasil['perangkat'] === 0, 422, 'Belum ada perangkat aktif. Aktifkan notifikasi dulu.');

        return response()->json(['ok' => $hasil['terkirim'] > 0] + $hasil)
            ->header('Cache-Control', 'no-store');
    }
}
