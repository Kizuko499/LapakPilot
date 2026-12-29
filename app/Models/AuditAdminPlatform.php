<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AuditAdminPlatform extends Model {
    protected $table = 'audit_admin_platform';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['meta' => 'array', 'created_at' => 'datetime'];

    public static function siap(): bool {
        try { return Schema::hasTable('audit_admin_platform'); } catch (\Throwable) { return false; }
    }
    /** Catat tindakan admin dengan label manusia. Gagal catat tidak membatalkan aksi. */
    public static function catat(?User $admin, string $aksi, ?string $jenis = null, ?int $targetId = null, ?string $alasan = null, array $meta = []): void {
        if (! static::siap()) return;
        try {
            static::create([
                'admin_id' => $admin?->id,
                'aksi' => mb_substr($aksi, 0, 160),
                'target_jenis' => $jenis,
                'target_id' => $targetId,
                'alasan' => $alasan ? mb_substr($alasan, 0, 300) : null,
                'meta' => array_merge($meta, array_filter([
                    'ip' => request()?->ip(),
                    'user_agent' => request()?->userAgent() ? mb_substr(request()->userAgent(), 0, 160) : null,
                    'request_id' => request()?->headers->get('X-Request-Id'),
                ])) ?: null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('Audit admin gagal dicatat', ['aksi' => $aksi, 'error' => $e->getMessage()]); }
        // Webhook admin aman: hanya label tindakan, bertanda tangan HMAC.
        try {
            $webhook = PengaturanPlatform::ambil('webhook_admin', ['url' => '', 'secret' => '']);
            $url = trim((string) ($webhook['url'] ?? ''));
            if ($url !== '' && str_starts_with($url, 'https://')) {
                $payload = json_encode(['aksi' => mb_substr($aksi, 0, 160), 'waktu' => now()->toIso8601String(),
                    'target_jenis' => $jenis, 'sumber' => 'lapakpilot-admin']);
                \Illuminate\Support\Facades\Http::timeout(3)
                    ->withHeaders(['X-LapakPilot-Signature' => 'sha256=' . hash_hmac('sha256', $payload, (string) ($webhook['secret'] ?? ''))])
                    ->withBody($payload, 'application/json')->post($url);
            }
        } catch (\Throwable) {}
    }
    public function admin() { return $this->belongsTo(User::class, 'admin_id'); }
}
