<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NaraMemori extends Model {
    protected $table = 'nara_memori';
    protected $fillable = ['store_id', 'isi'];
}
