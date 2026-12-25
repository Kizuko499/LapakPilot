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
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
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
        ];
    }
}
