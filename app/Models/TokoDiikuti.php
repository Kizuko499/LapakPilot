<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
class TokoDiikuti extends Model {
    protected $table = 'toko_diikuti';
    protected $fillable = ['user_id', 'store_id'];
    public function store() { return $this->belongsTo(Store::class); }
    public function user() { return $this->belongsTo(User::class); }

    /** Pengikut sah: akun penjual tidak pernah dihitung sebagai pengikut toko mana pun. */
    public function scopePengikutSah(Builder $query): Builder
    {
        return $query->whereDoesntHave('user', function (Builder $user) {
            $user->where('role', 'seller');
        });
    }
}
