<?php
namespace App\Http\Controllers;

use App\Models\WhatsappTautPesan;
use App\Models\WhatsappTautSesi;
use App\Services\Sambungan\WhatsappTautService;
use Illuminate\Http\Request;

class WhatsappTautWorkerController extends Controller {
    private function sah(Request $request, WhatsappTautService $svc) {
        return $svc->tandaTanganSah($request)
            ? null
            : response()->json(['ok' => false, 'pesan' => 'Tanda tangan worker tidak sah.'], 403);
    }

    public function sinkron(Request $request, WhatsappTautService $svc) {
        if ($tolak = $this->sah($request, $svc)) return $tolak;
        $data = $request->validate(['sesi' => ['nullable', 'array', 'max:100'],
            'sesi.*.id' => ['integer'], 'sesi.*.auth_version' => ['integer']]);
        return response()->json(['ok' => true] + $svc->sinkronWorker($data['sesi'] ?? []));
    }

    public function auth(Request $request, WhatsappTautSesi $sesi, WhatsappTautService $svc) {
        if ($tolak = $this->sah($request, $svc)) return $tolak;
        $data = $request->validate(['auth_state' => ['required', 'string', 'max:2000000']]);
        $hasil = $svc->simpanAuth($sesi, $data['auth_state']);
        return response()->json($hasil, $hasil['ok'] ? 200 : 422);
    }

    public function peristiwa(Request $request, WhatsappTautSesi $sesi, WhatsappTautService $svc) {
        if ($tolak = $this->sah($request, $svc)) return $tolak;
        $data = $request->validate([
            'jenis' => ['required', 'string', 'max:40'],
            'qr' => ['nullable', 'string', 'max:300000'],
            'jid' => ['nullable', 'string', 'max:80'],
        ]);
        $hasil = $svc->peristiwa($sesi, $data);
        return response()->json($hasil, ($hasil['ok'] ?? false) ? 200 : 422);
    }

    public function klaim(Request $request, WhatsappTautSesi $sesi, WhatsappTautService $svc) {
        if ($tolak = $this->sah($request, $svc)) return $tolak;
        return response()->json(['ok' => true] + $svc->klaimPesan($sesi));
    }

    public function hasil(Request $request, WhatsappTautPesan $pesan, WhatsappTautService $svc) {
        if ($tolak = $this->sah($request, $svc)) return $tolak;
        $data = $request->validate([
            'ok' => ['required', 'boolean'],
            'message_id' => ['nullable', 'string', 'max:190'],
        ]);
        return response()->json($svc->hasilPesan($pesan, (bool) $data['ok'], $data['message_id'] ?? null));
    }

    public function masuk(Request $request, WhatsappTautSesi $sesi, WhatsappTautService $svc) {
        if ($tolak = $this->sah($request, $svc)) return $tolak;
        $data = $request->validate([
            'message_id' => ['required', 'string', 'max:190'],
            'remote_jid' => ['required', 'string', 'max:80'],
            'pengirim_jid' => ['nullable', 'string', 'max:80'],
            'dari_sendiri' => ['nullable', 'boolean'],
            'teks' => ['required', 'string', 'max:8000'],
        ]);
        return response()->json($svc->pesanMasuk($sesi, $data));
    }
}
