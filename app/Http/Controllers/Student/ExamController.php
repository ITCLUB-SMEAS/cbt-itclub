<?php

namespace App\Http\Controllers\Student;

use App\Actions\Cbt\ExamAttemptAction;
use App\Actions\Cbt\ExamDeviceLockAction;
use App\Actions\Cbt\ExamScoringAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\EndStudentExamRequest;
use App\Http\Requests\StoreStudentExamAnswerRequest;
use App\Models\Answer;
use App\Models\ExamCheatEvent;
use App\Models\ExamGroup;
use App\Models\Grade;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class ExamController extends Controller
{
    /**
     * @var array<string, string>
     */
    private array $antiCheatEventSeverity = [
        'tab_hidden' => 'medium',
        'window_blur' => 'medium',
        'context_menu' => 'low',
        'copy' => 'low',
        'cut' => 'low',
        'paste' => 'low',
        'devtools_shortcut' => 'high',
        'fullscreen_exit' => 'high',
        'device_mismatch' => 'high',
        'audio_noise' => 'medium',
        'microphone_denied' => 'high',
    ];

    public function __construct(
        private ExamAttemptAction $attempts,
        private ExamDeviceLockAction $deviceLocks,
        private ExamScoringAction $scoring,
    ) {}

    /**
     * confirmation
     *
     * @param  mixed  $id
     * @return void
     */
    public function confirmation($id)
    {
        $student = auth()->guard('student')->user();

        // get exam group
        $exam_group = $this->attempts->examGroupForStudent($id, $student);

        if (! $exam_group) {
            return redirect()->route('student.dashboard');
        }

        // get grade / nilai
        $grade = $this->attempts->activeGradeFor($exam_group, $student);

        // return with inertia
        return inertia('Student/Exams/Confirmation', [
            'exam_group' => $exam_group,
            'grade' => $grade,
            'token_required' => filled($exam_group->exam_session->token),
        ]);
    }

    /**
     * startExam
     *
     * @param  mixed  $id
     * @return void
     */
    public function startExam(Request $request, $id)
    {
        $student = auth()->guard('student')->user();

        // get exam group
        $exam_group = $this->attempts->examGroupForStudent($id, $student);

        if (! $exam_group) {
            return redirect()->route('student.dashboard');
        }

        if ($exam_group->exam_session->start_time > now() || $exam_group->exam_session->end_time < now()) {
            return redirect()->route('student.dashboard');
        }

        // get grade / nilai
        $grade = $this->attempts->activeGradeFor($exam_group, $student);

        if (! $grade) {
            return redirect()->route('student.dashboard');
        }

        if ($grade->end_time !== null) {
            return redirect()->route('student.exams.resultExam', $exam_group->id);
        }

        if (filled($exam_group->exam_session->token) && $request->token !== $exam_group->exam_session->token) {
            return back()->withErrors([
                'token' => 'Token ujian tidak valid.',
            ]);
        }

        if ($this->studentIsTooLateToEnter($exam_group, $grade)) {
            return redirect()->route('student.dashboard')->withErrors([
                'late_entry' => 'Batas waktu masuk ujian sudah lewat.',
            ]);
        }

        if (! $this->deviceLocks->ensureAllowed($request, $grade)) {
            return redirect()->route('student.dashboard')->withErrors([
                'exam_device' => 'Ujian ini sudah dikunci pada browser/perangkat lain.',
            ]);
        }

        $this->attempts->start($exam_group, $grade, $student);

        // redirect ke ujian halaman 1
        return redirect()->route('student.exams.show', [
            'id' => $exam_group->id,
            'page' => 1,
        ]);
    }

    /**
     * show
     *
     * @param  mixed  $id
     * @param  mixed  $page
     * @return void
     */
    public function show($id, $page)
    {
        $student = auth()->guard('student')->user();

        // get exam group
        $exam_group = $this->attempts->examGroupForStudent($id, $student);

        if (! $exam_group) {
            return redirect()->route('student.dashboard');
        }

        if ($exam_group->exam_session->start_time > now()) {
            return redirect()->route('student.dashboard');
        }

        // get duration
        $duration = $this->attempts->activeGradeFor($exam_group, $student);

        if (! $duration) {
            return redirect()->route('student.dashboard');
        }

        // get all questions
        $all_questions = Answer::with('question')
            ->where('student_id', auth()->guard('student')->user()->id)
            ->where('exam_id', $exam_group->exam->id)
            ->where(function ($query) use ($duration) {
                $query->where('grade_id', $duration->id)->orWhereNull('grade_id');
            })
            ->orderBy('question_order', 'ASC')
            ->get();

        // count all question answered
        $question_answered = Answer::with('question')
            ->where('student_id', auth()->guard('student')->user()->id)
            ->where('exam_id', $exam_group->exam->id)
            ->where(function ($query) use ($duration) {
                $query->where('grade_id', $duration->id)->orWhereNull('grade_id');
            })
            ->where(function ($query) {
                $query->where('answer', '!=', 0)
                    ->orWhereNotNull('essay_answer');
            })
            ->count();

        // get question active
        $question_active = Answer::with('question.exam')
            ->where('student_id', auth()->guard('student')->user()->id)
            ->where('exam_id', $exam_group->exam->id)
            ->where(function ($query) use ($duration) {
                $query->where('grade_id', $duration->id)->orWhereNull('grade_id');
            })
            ->where('question_order', $page)
            ->first();

        // explode atau pecah jawaban
        if ($question_active) {
            $answer_order = explode(',', $question_active->answer_order);
        } else {
            $answer_order = [];
        }

        if (! $this->deviceLocks->ensureAllowed(request(), $duration)) {
            return redirect()->route('student.dashboard')->withErrors([
                'exam_device' => 'Ujian ini sudah dikunci pada browser/perangkat lain.',
            ]);
        }

        if ($duration->end_time === null && $exam_group->exam_session->end_time < now()) {
            $this->scoring->finish($duration, 'time_expired');

            return redirect()->route('student.exams.resultExam', $exam_group->id);
        }

        if ($duration && $duration->end_time !== null) {
            return redirect()->route('student.exams.resultExam', $exam_group->id);
        }

        if (! $this->attempts->ensureTimerIsActive($duration, $exam_group)) {
            return redirect()->route('student.exams.resultExam', $exam_group->id);
        }

        // return with inertia
        return inertia('Student/Exams/Show', [
            'id' => (int) $id,
            'page' => (int) $page,
            'exam_group' => $exam_group,
            'all_questions' => $all_questions,
            'question_answered' => $question_answered,
            'question_active' => $question_active,
            'answer_order' => $answer_order,
            'duration' => $duration,
            'anti_cheat' => [
                'enabled' => $exam_group->exam->anti_cheat_enabled === 'Y',
                'violation_count' => $duration->anti_cheat_violation_count,
                'violation_limit' => $exam_group->exam->anti_cheat_violation_limit,
                'event_url' => route('student.exams.antiCheatEvents.store', $duration->id),
                'audio_monitoring' => [
                    'enabled' => (bool) $exam_group->exam->audio_monitoring_enabled,
                    'threshold' => $exam_group->exam->audio_noise_threshold,
                    'duration_seconds' => $exam_group->exam->audio_noise_duration_seconds,
                    'cooldown_seconds' => $exam_group->exam->audio_noise_cooldown_seconds,
                ],
            ],
            'exam_progress' => $this->attempts->progress($duration),
        ]);
    }

    /**
     * updateDuration
     *
     * @param  mixed  $request
     * @param  mixed  $grade_id
     * @return void
     */
    public function updateDuration(Request $request, $grade_id)
    {
        $request->validate([
            'duration' => 'required|integer|min:0',
        ]);

        $grade = Grade::where('student_id', auth()->guard('student')->user()->id)->active()->findOrFail($grade_id);

        if (! $this->deviceLocks->ensureAllowed($request, $grade)) {
            return response()->json([
                'success' => false,
                'message' => 'Exam is locked to another browser session.',
                'duration' => $grade->duration,
                'redirect_url' => route('student.dashboard'),
            ], 423);
        }

        $exam_group = ExamGroup::with('exam', 'exam_session')
            ->where('exam_id', $grade->exam_id)
            ->where('exam_session_id', $grade->exam_session_id)
            ->where('student_id', $grade->student_id)
            ->first();

        if ($exam_group && $grade->end_time === null && $exam_group->exam_session->end_time < now()) {
            $this->scoring->finish($grade, 'time_expired');

            return response()->json([
                'success' => false,
                'message' => 'Exam session has ended.',
                'duration' => 0,
                'redirect_url' => route('student.exams.resultExam', $exam_group->id),
            ]);
        }

        if ($grade->end_time === null && $exam_group) {
            if (! $this->attempts->ensureTimerIsActive($grade, $exam_group)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Exam duration has ended.',
                    'duration' => 0,
                    'redirect_url' => route('student.exams.resultExam', $exam_group->id),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Duration updated successfully.',
            'duration' => $grade->duration,
        ]);
    }

    public function storeAntiCheatEvent(Request $request, Grade $grade): JsonResponse
    {
        $allowedEvents = implode(',', array_keys($this->antiCheatEventSeverity));

        $request->validate([
            'event_type' => 'required|string|max:64|in:'.$allowedEvents,
            'metadata' => 'nullable|array',
        ]);

        if ($grade->student_id !== auth()->guard('student')->user()->id) {
            abort(404);
        }

        if (! $this->deviceLocks->ensureAllowed($request, $grade)) {
            $this->recordDeviceMismatchEvent($request, $grade);

            return response()->json([
                ...$this->antiCheatResponse($grade->fresh('exam')),
                'accepted' => false,
                'message' => 'Exam is locked to another browser session.',
            ], 423);
        }

        $grade->load('exam');

        if ($grade->end_time !== null || $grade->exam->anti_cheat_enabled !== 'Y') {
            return response()->json([
                ...$this->antiCheatResponse($grade),
                'accepted' => false,
            ]);
        }

        $rateLimiterKey = 'anti-cheat-events:'.$grade->id;

        if (RateLimiter::tooManyAttempts($rateLimiterKey, 30)) {
            return response()->json([
                ...$this->antiCheatResponse($grade),
                'accepted' => false,
                'message' => 'Too many anti-cheat events.',
            ], 429);
        }

        RateLimiter::hit($rateLimiterKey, 60);

        $duplicateKey = 'anti-cheat-event-duplicate:'.$grade->id.':'.$request->event_type;

        if (! Cache::add($duplicateKey, true, now()->addSeconds(3))) {
            return response()->json([
                ...$this->antiCheatResponse($grade),
                'accepted' => false,
            ]);
        }

        DB::transaction(function () use ($request, $grade) {
            $grade = Grade::with('exam')
                ->whereKey($grade->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($grade->end_time !== null) {
                return;
            }

            ExamCheatEvent::create([
                'grade_id' => $grade->id,
                'exam_id' => $grade->exam_id,
                'exam_session_id' => $grade->exam_session_id,
                'student_id' => $grade->student_id,
                'event_type' => $request->event_type,
                'severity' => $this->antiCheatEventSeverity[$request->event_type],
                'metadata' => $request->metadata,
            ]);

            $grade->anti_cheat_violation_count++;

            if ($grade->anti_cheat_violation_count >= $grade->exam->anti_cheat_violation_limit) {
                $this->scoring->finishLockedGrade($grade, 'anti_cheat');
            } else {
                $grade->save();
            }
        });

        return response()->json([
            ...$this->antiCheatResponse($grade->fresh('exam')),
            'accepted' => true,
        ]);
    }

    /**
     * answerQuestion
     *
     * @param  mixed  $request
     * @return void
     */
    public function answerQuestion(StoreStudentExamAnswerRequest $request)
    {
        $validated = $request->validated();

        // update duration
        $grade = Grade::where('exam_id', $validated['exam_id'])
            ->where('exam_session_id', $validated['exam_session_id'])
            ->where('student_id', auth()->guard('student')->user()->id)
            ->active()
            ->first();

        if (! $grade || $grade->end_time !== null) {
            return redirect()->back();
        }

        if (! $this->deviceLocks->ensureAllowed($request, $grade)) {
            return redirect()->route('student.dashboard')->withErrors([
                'exam_device' => 'Ujian ini sudah dikunci pada browser/perangkat lain.',
            ]);
        }

        $exam_group = ExamGroup::with('exam', 'exam_session')
            ->where('exam_id', $grade->exam_id)
            ->where('exam_session_id', $grade->exam_session_id)
            ->where('student_id', $grade->student_id)
            ->first();

        if (! $exam_group || $exam_group->exam_session->start_time > now()) {
            return redirect()->back();
        }

        if ($exam_group->exam_session->end_time < now()) {
            $this->scoring->finish($grade, 'time_expired');

            return redirect()->route('student.exams.resultExam', $exam_group->id);
        }

        if (! $this->attempts->ensureTimerIsActive($grade, $exam_group)) {
            return redirect()->route('student.exams.resultExam', $exam_group->id);
        }

        // get question
        $question = Question::find($validated['question_id']);

        if (! $question) {
            return redirect()->back();
        }

        $this->attempts->answer($grade, $question, $validated);

        return redirect()->back();
    }

    public function toggleFlagQuestion(Request $request)
    {
        $request->validate([
            'answer_id' => 'required|exists:answers,id',
        ]);

        $answer = Answer::with('grade')
            ->where('student_id', auth()->guard('student')->user()->id)
            ->findOrFail($request->answer_id);

        if (! $answer->grade || $answer->grade->archived_at !== null || $answer->grade->end_time !== null) {
            return redirect()->back();
        }

        if (! $this->deviceLocks->ensureAllowed($request, $answer->grade)) {
            return redirect()->route('student.dashboard')->withErrors([
                'exam_device' => 'Ujian ini sudah dikunci pada browser/perangkat lain.',
            ]);
        }

        $answer->update([
            'is_flagged' => ! $answer->is_flagged,
        ]);

        return redirect()->back();
    }

    /**
     * endExam
     *
     * @param  mixed  $request
     * @return void
     */
    public function endExam(EndStudentExamRequest $request)
    {
        $validated = $request->validated();

        // update nilai di table grades
        $grade = Grade::where('exam_id', $validated['exam_id'])
            ->where('exam_session_id', $validated['exam_session_id'])
            ->where('student_id', auth()->guard('student')->user()->id)
            ->active()
            ->first();

        if ($grade && ! $this->deviceLocks->ensureAllowed($request, $grade)) {
            return redirect()->route('student.dashboard')->withErrors([
                'exam_device' => 'Ujian ini sudah dikunci pada browser/perangkat lain.',
            ]);
        }

        if ($grade && $grade->end_time === null) {
            $this->scoring->finish($grade, ($validated['ended_reason'] ?? null) === 'time_expired' ? 'time_expired' : 'submitted');
        }

        // redirect hasil
        return redirect()->route('student.exams.resultExam', $validated['exam_group_id']);
    }

    /**
     * resultExam
     *
     * @param  mixed  $id
     * @return void
     */
    public function resultExam($exam_group_id)
    {
        $student = auth()->guard('student')->user();

        // get exam group
        $exam_group = $this->attempts->examGroupForStudent($exam_group_id, $student);

        if (! $exam_group) {
            return redirect()->route('student.dashboard');
        }

        // get grade / nilai
        $grade = $this->attempts->activeGradeFor($exam_group, $student);

        $resultPublished = $grade?->resultIsPublished() ?? false;
        $gradePayload = $grade?->toArray();
        $showScore = $resultPublished && in_array($exam_group->exam->result_visibility, ['score_only', 'score_and_review'], true);
        $showReview = $resultPublished && $exam_group->exam->result_visibility === 'score_and_review';

        if (! $showScore && $gradePayload) {
            $gradePayload['total_correct'] = null;
            $gradePayload['grade'] = null;
        }

        // return with inertia
        return inertia('Student/Exams/Result', [
            'exam_group' => $exam_group,
            'grade' => $gradePayload,
            'result_published' => $resultPublished,
            'answers' => $showReview && $exam_group->exam->show_answer === 'Y'
                ? Answer::with('question')
                    ->where(function ($query) use ($grade) {
                        $query->where('grade_id', $grade->id)->orWhereNull('grade_id');
                    })
                    ->where('exam_id', $exam_group->exam->id)
                    ->where('exam_session_id', $exam_group->exam_session->id)
                    ->where('student_id', auth()->guard('student')->user()->id)
                    ->orderBy('question_order')
                    ->get()
                : [],
        ]);
    }

    private function studentIsTooLateToEnter(ExamGroup $examGroup, Grade $grade): bool
    {
        if ($grade->start_time !== null || $examGroup->exam->late_entry_limit_minutes === null) {
            return false;
        }

        return now()->greaterThan($examGroup->exam_session->start_time->copy()->addMinutes($examGroup->exam->late_entry_limit_minutes));
    }

    private function recordDeviceMismatchEvent(Request $request, Grade $grade): void
    {
        $grade->load('exam');

        if ($grade->end_time !== null || $grade->exam->anti_cheat_enabled !== 'Y') {
            return;
        }

        $duplicateKey = 'anti-cheat-device-mismatch:'.$grade->id;

        if (! Cache::add($duplicateKey, true, now()->addSeconds(10))) {
            return;
        }

        ExamCheatEvent::create([
            'grade_id' => $grade->id,
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'student_id' => $grade->student_id,
            'event_type' => 'device_mismatch',
            'severity' => 'high',
            'metadata' => [
                'locked_ip_address' => $grade->locked_ip_address,
                'current_ip_address' => $request->ip(),
                'current_user_agent' => $request->userAgent(),
            ],
        ]);

        $grade->increment('anti_cheat_violation_count');
    }

    /**
     * @return array<string, mixed>
     */
    private function antiCheatResponse(Grade $grade): array
    {
        $exam_group = ExamGroup::where('exam_id', $grade->exam_id)
            ->where('exam_session_id', $grade->exam_session_id)
            ->where('student_id', $grade->student_id)
            ->first();

        return [
            'ended' => $grade->end_time !== null,
            'violation_count' => $grade->anti_cheat_violation_count,
            'violation_limit' => $grade->exam->anti_cheat_violation_limit,
            'redirect_url' => $exam_group ? route('student.exams.resultExam', $exam_group->id) : null,
        ];
    }
}
