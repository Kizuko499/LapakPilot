<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PoinPenukaran extends Model {
    protected $table = 'poin_penukaran';
    protected $fillable = ['user_id','store_id','kupon_id','poin','kupon_kode'];
    public function store() { return $this->belongsTo(Store::class); }
    public function kupon() { return $this->belongsTo(Kupon::class); }
}
