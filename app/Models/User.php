<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'store_id', 'role', 'phone', 'city', 'address', 'preferences', 'avatar'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'admin_api_token_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function store(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** Admin platform: peran terpisah, hanya moderasi dan pantau. */
    public function adminPlatform(): bool
    {
        return $this->role === 'admin_platform';
    }

    /** Tab admin platform yang bisa diatur Pengelola Utama per admin. */
    public const TAB_ADMIN = [
        'ringkasan' => 'Ringkasan', 'moderasi' => 'Moderasi', 'toko' => 'Toko',
        'produk' => 'Produk', 'pengguna' => 'Pengguna', 'laporan' => 'Laporan',
        'sengketa' => 'Sengketa Refund', 'pengumuman' => 'Pengumuman',
        'ai' => 'AI Admin dan Raka', 'pantau' => 'Sambungan dan Error',
        'sistem' => 'Kesehatan Sistem', 'audit' => 'Audit Log', 'operasional' => 'Operasional Platform',
    ];
    /** Pengelola Utama (Head Admin): pemilik akses penuh, kelola admin dan izin. */
    public function pengelolaUtama(): bool
    {
        return $this->adminPlatform() && $this->admin_tingkat === 'head';
    }
    public function tingkatAdminLabel(): string
    {
        if ($this->adminDemoBaca()) return 'Admin Demo, hanya baca';
        return $this->pengelolaUtama() ? 'Pengelola Utama' : 'Admin';
    }
    /** Demo sementara panitia: Admin biasa semua tab, hanya baca, bukan Head. */
    public function adminDemoBaca(): bool
    {
        return $this->adminPlatform() && ! $this->pengelolaUtama()
            && (bool) ($this->admin_demo_baca ?? false);
    }
    /** Izin tab admin biasa. Pengelola Utama selalu semua tab. */
    public function izinAdmin(): array
    {
        if ($this->pengelolaUtama()) return array_keys(self::TAB_ADMIN);
        $izin = is_array($this->admin_izin) ? $this->admin_izin : ['ringkasan', 'moderasi', 'laporan', 'ai'];
        return array_values(array_intersect($izin, array_keys(self::TAB_ADMIN)));
    }
    /** Preset akses admin biasa, dipilih Pengelola Utama. */
    public const PRESET_ADMIN = [
        'moderator' => ['label' => 'Moderator', 'izin' => ['ringkasan', 'moderasi', 'laporan', 'toko', 'produk', 'pengguna']],
        'sengketa' => ['label' => 'Penangan Sengketa', 'izin' => ['ringkasan', 'sengketa', 'laporan']],
        'pantau' => ['label' => 'Pemantau Sistem', 'izin' => ['ringkasan', 'pantau', 'sistem', 'audit']],
        'lengkap' => ['label' => 'Admin Lengkap', 'izin' => ['ringkasan', 'moderasi', 'toko', 'produk', 'pengguna', 'laporan', 'sengketa', 'pengumuman', 'ai', 'pantau', 'sistem', 'audit', 'operasional']],
        'kustom' => ['label' => 'Kustom, pilih tab sendiri', 'izin' => []],
    ];
    public static function izinDariPreset(?string $preset, ?array $izinKustom): array
    {
        if ($preset && $preset !== 'kustom' && isset(self::PRESET_ADMIN[$preset])) {
            // Tanpa centang terkirim (mis. undangan), preset berlaku penuh.
            // Bila centang dikirim, yang dilepas dihormati: hasil irisan
            // preset dengan centang, tidak pernah menambah tab di luar preset.
            if ($izinKustom === null) {
                return self::PRESET_ADMIN[$preset]['izin'];
            }
            return array_values(array_intersect(self::PRESET_ADMIN[$preset]['izin'], $izinKustom));
        }
        return array_values(array_intersect($izinKustom ?? ['ringkasan', 'moderasi', 'laporan', 'ai'], array_keys(self::TAB_ADMIN)));
    }
    /** Akses sementara admin biasa sudah lewat masa. Pengelola Utama tidak kedaluwarsa. */
    public function aksesAdminKedaluwarsa(): bool
    {
        return $this->adminPlatform() && ! $this->pengelolaUtama()
            && $this->admin_akses_sampai !== null && $this->admin_akses_sampai->isPast();
    }
    public function bolehTabAdmin(string $tab): bool
    {
        return $this->adminPlatform() && in_array($tab, $this->izinAdmin(), true);
    }

    /** Email demo tidak pernah boleh menjadi admin platform. */
    public static function emailDemo(?string $email): bool
    {
        return in_array(strtolower(trim((string) $email)),
            ['pemilik@berkahsneakers.id', 'pembeli@contoh.id', 'demo-panitia@lapakpilot.my.id'], true);
    }

    /** Cabut semua sesi dan token API akun ini, kecuali sesi yang disebut. */
    public function cabutSesiDanToken(?string $kecualiSesiId = null, bool $cabutToken = true): int
    {
        $jumlah = 0;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                $q = \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $this->id);
                if ($kecualiSesiId) $q->where('id', '!=', $kecualiSesiId);
                $jumlah = $q->delete();
            }
        } catch (\Throwable) {}
        $isi = ['remember_token' => \Illuminate\Support\Str::random(60)];
        if ($cabutToken) {
            $isi['admin_api_token_hash'] = null;
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'admin_api_token_kedaluwarsa_pada')) {
                $isi['admin_api_token_kedaluwarsa_pada'] = null;
            }
        }
        $this->forceFill($isi)->saveQuietly();
        return $jumlah;
    }

    /** Konsumsi counter TOTP atomik: hanya satu request yang menang. */
    public function konsumsiCounterTotp(int $counter): bool
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('users', 'admin_totp_counter_terakhir')) return true;
        $menang = static::whereKey($this->id)
            ->where(fn ($q) => $q->whereNull('admin_totp_counter_terakhir')
                ->orWhere('admin_totp_counter_terakhir', '<', $counter))
            ->update(['admin_totp_counter_terakhir' => $counter]);
        if ($menang === 1) $this->admin_totp_counter_terakhir = $counter;
        return $menang === 1;
    }

    /** Akun dibatasi admin platform, misalnya karena laporan terbukti. */
    public function dibatasi(): bool
    {
        return $this->dibatasi_pada !== null;
    }

    /** Akun konsol (pemilik atau staf) tidak pernah bertindak sebagai pembeli. */
    public function akunPenjual(): bool
    {
        return in_array($this->role, ['seller', 'staff'], true);
    }

    /** Pemilik toko: akun penjual yang memiliki toko. Staf bukan pemilik. */
    public function penjual(): bool
    {
        return $this->role === 'seller' && $this->store_id !== null;
    }

    /** Keanggotaan staf yang masih hidup untuk toko akun ini, bila ada. */
    public function keanggotaanStaf(): ?IzinStafToko
    {
        if ($this->role !== 'staff' || $this->store_id === null || ! IzinStafToko::siap()) {
            return null;
        }
        if (isset($this->relations['keanggotaanStafCache'])) {
            return $this->relations['keanggotaanStafCache'];
        }
        $baris = IzinStafToko::where('store_id', $this->store_id)
            ->where('user_id', $this->id)->where('aktif', true)
            ->whereNull('dicabut_pada')->first();
        $this->setRelation('keanggotaanStafCache', $baris);
        return $baris;
    }

    public function staf(): bool
    {
        return $this->keanggotaanStaf() !== null;
    }

    /** Boleh masuk konsol: pemilik toko, atau staf dengan akses yang masih hidup. */
    public function bisaKonsol(): bool
    {
        return $this->penjual() || $this->staf();
    }

    /** Admin eksplisit: pemilik, atau staf berperan Admin. */
    public function adminToko(): bool
    {
        return $this->penjual() || (bool) $this->keanggotaanStaf()?->admin();
    }

    /** Label peran untuk audit dan tampilan, bahasa manusia. */
    public function peranKonsolLabel(): string
    {
        if ($this->penjual()) {
            return 'Pemilik toko';
        }
        $staf = $this->keanggotaanStaf();
        return $staf ? 'Staf ' . $staf->peranLabel() : 'Pengguna';
    }

    /** Nama lama, dipertahankan agar pemanggil lama tidak rusak. */
    public function pemilik(): bool
    {
        return $this->penjual();
    }

    /** Benar hanya bila akun penjual ini mengelola toko tersebut. */
    public function pemilikToko(Store|int|null $store): bool
    {
        $storeId = $store instanceof Store ? $store->id : $store;

        return $this->penjual() && $storeId !== null && (int) $this->store_id === (int) $storeId;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'preferences' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'dibatasi_pada' => 'datetime',
            'admin_izin' => 'array',
            'admin_demo_baca' => 'boolean',
            'admin_akses_sampai' => 'datetime',
            'admin_api_token_dibuat_pada' => 'datetime',
            'admin_api_token_kedaluwarsa_pada' => 'datetime',
            'admin_api_token_terakhir_dipakai_pada' => 'datetime',
        ];
    }
}
