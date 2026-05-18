<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:database {--force : Run even when DB_BACKUP_ENABLED is false}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a local database backup file';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! $this->option('force') && ! (bool) config('backup.database.enabled')) {
            $this->info('Database backup is disabled.');

            return self::SUCCESS;
        }

        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");
        $backupDirectory = storage_path('app/private/backups/database');

        File::ensureDirectoryExists($backupDirectory);
        $path = $backupDirectory.'/'.now()->format('Y-m-d_His')."_{$connection}.sql";

        return match ($driver) {
            'mysql', 'mariadb' => $this->backupMysql($connection, $path),
            'sqlite' => $this->backupSqlite($connection, $path),
            default => $this->unsupportedDriver($driver),
        };
    }

    private function backupMysql(string $connection, string $path): int
    {
        $config = config("database.connections.{$connection}");
        $command = array_values(array_filter([
            'mysqldump',
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            filled($config['password']) ? '--password='.$config['password'] : null,
            $config['database'],
        ]));

        File::put($path, '');

        $process = new Process($command);
        $process->setTimeout(300);
        $process->run(function (string $type, string $buffer) use ($path): void {
            if ($type === Process::OUT) {
                File::append($path, $buffer);
            }
        });

        if (! $process->isSuccessful()) {
            File::delete($path);
            $this->error(trim($process->getErrorOutput()) ?: 'mysqldump failed.');

            return self::FAILURE;
        }

        $this->pruneOldBackups(dirname($path));
        $this->info("Database backup created: {$path}");

        return self::SUCCESS;
    }

    private function backupSqlite(string $connection, string $path): int
    {
        $database = config("database.connections.{$connection}.database");
        $sqlitePath = str_replace('.sql', '.sqlite', $path);

        if (! is_string($database) || $database === ':memory:' || ! File::exists($database)) {
            $this->error('SQLite database file is not available for backup.');

            return self::FAILURE;
        }

        File::copy($database, $sqlitePath);
        $this->pruneOldBackups(dirname($path));
        $this->info("Database backup created: {$sqlitePath}");

        return self::SUCCESS;
    }

    private function unsupportedDriver(?string $driver): int
    {
        $this->error("Database backup does not support driver [{$driver}].");

        return self::FAILURE;
    }

    private function pruneOldBackups(string $backupDirectory): void
    {
        $retentionDays = (int) config('backup.database.retention_days', 14);

        if ($retentionDays < 1) {
            return;
        }

        collect(File::files($backupDirectory))
            ->filter(fn ($file): bool => $file->getMTime() < now()->subDays($retentionDays)->getTimestamp())
            ->each(fn ($file): bool => File::delete($file->getPathname()));
    }
}
