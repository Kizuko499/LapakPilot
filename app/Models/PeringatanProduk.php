<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PeringatanProduk extends Model {
    protected $table = 'peringatan_produk';
    protected $fillable = ['user_id','product_id','jenis','harga_awal','stok_awal','aktif',
        'harga_target','persen_target','berlaku_sampai','terakhir_dicek_pada',
        'harga_terakhir_dicek','sumber_terakhir','kupon_id','deal_order_id',
        'notifikasi_pada','email_pada','kabari_aplikasi','kabari_email','sekali_saja'];
    protected $casts = ['aktif'=>'boolean','stok_awal'=>'integer','harga_awal'=>'integer',
        'harga_target'=>'integer','persen_target'=>'integer','harga_terakhir_dicek'=>'integer',
        'berlaku_sampai'=>'datetime','terakhir_dicek_pada'=>'datetime',
        'notifikasi_pada'=>'datetime','email_pada'=>'datetime',
        'kabari_aplikasi'=>'boolean','kabari_email'=>'boolean','sekali_saja'=>'boolean'];
    public function product(){return $this->belongsTo(Product::class);}
    public function user(){return $this->belongsTo(User::class);}
    public function kupon(){return $this->belongsTo(Kupon::class);}
    public function deal(){return $this->belongsTo(Order::class, 'deal_order_id');}
    public function pantauHargaAktif(): bool {
        return $this->jenis === 'harga' && $this->aktif
            && (! $this->berlaku_sampai || $this->berlaku_sampai->isFuture());
    }
}
