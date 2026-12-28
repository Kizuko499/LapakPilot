<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
class Store extends Model {
    protected $fillable = ['name','slug','city','category','description','tone','agent_open_time','agent_close_time','is_active','shipping_local_fee','shipping_outside_fee','ulasan_target_jam','contact_phone','address','qris_image_path','qris_receiver_name','qris_enabled','shipping_mode','province','shipping_free_threshold','shipping_couriers','avatar','dibekukan_pada','alasan_beku','terverifikasi_pada','catatan_verifikasi'];
    protected $casts = ['dibekukan_pada' => 'datetime', 'terverifikasi_pada' => 'datetime', 'is_active' => 'boolean', 'ulasan_target_jam' => 'integer', 'qris_enabled' => 'boolean', 'shipping_free_threshold' => 'integer', 'shipping_couriers' => 'array'];
    protected static function booted(): void {
        static::creating(function (Store $store): void {
            if (! \App\Support\AvatarPreset::idPenjualResmi($store->avatar)) {
                $store->avatar = 'preset:' . \App\Support\AvatarPreset::penjualAcakId();
            }
        });
    }
    /**
     * Jam kerja Nara satu sumber dari Pengaturan Nara. Kolom jam toko hanya
     * cermin tersinkron, jadi toko lama yang belum memilih tetap 24 jam dan
     * pilihan eksplisit pemilik tidak berubah oleh nilai cermin lama.
     */
    public function agenAktif(?Carbon $waktu = null): bool {
        $setelan = \App\Support\BatasanNara::dariToko($this);
        return $setelan['aktif']
            && \App\Support\BatasanNara::dalamJam($setelan, $waktu);
    }
    public function jamKerjaLabel(): string {
        $label = \App\Support\BatasanNara::labelJam(\App\Support\BatasanNara::dariToko($this));
        return $label === 'Selalu aktif 24 jam' ? '24 jam' : $label;
    }
    /** Pemilik toko adalah sumber avatar profil toko, bukan staf. */
    public function pemilik(): HasOne { return $this->hasOne(User::class, 'store_id')->where('role', 'seller')->select(['id', 'store_id', 'name', 'avatar', 'role']); }
    public function zonaOngkir(): HasMany { return $this->hasMany(ZonaOngkir::class)->orderBy('urutan')->orderBy('id'); }
    public function products(): HasMany { return $this->hasMany(Product::class); }
    public function suppliers(): HasMany { return $this->hasMany(Supplier::class); }
    public function purchaseOrders(): HasMany { return $this->hasMany(PurchaseOrder::class); }
    public function guardrail(): HasOne { return $this->hasOne(Guardrail::class); }
    public function conversations(): HasMany { return $this->hasMany(Conversation::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function weeklyDigests(): HasMany { return $this->hasMany(WeeklyDigest::class); }
    public function approvals(): HasMany { return $this->hasMany(Approval::class); }
    public function agentLogs(): HasMany { return $this->hasMany(AgentLog::class); }
    public function dailyRecaps(): HasMany { return $this->hasMany(DailyRecap::class); }
}
