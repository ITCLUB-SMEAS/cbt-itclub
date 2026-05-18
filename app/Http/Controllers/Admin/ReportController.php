<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Cbt\ExamScoringAction;
use App\Exports\GradesExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\GradeEssayAnswerRequest;
use App\Http\Requests\ReportFilterRequest;
use App\Jobs\GenerateGradesExportJob;
use App\Models\Answer;
use App\Models\AuditLog;
use App\Models\Exam;
use App\Models\ExamCheatEvent;
use App\Models\ExamSession;
use App\Models\ExportJob;
use App\Models\Grade;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private ExamScoringAction $scoring) {}

    /**
     * index
     *
     * @return void
     */
    public function index()
    {
        Gate::authorize('viewAny', Grade::class);

        // geta ll exams
        $exams = Exam::visibleTo(auth()->user())->with('lesson', 'classroom')->get();

        return inertia('Admin/Reports/Index', [
            'exams' => $exams,
            'exam_sessions' => ExamSession::whereHas('exam', fn ($query) => $query->visibleTo(auth()->user()))->with('exam')->orderBy('start_time', 'desc')->get(),
            'grades' => new LengthAwarePaginator([], 0, 25),
            'filters' => [
                'exam_id' => null,
                'exam_session_id' => null,
            ],
            'export_jobs' => $this->recentExportJobs(),
        ]);
    }

    /**
     * filter
     *
     * @param  mixed  $request
     * @return void
     */
    public function filter(ReportFilterRequest $request)
    {
        Gate::authorize('viewAny', Grade::class);

        $validated = $request->validated();

        // geta ll exams
        $exams = Exam::visibleTo(auth()->user())->with('lesson', 'classroom')->get();

        // get exam
        $exam = Exam::with('lesson', 'classroom')
            ->visibleTo(auth()->user())
            ->where('id', $validated['exam_id'])
            ->first();

        if ($exam) {

            // get exam session
            $exam_session = ExamSession::where('exam_id', $exam->id)->findOrFail($validated['exam_session_id']);

            // get grades / nilai
            $grades = Grade::with('student', 'exam.classroom', 'exam.lesson', 'exam_session', 'previousGrade')
                ->where('exam_id', $exam->id)
                ->where('exam_session_id', $exam_session->id)
                ->latest('id')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (Grade $grade): Grade => $this->attachFinalGrade($grade));

        } else {
            $grades = new LengthAwarePaginator([], 0, 25);
        }

        return inertia('Admin/Reports/Index', [
            'exams' => $exams,
            'exam_sessions' => ExamSession::whereHas('exam', fn ($query) => $query->visibleTo(auth()->user()))->with('exam')->orderBy('start_time', 'desc')->get(),
            'grades' => $grades,
            'filters' => [
                'exam_id' => (string) $validated['exam_id'],
                'exam_session_id' => (string) $validated['exam_session_id'],
            ],
            'export_jobs' => $this->recentExportJobs(),
        ]);

    }

    /**
     * export
     *
     * @param  mixed  $request
     * @return void
     */
    public function export(ReportFilterRequest $request)
    {
        Gate::authorize('viewAny', Grade::class);

        $validated = $request->validated();

        // get exam
        $exam = Exam::with('lesson', 'classroom')
            ->visibleTo(auth()->user())
            ->where('id', $validated['exam_id'])
            ->firstOrFail();

        // get exam session
        $exam_session = ExamSession::where('exam_id', $exam->id)->findOrFail($validated['exam_session_id']);

        AuditLog::record('grades.exported', $exam, 'Laporan nilai diekspor.', [
            'exam_id' => $exam->id,
            'exam_session_id' => $exam_session->id,
        ]);

        if (config('operations.async_exports')) {
            $exportJob = ExportJob::create([
                'user_id' => auth()->id(),
                'type' => 'grades',
                'status' => 'queued',
                'payload' => [
                    'exam_id' => $exam->id,
                    'exam_session_id' => $exam_session->id,
                ],
                'filename' => 'grade : '.$exam->title.' — '.$exam_session->title.' — '.$exam->lesson->title.' — '.Carbon::now().'.xlsx',
            ]);

            GenerateGradesExportJob::dispatch($exportJob->id)->onQueue('exports');

            return back()->with('success', 'Export nilai sedang diproses. Cek daftar export terbaru di halaman laporan.');
        }

        return Excel::download(new GradesExport($exam->id, $exam_session->id), 'grade : '.$exam->title.' — '.$exam_session->title.' — '.$exam->lesson->title.' — '.Carbon::now().'.xlsx');
    }

    public function showGrade(Grade $grade)
    {
        Gate::authorize('view', $grade);

        $grade->load('student.classroom', 'exam.lesson', 'exam.classroom', 'exam_session');

        $answers = Answer::with('question')
            ->where(function ($query) use ($grade) {
                $query->where('grade_id', $grade->id)->orWhereNull('grade_id');
            })
            ->where('exam_id', $grade->exam_id)
            ->where('exam_session_id', $grade->exam_session_id)
            ->where('student_id', $grade->student_id)
            ->orderBy('question_order')
            ->get();

        $cheat_events = ExamCheatEvent::where('grade_id', $grade->id)
            ->latest()
            ->get();

        return inertia('Admin/Reports/Show', [
            'grade' => $grade,
            'answers' => $answers,
            'cheat_events' => $cheat_events,
            'attempt_history' => Grade::with('exam_session')
                ->where('exam_id', $grade->exam_id)
                ->where('student_id', $grade->student_id)
                ->orderBy('attempt_number')
                ->get(),
        ]);
    }

    public function gradeAnswer(GradeEssayAnswerRequest $request, Answer $answer)
    {
        $answer->load('question');

        if (! $answer->question->isEssay()) {
            abort(422, 'Hanya jawaban essay yang dapat dinilai manual.');
        }

        $grade = Grade::where('exam_id', $answer->exam_id)
            ->where('exam_session_id', $answer->exam_session_id)
            ->where('student_id', $answer->student_id)
            ->active()
            ->firstOrFail();

        Gate::authorize('gradeEssay', $grade);

        $answer->update([
            'score' => $request->validated('score'),
            'graded_at' => now(),
            'graded_by' => auth()->id(),
        ]);

        $this->scoring->recalculate($grade);

        AuditLog::record('answer.graded', $answer, 'Jawaban essay dinilai.', [
            'score' => $request->validated('score'),
            'grade_id' => $grade->id,
        ]);

        return redirect()->route('admin.reports.grades.show', $grade->id);
    }

    public function publishGrade(Grade $grade)
    {
        Gate::authorize('publish', $grade);

        $grade->update([
            'result_published_at' => now(),
        ]);

        AuditLog::record('grade.published', $grade, 'Nilai peserta dipublish.', [
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'student_id' => $grade->student_id,
        ]);

        return redirect()->route('admin.reports.grades.show', $grade->id);
    }

    public function unpublishGrade(Grade $grade)
    {
        Gate::authorize('publish', $grade);

        $grade->update([
            'result_published_at' => null,
        ]);

        AuditLog::record('grade.unpublished', $grade, 'Publish nilai peserta dibatalkan.', [
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'student_id' => $grade->student_id,
        ]);

        return redirect()->route('admin.reports.grades.show', $grade->id);
    }

    public function resetGrade(Grade $grade)
    {
        Gate::authorize('reset', $grade);

        $grade->load('exam');

        if ($grade->attempt_number >= $grade->exam->max_attempts) {
            return back()->withErrors([
                'max_attempts' => 'Batas maksimal attempt ujian sudah tercapai.',
            ]);
        }

        $newGrade = null;

        DB::transaction(function () use ($grade, &$newGrade) {
            $grade->load('exam');

            $grade->update([
                'archived_at' => now(),
            ]);

            $newGrade = Grade::create([
                'exam_id' => $grade->exam_id,
                'exam_session_id' => $grade->exam_session_id,
                'student_id' => $grade->student_id,
                'attempt_number' => $grade->attempt_number + 1,
                'previous_grade_id' => $grade->id,
                'duration' => $grade->exam->duration * 60000,
                'start_time' => null,
                'end_time' => null,
                'total_correct' => 0,
                'grade' => 0,
                'anti_cheat_violation_count' => 0,
                'ended_reason' => null,
                'result_published_at' => null,
            ]);

            AuditLog::record('grade.reset', $newGrade, 'Attempt baru dibuat untuk remedial.', [
                'previous_grade_id' => $grade->id,
                'exam_id' => $grade->exam_id,
                'exam_session_id' => $grade->exam_session_id,
                'student_id' => $grade->student_id,
            ]);
        });

        return redirect()->route('admin.reports.grades.show', $newGrade->id);
    }

    private function recentExportJobs()
    {
        return ExportJob::where('user_id', auth()->id())
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (ExportJob $exportJob): array => [
                'id' => $exportJob->id,
                'status' => $exportJob->status,
                'filename' => $exportJob->filename,
                'error' => $exportJob->error,
                'created_at' => $exportJob->created_at,
                'download_url' => $exportJob->isFinished() ? route('admin.export_jobs.download', $exportJob->id) : null,
            ]);
    }

    private function attachFinalGrade(Grade $grade): Grade
    {
        $policy = $grade->exam_session?->score_policy ?? 'latest';
        $previousGrade = $grade->previousGrade;
        $finalGrade = (float) $grade->grade;

        if ($policy === 'highest' && $previousGrade) {
            $finalGrade = max($finalGrade, (float) $previousGrade->grade);
        }

        $grade->setAttribute('final_grade', $finalGrade);

        return $grade;
    }

}
