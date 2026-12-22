<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CatatanLabel extends Model {
    protected $fillable = ['store_id','nama','warna'];
    public function catatans() { return $this->belongsToMany(Catatan::class, 'catatan_catatan_label', 'catatan_label_id', 'catatan_id'); }
}
