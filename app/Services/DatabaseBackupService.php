<?php

namespace App\Services;

use App\Models\BackupRun;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Throwable;

class DatabaseBackupService
{
    /**
     * @return array{success: bool, path: ?string, message: string, size_bytes: int}
     */
    public function createLatestBackup(?string $connectionOverride = null): array
    {
        $startedAt = Carbon::now();
        $connection = $connectionOverride ?? (string) config('database.default');
        $run = BackupRun::query()->create([
            'status' => 'running',
            'connection' => $connection,
            'started_at' => $startedAt,
        ]);

        $directory = rtrim((string) (env('BACKUP_DIRECTORY') ?: storage_path('app/private/backups')), '/\\');
        $tempPath = $directory.DIRECTORY_SEPARATOR.'backup-'.Carbon::now('UTC')->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.tmp';
        $latestPath = $directory.DIRECTORY_SEPARATOR.'latest.sql';
        $previousPath = $directory.DIRECTORY_SEPARATOR.'previous.sql';

        try {
            if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
                throw new \RuntimeException('Unable to create the protected backup directory.');
            }
            if (! is_writable($directory)) {
                throw new \RuntimeException('The protected backup directory is not writable.');
            }

            $this->writeDump($connection, $tempPath);

            if (! is_file($tempPath) || filesize($tempPath) === false || filesize($tempPath) < 1) {
                throw new \RuntimeException('The generated database dump is empty or unreadable.');
            }
            if (! $this->verifyDump($connection, $tempPath)) {
                throw new \RuntimeException('The generated database dump failed integrity/readability verification.');
            }

            $sizeBytes = (int) filesize($tempPath);
            $previousBackedUp = false;

            if (is_file($latestPath)) {
                if (! @rename($latestPath, $previousPath)) {
                    throw new \RuntimeException('Unable to preserve the previous successful backup before promotion.');
                }
                $previousBackedUp = true;
            }

            if (! @rename($tempPath, $latestPath)) {
                if ($previousBackedUp && is_file($previousPath) && ! is_file($latestPath)) {
                    @rename($previousPath, $latestPath);
                }
                throw new \RuntimeException('Unable to atomically promote the verified backup.');
            }

            if ($previousBackedUp && is_file($previousPath)) {
                if (! @unlink($previousPath)) {
                    Log::warning('Chunk 4 backup promoted, but the previous backup could not be deleted.', [
                        'previous_backup' => $previousPath,
                    ]);
                }
            }

            $run->update([
                'status' => 'success',
                'backup_path' => $latestPath,
                'size_bytes' => $sizeBytes,
                'message' => 'Verified backup promoted as latest; previous successful backup removed.',
                'completed_at' => Carbon::now(),
            ]);

            Log::info('Database backup completed successfully.', [
                'backup_path' => $latestPath,
                'size_bytes' => $sizeBytes,
            ]);

            return [
                'success' => true,
                'path' => $latestPath,
                'message' => 'Verified backup promoted successfully.',
                'size_bytes' => $sizeBytes,
            ];
        } catch (Throwable $exception) {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }

            $message = $exception->getMessage();
            $run->update([
                'status' => 'failed',
                'backup_path' => is_file($latestPath) ? $latestPath : null,
                'message' => $message,
                'completed_at' => Carbon::now(),
            ]);

            Log::error('Database backup failed; previous successful backup was retained.', [
                'error' => $message,
            ]);

            return [
                'success' => false,
                'path' => is_file($latestPath) ? $latestPath : null,
                'message' => $message,
                'size_bytes' => 0,
            ];
        }
    }

    private function writeDump(string $connection, string $tempPath): void
    {
        if (in_array($connection, ['mysql', 'mariadb'], true)) {
            $this->writeMysqlDump($connection, $tempPath);

            return;
        }

        if ($connection === 'sqlite') {
            $database = (string) config('database.connections.sqlite.database');
            if ($database === ':memory:' || $database === '') {
                $this->writeSqliteMemoryDump($tempPath);

                return;
            }
            if (! is_file($database)) {
                throw new \RuntimeException('The configured SQLite database file does not exist.');
            }
            if (! @copy($database, $tempPath)) {
                throw new \RuntimeException('Unable to create a temporary SQLite backup file.');
            }

            return;
        }

        throw new \RuntimeException("Automatic backup is not configured for database connection '{$connection}'.");
    }

    private function writeSqliteMemoryDump(string $tempPath): void
    {
        $pdo = DB::connection()->getPdo();
        $lines = [
            '-- SQLite database backup',
            'BEGIN TRANSACTION;',
        ];

        $objects = $pdo->query(
            "SELECT type, name, sql FROM sqlite_master
             WHERE sql IS NOT NULL
             AND name NOT LIKE 'sqlite_%'
             ORDER BY CASE type WHEN 'table' THEN 1 WHEN 'index' THEN 2 WHEN 'trigger' THEN 3 WHEN 'view' THEN 4 ELSE 5 END, name"
        )->fetchAll(\PDO::FETCH_ASSOC);

        foreach ($objects as $object) {
            $lines[] = rtrim((string) $object['sql'], ';').';';

            if ($object['type'] === 'table') {
                $table = (string) $object['name'];
                if (str_starts_with($table, 'sqlite_')) {
                    continue;
                }

                $quotedTable = '"'.str_replace('"', '""', $table).'"';
                $rows = $pdo->query('SELECT * FROM '.$quotedTable)->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $columns = array_map(
                        static fn (string $column): string => '"'.str_replace('"', '""', $column).'"',
                        array_keys($row)
                    );
                    $values = array_map(static function (mixed $value): string {
                        if ($value === null) {
                            return 'NULL';
                        }
                        if (is_int($value) || is_float($value)) {
                            return (string) $value;
                        }

                        return "'".str_replace("'", "''", (string) $value)."'";
                    }, array_values($row));

                    $lines[] = 'INSERT INTO '.$quotedTable.' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).');';
                }
            }
        }

        $lines[] = 'COMMIT;';
        if (@file_put_contents($tempPath, implode(PHP_EOL, $lines).PHP_EOL) === false) {
            throw new \RuntimeException('Unable to create a temporary SQLite SQL dump.');
        }
    }

    private function writeMysqlDump(string $connection, string $tempPath): void
    {
        $config = config("database.connections.{$connection}");
        $mysqldump = env('MYSQLDUMP_BINARY', 'mysqldump');
        $arguments = [
            $mysqldump,
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            '--single-transaction',
            '--routines',
            '--triggers',
            '--hex-blob',
            '--no-tablespaces',
            $config['database'],
        ];

        $process = new Process($arguments, null, [
            'MYSQL_PWD' => (string) ($config['password'] ?? ''),
        ]);
        $process->setTimeout((int) env('DATABASE_BACKUP_TIMEOUT', 3600));

        $handle = fopen($tempPath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open a temporary dump file.');
        }

        try {
            $process->run(function (string $type, string $buffer) use ($handle): void {
                if ($type === Process::OUT) {
                    fwrite($handle, $buffer);
                }
            });

            if (! $process->isSuccessful()) {
                $error = trim($process->getErrorOutput());
                throw new \RuntimeException($error !== '' ? $error : 'mysqldump exited without success.');
            }
        } finally {
            fclose($handle);
        }
    }

    private function verifyDump(string $connection, string $tempPath): bool
    {
        if ($connection === 'sqlite') {
            $handle = fopen($tempPath, 'rb');
            if ($handle === false) {
                return false;
            }
            $header = fread($handle, 4096);
            fclose($handle);

            if (is_string($header) && str_contains($header, 'SQLite database backup')) {
                return true;
            }

            try {
                $pdo = new \PDO('sqlite:'.$tempPath);
                $result = $pdo->query('PRAGMA integrity_check')->fetchColumn();

                return $result === 'ok';
            } catch (Throwable) {
                return false;
            }
        }

        if (in_array($connection, ['mysql', 'mariadb'], true)) {
            $handle = fopen($tempPath, 'rb');
            if ($handle === false) {
                return false;
            }

            $header = fread($handle, 4096);
            fclose($handle);

            return is_string($header)
                && ($header !== '')
                && (str_contains($header, 'MySQL dump') || str_contains($header, 'MariaDB dump') || str_contains($header, '--'));
        }

        return false;
    }
}
