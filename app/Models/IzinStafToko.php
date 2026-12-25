<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

/**
 * Keanggotaan staf satu toko: peran, izin per menu, dan undangan sekali pakai.
 *
 * Akses konsol hanya lahir sesudah undangan diterima akun staf sendiri
 * (user_id terisi, aktif, belum dicabut). Token undangan tidak pernah
 * disimpan mentah, hanya hash sha256, dan kedaluwarsa 7 hari.
 */
class IzinStafToko extends Model
{
    protected $table = 'izin_staf_toko';

    protected $fillable = ['store_id', 'user_id', 'email', 'peran', 'izin', 'aktif',
        'token_hash', 'token_kedaluwarsa_at', 'diundang_oleh', 'diterima_pada', 'dicabut_pada'];

    protected $hidden = ['token_hash'];

    protected $casts = ['izin' => 'array', 'aktif' => 'boolean',
        'token_kedaluwarsa_at' => 'datetime', 'diterima_pada' => 'datetime', 'dicabut_pada' => 'datetime'];

    public const PERAN = [
        'admin' => 'Admin',
        'kasir' => 'Kasir dan Pesanan',
        'katalog' => 'Katalog',
        'chat' => 'Chat',
        'lihat' => 'Lihat saja',
    ];

    /** Peran lama fondasi awal dipetakan ke peran baru. */
    public const PERAN_LAMA = ['gudang' => 'katalog'];

    public const IZIN = [
        'pesanan' => 'Pesanan',
        'katalog' => 'Katalog dan stok',
        'kupon' => 'Kupon promo',
        'catatan' => 'Catatan',
        'kotak' => 'Kotak masuk dan chat',
        'persetujuan' => 'Antrean persetujuan',
        'ulasan' => 'Ulasan pembeli',
        'rekap' => 'Rekap dan optimasi',
        'sambungan' => 'Sambungan',
        'pengaturan' => 'Pengaturan Nara dan pagar',
    ];

    /** Izin bawaan per peran, dipakai bila pemilik tidak mencentang sendiri. */
    public static function izinBawaan(string $peran): array
    {
        return match (self::peranNormal($peran)) {
            'admin' => array_keys(self::IZIN),
            'katalog' => ['katalog', 'kupon', 'catatan'],
            'chat' => ['kotak', 'catatan'],
            'lihat' => ['pesanan', 'katalog', 'kupon', 'catatan', 'kotak', 'persetujuan', 'ulasan', 'rekap'],
            default => ['pesanan', 'kotak', 'persetujuan', 'ulasan'],
        };
    }

    public static function peranNormal(?string $peran): string
    {
        $peran = strtolower(trim((string) $peran));
        $peran = self::PERAN_LAMA[$peran] ?? $peran;
        return array_key_exists($peran, self::PERAN) ? $peran : 'kasir';
    }

    public function peranLabel(): string
    {
        return self::PERAN[self::peranNormal($this->peran)] ?? 'Staf';
    }

    /** Daftar izin efektif: alias lama nego menjadi kotak, nilai asing dibuang. */
    public function izinEfektif(): array
    {
        if (self::peranNormal($this->peran) === 'admin') {
            return array_keys(self::IZIN);
        }
        $izin = is_array($this->izin) && $this->izin !== [] ? $this->izin : self::izinBawaan($this->peran);
        $izin = array_map(fn ($i) => $i === 'nego' ? 'kotak' : $i, $izin);
        return array_values(array_intersect(array_unique($izin), array_keys(self::IZIN)));
    }

    public function boleh(string $izin): bool
    {
        return in_array($izin, $this->izinEfektif(), true);
    }

    public function hanyaLihat(): bool
    {
        return self::peranNormal($this->peran) === 'lihat';
    }

    public function admin(): bool
    {
        return self::peranNormal($this->peran) === 'admin';
    }

    /** Keanggotaan yang benar-benar memberi akses konsol saat ini. */
    public function aksesHidup(): bool
    {
        return (bool) $this->aktif && $this->user_id !== null && $this->dicabut_pada === null;
    }

    public function statusLabel(): string
    {
        if (! $this->aktif || $this->dicabut_pada !== null) {
            return 'Akses dicabut';
        }
        if ($this->user_id !== null && $this->diterima_pada !== null) {
            return 'Aktif';
        }
        if ($this->token_hash && $this->token_kedaluwarsa_at && $this->token_kedaluwarsa_at->isFuture()) {
            return 'Menunggu diterima, berlaku sampai ' . $this->token_kedaluwarsa_at->translatedFormat('d M Y H.i') . ' WIB';
        }
        if ($this->token_hash) {
            return 'Undangan kedaluwarsa, kirim ulang untuk tautan baru';
        }
        return 'Belum diundang, kirim undangan untuk memberi akses';
    }

    public static function siap(): bool
    {
        return Schema::hasTable('izin_staf_toko') && Schema::hasColumn('izin_staf_toko', 'user_id');
    }

    /** Audit label manusia: siapa melakukan apa, tanpa token atau data sensitif. */
    public static function audit(int $storeId, string $aksi, string $oleh, string $hasil): void
    {
        try {
            AgentLog::create([
                'store_id' => $storeId,
                'action' => 'staf:' . $aksi,
                'reason' => 'Oleh ' . $oleh,
                'result' => mb_substr($hasil, 0, 190),
            ]);
        } catch (\Throwable) {
        }
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
