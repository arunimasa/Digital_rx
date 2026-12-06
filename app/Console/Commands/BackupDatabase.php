<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'rx:backup {--keep= : Delete backups older than this many days}';

    protected $description = 'Write a compressed SQL backup to storage/app/backups and remove old ones';

    public function handle(BackupService $backups): int
    {
        $file = $backups->create();
        $this->info('Backup written: ' . $file);

        $keep = (int) ($this->option('keep') ?: Setting::get('backup_keep_days', 14));
        $removed = $backups->prune($keep);
        $this->info("Removed $removed backup(s) older than $keep days.");

        return self::SUCCESS;
    }
}
