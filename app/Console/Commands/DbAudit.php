<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DbAudit extends Command
{
    protected $signature = 'lapakpilot:db-audit {--backup : Buat backup gzip privat sebelum audit} {--repair : Bersihkan data kedaluwarsa yang aman} {--optimize : Jalankan ANALYZE tabel utama}';
    protected $description = 'Audit, backup, dan rapikan database LapakPilot tanpa menampilkan kredensial';

    public function handle(): int
    {
        $driver = DB::connection()->getDriverName();
        if ($this->option('backup')) {
            $this->backup($driver);
        }
        if ($this->option('repair')) {
            $this->repair();
        }
        if ($this->option('optimize')) {
            $this->optimize($driver);
        }
        $this->audit($driver);
        return self::SUCCESS;
    }

    private function tables(string $driver): array
    {
        if ($driver === 'mysql') {
            return collect(DB::select('SHOW TABLES'))->map(fn ($r) => array_values((array) $r)[0])->all();
        }
        return collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"))
            ->pluck('name')->all();
    }

    private function backup(string $driver): void
    {
        $dir = storage_path('app/private/db-backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $name = 'lapakpilot-' . now()->format('Ymd-His') . '.sql.gz';
        $path = $dir . DIRECTORY_SEPARATOR . $name;
        $gz = gzopen($path, 'wb9');
        if (! $gz) {
            throw new \RuntimeException('Backup database gagal dibuat.');
        }
        $pdo = DB::connection()->getPdo();
        gzwrite($gz, "-- LapakPilot backup " . now()->toIso8601String() . "\nSET FOREIGN_KEY_CHECKS=0;\n");
        foreach ($this->tables($driver) as $table) {
            if ($driver === 'mysql') {
                $create = DB::selectOne("SHOW CREATE TABLE `{$table}`");
                $sql = array_values((array) $create)[1];
                gzwrite($gz, "DROP TABLE IF EXISTS `{$table}`;\n{$sql};\n");
            } else {
                $create = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
                gzwrite($gz, "DROP TABLE IF EXISTS \"{$table}\";\n{$create->sql};\n");
            }
            $columns = Schema::getColumnListing($table);
            if (! $columns) {
                continue;
            }
            $quotedCols = collect($columns)->map(fn ($c) => $driver === 'mysql' ? "`{$c}`" : "\"{$c}\"")->implode(',');
            DB::table($table)->orderBy($columns[0])->chunk(500, function ($rows) use ($gz, $table, $columns, $quotedCols, $pdo, $driver) {
                foreach ($rows as $row) {
                    $values = collect($columns)->map(function ($c) use ($row, $pdo) {
                        $v = $row->{$c};
                        return $v === null ? 'NULL' : $pdo->quote((string) $v);
                    })->implode(',');
                    $quotedTable = $driver === 'mysql' ? "`{$table}`" : "\"{$table}\"";
                    gzwrite($gz, "INSERT INTO {$quotedTable} ({$quotedCols}) VALUES ({$values});\n");
                }
            });
        }
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);
        chmod($path, 0600);
        $files = collect(glob($dir . DIRECTORY_SEPARATOR . 'lapakpilot-*.sql.gz') ?: [])->sortDesc()->values();
        $files->slice(5)->each(fn ($f) => @unlink($f));
        $this->info('BACKUP_OK file=' . $name . ' bytes=' . filesize($path) . ' sha256=' . hash_file('sha256', $path) . ' lokasi=storage/app/private/db-backups');
    }

    private function repair(): void
    {
        $hasil = [];
        $hasil['sessions_kedaluwarsa'] = Schema::hasTable('sessions')
            ? DB::table('sessions')->where('last_activity', '<', now()->subMinutes((int) config('session.lifetime', 120))->timestamp)->delete() : 0;
        foreach (['cache', 'cache_locks'] as $t) {
            $hasil[$t . '_kedaluwarsa'] = Schema::hasTable($t)
                ? DB::table($t)->where('expiration', '<', time())->delete() : 0;
        }
        $hasil['password_reset_lama'] = Schema::hasTable('password_reset_tokens')
            ? DB::table('password_reset_tokens')->where('created_at', '<', now()->subDay())->delete() : 0;
        $hasil['perubahan_kontak_kedaluwarsa'] = Schema::hasTable('perubahan_kontak')
            ? DB::table('perubahan_kontak')->whereNull('disetujui_at')->where('kedaluwarsa_at', '<', now()->subDays(7))->delete() : 0;
        // Penghitung kupon diselaraskan dari event pakai dikurangi batal.
        // Satu checkout batch multi produk hanya satu pemakaian, bukan
        // sebanyak pesanan di batch itu.
        $kuponDiperbaiki = 0;
        if (Schema::hasTable('kupons') && Schema::hasTable('kupon_events')) {
            foreach (DB::table('kupons')->select('id', 'terpakai_count')->get() as $k) {
                $pakai = DB::table('kupon_events')->where('kupon_id', $k->id)->where('jenis_event', 'pakai')->count();
                $batal = DB::table('kupon_events')->where('kupon_id', $k->id)->where('jenis_event', 'batal')->count();
                $nyata = max(0, $pakai - $batal);
                if ((int) $k->terpakai_count !== $nyata) {
                    DB::table('kupons')->where('id', $k->id)->update(['terpakai_count' => $nyata]);
                    $kuponDiperbaiki++;
                }
            }
        }
        $hasil['penghitung_kupon_diselaraskan'] = $kuponDiperbaiki;
        $this->info('REPAIR_OK ' . collect($hasil)->map(fn ($v, $k) => "{$k}={$v}")->implode(' '));
    }

    private function optimize(string $driver): void
    {
        $utama = ['users', 'stores', 'products', 'orders', 'conversations', 'messages', 'approvals', 'kupons', 'catatans', 'agen_chats', 'agent_logs', 'reviews'];
        foreach ($utama as $t) {
            if (! Schema::hasTable($t)) {
                continue;
            }
            try {
                DB::statement($driver === 'mysql' ? "ANALYZE TABLE `{$t}`" : "ANALYZE \"{$t}\"");
            } catch (\Throwable) {
            }
        }
        $this->info('OPTIMIZE_OK analyze=' . count($utama));
    }

    private function audit(string $driver): void
    {
        $tables = $this->tables($driver);
        $utama = ['users', 'stores', 'products', 'orders', 'conversations', 'messages', 'approvals', 'kupons', 'catatans', 'agen_chats', 'agen_chat_pesan', 'agent_logs', 'reviews', 'jobs', 'failed_jobs', 'sessions', 'cache'];
        $counts = [];
        foreach ($utama as $t) {
            if (in_array($t, $tables, true)) {
                $counts[] = "{$t}=" . DB::table($t)->count();
            }
        }
        $files = collect(glob(database_path('migrations/*.php')) ?: [])
            ->map(fn ($f) => basename($f, '.php'))->sort()->values();
        $ran = Schema::hasTable('migrations') ? DB::table('migrations')->pluck('migration') : collect();
        $pending = $files->diff($ran)->values();

        $orphan = 0;
        $fk = 0;
        if ($driver === 'mysql') {
            $rels = DB::select("SELECT TABLE_NAME t, COLUMN_NAME c, REFERENCED_TABLE_NAME rt, REFERENCED_COLUMN_NAME rc
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL");
            $fk = count($rels);
            foreach ($rels as $r) {
                $orphan += DB::table($r->t . ' as a')->leftJoin($r->rt . ' as b', "a.{$r->c}", '=', "b.{$r->rc}")
                    ->whereNotNull("a.{$r->c}")->whereNull("b.{$r->rc}")->count();
            }
            $index = (int) (DB::selectOne("SELECT COUNT(DISTINCT TABLE_NAME, INDEX_NAME) n FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()")->n ?? 0);
        } else {
            $orphan = count(DB::select('PRAGMA foreign_key_check'));
            foreach ($tables as $t) {
                $fk += count(DB::select("PRAGMA foreign_key_list(\"{$t}\")"));
            }
            $index = (int) (DB::selectOne("SELECT COUNT(*) n FROM sqlite_master WHERE type='index'")->n ?? 0);
        }

        $duplikat = [];
        foreach ([
            ['users', ['email']], ['stores', ['slug']], ['kupons', ['store_id', 'kode']],
            ['guardrails', ['store_id']], ['sambungan_toko', ['store_id', 'channel']],
            ['products', ['store_id', 'name']],
        ] as [$t, $cols]) {
            if (! Schema::hasTable($t)) {
                continue;
            }
            $duplikat[] = $t . '=' . DB::table($t)->select($cols)->groupBy($cols)
                ->havingRaw('COUNT(*) > 1')->get()->count();
        }

        $this->info('DB_AUDIT driver=' . $driver . ' tabel=' . count($tables) . ' indeks=' . $index . ' foreign_key=' . $fk . ' orphan=' . $orphan);
        $this->info('DB_ROWS ' . implode(' ', $counts));
        $this->info('DB_MIGRATIONS ran=' . $ran->count() . ' berkas=' . $files->count() . ' pending=' . $pending->count() . ($pending->isNotEmpty() ? ' daftar=' . $pending->implode(',') : ''));
        $this->info('DB_DUPLIKAT ' . implode(' ', $duplikat));
        $this->info('DB_DRIVERS session=' . config('session.driver') . ' cache=' . config('cache.default') . ' queue=' . config('queue.default') . ' app_url=' . config('app.url'));
    }
}
