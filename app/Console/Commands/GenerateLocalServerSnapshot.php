<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\LocalServer\LocalExamSnapshotService;
use App\Services\LocalServer\LocalResultSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateLocalServerSnapshot extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'local-server:snapshot {--dry-run : Validate payload generation without writing a file} {--results : Generate a local results package instead of an exam package} {--user= : Optional user id for scoped packages}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a local server exam snapshot package';

    /**
     * Execute the console command.
     */
    public function handle(LocalExamSnapshotService $snapshots, LocalResultSyncService $results): int
    {
        $user = $this->option('user') ? User::findOrFail((int) $this->option('user')) : null;
        $service = $this->option('results') ? $results : $snapshots;
        $packageLabel = $this->option('results') ? 'results' : 'exam';

        if ($this->option('dry-run')) {
            $payload = $service->buildPayload($user);

            $this->info('Local server snapshot dry run completed. No file was written.');
            $this->line('Package: '.$packageLabel);

            foreach (($payload['manifest']['counts'] ?? []) as $key => $count) {
                $this->line(Str::headline((string) $key).': '.$count);
            }

            return self::SUCCESS;
        }

        $snapshot = $service->createSnapshot($user);

        $this->info("Local server snapshot created: {$snapshot->path}");

        return self::SUCCESS;
    }
}
