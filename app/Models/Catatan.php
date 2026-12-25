<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Catatan extends Model {
    use SoftDeletes;
    protected $fillable = ['store_id','folder_id','judul','isi_html','isi_teks','presentasi_tema','pin','is_template','sumber_jenis','sumber_id','urutan','pengingat_at','pengingat_ulang','tugas'];
    protected $casts = ['pin'=>'boolean','is_template'=>'boolean','pengingat_at'=>'datetime','tugas'=>'array'];
    public function folder() { return $this->belongsTo(CatatanFolder::class, 'folder_id'); }
    public function labels() { return $this->belongsToMany(CatatanLabel::class, 'catatan_catatan_label', 'catatan_id', 'catatan_label_id'); }
    public function lampirans() { return $this->hasMany(CatatanLampiran::class)->orderBy('urutan')->orderBy('id'); }
    public function versis() { return $this->hasMany(CatatanVersi::class)->latest('id'); }
    public function tautans() { return $this->hasMany(CatatanTautan::class)->latest('id'); }
    public function shares() { return $this->hasMany(CatatanShare::class)->latest('id'); }
    public function cuplikan(int $n = 140): string { return mb_substr(trim(preg_replace('/\s+/', ' ', (string) $this->isi_teks)), 0, $n); }
}
