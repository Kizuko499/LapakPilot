<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
class Store extends Model {
    protected $fillable = ['name','slug','city','category','description','tone','agent_open_time','agent_close_time','is_active','shipping_local_fee','shipping_outside_fee','ulasan_target_jam'];
    protected $casts = ['is_active' => 'boolean', 'ulasan_target_jam' => 'integer'];
    /** Jam kerja agen dalam WIB. Jam buka sama dengan jam tutup berarti aktif 24 jam; tutup lebih awal dari buka berarti melewati tengah malam. */
    public function agenAktif(?Carbon $waktu = null): bool {
        $jam = ($waktu ?? now('Asia/Jakarta'))->copy()->setTimezone('Asia/Jakarta')->format('H:i');
        $buka = substr((string) ($this->agent_open_time ?: '07:00'), 0, 5);
        $tutup = substr((string) ($this->agent_close_time ?: '23:00'), 0, 5);
        if ($buka === $tutup) return true;
        return $buka < $tutup
            ? ($jam >= $buka && $jam < $tutup)
            : ($jam >= $buka || $jam < $tutup);
    }
    public function jamKerjaLabel(): string {
        $buka = substr((string) ($this->agent_open_time ?: '07:00'), 0, 5);
        $tutup = substr((string) ($this->agent_close_time ?: '23:00'), 0, 5);
        return $buka === $tutup ? '24 jam' : $buka . ' sampai ' . $tutup . ' WIB';
    }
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
