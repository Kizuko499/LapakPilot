<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NegoLanjutan extends Model {
    protected $table = 'nego_lanjutan';
    protected $fillable = ['conversation_id', 'user_id', 'store_id', 'product_id', 'harga_terakhir', 'status', 'decided_at',
        'tawaran_pembeli', 'qty', 'ronde_saat_pengajuan', 'maks_ronde', 'batas_keputusan_at', 'berlaku_sampai_at',
        'keputusan_message_id', 'counter_harga', 'counter_jenis', 'counter_kupon_id', 'counter_diskon_kupon',
        'keputusan_via', 'auto_rule_id', 'alasan_keputusan', 'catatan_internal', 'rekomendasi', 'rekomendasi_alasan',
        'pesanan_diselamatkan_id', 'omzet_diselamatkan', 'reminded_at', 'reminder_count', 'escalated_at'];
    protected $casts = ['decided_at' => 'datetime', 'harga_terakhir' => 'integer', 'tawaran_pembeli' => 'integer',
        'counter_harga' => 'integer', 'batas_keputusan_at' => 'datetime', 'berlaku_sampai_at' => 'datetime',
        'reminded_at' => 'datetime', 'escalated_at' => 'datetime'];
    public function conversation() { return $this->belongsTo(Conversation::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function store() { return $this->belongsTo(Store::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function counterKupon() { return $this->belongsTo(Kupon::class, 'counter_kupon_id'); }
    public function autoRule() { return $this->belongsTo(NegoLanjutanAutoRule::class, 'auto_rule_id'); }
    public function pesananDiselamatkan() { return $this->belongsTo(Order::class, 'pesanan_diselamatkan_id'); }
}
