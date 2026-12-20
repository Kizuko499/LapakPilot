<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NegoLanjutan extends Model {
    protected $table = 'nego_lanjutan';
    protected $fillable = ['conversation_id','user_id','store_id','product_id','harga_terakhir','status','decided_at'];
    protected $casts = ['decided_at' => 'datetime', 'harga_terakhir' => 'integer'];
    public function conversation() { return $this->belongsTo(Conversation::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function store() { return $this->belongsTo(Store::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
