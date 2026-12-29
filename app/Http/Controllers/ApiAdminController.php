<?php
namespace App\Http\Controllers;
use App\Models\LaporanModerasi;
use App\Models\PengajuanRefund;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** API admin token Bearer per admin, hanya baca dan simulasi. */
class ApiAdminController extends Controller
{
    private function admin(Request $request): ?User
    {
        $token = (string) $request->bearerToken();
        if ($token === '') return null;
        $admin = User::where('role', 'admin_platform')
            ->where('admin_api_token_hash', hash('sha256', $token))->first();
        if (! $admin || $admin->aksesAdminKedaluwarsa() || $admin->dibatasi()) return null;
        if (! $admin->admin_api_token_kedaluwarsa_pada || $admin->admin_api_token_kedaluwarsa_pada->isPast()) return null;
        if (Schema::hasColumn('users', 'admin_api_token_terakhir_dipakai_pada')) {
            $admin->forceFill(['admin_api_token_terakhir_dipakai_pada' => now()])->saveQuietly();
        }
        return $admin;
    }
    private function tolak() { return response()->json(['ok' => false, 'pesan' => 'Token API admin tidak sah.'], 401); }

    public function ringkasan(Request $request)
    {
        $admin = $this->admin($request);
        if (! $admin) return $this->tolak();
        if (! $admin->bolehTabAdmin('ringkasan')) return response()->json(['ok' => false, 'pesan' => 'Tab ringkasan belum diizinkan.'], 403);
        return response()->json(['ok' => true, 'data' => [
            'toko_aktif' => Store::where('is_active', true)->whereNull('dibekukan_pada')->count(),
            'produk_tayang' => Product::publik()->count(),
            'pengguna' => User::count(),
            'laporan_menunggu' => LaporanModerasi::siap() ? LaporanModerasi::where('status', 'menunggu')->count() : 0,
            'sengketa_terbuka' => Schema::hasTable('refund_requests')
                ? PengajuanRefund::whereNotNull('sengketa_pada')->whereNull('diputuskan_admin_pada')->count() : 0,
        ]]);
    }
    public function laporan(Request $request)
    {
        $admin = $this->admin($request);
        if (! $admin) return $this->tolak();
        if (! $admin->bolehTabAdmin('moderasi')) return response()->json(['ok' => false, 'pesan' => 'Tab moderasi belum diizinkan.'], 403);
        $daftar = LaporanModerasi::siap()
            ? LaporanModerasi::where('status', 'menunggu')->oldest()->limit(50)->get()
                ->map(fn ($l) => ['id' => $l->id, 'jenis' => $l->jenis, 'target_id' => $l->target_id,
                    'skor_risiko' => $l->skorRisiko(), 'sla_jam' => $l->slaJam(), 'lewat_sla' => $l->lewatSla(),
                    'ditugaskan_ke' => $l->ditugaskan_ke, 'dibuat' => $l->created_at?->toIso8601String()])
            : collect();
        return response()->json(['ok' => true, 'data' => $daftar]);
    }
    public function sengketa(Request $request)
    {
        $admin = $this->admin($request);
        if (! $admin) return $this->tolak();
        if (! $admin->bolehTabAdmin('sengketa')) return response()->json(['ok' => false, 'pesan' => 'Tab sengketa belum diizinkan.'], 403);
        $daftar = Schema::hasTable('refund_requests')
            ? PengajuanRefund::whereNotNull('sengketa_pada')->whereNull('diputuskan_admin_pada')
                ->oldest('sengketa_pada')->limit(50)->get(['id', 'order_id', 'nominal', 'sengketa_pada'])
            : collect();
        return response()->json(['ok' => true, 'data' => $daftar]);
    }
    public function pantau(Request $request)
    {
        $admin = $this->admin($request);
        if (! $admin) return $this->tolak();
        if (! $admin->bolehTabAdmin('pantau')) return response()->json(['ok' => false, 'pesan' => 'Tab pantau belum diizinkan.'], 403);
        return response()->json(['ok' => true, 'data' => [
            'sambungan_bermasalah' => Schema::hasTable('sambungan_toko')
                ? DB::table('sambungan_toko')->whereNotIn('status', ['terhubung', 'aktif'])->count() : 0,
            'antrean_gagal' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
            'pemeliharaan' => app()->isDownForMaintenance(),
        ]]);
    }
    public function simulasi(Request $request)
    {
        $admin = $this->admin($request);
        if (! $admin) return $this->tolak();
        if (! $admin->bolehTabAdmin('moderasi')) return response()->json(['ok' => false, 'pesan' => 'Tab moderasi belum diizinkan.'], 403);
        $data = $request->validate(['aksi' => ['required', 'in:bekukan_toko,sembunyikan_produk,batasi_pengguna'],
            'target_id' => ['required', 'integer']]);
        return response()->json(app(AdminPlatformController::class)->hitungSimulasi($data['aksi'], (int) $data['target_id']));
    }
}
