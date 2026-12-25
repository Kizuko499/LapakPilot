<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** Usulan aksi Nara yang diterbitkan server, sekali pakai, kedaluwarsa 30 menit. */
class NaraUsulanAksi extends Model {
    protected $table = 'nara_usulan_aksi';
    protected $fillable = ['store_id', 'user_id', 'jenis', 'payload', 'payload_hash',
        'token_hash', 'kedaluwarsa_at', 'dipakai_at'];
    protected $casts = ['payload' => 'array', 'kedaluwarsa_at' => 'datetime', 'dipakai_at' => 'datetime'];
    // Hash token dan payload tidak pernah ikut serialisasi ke klien.
    protected $hidden = ['payload', 'payload_hash', 'token_hash'];
}
