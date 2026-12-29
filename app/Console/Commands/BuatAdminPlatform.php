<?php
namespace App\Console\Commands;

use App\Models\AuditAdminPlatform;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Buat atau perbarui akun admin platform.
 * Lokal: php artisan admin-platform:buat, kata sandi ditanya tersembunyi.
 * Server: --dari-env membaca ADMIN_PLATFORM_EMAIL dan
 * ADMIN_PLATFORM_PASSWORD dari env dashboard hosting, lalu kata sandi
 * hanya disimpan sebagai hash. Hapus env kata sandi sesudah berhasil.
 */
class BuatAdminPlatform extends Command
{
    protected $signature = 'admin-platform:buat {--dari-env : Baca email dan kata sandi dari env server} {--reset-2fa : Kosongkan verifikasi dua langkah admin ini}';
    protected $description = 'Buat akun admin platform LapakPilot yang terpisah dari penjual dan pembeli';

    public function handle(): int
    {
        if ($this->option('dari-env')) {
            $email = strtolower(trim((string) config('app.admin_platform_email', '')));
            $sandi = (string) config('app.admin_platform_password', '');
            $nama = trim((string) config('app.admin_platform_nama', '')) ?: 'Admin LapakPilot';
            if ($email === '' || $sandi === '') {
                $this->info('ADMIN_PLATFORM_EMAIL atau ADMIN_PLATFORM_PASSWORD kosong, admin platform dilewati.');
                return self::SUCCESS;
            }
            if (strlen($sandi) < 12) {
                $this->error('ADMIN_PLATFORM_PASSWORD minimal 12 karakter. Admin tidak dibuat.');
                return self::FAILURE;
            }
            if (User::where('email', $email)->exists()) {
                $this->info('Akun admin dari env sudah ada, bootstrap dilewati tanpa menimpa akses atau kata sandi.');
                return self::SUCCESS;
            }
            if (User::emailDemo($email)) {
                $this->error('Email demo tidak bisa menjadi admin platform.');
                return self::FAILURE;
            }
            return $this->simpan($email, $nama, $sandi);
        }

        $email = strtolower(trim((string) $this->ask('Email admin platform')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email tidak valid.');
            return self::FAILURE;
        }
        $nama = trim((string) $this->ask('Nama admin', 'Admin LapakPilot'));
        $sandi = (string) $this->secret('Kata sandi admin, minimal 12 karakter');
        if (strlen($sandi) < 12) {
            $this->error('Kata sandi minimal 12 karakter. Admin tidak dibuat.');
            return self::FAILURE;
        }
        $ulang = (string) $this->secret('Ulangi kata sandi');
        if (! hash_equals($sandi, $ulang)) {
            $this->error('Kata sandi tidak sama. Admin tidak dibuat.');
            return self::FAILURE;
        }
        return $this->simpan($email, $nama, $sandi);
    }

    private function simpan(string $email, string $nama, string $sandi): int
    {
        if (User::emailDemo($email)) {
            $this->error('Email demo tidak bisa menjadi admin platform.');
            return self::FAILURE;
        }
        $user = User::where('email', $email)->first();
        if ($user && $user->store_id !== null) {
            $this->error('Email itu milik akun toko. Pakai email terpisah untuk admin platform.');
            return self::FAILURE;
        }
        if (! $user) {
            $user = new User();
            $user->email = $email;
        }
        $user->name = $nama;
        $user->role = 'admin_platform';
        $user->admin_tingkat = 'head';
        $user->admin_izin = null;
        $user->store_id = null;
        $user->password = Hash::make($sandi);
        $user->dibatasi_pada = null;
        $user->alasan_dibatasi = null;
        if ($this->option('reset-2fa')) {
            $user->two_factor_secret = null;
            $user->two_factor_recovery_codes = null;
            $user->two_factor_confirmed_at = null;
        }
        $user->save();
        AuditAdminPlatform::catat($user, 'Akun admin platform dibuat atau diperbarui lewat server', 'pengguna', $user->id);
        $this->info('Admin platform siap: ' . $email . '. Masuk di /admin/masuk, lalu atur verifikasi dua langkah.');
        return self::SUCCESS;
    }
}
