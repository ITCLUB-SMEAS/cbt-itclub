<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Cbt\RemedialSessionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRemedialSessionRequest;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

class RemedialSessionController extends Controller
{
    public function create(Request $request): Response
    {
        Gate::authorize('viewAny', Grade::class);

        $validated = $request->validate([
            'exam_id' => ['required', 'integer'],
            'exam_session_id' => ['required', 'integer'],
        ]);

        $exam = Exam::with('lesson', 'classroom')
            ->visibleTo($request->user())
            ->whereKey($validated['exam_id'])
            ->firstOrFail();

        $sourceSession = ExamSession::where('exam_id', $exam->id)
            ->whereKey($validated['exam_session_id'])
            ->firstOrFail();

        $candidateGrades = Grade::with('student.classroom')
            ->where('exam_id', $exam->id)
            ->where('exam_session_id', $sourceSession->id)
            ->whereNull('archived_at')
            ->whereNotNull('end_time')
            ->orderBy('grade')
            ->get()
            ->map(function (Grade $grade) use ($exam): array {
                $attemptCount = Grade::where('exam_id', $exam->id)
                    ->where('student_id', $grade->student_id)
                    ->count();

                return [
                    'id' => $grade->id,
                    'student' => $grade->student,
                    'grade' => $grade->grade,
                    'attempt_number' => $grade->attempt_number,
                    'ended_reason' => $grade->ended_reason,
                    'eligible' => $attemptCount < $exam->max_attempts,
                    'attempt_count' => $attemptCount,
                ];
            })
            ->values();

        return inertia('Admin/RemedialSessions/Create', [
            'exam' => $exam,
            'source_session' => $sourceSession,
            'candidate_grades' => $candidateGrades,
        ]);
    }

    public function store(StoreRemedialSessionRequest $request, RemedialSessionAction $remedials): RedirectResponse
    {
        $session = $remedials->create($request->validated());

        return redirect()->route('admin.exam_sessions.show', $session->id);
    }
}
