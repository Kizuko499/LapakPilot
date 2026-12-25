<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Order extends Model {
    protected $fillable = ['store_id','user_id','conversation_id','product_id','buyer_name','qty','final_price','source','status','kupon_kode','diskon_kupon','kupon_id','deal_expires_at','deal_checkout_at','payment_method','seller_note','shipping_address','status_diubah_pada','shipping_fee','payment_unique_code','payment_total','payment_status','payment_proof_path','payment_proof_uploaded_at','payment_verified_at','payment_rejection_reason','courier','tracking_number','shipped_at','shipping_weight_gram','shipping_zone','shipping_detail'];
    protected $casts = ['deal_expires_at' => 'datetime', 'deal_checkout_at' => 'datetime', 'status_diubah_pada' => 'datetime', 'payment_proof_uploaded_at' => 'datetime', 'payment_verified_at' => 'datetime', 'shipped_at' => 'datetime', 'shipping_fee' => 'integer', 'payment_total' => 'integer', 'payment_unique_code' => 'integer', 'shipping_weight_gram' => 'integer', 'shipping_detail' => 'array'];
    protected static function booted(): void {
        static::creating(function (Order $order) {
            $order->status_diubah_pada ??= $order->created_at ?? now();
        });
        static::updating(function (Order $order) {
            // Umur macet dihitung dari perubahan status terakhir. Edit catatan
            // internal atau alamat tidak boleh meresetnya.
            if ($order->isDirty('status') && ! $order->isDirty('status_diubah_pada')) {
                $order->status_diubah_pada = now();
            }
        });
    }
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function pengajuanRefund(): HasMany { return $this->hasMany(PengajuanRefund::class)->latest('id'); }
    public function peristiwaPengiriman(): HasMany { return $this->hasMany(PeristiwaPengiriman::class)->latest('id'); }
}
