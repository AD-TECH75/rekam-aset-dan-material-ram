<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('activity-log:prune {--days=365 : Hapus log aktivitas yang lebih lama dari jumlah hari ini} {--force : Jalankan penghapusan permanen tanpa mode uji coba}')]
#[Description('Hapus log aktivitas lama secara permanen melalui query builder (hanya untuk perawatan operator)')]
class PruneActivityLogsCommand extends Command
{
    public function handle(): int
    {
        $rawDays = $this->option('days');

        if (! is_numeric($rawDays) || (int) $rawDays < 30 || (string) (int) $rawDays !== trim((string) $rawDays)) {
            $this->error('Nilai --days harus berupa bilangan bulat minimal 30 hari.');

            return self::FAILURE;
        }

        $days = (int) $rawDays;
        $cutoff = now()->subDays($days);

        $query = DB::table('activity_logs')->where('created_at', '<', $cutoff);
        $count = $query->count();

        if (! $this->option('force')) {
            $this->info("Mode uji coba (dry run): {$count} baris log aktivitas lebih lama dari {$days} hari akan dihapus. Tambahkan --force untuk mengeksekusi.");

            return self::SUCCESS;
        }

        $deleted = DB::table('activity_logs')->where('created_at', '<', $cutoff)->delete();
        $this->info("{$deleted} baris log aktivitas lebih lama dari {$days} hari berhasil dihapus.");

        return self::SUCCESS;
    }
}
