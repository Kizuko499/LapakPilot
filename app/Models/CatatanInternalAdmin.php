<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
class CatatanInternalAdmin extends Model {
    protected $table = 'catatan_internal_admin';
    protected $guarded = [];
    public static function siap(): bool { try { return Schema::hasTable('catatan_internal_admin'); } catch (\Throwable) { return false; } }
    public function admin() { return $this->belongsTo(User::class, 'admin_id'); }
}
