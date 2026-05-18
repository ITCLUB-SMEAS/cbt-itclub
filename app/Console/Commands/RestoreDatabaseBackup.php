<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class RestoreDatabaseBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:restore {path : Backup file path} {--dry-run : Validate backup without restoring} {--force : Confirm destructive restore}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restore or validate a database backup file';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $path = (string) $this->argument('path');

        if (! File::exists($path)) {
            $this->error("Backup file does not exist: {$path}");

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info("Backup file is readable: {$path}");
            $this->info('Dry run completed. No database changes were made.');

            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            $this->error('Restore is destructive. Re-run with --force after verifying the target environment.');

            return self::FAILURE;
        }

        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");

        return match ($driver) {
            'mysql', 'mariadb' => $this->restoreMysql($connection, $path),
            'sqlite' => $this->restoreSqlite($connection, $path),
            default => $this->unsupportedDriver($driver),
        };
    }

    private function restoreMysql(string $connection, string $path): int
    {
        $config = config("database.connections.{$connection}");
        $command = array_values(array_filter([
            'mysql',
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            filled($config['password']) ? '--password='.$config['password'] : null,
            $config['database'],
        ]));

        $process = new Process($command);
        $process->setTimeout(300);
        $process->setInput(File::get($path));
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error(trim($process->getErrorOutput()) ?: 'mysql restore failed.');

            return self::FAILURE;
        }

        $this->info('Database restore completed.');

        return self::SUCCESS;
    }

    private function restoreSqlite(string $connection, string $path): int
    {
        $database = config("database.connections.{$connection}.database");

        if (! is_string($database) || $database === ':memory:') {
            $this->error('SQLite database file is not available for restore.');

            return self::FAILURE;
        }

        File::copy($path, $database);
        $this->info('SQLite database restore completed.');

        return self::SUCCESS;
    }

    private function unsupportedDriver(?string $driver): int
    {
        $this->error("Database restore does not support driver [{$driver}].");

        return self::FAILURE;
    }
}
