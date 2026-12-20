<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TokoDiikuti extends Model {
    protected $table = 'toko_diikuti';
    protected $fillable = ['user_id', 'store_id'];
    public function store() { return $this->belongsTo(Store::class); }
    public function user() { return $this->belongsTo(User::class); }
}
