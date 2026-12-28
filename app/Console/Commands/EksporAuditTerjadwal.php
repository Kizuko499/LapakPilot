<?php
namespace App\Console\Commands;
use App\Models\AuditAdminPlatform;
use App\Models\PengaturanPlatform;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** Ekspor audit terjadwal: CSV privat mingguan sesuai pengaturan admin. */
class EksporAuditTerjadwal extends Command
{
    protected $signature = 'lapakpilot:ekspor-audit-terjadwal {--paksa : Jalankan walau jadwal belum tiba}';
    protected $description = 'Buat CSV audit admin privat sesuai jadwal ekspor terjadwal';

    public function handle(): int
    {
        $atur = PengaturanPlatform::ambil('ekspor_terjadwal', ['aktif' => false, 'hari' => 1, 'jam' => '07:00', 'email' => '']);
        if (! $this->option('paksa')) {
            if (! ($atur['aktif'] ?? false)) return self::SUCCESS;
            if ((int) now()->dayOfWeek !== (int) $atur['hari'] || now()->format('H:i') !== $atur['jam']) return self::SUCCESS;
        }
        $dir = storage_path('app/private/ekspor-audit');
        if (! is_dir($dir)) mkdir($dir, 0755, true);
        $nama = 'audit-admin-' . now()->format('Ymd-His') . '.csv';
        $baris = AuditAdminPlatform::siap() ? AuditAdminPlatform::with('admin:id,name,email')->latest('id')->limit(5000)->get() : collect();
        $csv = [['Tanggal', 'Jam', 'Admin', 'Email Admin', 'Tindakan', 'Jenis Target', 'ID Target', 'Alasan']];
        foreach ($baris as $b) {
            $csv[] = [$b->created_at?->format('d/m/Y'), $b->created_at?->format('H:i:s'),
                $b->admin?->name, $b->admin?->email, $b->aksi, $b->target_jenis, $b->target_id, $b->alasan];
        }
        file_put_contents($dir . '/' . $nama, \App\Support\EksporSpreadsheet::buatCsvBaris($csv));
        if (! empty($atur['email'])) {
            try {
                Mail::raw('Ekspor audit admin terjadwal selesai: ' . $nama . ' (' . $baris->count()
                    . ' baris) tersimpan privat di server LapakPilot.',
                    fn ($m) => $m->to($atur['email'])->subject('Ekspor audit admin LapakPilot'));
            } catch (\Throwable) {}
        }
        $this->info('EKSPOR_AUDIT_OK file=' . $nama . ' baris=' . $baris->count());
        return self::SUCCESS;
    }
}
