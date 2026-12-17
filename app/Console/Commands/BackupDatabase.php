<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';

    protected $description = 'Create and atomically promote the latest verified database backup.';

    public function handle(DatabaseBackupService $backupService): int
    {
        $result = $backupService->createLatestBackup();

        if (! $result['success']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info("Verified backup promoted: {$result['path']} ({$result['size_bytes']} bytes)");

        return self::SUCCESS;
    }
}
