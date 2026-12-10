<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
class Store extends Model {
    protected $fillable = ['name','slug','city','category','description','tone','agent_open_time','agent_close_time','is_active','shipping_local_fee','shipping_outside_fee'];
    protected $casts = ['is_active' => 'boolean'];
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
