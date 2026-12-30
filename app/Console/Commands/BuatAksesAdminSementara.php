<?php
namespace App\Console\Commands;

use App\Models\AuditAdminPlatform;
use App\Models\UndanganAdmin;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Buat akses admin sementara dari hash di env server, tanpa nilai asli
 * pernah masuk kode, zip, GitHub, atau log.
 *
 * Env yang dibaca, lalu wajib dihapus sesudah deploy berhasil:
 * ADMIN_SEMENTARA_HEAD_HASH, ADMIN_SEMENTARA_HEAD_SAMPAI,
 * ADMIN_SEMENTARA_PANITIA_HASH, ADMIN_SEMENTARA_PANITIA_SAMPAI,
 * ADMIN_SEMENTARA_DEMO_EMAIL, ADMIN_SEMENTARA_DEMO_HASH_SANDI,
 * ADMIN_SEMENTARA_DEMO_SAMPAI.
 *
 * Kode Head hanya untuk pemilik. Kode panitia dan akun demo adalah
 * Admin biasa semua tab hanya baca, tidak pernah Pengelola Utama.
 */
class BuatAksesAdminSementara extends Command
{
    protected $signature = 'admin-akses-sementara:buat';
    protected $description = 'Buat kode undangan dan demo admin sementara dari hash env server';

    public function handle(): int
    {
        $headHash = strtolower(trim((string) getenv('ADMIN_SEMENTARA_HEAD_HASH')));
        $panitiaHash = strtolower(trim((string) getenv('ADMIN_SEMENTARA_PANITIA_HASH')));
        $demoEmail = strtolower(trim((string) getenv('ADMIN_SEMENTARA_DEMO_EMAIL')));
        $demoHashSandi = trim((string) getenv('ADMIN_SEMENTARA_DEMO_HASH_SANDI'));
        if ($headHash === '' && $panitiaHash === '' && $demoEmail === '') {
            $this->info('Akses admin sementara dilewati, env hash kosong.');
            return self::SUCCESS;
        }
        if (! Schema::hasTable('undangan_admin') || ! Schema::hasColumn('users', 'admin_demo_baca')) {
            $this->error('Skema admin demo baca belum siap.');
            return self::FAILURE;
        }
        foreach ([$headHash, $panitiaHash] as $hash) {
            if ($hash !== '' && ! preg_match('/^[a-f0-9]{64}$/', $hash)) {
                $this->error('Hash kode undangan tidak valid.');
                return self::FAILURE;
            }
        }
        $headSampai = $this->waktu('ADMIN_SEMENTARA_HEAD_SAMPAI');
        $panitiaSampai = $this->waktu('ADMIN_SEMENTARA_PANITIA_SAMPAI');
        $demoSampai = $this->waktu('ADMIN_SEMENTARA_DEMO_SAMPAI');
        if (($headHash !== '' && ! $headSampai) || ($panitiaHash !== '' && ! $panitiaSampai)
            || ($demoEmail !== '' && (! $demoSampai || $demoHashSandi === ''))) {
            $this->error('Masa berlaku atau hash sandi demo belum lengkap.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($headHash, $headSampai, $panitiaHash, $panitiaSampai, $demoEmail, $demoHashSandi, $demoSampai) {
            if ($headHash !== '') {
                // Kode Head lama yang belum dipakai dicabut, hanya satu hidup.
                UndanganAdmin::where('tingkat', 'head')->whereNull('dipakai_pada')
                    ->whereNull('dicabut_pada')->where('kode_hash', '!=', $headHash)
                    ->update(['dicabut_pada' => now()]);
                UndanganAdmin::updateOrCreate(['kode_hash' => $headHash], [
                    'cara' => 'kode', 'email' => null, 'tingkat' => 'head',
                    'preset' => null, 'izin' => null, 'demo_baca' => false,
                    'berlaku_sampai' => $headSampai, 'akses_sampai' => null,
                    'dipakai_pada' => null, 'dicabut_pada' => null,
                ]);
            }
            if ($panitiaHash !== '') {
                UndanganAdmin::where('demo_baca', true)->whereNull('dipakai_pada')
                    ->whereNull('dicabut_pada')->where('kode_hash', '!=', $panitiaHash)
                    ->update(['dicabut_pada' => now()]);
                UndanganAdmin::updateOrCreate(['kode_hash' => $panitiaHash], [
                    'cara' => 'kode', 'email' => null, 'tingkat' => 'admin',
                    'preset' => 'lengkap', 'izin' => array_keys(User::TAB_ADMIN),
                    'demo_baca' => true,
                    'berlaku_sampai' => $panitiaSampai, 'akses_sampai' => $panitiaSampai,
                    'dipakai_pada' => null, 'dicabut_pada' => null,
                ]);
            }
            if ($demoEmail !== '') {
                $demo = User::firstOrNew(['email' => $demoEmail]);
                $demo->forceFill([
                    'name' => 'Demo Panitia', 'role' => 'admin_platform',
                    'admin_tingkat' => 'admin',
                    'admin_izin' => array_keys(User::TAB_ADMIN),
                    'admin_demo_baca' => true,
                    'admin_akses_sampai' => $demoSampai,
                    'store_id' => null, 'password' => $demoHashSandi,
                    'dibatasi_pada' => null, 'alasan_dibatasi' => null,
                    'two_factor_secret' => null,
                    'two_factor_recovery_codes' => null,
                    'two_factor_confirmed_at' => null,
                    'admin_api_token_hash' => null,
                ])->save();
                AuditAdminPlatform::catat($demo, 'Akun demo administrator hanya baca disiapkan untuk panitia',
                    'pengguna', $demo->id, 'Berlaku sampai ' . $demoSampai->format('d M Y H:i'));
            }
        });

        $this->info('AKSES_ADMIN_SEMENTARA_SIAP head=' . ($headHash !== '' ? '1' : '0')
            . ' panitia=' . ($panitiaHash !== '' ? '1' : '0')
            . ' demo=' . ($demoEmail !== '' ? '1' : '0'));
        return self::SUCCESS;
    }

    private function waktu(string $nama): ?Carbon
    {
        $nilai = trim((string) getenv($nama));
        if ($nilai === '') return null;
        try {
            return Carbon::parse($nilai, 'Asia/Jakarta')->setTimezone(config('app.timezone', 'Asia/Jakarta'));
        } catch (\Throwable) {
            return null;
        }
    }
}
