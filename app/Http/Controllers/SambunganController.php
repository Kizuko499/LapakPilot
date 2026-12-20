<?php
namespace App\Http\Controllers;
use App\Models\JurnalSambungan;
use App\Services\Sambungan\SambunganService;
use Illuminate\Http\Request;
class SambunganController extends Controller {
    public function index(SambunganService $svc) {
        $toko = $this->tokoAktif();
        return view('sambungan.index', ['title' => 'Sambungan', 'toko' => $toko,
            'sambungan' => $svc->semua($toko),
            'jurnal' => JurnalSambungan::where('store_id', $toko->id)->latest()->take(20)->get(),
            'telegramSiap' => (bool) config('services.telegram.bot_token'),
            'whatsappSiap' => (bool) (config('services.whatsapp.access_token') && config('services.whatsapp.phone_number_id'))]);
    }
    public function kode(Request $request, string $channel, SambunganService $svc) {
        $s = $svc->satu($this->tokoAktif(), $channel);
        $kode = $svc->buatKode($s);
        return back()->with('kode_sambungan', ['channel' => $channel, 'kode' => $kode])
            ->with('sukses', 'Kode sekali pakai dibuat, berlaku 10 menit dan hanya tampil sekali ini.');
    }
    public function discord(Request $request, SambunganService $svc) {
        $data = $request->validate(['webhook_url' => ['required', 'url', 'max:500']]);
        $s = $svc->satu($this->tokoAktif(), 'discord');
        if (! $svc->hubungkanDiscord($s, $data['webhook_url'])) {
            return back()->with('gagal', 'URL harus webhook Discord resmi https://discord.com/api/webhooks/...');
        }
        return back()->with('sukses', 'Discord terhubung. Webhook tersimpan terenkripsi dan hanya tampil tersamar.');
    }
    public function putuskan(string $channel, SambunganService $svc) {
        $svc->putuskan($svc->satu($this->tokoAktif(), $channel));
        return back()->with('sukses', 'Sambungan ' . ucfirst($channel) . ' diputuskan.');
    }
    public function pengaturan(Request $request, string $channel, SambunganService $svc) {
        $data = $request->validate(['jam_tenang_mulai' => ['nullable', 'date_format:H:i'], 'jam_tenang_selesai' => ['nullable', 'date_format:H:i']]);
        $s = $svc->satu($this->tokoAktif(), $channel);
        $s->update(['notifikasi_aktif' => $request->boolean('notifikasi_aktif'),
            'jam_tenang_mulai' => $data['jam_tenang_mulai'] ?? null,
            'jam_tenang_selesai' => $data['jam_tenang_selesai'] ?? null]);
        $svc->jurnal($s, 'pengaturan', 'ok', 'Saklar notifikasi dan jam tenang diperbarui pemilik.');
        return back()->with('sukses', 'Pengaturan notifikasi ' . ucfirst($channel) . ' tersimpan.');
    }
    public function uji(string $channel, SambunganService $svc) {
        $hasil = $svc->uji($svc->satu($this->tokoAktif(), $channel));
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
}
