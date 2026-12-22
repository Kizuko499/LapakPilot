<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CatatanFolder extends Model {
    protected $fillable = ['store_id','nama','urutan'];
    public function catatans() { return $this->hasMany(Catatan::class, 'folder_id'); }
}
