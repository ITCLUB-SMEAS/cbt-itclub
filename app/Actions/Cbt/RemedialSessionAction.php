<?php

namespace App\Actions\Cbt;

use App\Models\AuditLog;
use App\Models\ExamGroup;
use App\Models\ExamSession;
use App\Models\Grade;
use Illuminate\Support\Facades\DB;

class RemedialSessionAction
{
    /**
     * @param  array{
     *     exam_id: int|string,
     *     source_exam_session_id: int|string,
     *     title: string,
     *     session_type: string,
     *     score_policy: string,
     *     start_time: string,
     *     end_time: string,
     *     grade_ids: list<int|string>
     * }  $validated
     */
    public function create(array $validated): ExamSession
    {
        return DB::transaction(function () use ($validated): ExamSession {
            $sourceGrades = Grade::with('exam')
                ->whereIn('id', $validated['grade_ids'])
                ->lockForUpdate()
                ->get()
                ->sortBy('id')
                ->values();

            $session = ExamSession::create([
                'exam_id' => $validated['exam_id'],
                'title' => $validated['title'],
                'start_time' => date('Y-m-d H:i:s', strtotime($validated['start_time'])),
                'end_time' => date('Y-m-d H:i:s', strtotime($validated['end_time'])),
                'session_type' => $validated['session_type'],
                'source_exam_session_id' => $validated['source_exam_session_id'],
                'score_policy' => $validated['score_policy'],
            ]);

            foreach ($sourceGrades as $sourceGrade) {
                ExamGroup::firstOrCreate([
                    'exam_id' => $sourceGrade->exam_id,
                    'exam_session_id' => $session->id,
                    'student_id' => $sourceGrade->student_id,
                ]);

                $attemptNumber = ((int) Grade::where('exam_id', $sourceGrade->exam_id)
                    ->where('student_id', $sourceGrade->student_id)
                    ->max('attempt_number')) + 1;

                Grade::create([
                    'exam_id' => $sourceGrade->exam_id,
                    'exam_session_id' => $session->id,
                    'student_id' => $sourceGrade->student_id,
                    'attempt_number' => $attemptNumber,
                    'previous_grade_id' => $sourceGrade->id,
                    'duration' => $sourceGrade->exam->duration * 60000,
                    'start_time' => null,
                    'end_time' => null,
                    'total_correct' => 0,
                    'grade' => 0,
                    'anti_cheat_violation_count' => 0,
                    'ended_reason' => null,
                    'result_published_at' => null,
                ]);
            }

            AuditLog::record('remedial_session.created', $session, 'Sesi remedial/susulan dibuat.', [
                'exam_id' => $session->exam_id,
                'source_exam_session_id' => $session->source_exam_session_id,
                'session_type' => $session->session_type,
                'score_policy' => $session->score_policy,
                'grade_ids' => $sourceGrades->pluck('id')->values()->all(),
            ]);

            return $session;
        }, attempts: 3);
    }
}
