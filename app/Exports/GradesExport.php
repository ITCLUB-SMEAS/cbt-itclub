<?php

namespace App\Exports;

use App\Models\Grade;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class GradesExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        private readonly int $examId,
        private readonly int $examSessionId,
    ) {}

    public function query(): Builder
    {
        return Grade::query()
            ->with('student', 'exam.classroom', 'exam.lesson', 'exam_session')
            ->where('exam_id', $this->examId)
            ->where('exam_session_id', $this->examSessionId)
            ->latest('id');
    }

    /**
     * @param  Grade  $grades
     * @return array<int, mixed>
     */
    public function map($grades): array
    {
        return [
            $grades->exam->title,
            $grades->exam_session->title,
            $grades->student->name,
            $grades->exam->classroom->title,
            $grades->exam->lesson->title,
            $grades->anti_cheat_violation_count,
            $this->endedReasonLabel($grades->ended_reason),
            $grades->grade,
        ];
    }

    public function headings(): array
    {
        return [
            'Ujian',
            'Sesi',
            'Nama Siswa',
            'Kelas',
            'Pelajaran',
            'Pelanggaran',
            'Status Selesai',
            'Nilai',
        ];
    }

    private function endedReasonLabel(?string $endedReason): string
    {
        return match ($endedReason) {
            'anti_cheat' => 'Anti Cheat',
            'time_expired' => 'Waktu Habis',
            'submitted' => 'Normal',
            default => '-',
        };
    }
}
