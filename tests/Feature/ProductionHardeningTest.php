<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamCheatEvent;
use App\Models\ExamGroup;
use App\Models\ExamSession;
use App\Models\ExportJob;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Student;
use App\Models\User;
use App\Jobs\GenerateGradesExportJob;
use App\Jobs\ImportStudentsJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_admin_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_admin_routes_require_two_factor_setup_when_enabled(): void
    {
        config(['security.admin_two_factor_required' => true]);

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this
            ->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.security.two_factor'));
    }

    public function test_admin_with_confirmed_two_factor_can_access_admin_routes(): void
    {
        config(['security.admin_two_factor_required' => true]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code'])),
            'two_factor_confirmed_at' => now(),
        ]);

        $this
            ->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_security_headers_are_attached_to_web_responses(): void
    {
        config([
            'security.headers_enabled' => true,
            'security.content_security_policy_enabled' => true,
        ]);

        $this
            ->get('/')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_teacher_can_grade_essay_but_cannot_publish_or_reset_grade(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);
        $grade = Grade::factory()->create([
            'end_time' => now(),
        ]);
        $question = Question::factory()->for($grade->exam)->create([
            'type' => 'essay',
            'answer' => null,
        ]);
        $answer = \App\Models\Answer::factory()
            ->for($grade)
            ->for($grade->exam)
            ->for($grade->exam_session, 'exam_session')
            ->for($question)
            ->for($grade->student)
            ->create([
                'essay_answer' => 'Jawaban essay',
            ]);

        $this
            ->actingAs($teacher)
            ->put(route('admin.reports.answers.grade', $answer->id), [
                'score' => 80,
            ])
            ->assertRedirect(route('admin.reports.grades.show', $grade->id));

        $this
            ->actingAs($teacher)
            ->put(route('admin.reports.grades.publish', $grade->id))
            ->assertForbidden();

        $this
            ->actingAs($teacher)
            ->put(route('admin.reports.grades.reset', $grade->id))
            ->assertForbidden();
    }

    public function test_student_manual_crud_uses_strict_validation_and_audit_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $classroom = Classroom::create(['title' => 'XII Hardening']);

        $this
            ->actingAs($admin)
            ->post(route('admin.students.store'), [
                'classroom_id' => $classroom->id,
                'nisn' => 112233,
                'name' => 'Siswa Valid',
                'gender' => 'X',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertSessionHasErrors('gender');

        $this
            ->actingAs($admin)
            ->post(route('admin.students.store'), [
                'classroom_id' => $classroom->id,
                'nisn' => 112233,
                'name' => 'Siswa Valid',
                'gender' => 'L',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect(route('admin.students.index'));

        $student = Student::where('nisn', 112233)->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'student.created',
            'auditable_type' => Student::class,
            'auditable_id' => $student->id,
        ]);
    }

    public function test_question_manual_crud_uses_form_request_validation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $exam = Exam::create([
            'title' => 'Ujian Validasi',
            'lesson_id' => Lesson::create(['title' => 'Bahasa'])->id,
            'classroom_id' => Classroom::create(['title' => 'XII Bahasa'])->id,
            'duration' => 60,
            'passing_grade' => 75,
            'max_attempts' => 1,
            'late_entry_limit_minutes' => null,
            'description' => 'Test',
            'random_question' => 'N',
            'random_answer' => 'N',
            'show_answer' => 'Y',
            'result_visibility' => 'score_and_review',
            'anti_cheat_enabled' => 'Y',
            'anti_cheat_violation_limit' => 3,
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.exams.storeQuestion', $exam->id), [
                'type' => 'multiple_choice',
                'question' => '1 + 1?',
                'option_1' => '2',
                'option_2' => '3',
                'answer' => 9,
                'difficulty' => 'easy',
            ])
            ->assertSessionHasErrors('answer');
    }

    public function test_database_backup_command_can_be_disabled(): void
    {
        config(['backup.database.enabled' => false]);

        $this
            ->artisan('backup:database')
            ->expectsOutput('Database backup is disabled.')
            ->assertSuccessful();
    }

    public function test_teacher_scope_limits_visible_exams(): void
    {
        config(['permissions.restrict_staff_scope' => true]);

        $classroom = Classroom::create(['title' => 'XII Scoped']);
        $otherClassroom = Classroom::create(['title' => 'XII Outside']);
        $lesson = Lesson::create(['title' => 'Fisika Scoped']);
        $otherLesson = Lesson::create(['title' => 'Kimia Outside']);
        $visibleExam = Exam::factory()->create([
            'classroom_id' => $classroom->id,
            'lesson_id' => $lesson->id,
        ]);
        $hiddenExam = Exam::factory()->create([
            'classroom_id' => $otherClassroom->id,
            'lesson_id' => $otherLesson->id,
        ]);
        $teacher = User::factory()->create(['role' => 'teacher']);

        DB::table('user_scope_assignments')->insert([
            [
                'user_id' => $teacher->id,
                'scope_type' => 'classroom',
                'scope_id' => $classroom->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $teacher->id,
                'scope_type' => 'lesson',
                'scope_id' => $lesson->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this
            ->actingAs($teacher)
            ->get(route('admin.exams.index'))
            ->assertOk()
            ->assertSee($visibleExam->title)
            ->assertDontSee($hiddenExam->title);
    }

    public function test_grades_export_can_be_queued(): void
    {
        config(['operations.async_exports' => true]);
        Queue::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $exam = Exam::factory()->create();
        $examSession = ExamSession::factory()->for($exam)->create();
        $grade = Grade::factory()
            ->for($exam)
            ->for($examSession, 'exam_session')
            ->create();

        $this
            ->actingAs($admin)
            ->post(route('admin.reports.export.store'), [
                'exam_id' => $grade->exam_id,
                'exam_session_id' => $grade->exam_session_id,
            ])
            ->assertRedirect();

        $exportJob = ExportJob::firstOrFail();

        $this->assertSame('queued', $exportJob->status);
        Queue::assertPushed(GenerateGradesExportJob::class);
    }

    public function test_student_import_can_be_queued(): void
    {
        config(['operations.async_imports' => true]);
        Queue::fake();
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);

        $this
            ->actingAs($admin)
            ->post(route('admin.students.storeImport'), [
                'file' => UploadedFile::fake()->createWithContent('students.csv', "nisn,name,password,gender,classroom_id\n123456,Siswa Queue,secret123,L,1\n"),
            ])
            ->assertRedirect(route('admin.students.index'));

        Queue::assertPushed(ImportStudentsJob::class);
    }

    public function test_restore_command_supports_dry_run(): void
    {
        $path = storage_path('app/test-restore.sql');
        file_put_contents($path, '-- dry run');

        $this
            ->artisan('backup:restore', [
                'path' => $path,
                '--dry-run' => true,
            ])
            ->expectsOutput("Backup file is readable: {$path}")
            ->expectsOutput('Dry run completed. No database changes were made.')
            ->assertSuccessful();

        unlink($path);
    }

    public function test_monitoring_exposes_recent_high_severity_alerts(): void
    {
        $proctor = User::factory()->create(['role' => 'proctor']);
        $grade = Grade::factory()->create();

        ExamGroup::create([
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'student_id' => $grade->student_id,
        ]);

        ExamCheatEvent::create([
            'grade_id' => $grade->id,
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'student_id' => $grade->student_id,
            'event_type' => 'fullscreen_exit',
            'severity' => 'high',
            'metadata' => [],
        ]);

        $this
            ->actingAs($proctor)
            ->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('alerts', 1)
                ->where('alerts.0.event_type', 'fullscreen_exit')
            );
    }
}
