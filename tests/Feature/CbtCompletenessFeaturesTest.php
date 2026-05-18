<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\ExamSession;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CbtCompletenessFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_remedial_archives_attempt_and_creates_new_active_attempt(): void
    {
        $admin = User::factory()->create();
        [$student, $exam, $examSession, $examGroup, $grade, $question] = $this->createFinishedAttempt([
            'exam_overrides' => [
                'max_attempts' => 2,
            ],
        ]);

        $oldAnswer = Answer::create([
            'grade_id' => $grade->id,
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'question_id' => $question->id,
            'student_id' => $student->id,
            'question_order' => 1,
            'answer_order' => '1,2',
            'answer' => 1,
            'is_correct' => 'Y',
        ]);

        $this
            ->actingAs($admin)
            ->put(route('admin.reports.grades.reset', $grade->id))
            ->assertRedirect();

        $newGrade = Grade::where('exam_id', $exam->id)
            ->where('exam_session_id', $examSession->id)
            ->where('student_id', $student->id)
            ->whereNull('archived_at')
            ->firstOrFail();

        $this->assertNotSame($grade->id, $newGrade->id);
        $this->assertSame(2, $newGrade->attempt_number);
        $this->assertNotNull($grade->fresh()->archived_at);
        $this->assertDatabaseHas('answers', [
            'id' => $oldAnswer->id,
            'grade_id' => $grade->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'grade.reset',
            'auditable_type' => Grade::class,
            'auditable_id' => $newGrade->id,
        ]);

        $this
            ->actingAs($student, 'student')
            ->post(route('student.exams.startExam', $examGroup->id))
            ->assertRedirect(route('student.exams.show', [
                'id' => $examGroup->id,
                'page' => 1,
            ]));

        $this->assertDatabaseHas('answers', [
            'grade_id' => $newGrade->id,
            'question_id' => $question->id,
        ]);
    }

    public function test_exam_blocks_late_entry_and_max_attempt_reset(): void
    {
        $admin = User::factory()->create();
        [$student, $exam, $examSession, $examGroup, $grade] = $this->createFinishedAttempt([
            'exam_overrides' => [
                'max_attempts' => 1,
                'late_entry_limit_minutes' => 10,
            ],
            'session_overrides' => [
                'start_time' => now()->subMinutes(30),
                'end_time' => now()->addHour(),
            ],
            'grade_overrides' => [
                'start_time' => null,
                'end_time' => null,
            ],
        ]);

        $this
            ->actingAs($student, 'student')
            ->post(route('student.exams.startExam', $examGroup->id))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHasErrors('late_entry');

        $grade->update([
            'start_time' => now()->subMinutes(5),
            'end_time' => now(),
        ]);

        $this
            ->actingAs($admin)
            ->put(route('admin.reports.grades.reset', $grade->id))
            ->assertSessionHasErrors('max_attempts');

        $this->assertSame(1, Grade::where('exam_id', $exam->id)->where('student_id', $student->id)->count());
    }

    public function test_student_account_locks_after_failed_logins_and_admin_can_reset_password(): void
    {
        $admin = User::factory()->create();
        $student = Student::create([
            'classroom_id' => Classroom::create(['title' => 'XII IPS'])->id,
            'nisn' => 123456,
            'name' => 'Siswa Test',
            'password' => 'secret',
            'gender' => 'L',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('student.login'), [
                'nisn' => $student->nisn,
                'password' => 'wrong',
            ])->assertRedirect();
        }

        $this->assertNotNull($student->fresh()->locked_until);

        $this
            ->post(route('student.login'), [
                'nisn' => $student->nisn,
                'password' => 'secret',
            ])
            ->assertSessionHasErrors('nisn');

        $this
            ->actingAs($admin)
            ->put(route('admin.students.resetPassword', $student->id), [
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
            ])
            ->assertRedirect(route('admin.students.edit', $student->id));

        $student->refresh();

        $this->assertNull($student->locked_until);
        $this->assertSame(0, $student->failed_login_attempts);

        $this
            ->post(route('student.login'), [
                'nisn' => $student->nisn,
                'password' => 'new-secret',
            ])
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_student_login_route_is_rate_limited(): void
    {
        RateLimiter::clear('student-login:111111|127.0.0.1');

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('student.login'), [
                'nisn' => '111111',
                'password' => 'wrong-password',
            ]);
        }

        $this
            ->post(route('student.login'), [
                'nisn' => '111111',
                'password' => 'wrong-password',
            ])
            ->assertTooManyRequests();
    }

    public function test_student_passwords_are_hashed_hidden_and_legacy_passwords_are_rehashed_after_login(): void
    {
        $admin = User::factory()->create();
        $classroom = Classroom::create(['title' => 'XII IPS']);

        $this
            ->actingAs($admin)
            ->post(route('admin.students.store'), [
                'classroom_id' => $classroom->id,
                'nisn' => 654321,
                'name' => 'Siswa Hash',
                'gender' => 'L',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect(route('admin.students.index'));

        $student = Student::where('nisn', 654321)->firstOrFail();

        $this->assertNotSame('secret123', $student->getRawOriginal('password'));
        $this->assertTrue(Hash::check('secret123', $student->getRawOriginal('password')));

        $this
            ->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('students.data.0.password')
            );

        $legacyStudent = Student::create([
            'classroom_id' => $classroom->id,
            'nisn' => 777888,
            'name' => 'Legacy Student',
            'password' => 'legacy-secret',
            'gender' => 'P',
        ]);

        DB::table('students')->whereKey($legacyStudent->id)->update([
            'password' => 'legacy-secret',
        ]);

        $this
            ->post(route('student.login'), [
                'nisn' => $legacyStudent->nisn,
                'password' => 'legacy-secret',
            ])
            ->assertRedirect(route('student.dashboard'));

        $legacyStudent->refresh();

        $this->assertNotSame('legacy-secret', $legacyStudent->getRawOriginal('password'));
        $this->assertTrue(Hash::check('legacy-secret', $legacyStudent->getRawOriginal('password')));
    }

    public function test_student_can_flag_question_and_receives_exam_progress_summary(): void
    {
        [$student, $exam, $examSession, $examGroup, $grade, $question] = $this->createFinishedAttempt([
            'grade_overrides' => [
                'start_time' => now(),
                'end_time' => null,
            ],
        ]);

        $answer = Answer::create([
            'grade_id' => $grade->id,
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'question_id' => $question->id,
            'student_id' => $student->id,
            'question_order' => 1,
            'answer_order' => '1,2',
            'answer' => 0,
            'is_correct' => 'N',
        ]);

        $this
            ->actingAs($student, 'student')
            ->post(route('student.exams.toggleFlag'), [
                'answer_id' => $answer->id,
            ])
            ->assertRedirect();

        $this->assertTrue((bool) $answer->fresh()->is_flagged);

        $grade->forceFill(['locked_session_id' => null])->save();

        $this
            ->actingAs($student, 'student')
            ->get(route('student.exams.show', [
                'id' => $examGroup->id,
                'page' => 1,
            ]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Exams/Show')
                ->where('exam_progress.total_questions', 1)
                ->where('exam_progress.unanswered_count', 1)
                ->where('exam_progress.flagged_count', 1)
            );
    }

    public function test_core_domain_factories_create_valid_relationship_graphs(): void
    {
        $student = Student::factory()->create();
        $exam = Exam::factory()->create([
            'classroom_id' => $student->classroom_id,
        ]);
        $examSession = ExamSession::factory()->for($exam)->create();
        $question = Question::factory()->for($exam)->create();
        $grade = Grade::factory()
            ->for($exam)
            ->for($examSession, 'exam_session')
            ->for($student)
            ->create();
        $answer = Answer::factory()
            ->for($grade)
            ->for($exam)
            ->for($examSession, 'exam_session')
            ->for($question)
            ->for($student)
            ->create();

        $this->assertTrue($student->classroom->is($exam->classroom));
        $this->assertTrue($examSession->exam->is($exam));
        $this->assertTrue($question->exam->is($exam));
        $this->assertTrue($grade->student->is($student));
        $this->assertTrue($answer->question->is($question));
    }

    /**
     * @param  array{exam_overrides?: array<string, mixed>, session_overrides?: array<string, mixed>, grade_overrides?: array<string, mixed>}  $overrides
     * @return array{0: Student, 1: Exam, 2: ExamSession, 3: ExamGroup, 4: Grade, 5: Question}
     */
    private function createFinishedAttempt(array $overrides = []): array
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
            'password' => 'password',
            'gender' => 'L',
        ]);

        $exam = Exam::create(array_merge([
            'title' => 'Ujian CBT '.uniqid(),
            'lesson_id' => $lesson->id,
            'classroom_id' => $classroom->id,
            'duration' => 60,
            'description' => 'Ujian test',
            'random_question' => 'N',
            'random_answer' => 'N',
            'show_answer' => 'Y',
            'anti_cheat_enabled' => 'Y',
            'anti_cheat_violation_limit' => 3,
        ], $overrides['exam_overrides'] ?? []));

        $examSession = ExamSession::create(array_merge([
            'exam_id' => $exam->id,
            'title' => 'Sesi '.uniqid(),
            'start_time' => Carbon::now()->subMinute(),
            'end_time' => Carbon::now()->addHour(),
        ], $overrides['session_overrides'] ?? []));

        $examGroup = ExamGroup::create([
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'student_id' => $student->id,
        ]);

        $question = Question::create([
            'exam_id' => $exam->id,
            'question' => '1 + 1 = ?',
            'option_1' => '2',
            'option_2' => '3',
            'answer' => 1,
            'type' => 'multiple_choice',
            'difficulty' => 'easy',
        ]);

        $grade = Grade::create(array_merge([
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'student_id' => $student->id,
            'duration' => 0,
            'start_time' => Carbon::now()->subMinutes(30),
            'end_time' => Carbon::now(),
            'total_correct' => 0,
            'grade' => 0,
            'attempt_number' => 1,
            'anti_cheat_violation_count' => 0,
            'ended_reason' => 'submitted',
        ], $overrides['grade_overrides'] ?? []));

        return [$student, $exam, $examSession, $examGroup, $grade, $question];
    }
}
