<?php
namespace App\Console\Commands;

use App\Models\RakaChat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class RakaRetensi extends Command
{
    protected $signature = 'lapakpilot:raka-retensi {--hari=30}';
    protected $description = 'Hapus chat dan lampiran Raka lebih tua dari masa retensi, chat berisi pin dipertahankan';

    public function handle(): int
    {
        if (! RakaChat::siap()) {
            $this->info('Tabel chat Raka belum siap, retensi dilewati.');
            return self::SUCCESS;
        }
        $hari = max(1, (int) $this->option('hari'));
        $batas = now()->subDays($hari);
        $terhapus = 0;
        RakaChat::with('pesan')->where('updated_at', '<', $batas)->orderBy('id')
            ->chunkById(100, function ($chats) use (&$terhapus) {
                foreach ($chats as $chat) {
                    $adaPin = $chat->pesan->contains(fn ($pesan) => (bool) ($pesan->meta['pin'] ?? false));
                    if ($adaPin) continue;
                    foreach ($chat->pesan as $pesan) {
                        if ($pesan->lampiran_path) {
                            Storage::disk('local')->delete($pesan->lampiran_path);
                        }
                    }
                    $chat->delete();
                    $terhapus++;
                }
            });
        $this->info('Retensi Raka selesai, ' . $terhapus . ' chat lama terhapus.');
        return self::SUCCESS;
    }
}
