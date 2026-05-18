<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\ExamSession;
use App\Models\Grade;
use App\Models\ExamCheatEvent;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate([
            'exam_id' => ['nullable', 'integer', 'exists:exams,id'],
            'exam_session_id' => ['nullable', 'integer', 'exists:exam_sessions,id'],
        ]);

        $examGroups = ExamGroup::with('exam.lesson', 'exam_session', 'student.classroom')
            ->whereHas('exam', fn ($query) => $query->visibleTo($request->user()))
            ->when($validated['exam_id'] ?? null, function ($examGroups, int $examId) {
                $examGroups->where('exam_id', $examId);
            })
            ->when($validated['exam_session_id'] ?? null, function ($examGroups, int $examSessionId) {
                $examGroups->where('exam_session_id', $examSessionId);
            })
            ->latest()
            ->limit(250)
            ->get();

        $grades = Grade::whereIn('exam_id', $examGroups->pluck('exam_id'))
            ->whereIn('exam_session_id', $examGroups->pluck('exam_session_id'))
            ->whereIn('student_id', $examGroups->pluck('student_id'))
            ->active()
            ->get()
            ->keyBy(fn (Grade $grade): string => $this->monitoringKey($grade->exam_id, $grade->exam_session_id, $grade->student_id));

        $activeGradeIds = $grades->pluck('id')->values();

        $answerCounts = Answer::query()
            ->selectRaw('exam_id, exam_session_id, student_id, COUNT(*) as answered_count')
            ->whereIn('exam_id', $examGroups->pluck('exam_id'))
            ->whereIn('exam_session_id', $examGroups->pluck('exam_session_id'))
            ->whereIn('student_id', $examGroups->pluck('student_id'))
            ->where(function ($query) use ($activeGradeIds) {
                $query->whereNull('grade_id')
                    ->when($activeGradeIds->isNotEmpty(), fn ($query) => $query->orWhereIn('grade_id', $activeGradeIds));
            })
            ->where('answer', '!=', 0)
            ->groupBy('exam_id', 'exam_session_id', 'student_id')
            ->get()
            ->keyBy(fn (Answer $answer): string => $this->monitoringKey($answer->exam_id, $answer->exam_session_id, $answer->student_id));

        $rows = $examGroups->map(function (ExamGroup $examGroup) use ($grades, $answerCounts): array {
            $key = $this->monitoringKey($examGroup->exam_id, $examGroup->exam_session_id, $examGroup->student_id);
            $grade = $grades->get($key);

            return [
                'exam_group_id' => $examGroup->id,
                'grade_id' => $grade?->id,
                'student_name' => $examGroup->student->name,
                'student_nisn' => $examGroup->student->nisn,
                'classroom' => $examGroup->student->classroom->title,
                'exam_title' => $examGroup->exam->title,
                'lesson' => $examGroup->exam->lesson->title,
                'session_title' => $examGroup->exam_session->title,
                'status' => $this->statusFor($grade, $examGroup),
                'remaining_duration' => $this->remainingDurationFor($grade, $examGroup),
                'answered_count' => (int) ($answerCounts->get($key)?->answered_count ?? 0),
                'violation_count' => (int) ($grade?->anti_cheat_violation_count ?? 0),
                'grade' => $grade?->grade,
                'started_at' => $grade?->start_time,
                'ended_at' => $grade?->end_time,
                'review_url' => $grade ? route('admin.reports.grades.show', $grade->id) : null,
            ];
        })->values();

        return inertia('Admin/Monitoring/Index', [
            'rows' => $rows,
            'exams' => Exam::visibleTo($request->user())->with('lesson', 'classroom')->orderBy('title')->get(),
            'exam_sessions' => ExamSession::whereHas('exam', fn ($query) => $query->visibleTo($request->user()))->with('exam')->orderBy('start_time', 'desc')->get(),
            'filters' => [
                'exam_id' => $validated['exam_id'] ?? null,
                'exam_session_id' => $validated['exam_session_id'] ?? null,
            ],
            'summary' => [
                'not_started' => $rows->where('status', 'not_started')->count(),
                'in_progress' => $rows->where('status', 'in_progress')->count(),
                'submitted' => $rows->where('status', 'submitted')->count(),
                'time_expired' => $rows->where('status', 'time_expired')->count(),
                'anti_cheat' => $rows->where('status', 'anti_cheat')->count(),
            ],
            'alerts' => ExamCheatEvent::with('student', 'exam', 'exam_session')
                ->where(function ($query) {
                    $query->where('severity', 'high')
                        ->orWhere('event_type', 'audio_noise');
                })
                ->where('created_at', '>=', now()->subMinutes(30))
                ->whereHas('exam', fn ($query) => $query->visibleTo($request->user()))
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (ExamCheatEvent $event): array => [
                    'id' => $event->id,
                    'student_name' => $event->student?->name,
                    'exam_title' => $event->exam?->title,
                    'session_title' => $event->exam_session?->title,
                    'event_type' => $event->event_type,
                    'created_at' => $event->created_at,
                    'review_url' => route('admin.reports.grades.show', $event->grade_id),
                ]),
            'refreshed_at' => now(),
        ]);
    }

    private function monitoringKey(int $examId, int $examSessionId, int $studentId): string
    {
        return "{$examId}:{$examSessionId}:{$studentId}";
    }

    private function statusFor(?Grade $grade, ExamGroup $examGroup): string
    {
        if (! $grade || $grade->start_time === null) {
            return 'not_started';
        }

        if ($grade->end_time !== null) {
            return $grade->ended_reason ?? 'submitted';
        }

        if ($this->remainingDurationFor($grade, $examGroup) <= 0) {
            return 'time_expired';
        }

        return 'in_progress';
    }

    private function remainingDurationFor(?Grade $grade, ExamGroup $examGroup): int
    {
        if (! $grade || $grade->start_time === null || $grade->end_time !== null) {
            return 0;
        }

        $examDeadline = $grade->start_time->copy()->addMinutes($examGroup->exam->duration);
        $sessionDeadline = $examGroup->exam_session->end_time;
        $deadline = $examDeadline->lessThan($sessionDeadline) ? $examDeadline : $sessionDeadline;

        return $deadline->greaterThan(now()) ? (int) floor(now()->diffInMilliseconds($deadline)) : 0;
    }
}
