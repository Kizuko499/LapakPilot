<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AktivitasKeamanan extends Model {
    protected $table = 'aktivitas_keamanan';
    protected $guarded = [];
    public function user() { return $this->belongsTo(User::class); }
    public static function catat($user, string $jenis, $request = null): void {
        if (! $user) return;
        try {
            static::create(['user_id' => $user->id, 'jenis' => $jenis,
                'ip_address' => $request?->ip(),
                'perangkat' => $request ? mb_substr((string) $request->userAgent(), 0, 160) : null]);
        } catch (\Throwable) {}
    }
}
