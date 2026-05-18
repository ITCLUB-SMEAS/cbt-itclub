<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamCheatEvent;
use App\Models\ExamSession;
use App\Models\Grade;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     *
     * @return Response
     */
    public function __invoke(Request $request)
    {
        $user = $request->user();

        // count students
        $students = Student::when(! $user->hasUnrestrictedAcademicScope(), function ($query) use ($user) {
            $query->whereIn('classroom_id', $user->scopedClassroomIds());
        })->count();

        // count exams
        $exams = Exam::visibleTo($user)->count();

        // count exam sessions
        $exam_sessions = ExamSession::whereHas('exam', fn ($query) => $query->visibleTo($user))->count();

        // count classrooms
        $classrooms = $user->hasUnrestrictedAcademicScope() ? Classroom::count() : count($user->scopedClassroomIds());

        $ungradedEssayAnswers = Answer::with('question.exam', 'student')
            ->whereHas('question', function ($query) {
                $query->where('type', 'essay');
            })
            ->whereHas('exam', fn ($query) => $query->visibleTo($user))
            ->where(function ($query) {
                $query->whereNull('grade_id')
                    ->orWhereHas('grade', fn ($gradeQuery) => $gradeQuery->active());
            })
            ->whereNotNull('essay_answer')
            ->whereNull('graded_at')
            ->latest()
            ->limit(5)
            ->get();

        $unpublishedGrades = Grade::with('student', 'exam.lesson', 'exam_session')
            ->whereHas('exam', fn ($query) => $query->visibleTo($user))
            ->active()
            ->whereNotNull('end_time')
            ->whereNull('result_published_at')
            ->latest()
            ->limit(5)
            ->get();

        $activeExamSessions = ExamSession::with('exam.lesson')
            ->whereHas('exam', fn ($query) => $query->visibleTo($user))
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->latest()
            ->limit(5)
            ->get();

        $recentCheatEvents = ExamCheatEvent::with('student', 'exam')
            ->whereHas('exam', fn ($query) => $query->visibleTo($user))
            ->latest()
            ->limit(5)
            ->get();

        return inertia('Admin/Dashboard/Index', [
            'students' => $students,
            'exams' => $exams,
            'exam_sessions' => $exam_sessions,
            'classrooms' => $classrooms,
            'task_summary' => [
                'ungraded_essay_count' => Answer::whereHas('question', function ($query) {
                    $query->where('type', 'essay');
                })
                    ->whereHas('exam', fn ($query) => $query->visibleTo($user))
                    ->where(function ($query) {
                        $query->whereNull('grade_id')
                            ->orWhereHas('grade', fn ($gradeQuery) => $gradeQuery->active());
                    })
                    ->whereNotNull('essay_answer')
                    ->whereNull('graded_at')
                    ->count(),
                'unpublished_grade_count' => Grade::whereHas('exam', fn ($query) => $query->visibleTo($user))->active()->whereNotNull('end_time')->whereNull('result_published_at')->count(),
                'active_session_count' => ExamSession::whereHas('exam', fn ($query) => $query->visibleTo($user))->where('start_time', '<=', now())->where('end_time', '>=', now())->count(),
                'recent_cheat_event_count' => ExamCheatEvent::whereHas('exam', fn ($query) => $query->visibleTo($user))->where('created_at', '>=', now()->subDay())->count(),
            ],
            'teacher_tasks' => [
                'ungraded_essays' => $ungradedEssayAnswers->map(fn (Answer $answer) => [
                    'answer_id' => $answer->id,
                    'student_name' => $answer->student?->name,
                    'exam_title' => $answer->question->exam?->title,
                    'question' => $answer->question->question,
                    'review_url' => $this->gradeReviewUrl($answer->exam_id, $answer->exam_session_id, $answer->student_id),
                ])->values(),
                'unpublished_grades' => $unpublishedGrades->map(fn (Grade $grade) => [
                    'grade_id' => $grade->id,
                    'student_name' => $grade->student?->name,
                    'exam_title' => $grade->exam?->title,
                    'session_title' => $grade->exam_session?->title,
                    'grade' => $grade->grade,
                    'review_url' => route('admin.reports.grades.show', $grade->id),
                ])->values(),
                'active_exam_sessions' => $activeExamSessions->map(fn (ExamSession $examSession) => [
                    'exam_session_id' => $examSession->id,
                    'title' => $examSession->title,
                    'exam_title' => $examSession->exam?->title,
                    'end_time' => $examSession->end_time,
                    'monitoring_url' => route('admin.monitoring.index', [
                        'exam_session_id' => $examSession->id,
                    ]),
                ])->values(),
                'recent_cheat_events' => $recentCheatEvents->map(fn (ExamCheatEvent $event) => [
                    'event_id' => $event->id,
                    'event_type' => $event->event_type,
                    'student_name' => $event->student?->name,
                    'exam_title' => $event->exam?->title,
                    'created_at' => $event->created_at,
                    'review_url' => route('admin.reports.grades.show', $event->grade_id),
                ])->values(),
            ],
        ]);
    }

    private function gradeReviewUrl(int $examId, int $examSessionId, int $studentId): ?string
    {
        $grade = Grade::where('exam_id', $examId)
            ->where('exam_session_id', $examSessionId)
            ->where('student_id', $studentId)
            ->active()
            ->first();

        return $grade ? route('admin.reports.grades.show', $grade->id) : null;
    }
}
