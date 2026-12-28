<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
class PersetujuanDuaAdmin extends Model {
    protected $table = 'persetujuan_dua_admin';
    protected $guarded = [];
    protected $casts = ['diputuskan_pada' => 'datetime'];
    public static function siap(): bool { try { return Schema::hasTable('persetujuan_dua_admin'); } catch (\Throwable) { return false; } }
    public function peminta() { return $this->belongsTo(User::class, 'diminta_oleh'); }
    public function pemutus() { return $this->belongsTo(User::class, 'diputuskan_oleh'); }
}
