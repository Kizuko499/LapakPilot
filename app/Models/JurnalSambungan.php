<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class JurnalSambungan extends Model {
    protected $table = 'jurnal_sambungan';
    protected $fillable = ['store_id','sambungan_id','channel','aksi','status','pesan','context'];
    protected $casts = ['context' => 'array'];
    public function store() { return $this->belongsTo(Store::class); }
    public function sambungan() { return $this->belongsTo(SambunganToko::class, 'sambungan_id'); }
}
