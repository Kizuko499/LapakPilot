<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ReviewTemplate extends Model {
    protected $fillable = ['store_id', 'judul', 'isi'];
    public function store() { return $this->belongsTo(Store::class); }
}
