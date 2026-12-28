<?php
namespace App\Services\Sambungan;

use App\Models\Approval;
use App\Models\SambunganToko;
use App\Models\Store;
use App\Models\User;
use App\Models\WhatsappTautPesan;
use App\Models\WhatsappTautSesi;
use App\Services\Persetujuan\KeputusanPersetujuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * WhatsApp perangkat tertaut nomor tumbal.
 *
 * Jalur ini tidak resmi dan memakai worker Node Baileys MIT. Laravel
 * memegang keputusan, pagar, command, dan antrean. QR, auth state, JID,
 * tujuan, isi pesan, dan berkas selalu terenkripsi di database. Worker
 * hanya boleh bicara ke endpoint internal dengan HMAC turunan APP_KEY.
 */
class WhatsappTautService {
    public const MODE = ['taut', 'resmi'];

    public function tabelSiap(): bool {
        return Schema::hasTable('whatsapp_taut_sesi')
            && Schema::hasTable('whatsapp_taut_pesan');
    }

    public function mode(SambunganToko $s): string {
        $mode = (string) (($s->pengaturan ?? [])['whatsapp_mode'] ?? '');
        if (in_array($mode, self::MODE, true)) return $mode;
        return ($s->kredensial_encrypted || $s->external_id) ? 'resmi' : 'taut';
    }

    public function pilihMode(SambunganToko $s, string $mode): void {
        abort_unless(in_array($mode, self::MODE, true), 422);
        $pengaturan = $s->pengaturan ?? [];
        $pengaturan['whatsapp_mode'] = $mode;
        $s->update(['pengaturan' => $pengaturan]);
        if ($mode === 'resmi') {
            $svc = app(SambunganService::class);
            $status = $s->external_id && $svc->whatsappSiap($s) ? 'terhubung'
                : ($svc->whatsappSiap($s) ? 'menunggu_chat' : 'belum');
            $s->update(['status' => $status]);
        } else {
            $this->sinkronStatusSambungan($s->fresh());
        }
    }

    public function sesi(Store $store): ?WhatsappTautSesi {
        if (! $this->tabelSiap()) return null;
        return WhatsappTautSesi::firstOrCreate(
            ['store_id' => $store->id],
            ['status' => 'belum', 'diinginkan' => false]
        );
    }

    public function workerOnline(): bool {
        $terakhir = Cache::get('whatsapp_taut_worker_terakhir');
        if (! $terakhir) return false;
        $ts = is_numeric($terakhir) ? (int) $terakhir
            : ($terakhir instanceof \DateTimeInterface ? $terakhir->getTimestamp()
            : (is_string($terakhir) ? \Illuminate\Support\Carbon::parse($terakhir)->timestamp : 0));
        return abs(now()->timestamp - $ts) <= 35;
    }

    public function payloadPenjual(Store $store): array {
        $sesi = $this->sesi($store);
        if (! $sesi) {
            return ['status' => 'belum', 'label' => 'Belum terhubung', 'worker_online' => false,
                'qr' => null, 'nomor_tumbal' => null, 'nomor_pemilik' => null,
                'pemilik_terpasang' => false, 'antre' => 0, 'error' => null,
                'worker_diagnosis' => Cache::get('whatsapp_taut_worker_diagnosis')];
        }
        return [
            'status' => $sesi->status,
            'label' => $sesi->labelStatus(),
            'worker_online' => $this->workerOnline() || $sesi->workerOnline(),
            'qr' => in_array($sesi->status, ['menunggu_qr', 'menunggu_pasangan'], true)
                ? $sesi->qr() : null,
            'qr_kedaluwarsa_at' => $sesi->qr_kedaluwarsa_at?->toIso8601String(),
            'nomor_tumbal' => $sesi->nomor_tumbal_tersamar,
            'nomor_pemilik' => $sesi->nomor_pemilik_tersamar,
            'pemilik_terpasang' => (bool) $sesi->jid_pemilik_encrypted,
            'antre' => $sesi->pesan()->where('arah', 'keluar')
                ->whereIn('status', ['antre', 'mengirim'])->count(),
            'error' => $sesi->terakhir_error,
            'worker_diagnosis' => Cache::get('whatsapp_taut_worker_diagnosis'),
            'terhubung_pada' => $sesi->terhubung_pada?->toIso8601String(),
        ];
    }

    public function mulai(SambunganToko $s, bool $pahamRisiko): array {
        if (! $pahamRisiko) {
            return ['ok' => false, 'pesan' => 'Centang paham risiko dulu. Jalur perangkat tertaut tidak resmi dan nomor tumbal bisa dibatasi atau diblokir WhatsApp.'];
        }
        if (! $this->tabelSiap()) {
            return ['ok' => false, 'pesan' => 'Migrasi WhatsApp tertaut belum jalan di server.'];
        }
        $sesi = $this->sesi($s->store);
        $this->pilihMode($s, 'taut');
        if ($sesi->status === 'terhubung' && $sesi->diinginkan) {
            return ['ok' => true, 'pesan' => 'Perangkat tertaut sudah terhubung.'];
        }
        $resetAuth = in_array($sesi->status, ['diblokir', 'perlu_qr', 'putus'], true)
            && ! $sesi->auth_state_encrypted;
        $sesi->update([
            'status' => ($this->workerOnline() || $sesi->workerOnline()) ? 'menunggu_qr' : 'menunggu_worker',
            'diinginkan' => true,
            'qr_encrypted' => null,
            'qr_kedaluwarsa_at' => null,
            'terakhir_error' => null,
            'pairing_version' => $sesi->pairing_version + 1,
            'auth_state_encrypted' => $resetAuth ? null : $sesi->auth_state_encrypted,
        ]);
        $this->sinkronStatusSambungan($s->fresh());
        app(SambunganService::class)->jurnal($s, 'whatsapp_taut_mulai', 'ok',
            'Pemilik menyetujui risiko jalur tidak resmi dan meminta QR perangkat tertaut nomor tumbal.');
        return ['ok' => true, 'pesan' => ($this->workerOnline() || $sesi->fresh()->workerOnline())
            ? 'Worker menyiapkan QR. Pindai hanya dengan nomor tumbal, jangan nomor utama.'
            : 'Permintaan QR tersimpan. Worker WhatsApp belum online, QR belum dibuat dan belum ada yang terhubung.'];
    }

    public function putuskan(SambunganToko $s): void {
        if (! $this->tabelSiap()) return;
        $sesi = $this->sesi($s->store);
        DB::transaction(function () use ($sesi) {
            $sesi->pesan()->where('arah', 'keluar')
                ->whereIn('status', ['antre', 'mengirim'])->delete();
            $sesi->update([
                'status' => 'putus', 'diinginkan' => false,
                'auth_state_encrypted' => null, 'auth_version' => $sesi->auth_version + 1,
                'pairing_version' => $sesi->pairing_version + 1,
                'qr_encrypted' => null, 'qr_kedaluwarsa_at' => null,
                'jid_tumbal_encrypted' => null, 'jid_pemilik_encrypted' => null,
                'nomor_tumbal_tersamar' => null, 'nomor_pemilik_tersamar' => null,
                'kode_pemilik_hash' => null, 'kode_kedaluwarsa_at' => null,
                'terhubung_pada' => null, 'terakhir_error' => null,
            ]);
        });
        $this->sinkronStatusSambungan($s->fresh());
        app(SambunganService::class)->jurnal($s, 'whatsapp_taut_putus', 'ok',
            'Perangkat tertaut diputuskan pemilik. Sesi terenkripsi, QR, nomor pemilik, dan antrean dihapus dari LapakPilot.');
    }

    public function buatKodePemilik(SambunganToko $s): array {
        $sesi = $this->sesi($s->store);
        if (! $sesi || $sesi->status !== 'terhubung') {
            return ['ok' => false, 'pesan' => 'Hubungkan perangkat tertaut dulu sebelum memasangkan nomor pribadi pemilik.'];
        }
        $kode = strtoupper(Str::random(4) . '-' . Str::random(4));
        $sesi->update(['kode_pemilik_hash' => hash('sha256', $kode),
            'kode_kedaluwarsa_at' => now()->addMinutes(10)]);
        app(SambunganService::class)->jurnal($s, 'whatsapp_taut_kode', 'ok',
            'Kode memasangkan nomor pribadi pemilik dibuat, kedaluwarsa 10 menit.');
        return ['ok' => true, 'kode' => $kode,
            'pesan' => 'Kirim /hubung ' . $kode . ' dari nomor pribadi pemilik ke nomor tumbal. Kode berlaku 10 menit dan hanya tampil sekali.'];
    }

    public function antre(SambunganToko $s, string $teks, ?array $file = null,
        ?string $tujuanJid = null): array {
        $sesi = $this->sesi($s->store);
        if (! $sesi || $sesi->status !== 'terhubung' || ! $sesi->diinginkan) {
            return ['ok' => false, 'pesan' => 'WhatsApp perangkat tertaut belum terhubung, pesan belum terkirim.'];
        }
        $tujuan = $tujuanJid ?: $sesi->jidPemilik() ?: $sesi->jidTumbal();
        if (! $tujuan) {
            return ['ok' => false, 'pesan' => 'Nomor tujuan WhatsApp tertaut belum terbaca, pesan belum terkirim.'];
        }
        if ($sesi->pesan()->where('arah', 'keluar')->whereIn('status', ['antre', 'mengirim'])->count() >= 100) {
            return ['ok' => false, 'pesan' => 'Antrean WhatsApp tertaut penuh. Tunggu worker mengirim sebelum menambah pesan.'];
        }
        if ($sesi->pesan()->where('arah', 'keluar')->where('created_at', '>=', now()->subHour())->count() >= 60) {
            return ['ok' => false, 'pesan' => 'Batas aman 60 pesan WhatsApp tertaut per jam tercapai untuk mengurangi risiko blokir.'];
        }
        $isi = "Nara LapakPilot\n" . mb_substr(trim($teks), 0, 3900);
        WhatsappTautPesan::create([
            'sesi_id' => $sesi->id, 'arah' => 'keluar',
            'tujuan_encrypted' => Crypt::encryptString($tujuan),
            'teks_encrypted' => Crypt::encryptString($isi),
            'berkas_nama' => $file['nama'] ?? null,
            'berkas_mime' => $file['mime'] ?? null,
            'berkas_isi_encrypted' => isset($file['isi'])
                ? Crypt::encryptString(base64_encode($file['isi'])) : null,
            'status' => 'antre',
        ]);
        return ['ok' => false, 'antre' => true,
            'pesan' => $sesi->workerOnline()
                ? 'Pesan masuk antrean WhatsApp tertaut dan belum diklaim terkirim sampai worker menerima balasan WhatsApp.'
                : 'Pesan masuk antrean WhatsApp tertaut, tetapi worker offline jadi belum terkirim.'];
    }

    public function sinkronStatusSambungan(SambunganToko $s): void {
        if ($s->channel !== 'whatsapp' || $this->mode($s) !== 'taut' || ! $this->tabelSiap()) return;
        $sesi = $this->sesi($s->store);
        $status = match ($sesi?->status) {
            'terhubung' => 'terhubung',
            'menunggu_worker', 'menunggu_qr', 'menunggu_pasangan' => 'menunggu_qr',
            'terputus_sementara' => 'terputus_sementara',
            'perlu_qr' => 'perlu_qr',
            'diblokir' => 'diblokir',
            default => 'belum',
        };
        $s->update(['status' => $status,
            'terhubung_pada' => $status === 'terhubung' ? ($sesi->terhubung_pada ?: now()) : $s->terhubung_pada]);
    }

    /** HMAC worker: timestamp + body mentah, jendela lima menit. */
    public function tandaTanganSah(Request $request): bool {
        $kunci = (string) config('app.key');
        if ($kunci === '') return false;
        $waktu = (string) $request->header('X-LapakPilot-Worker-Time', '');
        $tanda = (string) $request->header('X-LapakPilot-Worker-Signature', '');
        if (! ctype_digit($waktu) || abs(time() - (int) $waktu) > 300 || $tanda === '') return false;
        $secret = hash_hmac('sha256', 'lapakpilot-whatsapp-taut-worker-v1', $kunci);
        $harap = hash_hmac('sha256', $waktu . '.' . $request->getContent(), $secret);
        return hash_equals($harap, $tanda);
    }

    public function sinkronWorker(array $dikenal = []): array {
        Cache::put('whatsapp_taut_worker_terakhir', now()->timestamp, now()->addMinutes(5));
        if (! $this->tabelSiap()) return ['sesi' => []];
        $daftar = WhatsappTautSesi::with('store')
            ->where(fn ($q) => $q->where('diinginkan', true)
                ->orWhere(fn ($x) => $x->where('status', 'putus')
                    ->where('updated_at', '>=', now()->subHour())))
            ->orderBy('id')->get();
        foreach ($daftar as $sesi) {
            $sesi->update(['worker_terakhir_pada' => now()]);
            if ($sesi->status === 'menunggu_worker') $sesi->update(['status' => 'menunggu_qr']);
        }
        $versiDikenal = collect($dikenal)->mapWithKeys(fn ($x) => [
            (int) ($x['id'] ?? 0) => (int) ($x['auth_version'] ?? -1),
        ]);
        return ['sesi' => $daftar->map(fn ($sesi) => [
            'id' => $sesi->id,
            'store_id' => $sesi->store_id,
            'diinginkan' => (bool) $sesi->diinginkan,
            'status' => $sesi->status,
            'auth_version' => $sesi->auth_version,
            'pairing_version' => $sesi->pairing_version,
            // Auth state hanya dikirim bila worker belum punya versi ini.
            'auth_state' => $sesi->diinginkan
                && ($versiDikenal[$sesi->id] ?? null) !== $sesi->auth_version
                ? $sesi->authState() : null,
        ])->values()->all()];
    }

    public function simpanAuth(WhatsappTautSesi $sesi, string $authState): array {
        if (! $sesi->diinginkan || strlen($authState) > 2_000_000) {
            return ['ok' => false, 'pesan' => 'Auth state ditolak.'];
        }
        $data = json_decode($authState, true);
        if (! is_array($data) || ! isset($data['creds']) || ! is_array($data['creds'])) {
            return ['ok' => false, 'pesan' => 'Auth state tidak sah.'];
        }
        $sesi->update(['auth_state_encrypted' => Crypt::encryptString($authState),
            'auth_version' => $sesi->auth_version + 1, 'worker_terakhir_pada' => now()]);
        return ['ok' => true, 'auth_version' => $sesi->fresh()->auth_version];
    }

    public function peristiwa(WhatsappTautSesi $sesi, array $data): array {
        $jenis = (string) ($data['jenis'] ?? '');
        $sesi->worker_terakhir_pada = now();
        if (! $sesi->diinginkan && $jenis !== 'putus') {
            $sesi->save();
            return ['ok' => true, 'diabaikan' => true];
        }
        $sambungan = SambunganToko::where('store_id', $sesi->store_id)
            ->where('channel', 'whatsapp')->first();
        if ($jenis === 'qr') {
            $qr = (string) ($data['qr'] ?? '');
            if (! str_starts_with($qr, 'data:image/png;base64,') || strlen($qr) > 300_000) {
                return ['ok' => false, 'pesan' => 'QR tidak sah.'];
            }
            $sesi->update(['status' => 'menunggu_pasangan',
                'qr_encrypted' => Crypt::encryptString($qr),
                'qr_kedaluwarsa_at' => now()->addSeconds(45),
                'worker_terakhir_pada' => now(), 'terakhir_error' => null]);
        } elseif ($jenis === 'terhubung') {
            $jid = $this->normalJid((string) ($data['jid'] ?? ''));
            if (! $jid) return ['ok' => false, 'pesan' => 'JID tidak sah.'];
            $sesi->update(['status' => 'terhubung',
                'jid_tumbal_encrypted' => Crypt::encryptString($jid),
                'nomor_tumbal_tersamar' => $this->tersamarDariJid($jid),
                'qr_encrypted' => null, 'qr_kedaluwarsa_at' => null,
                'worker_terakhir_pada' => now(), 'terhubung_pada' => now(),
                'terakhir_error' => null]);
            if ($sambungan) app(SambunganService::class)->jurnal($sambungan,
                'whatsapp_taut_terhubung', 'ok',
                'Perangkat tertaut nomor tumbal ' . $this->tersamarDariJid($jid) . ' terhubung.');
            $this->antreSambutan($sesi->fresh());
        } elseif ($jenis === 'terputus_sementara') {
            $sesi->update(['status' => 'terputus_sementara',
                'worker_terakhir_pada' => now(),
                'terakhir_error' => 'Koneksi WhatsApp terputus sementara, worker mencoba lagi.']);
        } elseif ($jenis === 'perlu_qr') {
            $sesi->update(['status' => 'perlu_qr', 'diinginkan' => false,
                'auth_state_encrypted' => null, 'auth_version' => $sesi->auth_version + 1,
                'qr_encrypted' => null, 'qr_kedaluwarsa_at' => null,
                'worker_terakhir_pada' => now(),
                'terakhir_error' => 'Sesi perangkat tertaut berakhir. Pindai QR lagi dengan nomor tumbal.']);
        } elseif ($jenis === 'diblokir') {
            $sesi->update(['status' => 'diblokir', 'diinginkan' => false,
                'auth_state_encrypted' => null, 'auth_version' => $sesi->auth_version + 1,
                'qr_encrypted' => null, 'qr_kedaluwarsa_at' => null,
                'worker_terakhir_pada' => now(),
                'terakhir_error' => 'WhatsApp membatasi atau memblokir nomor tumbal. Jangan pakai nomor utama sebagai pengganti.']);
            if ($sambungan) app(SambunganService::class)->jurnal($sambungan,
                'whatsapp_taut_diblokir', 'gagal',
                'WhatsApp membatasi atau memblokir nomor tumbal. Sesi dihapus dari LapakPilot.');
        } elseif ($jenis === 'putus') {
            $sesi->update(['worker_terakhir_pada' => now()]);
        } else {
            return ['ok' => false, 'pesan' => 'Peristiwa tidak dikenal.'];
        }
        if ($sambungan) $this->sinkronStatusSambungan($sambungan->fresh());
        return ['ok' => true, 'status' => $sesi->fresh()->status];
    }

    private function antreSambutan(WhatsappTautSesi $sesi): void {
        $sambungan = SambunganToko::with('store')->where('store_id', $sesi->store_id)
            ->where('channel', 'whatsapp')->first();
        if (! $sambungan) return;
        $pengaturan = $sambungan->pengaturan ?? [];
        if (($pengaturan['whatsapp_taut_sambutan_pairing'] ?? null) === $sesi->pairing_version) return;
        $pengaturan['whatsapp_taut_sambutan_pairing'] = $sesi->pairing_version;
        $sambungan->update(['pengaturan' => $pengaturan]);
        $this->antre($sambungan,
            "WhatsApp perangkat tertaut terhubung ke {$sambungan->store->name}.\n"
            . app(PerintahPemilik::class)->bantuan($sambungan->store)
            . "\nPasangkan nomor pribadi pemilik dari panel Sambungan supaya notifikasi masuk ke nomor pribadi, bukan hanya chat sendiri nomor tumbal.");
    }

    public function klaimPesan(WhatsappTautSesi $sesi): array {
        $sesi->update(['worker_terakhir_pada' => now()]);
        if (! $sesi->diinginkan || $sesi->status !== 'terhubung') return ['pesan' => []];
        return DB::transaction(function () use ($sesi) {
            WhatsappTautPesan::where('sesi_id', $sesi->id)->where('arah', 'keluar')
                ->where('status', 'mengirim')->where('updated_at', '<', now()->subMinutes(2))
                ->update(['status' => 'antre']);
            $daftar = WhatsappTautPesan::where('sesi_id', $sesi->id)
                ->where('arah', 'keluar')->where('status', 'antre')
                ->orderBy('id')->limit(5)->lockForUpdate()->get();
            foreach ($daftar as $pesan) {
                $pesan->update(['status' => 'mengirim', 'percobaan' => $pesan->percobaan + 1]);
            }
            return ['pesan' => $daftar->map(fn ($p) => [
                'id' => $p->id, 'tujuan' => $p->tujuan(), 'teks' => $p->teks(),
                'berkas_nama' => $p->berkas_nama, 'berkas_mime' => $p->berkas_mime,
                'berkas_base64' => $p->berkasBase64(),
            ])->values()->all()];
        });
    }

    public function hasilPesan(WhatsappTautPesan $pesan, bool $ok, ?string $messageId = null): array {
        $pesan->loadMissing('sesi.store');
        if ($ok) {
            $pesan->update(['status' => 'terkirim', 'dikirim_pada' => now(),
                'terakhir_error' => null,
                'kunci' => $messageId ? hash('sha256', 'keluar:' . $messageId) : $pesan->kunci]);
            $sambungan = SambunganToko::where('store_id', $pesan->sesi->store_id)
                ->where('channel', 'whatsapp')->first();
            if ($sambungan) {
                $sambungan->update(['terakhir_uji_pada' => now()]);
                app(SambunganService::class)->jurnal($sambungan, 'notifikasi', 'ok',
                    'Pesan terkirim ke WhatsApp perangkat tertaut.');
            }
        } elseif ($pesan->percobaan >= 3) {
            $pesan->update(['status' => 'gagal',
                'terakhir_error' => 'WhatsApp menolak pesan sesudah tiga percobaan.']);
        } else {
            $pesan->update(['status' => 'antre',
                'terakhir_error' => 'Pengiriman gagal sementara, akan dicoba lagi.']);
        }
        return ['ok' => true, 'status' => $pesan->fresh()->status];
    }

    public function pesanMasuk(WhatsappTautSesi $sesi, array $data): array {
        $sesi->update(['worker_terakhir_pada' => now()]);
        if (! $sesi->diinginkan || $sesi->status !== 'terhubung') {
            return ['ok' => true, 'diabaikan' => true];
        }
        $remote = $this->normalJid((string) ($data['remote_jid'] ?? ''));
        $pengirim = $this->normalJid((string) ($data['pengirim_jid'] ?? $remote ?? ''));
        $teks = trim((string) ($data['teks'] ?? ''));
        $messageId = trim((string) ($data['message_id'] ?? ''));
        $dariSendiri = (bool) ($data['dari_sendiri'] ?? false);
        if (! $remote || ! $pengirim || $teks === '' || $messageId === ''
            || str_ends_with($remote, '@g.us') || str_ends_with($remote, '@broadcast')
            || str_ends_with($remote, '@newsletter')) {
            return ['ok' => true, 'diabaikan' => true];
        }
        if ($dariSendiri && str_starts_with($teks, "Nara LapakPilot\n")) {
            return ['ok' => true, 'diabaikan' => true];
        }
        $jidTumbal = $sesi->jidTumbal();
        $jidPemilik = $sesi->jidPemilik();
        $chatSendiri = $dariSendiri && $pengirim === $jidTumbal
            && ($remote === $jidTumbal || str_ends_with($remote, '@lid'));
        $pemilik = $jidPemilik && ! $dariSendiri
            && ($remote === $jidPemilik || $pengirim === $jidPemilik);
        $hubung = preg_match('/^\/hubung\s+([A-Za-z0-9]{4}-[A-Za-z0-9]{4})$/i', $teks, $mHubung) === 1;
        // Pesan orang asing ke nomor tumbal tidak dicatat sama sekali.
        // Tanpa ini spam pembeli atau orang iseng memenuhi tabel pesan
        // dan antrean balasan walau command-nya selalu diabaikan.
        if (! $hubung && ! $chatSendiri && ! $pemilik) {
            return ['ok' => true, 'diabaikan' => true];
        }
        $sahKode = $hubung && $sesi->kode_pemilik_hash
            && $sesi->kode_kedaluwarsa_at?->isFuture()
            && hash_equals($sesi->kode_pemilik_hash, hash('sha256', strtoupper($mHubung[1])));
        if ($hubung && ! $sahKode) {
            $kunciGagal = 'wa_taut_hubung_gagal:' . $sesi->id . ':' . hash('sha256', $pengirim);
            Cache::add($kunciGagal, 0, now()->addMinutes(10));
            if ((int) Cache::increment($kunciGagal) > 5) {
                return ['ok' => true, 'diabaikan' => true];
            }
        }
        $kunci = hash('sha256', 'masuk:' . $sesi->id . ':' . $messageId);
        if (WhatsappTautPesan::where('kunci', $kunci)->exists()
            || WhatsappTautPesan::where('kunci', hash('sha256', 'keluar:' . $messageId))->exists()) {
            return ['ok' => true, 'duplikat' => true];
        }
        WhatsappTautPesan::create(['sesi_id' => $sesi->id, 'arah' => 'masuk',
            'kunci' => $kunci, 'status' => 'selesai']);

        $sambungan = SambunganToko::with('store')->where('store_id', $sesi->store_id)
            ->where('channel', 'whatsapp')->first();
        if (! $sambungan) return ['ok' => true, 'diabaikan' => true];
        $store = $sambungan->store;

        if ($hubung) {
            if (\App\Support\BatasanNara::penolakan($store, 'sambungan')) {
                $this->antre($sambungan, 'Pemasangan nomor pribadi ditahan Batasan Nara pemilik.', null, $pengirim);
                return ['ok' => true];
            }
            if (! $sahKode) {
                $this->antre($sambungan, 'Kode tidak sah atau kedaluwarsa. Buat kode baru di panel WhatsApp LapakPilot.', null, $pengirim);
                return ['ok' => true];
            }
            // Klaim atomik supaya kode yang sama tidak memasangkan dua
            // nomor pada dua permintaan bersamaan.
            $diklaim = WhatsappTautSesi::where('id', $sesi->id)
                ->where('kode_pemilik_hash', $sesi->kode_pemilik_hash)
                ->where('kode_kedaluwarsa_at', '>', now())
                ->update(['jid_pemilik_encrypted' => Crypt::encryptString($pengirim),
                    'nomor_pemilik_tersamar' => $this->tersamarDariJid($pengirim),
                    'kode_pemilik_hash' => null, 'kode_kedaluwarsa_at' => null,
                    'updated_at' => now()]);
            if (! $diklaim) return ['ok' => true, 'diabaikan' => true];
            $sesi->refresh();
            app(SambunganService::class)->jurnal($sambungan, 'whatsapp_taut_pemilik', 'ok',
                'Nomor pribadi pemilik ' . $this->tersamarDariJid($pengirim) . ' terpasang.');
            $this->antre($sambungan,
                "Nomor pribadi pemilik terhubung ke {$store->name}.\n"
                . app(PerintahPemilik::class)->bantuan($store), null, $pengirim);
            return ['ok' => true, 'terpasang' => true];
        }

        $tujuanBalas = $pemilik ? $jidPemilik : $jidTumbal;
        if ($penolakan = \App\Support\BatasanNara::penolakan($store, 'sambungan')) {
            app(SambunganService::class)->jurnal($sambungan, 'perintah_whatsapp_taut', 'ditahan',
                'Perintah WhatsApp tertaut ditahan Batasan Nara pemilik.');
            $this->antre($sambungan, $penolakan, null, $tujuanBalas);
            return ['ok' => true];
        }

        if (preg_match('/^\/(setujui|tolak)\s+(\d+)$/i', $teks, $m)) {
            $approval = Approval::where('store_id', $store->id)->find((int) $m[2]);
            if (! $approval || $approval->status !== 'pending') {
                $this->antre($sambungan, 'Antrean tidak ditemukan atau sudah diputuskan.', null, $tujuanBalas);
                return ['ok' => true];
            }
            $user = User::where('store_id', $store->id)->where('role', 'seller')->first();
            if (! $user) return ['ok' => true];
            Auth::login($user);
            try {
                if (strtolower($m[1]) === 'setujui') {
                    app(KeputusanPersetujuan::class)->setujui($approval, ['via' => 'whatsapp_taut']);
                } else {
                    app(KeputusanPersetujuan::class)->tolak($approval, ['via' => 'whatsapp_taut']);
                }
            } finally { Auth::logout(); }
            app(SambunganService::class)->jurnal($sambungan, 'keputusan_whatsapp_taut', 'ok',
                'Pemilik memutuskan antrean #' . $approval->id . ' dari WhatsApp perangkat tertaut.');
            $this->antre($sambungan, 'Keputusan tercatat: antrean #' . $approval->id . ' '
                . (strtolower($m[1]) === 'setujui' ? 'disetujui' : 'ditolak') . ' oleh pemilik.',
                null, $tujuanBalas);
            return ['ok' => true];
        }

        if (str_starts_with($teks, '/')) {
            $bagian = preg_split('/\s+/', $teks, 2);
            $perintah = strtolower(trim($bagian[0], '/'));
            $argumen = trim($bagian[1] ?? '');
        } else {
            $perintah = 'nara';
            $argumen = $teks;
        }
        if ($perintah === 'nara' && ($penolakanChat = \App\Support\BatasanNara::penolakan($store, 'chat'))) {
            $this->antre($sambungan, $penolakanChat, null, $tujuanBalas);
            return ['ok' => true];
        }
        $hasil = app(PerintahPemilik::class)->jalankan($store, $perintah, $argumen);
        app(SambunganService::class)->jurnal($sambungan, 'perintah_whatsapp_taut', 'ok',
            'Perintah diterima: /' . $perintah);
        $this->antre($sambungan, $hasil['teks'], $hasil['file'], $tujuanBalas);
        return ['ok' => true];
    }

    public function normalJid(string $jid): ?string {
        $jid = trim(strtolower($jid));
        if (preg_match('/^(\d{5,20})(?::\d+)?@s\.whatsapp\.net$/', $jid, $m)) {
            return $m[1] . '@s.whatsapp.net';
        }
        if (preg_match('/^(\d{5,30})@lid$/', $jid, $m)) return $m[1] . '@lid';
        return null;
    }

    public function tersamarDariJid(string $jid): string {
        $angka = preg_replace('/\D+/', '', explode('@', $jid)[0]);
        return strlen($angka) >= 4 ? '••••' . substr($angka, -4) : '••••';
    }
}
