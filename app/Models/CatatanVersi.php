<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CatatanVersi extends Model {
    protected $fillable = ['catatan_id','judul','isi_html'];
    public function catatan() { return $this->belongsTo(Catatan::class); }
}
