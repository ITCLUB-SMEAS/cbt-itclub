<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportQuestionsRequest;
use App\Http\Requests\StoreExamRequest;
use App\Http\Requests\StoreQuestionRequest;
use App\Imports\QuestionsImport;
use App\Imports\QuestionsPreviewImport;
use App\Jobs\ImportQuestionsJob;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\Question;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ExamController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        // get exams
        $exams = Exam::when(request()->q, function ($exams) {
            $exams = $exams->where('title', 'like', '%'.request()->q.'%');
        })->visibleTo(auth()->user())->with('lesson', 'classroom', 'questions')->latest()->paginate(5);

        // append query string to pagination links
        $exams->appends(['q' => request()->q]);

        // render with inertia
        return inertia('Admin/Exams/Index', [
            'exams' => $exams,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        // get lessons
        $lessons = $this->lessonsForUser();

        // get classrooms
        $classrooms = $this->classroomsForUser();

        // render with inertia
        return inertia('Admin/Exams/Create', [
            'lessons' => $lessons,
            'classrooms' => $classrooms,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(StoreExamRequest $request)
    {
        $validated = $request->validated();
        abort_unless($this->canUseAcademicScope((int) $validated['classroom_id'], (int) $validated['lesson_id']), 403);

        // create exam
        $exam = Exam::create([
            'title' => $validated['title'],
            'lesson_id' => $validated['lesson_id'],
            'classroom_id' => $validated['classroom_id'],
            'duration' => $validated['duration'],
            'passing_grade' => $validated['passing_grade'],
            'max_attempts' => $validated['max_attempts'],
            'late_entry_limit_minutes' => $validated['late_entry_limit_minutes'] ?? null,
            'description' => $validated['description'],
            'random_question' => $validated['random_question'],
            'random_answer' => $validated['random_answer'],
            'show_answer' => $validated['show_answer'],
            'result_visibility' => $validated['result_visibility'],
            'anti_cheat_enabled' => $validated['anti_cheat_enabled'],
            'anti_cheat_violation_limit' => $validated['anti_cheat_violation_limit'],
            'audio_monitoring_enabled' => $validated['audio_monitoring_enabled'],
            'audio_noise_threshold' => $validated['audio_noise_threshold'],
            'audio_noise_duration_seconds' => $validated['audio_noise_duration_seconds'],
            'audio_noise_cooldown_seconds' => $validated['audio_noise_cooldown_seconds'],
        ]);

        AuditLog::record('exam.created', $exam, 'Ujian dibuat.');

        // redirect
        return redirect()->route('admin.exams.index');

    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function show($id)
    {
        // get exam
        $exam = Exam::visibleTo(auth()->user())->with('lesson', 'classroom')->findOrFail($id);

        // get relation questions with pagination
        $exam->setRelation('questions', $exam->questions()->paginate(5));

        // render with inertia
        return inertia('Admin/Exams/Show', [
            'exam' => $exam,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        // get exam
        $exam = Exam::visibleTo(auth()->user())->findOrFail($id);

        // get lessons
        $lessons = $this->lessonsForUser();

        // get classrooms
        $classrooms = $this->classroomsForUser();

        // render with inertia
        return inertia('Admin/Exams/Edit', [
            'exam' => $exam,
            'lessons' => $lessons,
            'classrooms' => $classrooms,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function update(StoreExamRequest $request, Exam $exam)
    {
        $validated = $request->validated();
        abort_unless(auth()->user()->canAccessExam($exam), 403);
        abort_unless($this->canUseAcademicScope((int) $validated['classroom_id'], (int) $validated['lesson_id']), 403);

        // update exam
        $exam->update([
            'title' => $validated['title'],
            'lesson_id' => $validated['lesson_id'],
            'classroom_id' => $validated['classroom_id'],
            'duration' => $validated['duration'],
            'passing_grade' => $validated['passing_grade'],
            'max_attempts' => $validated['max_attempts'],
            'late_entry_limit_minutes' => $validated['late_entry_limit_minutes'] ?? null,
            'description' => $validated['description'],
            'random_question' => $validated['random_question'],
            'random_answer' => $validated['random_answer'],
            'show_answer' => $validated['show_answer'],
            'result_visibility' => $validated['result_visibility'],
            'anti_cheat_enabled' => $validated['anti_cheat_enabled'],
            'anti_cheat_violation_limit' => $validated['anti_cheat_violation_limit'],
            'audio_monitoring_enabled' => $validated['audio_monitoring_enabled'],
            'audio_noise_threshold' => $validated['audio_noise_threshold'],
            'audio_noise_duration_seconds' => $validated['audio_noise_duration_seconds'],
            'audio_noise_cooldown_seconds' => $validated['audio_noise_cooldown_seconds'],
        ]);

        AuditLog::record('exam.updated', $exam, 'Ujian diperbarui.');

        // redirect
        return redirect()->route('admin.exams.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        // get exam
        $exam = Exam::visibleTo(auth()->user())->findOrFail($id);

        AuditLog::record('exam.deleted', $exam, 'Ujian dihapus.', [
            'title' => $exam->title,
        ]);

        // delete exam
        $exam->delete();

        // redirect
        return redirect()->route('admin.exams.index');
    }

    /**
     * createQuestion
     *
     * @param  mixed  $exam
     * @return void
     */
    public function createQuestion(Exam $exam)
    {
        abort_unless(auth()->user()->canAccessExam($exam), 403);

        // render with inertia
        return inertia('Admin/Questions/Create', [
            'exam' => $exam,
        ]);
    }

    /**
     * storeQuestion
     *
     * @param  mixed  $request
     * @param  mixed  $exam
     * @return void
     */
    public function storeQuestion(StoreQuestionRequest $request, Exam $exam)
    {
        abort_unless(auth()->user()->canAccessExam($exam), 403);

        $validated = $request->validated();

        // create question
        $question = Question::create([
            'exam_id' => $exam->id,
            ...$this->questionPayload($validated),
        ]);

        AuditLog::record('question.created', $question, 'Soal dibuat.', [
            'exam_id' => $exam->id,
        ]);

        // redirect
        return redirect()->route('admin.exams.show', $exam->id);
    }

    /**
     * editQuestion
     *
     * @param  mixed  $exam
     * @param  mixed  $question
     * @return void
     */
    public function editQuestion(Exam $exam, Question $question)
    {
        abort_unless(auth()->user()->canAccessExam($exam), 403);

        $this->ensureQuestionBelongsToExam($exam, $question);

        // render with inertia
        return inertia('Admin/Questions/Edit', [
            'exam' => $exam,
            'question' => $question,
        ]);
    }

    /**
     * updateQuestion
     *
     * @param  mixed  $request
     * @param  mixed  $exam
     * @param  mixed  $question
     * @return void
     */
    public function updateQuestion(StoreQuestionRequest $request, Exam $exam, Question $question)
    {
        abort_unless(auth()->user()->canAccessExam($exam), 403);

        $this->ensureQuestionBelongsToExam($exam, $question);

        $validated = $request->validated();

        // update question
        $question->update($this->questionPayload($validated));

        AuditLog::record('question.updated', $question, 'Soal diperbarui.', [
            'exam_id' => $exam->id,
        ]);

        // redirect
        return redirect()->route('admin.exams.show', $exam->id);
    }

    /**
     * destroyQuestion
     *
     * @param  mixed  $exam
     * @param  mixed  $question
     * @return void
     */
    public function destroyQuestion(Exam $exam, Question $question)
    {
        abort_unless(auth()->user()->canAccessExam($exam), 403);

        $this->ensureQuestionBelongsToExam($exam, $question);

        AuditLog::record('question.deleted', $question, 'Soal dihapus.', [
            'exam_id' => $exam->id,
        ]);

        // delete question
        $question->delete();

        // redirect
        return redirect()->route('admin.exams.show', $exam->id);
    }

    /**
     * import
     *
     * @return void
     */
    public function import(Exam $exam)
    {
        abort_unless(auth()->user()->canAccessExam($exam), 403);

        return inertia('Admin/Questions/Import', [
            'exam' => $exam,
            'preview' => session($this->questionImportPreviewKey($exam), [
                'rows' => [],
            ]),
        ]);
    }

    public function previewImport(ImportQuestionsRequest $request, Exam $exam)
    {
        abort_unless(auth()->user()->canAccessExam($exam), 403);

        $rows = Excel::toCollection(new QuestionsPreviewImport, $request->file('file'))
            ->first(default: collect())
            ->take(50)
            ->map(fn ($row) => $this->normalizeImportRow($row->toArray()))
            ->filter(fn ($row) => filled($row['question']))
            ->values()
            ->all();

        session()->put($this->questionImportPreviewKey($exam), [
            'rows' => $rows,
            'total' => count($rows),
        ]);

        return redirect()->route('admin.exam.questionImport', $exam->id);
    }

    /**
     * storeImport
     *
     * @param  mixed  $request
     * @return void
     */
    public function storeImport(ImportQuestionsRequest $request, Exam $exam)
    {
        abort_unless(auth()->user()->canAccessExam($exam), 403);

        if ($request->boolean('use_preview')) {
            $preview = session($this->questionImportPreviewKey($exam), [
                'rows' => [],
            ]);

            validator($preview['rows'], [
                '*.type' => ['required', 'in:multiple_choice,essay'],
                '*.question' => ['required', 'string'],
                '*.option_1' => ['required_if:*.type,multiple_choice', 'nullable', 'string'],
                '*.option_2' => ['required_if:*.type,multiple_choice', 'nullable', 'string'],
                '*.answer' => ['required_if:*.type,multiple_choice', 'nullable', 'integer', 'min:1', 'max:5'],
                '*.difficulty' => ['required', 'in:easy,medium,hard'],
            ])->validate();

            foreach ($preview['rows'] as $row) {
                Question::create([
                    'exam_id' => $exam->id,
                    ...$this->questionPayload($row),
                ]);
            }

            session()->forget($this->questionImportPreviewKey($exam));

            AuditLog::record('questions.imported', $exam, 'Soal diimport dari preview.', [
                'count' => count($preview['rows']),
            ]);

            return redirect()->route('admin.exams.show', $exam->id);
        }

        if (config('operations.async_imports')) {
            $path = $request->file('file')->store('imports/questions');

            ImportQuestionsJob::dispatch($exam->id, $path)->onQueue('imports');

            AuditLog::record('questions.import_queued', $exam, 'Import soal masuk antrean.', [
                'path' => $path,
            ]);

            return redirect()->route('admin.exams.show', $exam->id)->with('success', 'Import soal sedang diproses di background.');
        }

        // import data
        Excel::import(new QuestionsImport($exam), $request->file('file'));

        AuditLog::record('questions.imported', $exam, 'Soal diimport dari file.');

        // redirect
        return redirect()->route('admin.exams.show', $exam->id);
    }

    public function clone(Exam $exam)
    {
        abort_unless(auth()->user()->canAccessExam($exam), 403);

        $clonedExam = DB::transaction(function () use ($exam) {
            $exam->load('questions');

            $clonedExam = $exam->replicate();
            $clonedExam->title = 'Salinan '.$exam->title;
            $clonedExam->save();

            foreach ($exam->questions as $question) {
                $clonedQuestion = $question->replicate();
                $clonedQuestion->exam_id = $clonedExam->id;
                $clonedQuestion->save();
            }

            AuditLog::record('exam.cloned', $clonedExam, 'Ujian diduplikasi.', [
                'source_exam_id' => $exam->id,
                'question_count' => $exam->questions->count(),
            ]);

            return $clonedExam;
        });

        return redirect()->route('admin.exams.show', $clonedExam->id);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function questionPayload(array $data): array
    {
        $type = $data['type'] ?? 'multiple_choice';

        return [
            'type' => $type,
            'question' => $data['question'],
            'option_1' => $type === 'essay' ? null : ($data['option_1'] ?? null),
            'option_2' => $type === 'essay' ? null : ($data['option_2'] ?? null),
            'option_3' => $type === 'essay' ? null : ($data['option_3'] ?? null),
            'option_4' => $type === 'essay' ? null : ($data['option_4'] ?? null),
            'option_5' => $type === 'essay' ? null : ($data['option_5'] ?? null),
            'answer' => $type === 'essay' ? null : ($data['answer'] ?? null),
            'category' => $data['category'] ?? null,
            'difficulty' => $data['difficulty'] ?? 'medium',
            'explanation' => $data['explanation'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeImportRow(array $row): array
    {
        return [
            'type' => $row['type'] ?? 'multiple_choice',
            'question' => $row['question'] ?? null,
            'option_1' => $row['option_1'] ?? null,
            'option_2' => $row['option_2'] ?? null,
            'option_3' => $row['option_3'] ?? null,
            'option_4' => $row['option_4'] ?? null,
            'option_5' => $row['option_5'] ?? null,
            'answer' => $row['answer'] ?? null,
            'category' => $row['category'] ?? null,
            'difficulty' => $row['difficulty'] ?? 'medium',
            'explanation' => $row['explanation'] ?? null,
        ];
    }

    private function questionImportPreviewKey(Exam $exam): string
    {
        return 'question_import_preview_'.$exam->id;
    }

    private function ensureQuestionBelongsToExam(Exam $exam, Question $question): void
    {
        abort_unless($question->exam_id === $exam->id, 404);
    }

    private function classroomsForUser()
    {
        $user = auth()->user();

        if ($user->hasUnrestrictedAcademicScope()) {
            return Classroom::all();
        }

        return Classroom::whereIn('id', $user->scopedClassroomIds())->get();
    }

    private function lessonsForUser()
    {
        $user = auth()->user();

        if ($user->hasUnrestrictedAcademicScope()) {
            return Lesson::all();
        }

        return Lesson::whereIn('id', $user->scopedLessonIds())->get();
    }

    private function canUseAcademicScope(int $classroomId, int $lessonId): bool
    {
        $user = auth()->user();

        return $user->hasUnrestrictedAcademicScope()
            || (in_array($classroomId, $user->scopedClassroomIds(), true)
                && in_array($lessonId, $user->scopedLessonIds(), true));
    }

}
