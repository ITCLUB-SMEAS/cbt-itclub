<?php

namespace App\Jobs;

use App\Exports\GradesExport;
use App\Models\ExportJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class GenerateGradesExportJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $exportJobId) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $exportJob = ExportJob::findOrFail($this->exportJobId);
        $payload = $exportJob->payload;
        $path = 'exports/grades/'.$exportJob->id.'.xlsx';

        $exportJob->update([
            'status' => 'processing',
            'path' => $path,
        ]);

        Excel::store(
            new GradesExport((int) $payload['exam_id'], (int) $payload['exam_session_id']),
            $path,
            $exportJob->disk,
        );

        $exportJob->update([
            'status' => 'finished',
            'finished_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        ExportJob::whereKey($this->exportJobId)->update([
            'status' => 'failed',
            'error' => $exception->getMessage(),
            'finished_at' => now(),
        ]);
    }
}
