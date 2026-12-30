<?php
namespace App\Console\Commands;

use App\Models\PengaturanPlatform;
use App\Models\RakaChat;
use App\Models\RakaChatPesan;
use App\Models\User;
use App\Support\AiAdminPlatform;
use Illuminate\Console\Command;

class RakaBriefingPagi extends Command
{
    protected $signature = 'lapakpilot:raka-briefing-pagi';
    protected $description = 'Buat briefing pagi Raka sekali sehari untuk tiap admin berizin, agregat anonim dan usul saja';

    public function handle(): int
    {
        if (! RakaChat::siap() || ! (PengaturanPlatform::raka()['aktif'] ?? true)) {
            $this->info('Raka mati atau tabel chat belum siap, briefing dilewati.');
            return self::SUCCESS;
        }
        $judul = 'Briefing pagi ' . now()->format('d/m/Y');
        $dibuat = 0;
        User::where('role', 'admin_platform')->orderBy('id')->chunkById(100, function ($admins) use ($judul, &$dibuat) {
            foreach ($admins as $admin) {
                if ($admin->adminDemoBaca() || $admin->aksesAdminKedaluwarsa() || ! $admin->bolehTabAdmin('ai')) {
                    continue;
                }
                if (! (AiAdminPlatform::ambang($admin)['briefing_aktif'] ?? true)) continue;
                $sudahAda = RakaChat::where('admin_id', $admin->id)->where('judul', $judul)->exists();
                if ($sudahAda) continue;
                $briefing = AiAdminPlatform::briefingPagi($admin);
                $chat = RakaChat::create(['admin_id' => $admin->id, 'judul' => $judul]);
                RakaChatPesan::create([
                    'raka_chat_id' => $chat->id,
                    'peran' => 'raka',
                    'isi' => $briefing['teks'],
                    'meta' => [
                        'mesin' => $briefing['mesin'],
                        'usul' => $briefing['usul'],
                        'peringatan' => $briefing['peringatan'],
                        'briefing_tanggal' => now()->toDateString(),
                    ],
                ]);
                $dibuat++;
            }
        });
        $this->info('Briefing pagi Raka dibuat untuk ' . $dibuat . ' admin.');
        return self::SUCCESS;
    }
}
