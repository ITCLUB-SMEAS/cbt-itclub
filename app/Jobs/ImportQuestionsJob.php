<?php

namespace App\Jobs;

use App\Imports\QuestionsImport;
use App\Models\AuditLog;
use App\Models\Exam;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Maatwebsite\Excel\Facades\Excel;

class ImportQuestionsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $examId,
        public string $path,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $exam = Exam::findOrFail($this->examId);

        Excel::import(new QuestionsImport($exam), $this->path, 'local');

        AuditLog::record('questions.imported', $exam, 'Soal diimport dari job.', [
            'path' => $this->path,
        ]);
    }
}
