<?php

namespace App\Jobs;

use App\Imports\StudentsImport;
use App\Models\AuditLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Maatwebsite\Excel\Facades\Excel;

class ImportStudentsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public string $path,
        public ?int $userId = null,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Excel::import(new StudentsImport, $this->path, 'local');

        AuditLog::record('students.imported', null, 'Siswa diimport dari job.', [
            'path' => $this->path,
        ]);
    }
}
