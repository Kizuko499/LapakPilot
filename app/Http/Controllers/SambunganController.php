<?php
namespace App\Http\Controllers;
use App\Models\JurnalSambungan;
use App\Services\Sambungan\SambunganService;
use Illuminate\Http\Request;
class SambunganController extends Controller {
    public function index(\Illuminate\Http\Request $request, SambunganService $svc) {
        $toko = $this->tokoAktif();
        $saringChannel = in_array($request->query('jurnal_channel'), SambunganService::CHANNEL, true)
            ? $request->query('jurnal_channel') : null;
        $saringStatus = in_array($request->query('jurnal_status'), ['ok', 'gagal', 'persiapan', 'demo', 'ditahan'], true)
            ? $request->query('jurnal_status') : null;
        return view('sambungan.index', ['title' => 'Sambungan', 'toko' => $toko,
            'sambungan' => $svc->semua($toko),
            'kesehatan' => $svc->kesehatan($toko),
            'saringChannel' => $saringChannel, 'saringStatus' => $saringStatus,
            'jurnal' => JurnalSambungan::where('store_id', $toko->id)
                ->when($saringChannel, fn ($q) => $q->where('channel', $saringChannel))
                ->when($saringStatus, fn ($q) => $q->where('status', $saringStatus))
                ->latest()->take(30)->get(),
            'telegramSiap' => (bool) config('services.telegram.bot_token'),
            'whatsappSiap' => (bool) (config('services.whatsapp.access_token') && config('services.whatsapp.phone_number_id')),
            'emailSiap' => $svc->pengirimEmailAktif(), 'driveSiap' => $svc->driveOauthSiap()]);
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
        $pengaturan = $s->pengaturan ?? [];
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
        $s->update(['pengaturan' => $pengaturan, 'notifikasi_aktif' => $request->boolean('notifikasi_aktif'),
            'jam_tenang_mulai' => $data['jam_tenang_mulai'] ?? null,
            'jam_tenang_selesai' => $data['jam_tenang_selesai'] ?? null]);
        $svc->jurnal($s, 'pengaturan', 'ok', 'Saklar notifikasi dan jam tenang diperbarui pemilik.');
        return back()->with('sukses', 'Pengaturan notifikasi ' . ucfirst($channel) . ' tersimpan.');
    }
    public function ujiSemua(SambunganService $svc) {
        $hasil = $svc->ujiSemua($this->tokoAktif());
        $adaGagal = collect($hasil)->contains(fn ($h) => ! $h['ok']);
        return back()->with($adaGagal ? 'gagal' : 'sukses', SambunganService::ringkasanUjiSemua($hasil));
    }
    public function jamTenangBersama(Request $request, SambunganService $svc) {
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
        $hasil = $svc->uji($svc->satu($this->tokoAktif(), $channel));
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function email(Request $request, SambunganService $svc) {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $hasil = $svc->hubungkanEmail($svc->satu($this->tokoAktif(), 'email'), strtolower(trim($data['email'])));
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function verifikasiEmail(Request $request, SambunganService $svc) {
        $data = $request->validate(['kode' => ['required', 'string', 'max:12']]);
        $hasil = $svc->verifikasiEmail($svc->satu($this->tokoAktif(), 'email'), $data['kode']);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function pilihanDrive(Request $request, SambunganService $svc) {
        $data = $request->validate(['lingkup' => ['required', 'in:folder,semua'],
            'folder_nama' => ['nullable', 'string', 'max:190', 'required_if:lingkup,folder'],
            'folder_id' => ['nullable', 'string', 'max:190']]);
        $hasil = $svc->simpanPilihanDrive($svc->satu($this->tokoAktif(), 'drive'), $data['lingkup'],
            $data['folder_nama'] ?? null, $data['folder_id'] ?? null);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
    public function oauthDrive(Request $request, SambunganService $svc) {
        $s = $svc->satu($this->tokoAktif(), 'drive');
        $state = bin2hex(random_bytes(24));
        $url = $svc->urlOauthDrive($s, $state);
        if (! $url) {
            $svc->jurnal($s, 'oauth', 'persiapan', 'OAuth Drive belum bisa dimulai, kredensial Google belum diatur di env server.');
            return back()->with('gagal', 'Fondasi persiapan: kredensial OAuth Google belum diatur di env server, Drive belum terhubung.');
        }
        $request->session()->put('drive_oauth_state', hash('sha256', $state));
        $s->update(['status' => $s->status === 'terhubung' ? 'terhubung' : 'menunggu_oauth']);
        return redirect()->away($url);
    }
    public function callbackDrive(Request $request, SambunganService $svc) {
        $s = $svc->satu($this->tokoAktif(), 'drive');
        $state = (string) $request->query('state', '');
        $tersimpan = (string) $request->session()->pull('drive_oauth_state', '');
        if (! $tersimpan || ! hash_equals($tersimpan, hash('sha256', $state)) || ! $request->query('code')) {
            $svc->jurnal($s, 'oauth', 'gagal', 'Callback OAuth Drive ditolak, state tidak cocok atau kode kosong.');
            return redirect('/sambungan')->with('gagal', 'OAuth Google Drive ditolak, coba hubungkan lagi dari Pusat Sambungan.');
        }
        $hasil = $svc->selesaikanOauthDrive($s, (string) $request->query('code'));
        return redirect('/sambungan')->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }
}
