<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamCheatEvent;
use App\Models\ExamGroup;
use App\Models\ExamSession;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminOperationalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_proctor_can_monitor_but_cannot_manage_exams(): void
    {
        $proctor = User::factory()->create([
            'role' => 'proctor',
        ]);

        $this
            ->actingAs($proctor)
            ->get(route('admin.monitoring.index'))
            ->assertOk();

        $this
            ->actingAs($proctor)
            ->get(route('admin.exams.index'))
            ->assertForbidden();
    }

    public function test_proctor_cannot_open_reports_or_grade_reviews(): void
    {
        $proctor = User::factory()->create([
            'role' => 'proctor',
        ]);
        [$grade] = $this->createEssayAttempt();

        $this
            ->actingAs($proctor)
            ->get(route('admin.reports.index'))
            ->assertForbidden();

        $this
            ->actingAs($proctor)
            ->get(route('admin.reports.grades.show', $grade->id))
            ->assertForbidden();
    }

    public function test_admin_can_clone_exam_with_questions_and_audit_log(): void
    {
        $admin = User::factory()->create();
        [$exam, $question] = $this->createExamWithQuestion();

        $this
            ->actingAs($admin)
            ->post(route('admin.exams.clone', $exam->id))
            ->assertRedirect();

        $clonedExam = Exam::where('id', '!=', $exam->id)->firstOrFail();

        $this->assertSame('Salinan '.$exam->title, $clonedExam->title);
        $this->assertSame(1, $clonedExam->questions()->count());
        $this->assertDatabaseHas('questions', [
            'exam_id' => $clonedExam->id,
            'question' => $question->question,
            'type' => 'multiple_choice',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'exam.cloned',
            'auditable_type' => Exam::class,
            'auditable_id' => $clonedExam->id,
        ]);
    }

    public function test_question_routes_reject_questions_that_do_not_belong_to_the_exam(): void
    {
        $admin = User::factory()->create();
        [$exam] = $this->createExamWithQuestion();
        [, $otherQuestion] = $this->createExamWithQuestion();

        $this
            ->actingAs($admin)
            ->get(route('admin.exams.editQuestion', [$exam->id, $otherQuestion->id]))
            ->assertNotFound();

        $this
            ->actingAs($admin)
            ->put(route('admin.exams.updateQuestion', [$exam->id, $otherQuestion->id]), [
                'type' => 'multiple_choice',
                'question' => 'Soal hasil serangan',
                'option_1' => 'A',
                'option_2' => 'B',
                'answer' => 1,
                'difficulty' => 'easy',
            ])
            ->assertNotFound();

        $this->assertNotSame('Soal hasil serangan', $otherQuestion->fresh()->question);
    }

    public function test_enrolling_students_uses_the_exam_session_exam_and_ignores_tampered_exam_id(): void
    {
        $admin = User::factory()->create();
        [$exam] = $this->createExamWithQuestion();
        [$otherExam] = $this->createExamWithQuestion();
        $student = Student::create([
            'classroom_id' => $exam->classroom_id,
            'nisn' => fake()->unique()->numberBetween(100000, 999999),
            'name' => fake()->name(),
            'password' => 'password',
            'gender' => 'L',
        ]);
        $examSession = ExamSession::create([
            'exam_id' => $exam->id,
            'title' => 'Sesi Enrol '.uniqid(),
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(2),
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.exam_sessions.storeEnrolle', $examSession->id), [
                'exam_id' => $otherExam->id,
                'student_id' => [$student->id],
            ])
            ->assertRedirect(route('admin.exam_sessions.show', $examSession->id));

        $this->assertDatabaseHas('exam_groups', [
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'student_id' => $student->id,
        ]);
        $this->assertDatabaseMissing('exam_groups', [
            'exam_id' => $otherExam->id,
            'exam_session_id' => $examSession->id,
            'student_id' => $student->id,
        ]);
    }

    public function test_reports_filter_by_selected_exam_session_not_the_first_session(): void
    {
        $admin = User::factory()->create();
        [$exam] = $this->createExamWithQuestion();
        $student = Student::create([
            'classroom_id' => $exam->classroom_id,
            'nisn' => fake()->unique()->numberBetween(100000, 999999),
            'name' => fake()->name(),
            'password' => 'password',
            'gender' => 'L',
        ]);
        $firstSession = ExamSession::create([
            'exam_id' => $exam->id,
            'title' => 'Sesi Pertama',
            'start_time' => now()->subHours(2),
            'end_time' => now()->subHour(),
        ]);
        $secondSession = ExamSession::create([
            'exam_id' => $exam->id,
            'title' => 'Sesi Kedua',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        Grade::create([
            'exam_id' => $exam->id,
            'exam_session_id' => $firstSession->id,
            'student_id' => $student->id,
            'duration' => 0,
            'start_time' => now()->subHours(2),
            'end_time' => now()->subHour(),
            'total_correct' => 1,
            'grade' => 40,
            'anti_cheat_violation_count' => 0,
            'ended_reason' => 'submitted',
        ]);
        $secondGrade = Grade::create([
            'exam_id' => $exam->id,
            'exam_session_id' => $secondSession->id,
            'student_id' => $student->id,
            'duration' => 0,
            'start_time' => now()->subMinutes(30),
            'end_time' => now(),
            'total_correct' => 1,
            'grade' => 90,
            'anti_cheat_violation_count' => 0,
            'ended_reason' => 'submitted',
        ]);

        $this
            ->actingAs($admin)
            ->get(route('admin.reports.filter', [
                'exam_id' => $exam->id,
                'exam_session_id' => $secondSession->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Reports/Index')
                ->has('grades.data', 1)
                ->where('grades.data.0.id', $secondGrade->id)
                ->where('filters.exam_id', (string) $exam->id)
                ->where('filters.exam_session_id', (string) $secondSession->id)
            );
    }

    public function test_admin_can_view_audit_logs(): void
    {
        $admin = User::factory()->create();
        [$exam] = $this->createExamWithQuestion();

        AuditLog::record(
            event: 'exam.created',
            auditable: $exam,
            description: 'Ujian dibuat.',
            user: $admin,
        );

        $this
            ->actingAs($admin)
            ->get(route('admin.audit_logs.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/AuditLogs/Index')
                ->where('audit_logs.data.0.event', 'exam.created')
                ->where('audit_logs.data.0.user.name', $admin->name)
            );
    }

    public function test_admin_can_grade_essay_answer_and_recalculate_exam_score(): void
    {
        $admin = User::factory()->create();
        [$grade, $answer] = $this->createEssayAttempt();

        $this
            ->actingAs($admin)
            ->put(route('admin.reports.answers.grade', $answer->id), [
                'score' => 85,
            ])
            ->assertRedirect(route('admin.reports.grades.show', $grade->id));

        $answer->refresh();
        $grade->refresh();

        $this->assertSame('85.00', (string) $answer->score);
        $this->assertSame($admin->id, $answer->graded_by);
        $this->assertNotNull($answer->graded_at);
        $this->assertEquals(85.00, (float) $grade->grade);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'answer.graded',
            'auditable_type' => Answer::class,
            'auditable_id' => $answer->id,
        ]);
    }

    public function test_question_import_preview_lists_rows_without_creating_questions(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        [$exam] = $this->createExamWithQuestion();
        $file = UploadedFile::fake()->createWithContent(
            'questions.csv',
            "question,option_1,option_2,option_3,option_4,option_5,answer,type,category,difficulty,explanation\n".
            "Berapa 2+2?,4,5,,,,1,multiple_choice,Aritmetika,easy,Pembahasan singkat\n"
        );

        $this
            ->actingAs($admin)
            ->post(route('admin.exam.questionImportPreview', $exam->id), [
                'file' => $file,
            ])
            ->assertRedirect(route('admin.exam.questionImport', $exam->id));

        $this
            ->actingAs($admin)
            ->get(route('admin.exam.questionImport', $exam->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Questions/Import')
                ->where('preview.rows.0.question', 'Berapa 2+2?')
                ->where('preview.rows.0.type', 'multiple_choice')
            );

        $this->assertSame(1, $exam->questions()->count());
    }

    public function test_imports_reject_oversized_or_wrong_extension_files(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        [$exam] = $this->createExamWithQuestion();

        $this
            ->actingAs($admin)
            ->post(route('admin.students.storeImport'), [
                'file' => UploadedFile::fake()->create('students.txt', 1, 'text/plain'),
            ])
            ->assertSessionHasErrors('file');

        $this
            ->actingAs($admin)
            ->post(route('admin.exam.questionImportPreview', $exam->id), [
                'file' => UploadedFile::fake()->create('questions.txt', 1, 'text/plain'),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_exam_session_end_time_must_be_after_start_time(): void
    {
        $admin = User::factory()->create();
        [$exam] = $this->createExamWithQuestion();

        $this
            ->actingAs($admin)
            ->post(route('admin.exam_sessions.store'), [
                'title' => 'Sesi Tidak Valid',
                'exam_id' => $exam->id,
                'start_time' => '2026-05-13 10:00:00',
                'end_time' => '2026-05-13 09:59:00',
            ])
            ->assertSessionHasErrors('end_time');
    }

    public function test_reports_filter_returns_paginated_grades(): void
    {
        $admin = User::factory()->create();
        [$exam] = $this->createExamWithQuestion();
        $examSession = ExamSession::create([
            'exam_id' => $exam->id,
            'title' => 'Sesi Laporan Banyak',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        for ($i = 1; $i <= 55; $i++) {
            $student = Student::create([
                'classroom_id' => $exam->classroom_id,
                'nisn' => 900000 + $i,
                'name' => 'Siswa '.$i,
                'password' => bcrypt('password'),
                'gender' => 'L',
            ]);

            Grade::create([
                'exam_id' => $exam->id,
                'exam_session_id' => $examSession->id,
                'student_id' => $student->id,
                'duration' => 0,
                'start_time' => now()->subMinutes(30),
                'end_time' => now(),
                'total_correct' => 1,
                'grade' => 80,
                'anti_cheat_violation_count' => 0,
                'ended_reason' => 'submitted',
            ]);
        }

        $this
            ->actingAs($admin)
            ->get(route('admin.reports.filter', [
                'exam_id' => $exam->id,
                'exam_session_id' => $examSession->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Reports/Index')
                ->has('grades.data', 25)
                ->where('grades.total', 55)
            );
    }

    public function test_exam_and_question_rich_text_is_sanitized_before_rendering(): void
    {
        $admin = User::factory()->create();
        $classroom = Classroom::create([
            'title' => 'XII IPA Sanitasi',
        ]);
        $lesson = Lesson::create([
            'title' => 'Biologi Sanitasi',
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.exams.store'), [
                'title' => 'Ujian Sanitasi',
                'lesson_id' => $lesson->id,
                'classroom_id' => $classroom->id,
                'duration' => 60,
                'passing_grade' => 75,
                'max_attempts' => 1,
                'late_entry_limit_minutes' => null,
                'description' => '<p onclick="alert(1)">Aman<script>alert(1)</script></p>',
                'random_question' => 'N',
                'random_answer' => 'N',
                'show_answer' => 'Y',
                'result_visibility' => 'score_and_review',
                'anti_cheat_enabled' => 'Y',
                'anti_cheat_violation_limit' => 3,
            ])
            ->assertRedirect(route('admin.exams.index'));

        $exam = Exam::where('title', 'Ujian Sanitasi')->firstOrFail();

        $this
            ->actingAs($admin)
            ->post(route('admin.exams.storeQuestion', $exam->id), [
                'type' => 'multiple_choice',
                'question' => '<p>Soal <strong>aman</strong><img src="javascript:alert(1)" onerror="alert(1)"></p>',
                'option_1' => '<span onclick="alert(1)">A</span>',
                'option_2' => '<script>alert(1)</script>B',
                'answer' => 1,
                'difficulty' => 'easy',
                'explanation' => '<a href="javascript:alert(1)">bahaya</a>',
            ])
            ->assertRedirect(route('admin.exams.show', $exam->id));

        $question = $exam->questions()->firstOrFail();

        $this->assertStringNotContainsString('<script', $exam->fresh()->description);
        $this->assertStringNotContainsString('onclick', $exam->fresh()->description);
        $this->assertStringNotContainsString('javascript:', $question->question);
        $this->assertStringNotContainsString('onerror', $question->question);
        $this->assertStringNotContainsString('<script', $question->option_2);
        $this->assertStringNotContainsString('javascript:', $question->explanation);
    }

    public function test_admin_can_manage_users_and_records_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this
            ->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Users/Index')
            );

        $this
            ->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Guru Matematika',
                'email' => 'guru@example.test',
                'password' => 'password123',
                'role' => 'teacher',
            ])
            ->assertRedirect(route('admin.users.index'));

        $createdUser = User::where('email', 'guru@example.test')->firstOrFail();

        $this->assertSame('teacher', $createdUser->role);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'user.created',
            'auditable_type' => User::class,
            'auditable_id' => $createdUser->id,
        ]);
    }

    public function test_teacher_cannot_manage_admin_users(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);

        $this
            ->actingAs($teacher)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_student_cannot_view_result_until_admin_publishes_grade(): void
    {
        $admin = User::factory()->create();
        [$grade] = $this->createEssayAttempt();
        $examGroup = ExamGroup::where('exam_id', $grade->exam_id)
            ->where('exam_session_id', $grade->exam_session_id)
            ->where('student_id', $grade->student_id)
            ->firstOrFail();

        $this
            ->actingAs($grade->student, 'student')
            ->get(route('student.exams.resultExam', $examGroup->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Exams/Result')
                ->where('result_published', false)
                ->where('answers', [])
            );

        $this
            ->actingAs($admin)
            ->put(route('admin.reports.grades.publish', $grade->id))
            ->assertRedirect(route('admin.reports.grades.show', $grade->id));

        $this->assertNotNull($grade->fresh()->result_published_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'grade.published',
            'auditable_type' => Grade::class,
            'auditable_id' => $grade->id,
        ]);

        $this
            ->actingAs($grade->student, 'student')
            ->get(route('student.exams.resultExam', $examGroup->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Exams/Result')
                ->where('result_published', true)
                ->where('answers.0.essay_answer', 'Fotosintesis mengubah cahaya menjadi energi.')
            );
    }

    public function test_admin_can_reset_grade_attempt_for_remedial(): void
    {
        $admin = User::factory()->create();
        [$grade, $answer] = $this->createEssayAttempt();

        $grade->exam->update([
            'max_attempts' => 2,
        ]);

        $grade->update([
            'start_time' => now()->subMinutes(30),
            'end_time' => now(),
            'duration' => 0,
            'total_correct' => 1,
            'grade' => 80,
            'anti_cheat_violation_count' => 2,
            'ended_reason' => 'submitted',
            'result_published_at' => now(),
        ]);

        ExamCheatEvent::create([
            'grade_id' => $grade->id,
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'student_id' => $grade->student_id,
            'event_type' => 'tab_hidden',
            'metadata' => ['source' => 'test'],
        ]);

        $this
            ->actingAs($admin)
            ->put(route('admin.reports.grades.reset', $grade->id))
            ->assertRedirect();

        $grade->refresh();
        $newGrade = Grade::active()
            ->where('exam_id', $grade->exam_id)
            ->where('exam_session_id', $grade->exam_session_id)
            ->where('student_id', $grade->student_id)
            ->firstOrFail();

        $this->assertNotNull($grade->archived_at);
        $this->assertSame(1, $grade->attempt_number);
        $this->assertSame(2, $newGrade->attempt_number);
        $this->assertSame($grade->id, $newGrade->previous_grade_id);
        $this->assertNull($newGrade->start_time);
        $this->assertNull($newGrade->end_time);
        $this->assertSame($grade->exam->duration * 60000, $newGrade->duration);
        $this->assertSame(0, $newGrade->total_correct);
        $this->assertEquals(0.0, (float) $newGrade->grade);
        $this->assertSame(0, $newGrade->anti_cheat_violation_count);
        $this->assertNull($newGrade->ended_reason);
        $this->assertNull($newGrade->result_published_at);
        $this->assertDatabaseHas('answers', [
            'id' => $answer->id,
        ]);
        $this->assertDatabaseHas('exam_cheat_events', [
            'grade_id' => $grade->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'grade.reset',
            'auditable_type' => Grade::class,
            'auditable_id' => $newGrade->id,
        ]);
    }

    public function test_dashboard_shows_teacher_task_summary(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);
        [$grade, $answer] = $this->createEssayAttempt();

        $this
            ->actingAs($teacher)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('task_summary.ungraded_essay_count', 1)
                ->where('task_summary.unpublished_grade_count', 1)
                ->where('teacher_tasks.ungraded_essays.0.answer_id', $answer->id)
                ->where('teacher_tasks.ungraded_essays.0.student_name', $grade->student->name)
                ->where('teacher_tasks.unpublished_grades.0.grade_id', $grade->id)
                ->where('teacher_tasks.unpublished_grades.0.review_url', route('admin.reports.grades.show', $grade->id))
            );
    }

    /**
     * @return array{0: Exam, 1: Question}
     */
    private function createExamWithQuestion(): array
    {
        $classroom = Classroom::create([
            'title' => 'XII IPA '.uniqid(),
        ]);

        $lesson = Lesson::create([
            'title' => 'Matematika '.uniqid(),
        ]);

        $exam = Exam::create([
            'title' => 'Ujian Operasional '.uniqid(),
            'lesson_id' => $lesson->id,
            'classroom_id' => $classroom->id,
            'duration' => 60,
            'description' => 'Ujian test',
            'random_question' => 'N',
            'random_answer' => 'N',
            'show_answer' => 'Y',
            'anti_cheat_enabled' => 'Y',
            'anti_cheat_violation_limit' => 3,
        ]);

        $question = Question::create([
            'exam_id' => $exam->id,
            'question' => '1 + 1 = ?',
            'option_1' => '2',
            'option_2' => '3',
            'answer' => 1,
            'type' => 'multiple_choice',
            'difficulty' => 'easy',
            'category' => 'Aritmetika',
            'explanation' => 'Pembahasan singkat.',
        ]);

        return [$exam, $question];
    }

    /**
     * @return array{0: Grade, 1: Answer}
     */
    private function createEssayAttempt(): array
    {
        [$exam] = $this->createExamWithQuestion();

        $essayQuestion = Question::create([
            'exam_id' => $exam->id,
            'question' => 'Jelaskan proses fotosintesis.',
            'type' => 'essay',
            'difficulty' => 'medium',
            'category' => 'Biologi',
            'answer' => null,
        ]);

        $student = Student::create([
            'classroom_id' => $exam->classroom_id,
            'nisn' => fake()->unique()->numberBetween(100000, 999999),
            'name' => fake()->name(),
            'password' => bcrypt('password'),
            'gender' => 'L',
        ]);

        $examSession = ExamSession::create([
            'exam_id' => $exam->id,
            'title' => 'Sesi '.uniqid(),
            'start_time' => now()->subMinute(),
            'end_time' => now()->addHour(),
        ]);

        ExamGroup::create([
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'student_id' => $student->id,
        ]);

        $grade = Grade::create([
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'student_id' => $student->id,
            'duration' => 60000,
            'start_time' => now()->subMinutes(10),
            'end_time' => now(),
            'total_correct' => 0,
            'grade' => 0,
            'anti_cheat_violation_count' => 0,
            'ended_reason' => 'submitted',
        ]);

        $answer = Answer::create([
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'grade_id' => $grade->id,
            'question_id' => $essayQuestion->id,
            'student_id' => $student->id,
            'question_order' => 1,
            'answer_order' => '',
            'answer' => 0,
            'essay_answer' => 'Fotosintesis mengubah cahaya menjadi energi.',
            'is_correct' => 'N',
        ]);

        return [$grade, $answer];
    }
}
