<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CatatanLampiran extends Model {
    protected $fillable = ['catatan_id','store_id','path','nama','mime','ukuran','jenis','keterangan','lebar_persen','urutan'];
    public function catatan() { return $this->belongsTo(Catatan::class); }
    public function url(): string { return '/catatan/lampiran/' . $this->id . '/berkas'; }
}
