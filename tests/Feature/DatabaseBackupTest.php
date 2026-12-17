<?php

namespace Tests\Feature;

use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_sqlite_backup_is_promoted_and_logged(): void
    {
        $directory = storage_path('framework/testing/chunk4-backups');
        File::deleteDirectory($directory);
        putenv('BACKUP_DIRECTORY='.$directory);
        $_ENV['BACKUP_DIRECTORY'] = $directory;

        $result = app(DatabaseBackupService::class)->createLatestBackup();

        $this->assertTrue($result['success'], $result['message']);
        $this->assertFileExists($directory.DIRECTORY_SEPARATOR.'latest.sql');
        $this->assertDatabaseHas('backup_runs', [
            'status' => 'success',
            'connection' => 'sqlite',
        ]);

        putenv('BACKUP_DIRECTORY');
        unset($_ENV['BACKUP_DIRECTORY']);
        File::deleteDirectory($directory);
    }

    public function test_failed_backup_preserves_previous_latest_backup(): void
    {
        $directory = storage_path('framework/testing/chunk4-failure-backups');
        File::deleteDirectory($directory);
        putenv('BACKUP_DIRECTORY='.$directory);
        $_ENV['BACKUP_DIRECTORY'] = $directory;

        $service = app(DatabaseBackupService::class);
        $first = $service->createLatestBackup();
        $this->assertTrue($first['success'], $first['message']);

        $latest = $directory.DIRECTORY_SEPARATOR.'latest.sql';
        $this->assertFileExists($latest);
        $before = hash_file('sha256', $latest);

        $failed = $service->createLatestBackup('unsupported');

        $this->assertFalse($failed['success']);
        $this->assertFileExists($latest);
        $this->assertSame($before, hash_file('sha256', $latest));
        $this->assertDatabaseHas('backup_runs', ['status' => 'failed']);

        putenv('BACKUP_DIRECTORY');
        unset($_ENV['BACKUP_DIRECTORY']);
        File::deleteDirectory($directory);
    }
}
