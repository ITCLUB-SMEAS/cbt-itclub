<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\ExamSession;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class RemedialSessionFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_remedial_create_page_with_candidate_grades(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        [$exam, $sourceSession, $grade] = $this->createFinishedGrade();

        $this
            ->actingAs($admin)
            ->get(route('admin.remedial_sessions.create', [
                'exam_id' => $exam->id,
                'exam_session_id' => $sourceSession->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/RemedialSessions/Create')
                ->where('exam.id', $exam->id)
                ->where('source_session.id', $sourceSession->id)
                ->has('candidate_grades', 1)
                ->where('candidate_grades.0.id', $grade->id)
                ->where('candidate_grades.0.student.name', $grade->student->name)
            );
    }

    public function test_admin_can_create_hybrid_remedial_session_with_new_attempts(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        [$exam, $sourceSession, $grade] = $this->createFinishedGrade([
            'exam_overrides' => [
                'max_attempts' => 3,
            ],
            'grade_overrides' => [
                'grade' => 62,
                'result_published_at' => now(),
            ],
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.remedial_sessions.store'), [
                'exam_id' => $exam->id,
                'source_exam_session_id' => $sourceSession->id,
                'title' => 'Remedial Matematika Gelombang 1',
                'session_type' => 'remedial',
                'score_policy' => 'highest',
                'start_time' => now()->addDay()->format('Y-m-d H:i:s'),
                'end_time' => now()->addDay()->addHour()->format('Y-m-d H:i:s'),
                'grade_ids' => [$grade->id],
            ])
            ->assertRedirect();

        $remedialSession = ExamSession::where('title', 'Remedial Matematika Gelombang 1')->firstOrFail();
        $newGrade = Grade::where('exam_id', $exam->id)
            ->where('exam_session_id', $remedialSession->id)
            ->where('student_id', $grade->student_id)
            ->firstOrFail();

        $this->assertSame('remedial', $remedialSession->session_type);
        $this->assertSame($sourceSession->id, $remedialSession->source_exam_session_id);
        $this->assertSame('highest', $remedialSession->score_policy);
        $this->assertDatabaseHas('exam_groups', [
            'exam_id' => $exam->id,
            'exam_session_id' => $remedialSession->id,
            'student_id' => $grade->student_id,
        ]);
        $this->assertSame(2, $newGrade->attempt_number);
        $this->assertSame($grade->id, $newGrade->previous_grade_id);
        $this->assertNull($newGrade->start_time);
        $this->assertNull($newGrade->end_time);
        $this->assertSame($exam->duration * 60000, $newGrade->duration);
        $this->assertSame(0, $newGrade->anti_cheat_violation_count);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'remedial_session.created',
            'auditable_type' => ExamSession::class,
            'auditable_id' => $remedialSession->id,
        ]);
    }

    public function test_remedial_batch_rejects_grades_that_reach_max_attempts(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        [$exam, $sourceSession, $grade] = $this->createFinishedGrade([
            'exam_overrides' => [
                'max_attempts' => 1,
            ],
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.remedial_sessions.store'), [
                'exam_id' => $exam->id,
                'source_exam_session_id' => $sourceSession->id,
                'title' => 'Remedial Ditolak',
                'session_type' => 'remedial',
                'score_policy' => 'highest',
                'start_time' => now()->addDay()->format('Y-m-d H:i:s'),
                'end_time' => now()->addDay()->addHour()->format('Y-m-d H:i:s'),
                'grade_ids' => [$grade->id],
            ])
            ->assertSessionHasErrors('grade_ids');

        $this->assertDatabaseMissing('exam_sessions', [
            'title' => 'Remedial Ditolak',
        ]);
    }

    public function test_remedial_report_exposes_highest_final_grade(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        [$exam, $sourceSession, $grade] = $this->createFinishedGrade([
            'exam_overrides' => [
                'max_attempts' => 3,
            ],
            'grade_overrides' => [
                'grade' => 62,
            ],
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.remedial_sessions.store'), [
                'exam_id' => $exam->id,
                'source_exam_session_id' => $sourceSession->id,
                'title' => 'Remedial Nilai Final',
                'session_type' => 'remedial',
                'score_policy' => 'highest',
                'start_time' => now()->addDay()->format('Y-m-d H:i:s'),
                'end_time' => now()->addDay()->addHour()->format('Y-m-d H:i:s'),
                'grade_ids' => [$grade->id],
            ])
            ->assertRedirect();

        $remedialSession = ExamSession::where('title', 'Remedial Nilai Final')->firstOrFail();
        $remedialGrade = Grade::where('exam_session_id', $remedialSession->id)->firstOrFail();
        $remedialGrade->update([
            'start_time' => now()->subMinutes(20),
            'end_time' => now(),
            'duration' => 0,
            'grade' => 85,
            'ended_reason' => 'submitted',
        ]);

        $this
            ->actingAs($admin)
            ->get(route('admin.reports.filter', [
                'exam_id' => $exam->id,
                'exam_session_id' => $remedialSession->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('grades.data.0.grade', 85)
                ->where('grades.data.0.final_grade', 85)
                ->where('grades.data.0.previous_grade.grade', 62)
            );
    }

    /**
     * @param  array{exam_overrides?: array<string, mixed>, grade_overrides?: array<string, mixed>}  $overrides
     * @return array{0: Exam, 1: ExamSession, 2: Grade}
     */
    private function createFinishedGrade(array $overrides = []): array
    {
        $classroom = Classroom::create([
            'title' => 'XII IPA '.uniqid(),
        ]);
        $lesson = Lesson::create([
            'title' => 'Matematika '.uniqid(),
        ]);
        $student = Student::create([
            'classroom_id' => $classroom->id,
            'nisn' => fake()->unique()->numberBetween(100000, 999999),
            'name' => fake()->name(),
            'password' => bcrypt('password'),
            'gender' => 'L',
        ]);
        $exam = Exam::create(array_merge([
            'title' => 'Ujian Remedial '.uniqid(),
            'lesson_id' => $lesson->id,
            'classroom_id' => $classroom->id,
            'duration' => 60,
            'passing_grade' => 75,
            'max_attempts' => 2,
            'description' => 'Ujian test',
            'random_question' => 'N',
            'random_answer' => 'N',
            'show_answer' => 'Y',
            'result_visibility' => 'score_and_review',
            'anti_cheat_enabled' => 'Y',
            'anti_cheat_violation_limit' => 3,
        ], $overrides['exam_overrides'] ?? []));
        $sourceSession = ExamSession::create([
            'exam_id' => $exam->id,
            'title' => 'Sesi Utama '.uniqid(),
            'start_time' => now()->subHours(2),
            'end_time' => now()->subHour(),
        ]);

        ExamGroup::create([
            'exam_id' => $exam->id,
            'exam_session_id' => $sourceSession->id,
            'student_id' => $student->id,
        ]);

        $grade = Grade::create(array_merge([
            'exam_id' => $exam->id,
            'exam_session_id' => $sourceSession->id,
            'student_id' => $student->id,
            'attempt_number' => 1,
            'duration' => 0,
            'start_time' => now()->subMinutes(90),
            'end_time' => now()->subHour(),
            'total_correct' => 1,
            'grade' => 60,
            'anti_cheat_violation_count' => 0,
            'ended_reason' => 'submitted',
        ], $overrides['grade_overrides'] ?? []));

        return [$exam, $sourceSession, $grade];
    }
}
