<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
class PantauAdmin extends Model {
    protected $table = 'pantau_admin';
    protected $guarded = [];
    public static function siap(): bool { try { return Schema::hasTable('pantau_admin'); } catch (\Throwable) { return false; } }
}
