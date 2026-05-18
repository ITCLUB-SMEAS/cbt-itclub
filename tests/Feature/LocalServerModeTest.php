<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamCheatEvent;
use App\Models\ExamGroup;
use App\Models\ExamSession;
use App\Models\Grade;
use App\Models\LocalSyncSnapshot;
use App\Models\Question;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LocalServerModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_generate_local_server_snapshot(): void
    {
        config([
            'local_server.mode' => 'local',
            'local_server.site_code' => 'LAB-01',
        ]);

        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $classroom = Classroom::factory()->create();
        $student = Student::factory()->for($classroom)->create();
        $exam = Exam::factory()->for($classroom)->create();
        $question = Question::factory()->for($exam)->create([
            'question' => 'Soal untuk server lokal',
        ]);
        $examSession = ExamSession::factory()->for($exam)->create();

        ExamGroup::create([
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'student_id' => $student->id,
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.local_server.snapshots.store'))
            ->assertRedirect(route('admin.local_server.index'));

        $snapshot = LocalSyncSnapshot::firstOrFail();

        $this->assertSame('ready', $snapshot->status);
        $this->assertSame('exam_package', $snapshot->type);
        $this->assertSame('LAB-01', $snapshot->manifest['site_code']);
        $this->assertSame(1, $snapshot->manifest['counts']['exams']);
        $this->assertSame(1, $snapshot->manifest['counts']['questions']);
        Storage::disk('local')->assertExists($snapshot->path);

        $payload = json_decode(Storage::disk('local')->get($snapshot->path), true);

        $this->assertSame($exam->title, $payload['data']['exams'][0]['title']);
        $this->assertSame($question->question, $payload['data']['questions'][0]['question']);
        $this->assertArrayNotHasKey('password', $payload['data']['students'][0]);
    }

    public function test_teacher_local_snapshot_is_limited_to_assigned_scope(): void
    {
        config([
            'permissions.restrict_staff_scope' => true,
            'local_server.mode' => 'local',
        ]);

        Storage::fake('local');

        $visibleClassroom = Classroom::factory()->create();
        $hiddenClassroom = Classroom::factory()->create();
        $visibleExam = Exam::factory()->for($visibleClassroom)->create();
        $hiddenExam = Exam::factory()->for($hiddenClassroom)->create();
        $teacher = User::factory()->create(['role' => 'teacher']);

        DB::table('user_scope_assignments')->insert([
            [
                'user_id' => $teacher->id,
                'scope_type' => 'classroom',
                'scope_id' => $visibleExam->classroom_id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $teacher->id,
                'scope_type' => 'lesson',
                'scope_id' => $visibleExam->lesson_id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this
            ->actingAs($teacher)
            ->post(route('admin.local_server.snapshots.store'))
            ->assertRedirect(route('admin.local_server.index'));

        $snapshot = LocalSyncSnapshot::firstOrFail();
        $payload = json_decode(Storage::disk('local')->get($snapshot->path), true);

        $this->assertSame([$visibleExam->id], array_column($payload['data']['exams'], 'id'));
        $this->assertNotContains($hiddenExam->id, array_column($payload['data']['exams'], 'id'));
    }

    public function test_local_server_dashboard_exposes_readiness_and_recent_snapshots(): void
    {
        config(['local_server.mode' => 'local']);

        $admin = User::factory()->create(['role' => 'admin']);
        LocalSyncSnapshot::create([
            'user_id' => $admin->id,
            'type' => 'exam_package',
            'status' => 'ready',
            'disk' => 'local',
            'path' => 'local-snapshots/test.json',
            'filename' => 'test.json',
            'manifest' => ['counts' => ['exams' => 0]],
            'generated_at' => now(),
        ]);

        $this
            ->actingAs($admin)
            ->get(route('admin.local_server.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('status.mode', 'local')
                ->where('status.ready_for_lan', true)
                ->has('snapshots', 1)
            );
    }

    public function test_local_snapshot_command_supports_dry_run(): void
    {
        config(['local_server.mode' => 'local']);

        User::factory()->create(['role' => 'admin']);
        Exam::factory()->create();

        $this
            ->artisan('local-server:snapshot', ['--dry-run' => true])
            ->expectsOutput('Local server snapshot dry run completed. No file was written.')
            ->assertSuccessful();
    }

    public function test_local_result_package_can_be_exported_and_imported(): void
    {
        config(['local_server.mode' => 'local']);

        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $grade = Grade::factory()->create([
            'end_time' => now(),
            'total_correct' => 8,
            'grade' => 80,
            'ended_reason' => 'submitted',
        ]);
        $question = Question::factory()->for($grade->exam)->create();
        $answer = Answer::factory()
            ->for($grade)
            ->for($grade->exam)
            ->for($grade->exam_session, 'exam_session')
            ->for($question)
            ->for($grade->student)
            ->create([
                'answer' => 1,
                'is_correct' => 'Y',
            ]);

        ExamCheatEvent::create([
            'grade_id' => $grade->id,
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'student_id' => $grade->student_id,
            'event_type' => 'tab_hidden',
            'severity' => 'medium',
            'metadata' => ['source' => 'local'],
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.local_server.results.export'))
            ->assertRedirect(route('admin.local_server.index'));

        $snapshot = LocalSyncSnapshot::where('type', 'result_package')->firstOrFail();
        $payload = Storage::disk('local')->get($snapshot->path);

        Answer::whereKey($answer->id)->delete();
        ExamCheatEvent::query()->delete();
        Grade::whereKey($grade->id)->update([
            'end_time' => null,
            'total_correct' => 0,
            'grade' => 0,
            'ended_reason' => null,
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.local_server.results.import'), [
                'file' => UploadedFile::fake()->createWithContent('local-results.json', $payload),
            ])
            ->assertRedirect(route('admin.local_server.index'));

        $this->assertDatabaseHas('grades', [
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'student_id' => $grade->student_id,
            'total_correct' => 8,
            'grade' => 80,
            'ended_reason' => 'submitted',
        ]);

        $this->assertDatabaseHas('answers', [
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'question_id' => $question->id,
            'student_id' => $grade->student_id,
            'is_correct' => 'Y',
        ]);

        $this->assertDatabaseHas('exam_cheat_events', [
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'student_id' => $grade->student_id,
            'event_type' => 'tab_hidden',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'local_server.results_imported',
        ]);
    }
}
