<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Order extends Model {
    protected $fillable = ['store_id','user_id','conversation_id','product_id','buyer_name','qty','final_price','source','status','kupon_kode','diskon_kupon','deal_expires_at','deal_checkout_at','payment_method'];
    protected $casts = ['deal_expires_at' => 'datetime', 'deal_checkout_at' => 'datetime'];
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
