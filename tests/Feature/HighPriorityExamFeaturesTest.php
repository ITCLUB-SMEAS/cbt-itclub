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
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class HighPriorityExamFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_start_exam_before_session_starts(): void
    {
        [$student, $grade, $examGroup] = $this->createExamAttempt([
            'session_overrides' => [
                'start_time' => now()->addHour(),
                'end_time' => now()->addHours(2),
            ],
        ]);

        $response = $this
            ->actingAs($student, 'student')
            ->get(route('student.exams.startExam', $examGroup->id));

        $response->assertRedirect(route('student.dashboard'));
        $this->assertNull($grade->fresh()->start_time);
    }

    public function test_student_must_submit_valid_exam_session_token_when_required(): void
    {
        [$student, $grade, $examGroup] = $this->createExamAttempt([
            'session_overrides' => [
                'token' => 'ABC123',
            ],
        ]);

        $this
            ->actingAs($student, 'student')
            ->post(route('student.exams.startExam', $examGroup->id), [
                'token' => 'SALAH',
            ])
            ->assertSessionHasErrors('token');

        $this->assertNull($grade->fresh()->start_time);

        $this
            ->actingAs($student, 'student')
            ->post(route('student.exams.startExam', $examGroup->id), [
                'token' => 'ABC123',
            ])
            ->assertRedirect(route('student.exams.show', [
                'id' => $examGroup->id,
                'page' => 1,
            ]));

        $this->assertNotNull($grade->fresh()->start_time);
    }

    public function test_student_invalid_exam_group_urls_are_handled_without_server_error(): void
    {
        [$student] = $this->createExamAttempt();

        $this
            ->actingAs($student, 'student')
            ->get(route('student.exams.confirmation', 999999))
            ->assertRedirect(route('student.dashboard'));

        $this
            ->actingAs($student, 'student')
            ->get(route('student.exams.resultExam', 999999))
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_student_answer_payload_must_match_an_active_attempt_question(): void
    {
        [$student, $grade, $examGroup] = $this->createExamAttempt([
            'grade_overrides' => [
                'start_time' => now(),
            ],
        ]);

        $otherQuestion = Question::create([
            'exam_id' => $examGroup->exam_id,
            'question' => 'Pertanyaan lain?',
            'option_1' => 'Benar',
            'option_2' => 'Salah',
            'answer' => 1,
            'difficulty' => 'easy',
        ]);

        $this
            ->actingAs($student, 'student')
            ->post(route('student.exams.answerQuestion'), [
                'exam_id' => $examGroup->exam_id,
                'exam_session_id' => $examGroup->exam_session_id,
                'question_id' => $otherQuestion->id,
                'answer' => 6,
                'duration' => 60000,
            ])
            ->assertSessionHasErrors(['answer', 'question_id']);

        $this->assertSame(0, (int) Answer::where('grade_id', $grade->id)->where('question_id', $otherQuestion->id)->count());
    }

    public function test_start_exam_is_idempotent_and_does_not_duplicate_answers(): void
    {
        [$student, $grade, $examGroup] = $this->createExamAttempt();

        Answer::query()
            ->where('exam_id', $examGroup->exam_id)
            ->where('exam_session_id', $examGroup->exam_session_id)
            ->where('student_id', $student->id)
            ->delete();

        $this->actingAs($student, 'student');

        $this
            ->post(route('student.exams.startExam', $examGroup->id))
            ->assertRedirect(route('student.exams.show', [
                'id' => $examGroup->id,
                'page' => 1,
            ]));

        $grade->forceFill([
            'locked_session_id' => null,
        ])->save();

        $this
            ->post(route('student.exams.startExam', $examGroup->id))
            ->assertRedirect(route('student.exams.show', [
                'id' => $examGroup->id,
                'page' => 1,
            ]));

        $this->assertSame(1, Answer::where('grade_id', $grade->id)->count());
    }

    public function test_answer_rows_are_unique_per_grade_and_question(): void
    {
        $indexes = collect(Schema::getIndexes('answers'));

        $this->assertTrue(
            $indexes->contains(fn (array $index): bool => ($index['unique'] ?? false) === true
                && $index['columns'] === ['grade_id', 'question_id']),
            'answers table must have a unique index on grade_id and question_id.'
        );
    }

    public function test_active_grade_attempt_is_unique_per_exam_session_and_student(): void
    {
        [, $grade] = $this->createExamAttempt();

        $this->expectException(\Illuminate\Database\QueryException::class);

        Grade::create([
            'exam_id' => $grade->exam_id,
            'exam_session_id' => $grade->exam_session_id,
            'student_id' => $grade->student_id,
            'duration' => 60000,
            'start_time' => null,
            'total_correct' => 0,
            'grade' => 0,
            'anti_cheat_violation_count' => 0,
        ]);
    }

    public function test_admin_can_open_student_answer_review(): void
    {
        [, $grade] = $this->createExamAttempt([
            'grade_overrides' => [
                'end_time' => now(),
                'total_correct' => 1,
                'grade' => 100,
                'ended_reason' => 'submitted',
            ],
        ]);

        $admin = User::factory()->create();

        $this
            ->actingAs($admin)
            ->get(route('admin.reports.grades.show', $grade->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Reports/Show')
                ->where('answers.0.question.question', '1 + 1 = ?')
                ->where('answers.0.question.explanation', 'Pembahasan: 1 + 1 adalah 2.')
            );
    }

    public function test_exam_page_uses_server_calculated_remaining_duration(): void
    {
        Carbon::setTestNow('2026-05-04 10:10:00');

        [$student, $grade, $examGroup] = $this->createExamAttempt([
            'session_overrides' => [
                'start_time' => Carbon::parse('2026-05-04 09:00:00'),
                'end_time' => Carbon::parse('2026-05-04 12:00:00'),
            ],
            'grade_overrides' => [
                'start_time' => Carbon::parse('2026-05-04 10:00:00'),
                'duration' => 999999999,
            ],
        ]);

        $this
            ->actingAs($student, 'student')
            ->get(route('student.exams.show', [
                'id' => $examGroup->id,
                'page' => 1,
            ]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Exams/Show')
                ->where('duration.duration', 3000000)
            );

        $this->assertSame(3000000, $grade->fresh()->duration);
    }

    public function test_browser_duration_payload_cannot_extend_exam_time(): void
    {
        Carbon::setTestNow('2026-05-04 10:10:00');

        [$student, $grade, $examGroup, $question] = $this->createExamAttempt([
            'session_overrides' => [
                'start_time' => Carbon::parse('2026-05-04 09:00:00'),
                'end_time' => Carbon::parse('2026-05-04 12:00:00'),
            ],
            'grade_overrides' => [
                'start_time' => Carbon::parse('2026-05-04 10:00:00'),
                'duration' => 999999999,
            ],
        ]);

        $this
            ->actingAs($student, 'student')
            ->post(route('student.exams.answerQuestion'), [
                'exam_id' => $examGroup->exam_id,
                'exam_session_id' => $examGroup->exam_session_id,
                'question_id' => $question->id,
                'answer' => 1,
                'duration' => 999999999,
            ])
            ->assertRedirect();

        $this->assertSame(3000000, $grade->fresh()->duration);
    }

    public function test_exam_auto_finishes_when_exam_duration_expires_before_session_end(): void
    {
        Carbon::setTestNow('2026-05-04 10:01:00');

        [$student, $grade, $examGroup] = $this->createExamAttempt([
            'exam_overrides' => [
                'duration' => 1,
            ],
            'session_overrides' => [
                'start_time' => Carbon::parse('2026-05-04 09:00:00'),
                'end_time' => Carbon::parse('2026-05-04 12:00:00'),
            ],
            'grade_overrides' => [
                'start_time' => Carbon::parse('2026-05-04 10:00:00'),
                'duration' => 60000,
            ],
        ]);

        $this
            ->actingAs($student, 'student')
            ->get(route('student.exams.show', [
                'id' => $examGroup->id,
                'page' => 1,
            ]))
            ->assertRedirect(route('student.exams.resultExam', $examGroup->id));

        $grade->refresh();

        $this->assertNotNull($grade->end_time);
        $this->assertSame('time_expired', $grade->ended_reason);
        $this->assertSame(0, $grade->duration);
    }

    public function test_admin_can_monitor_live_exam_participants(): void
    {
        Carbon::setTestNow('2026-05-04 10:10:00');

        [, $grade, $examGroup] = $this->createExamAttempt([
            'session_overrides' => [
                'start_time' => Carbon::parse('2026-05-04 09:00:00'),
                'end_time' => Carbon::parse('2026-05-04 12:00:00'),
            ],
            'grade_overrides' => [
                'start_time' => Carbon::parse('2026-05-04 10:00:00'),
                'duration' => 3000000,
                'anti_cheat_violation_count' => 2,
            ],
        ]);

        $admin = User::factory()->create();

        $this
            ->actingAs($admin)
            ->get(route('admin.monitoring.index', [
                'exam_session_id' => $examGroup->exam_session_id,
            ]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Monitoring/Index')
                ->where('rows.0.student_name', $grade->student->name)
                ->where('rows.0.status', 'in_progress')
                ->where('rows.0.remaining_duration', 3000000)
                ->where('rows.0.answered_count', 1)
                ->where('rows.0.violation_count', 2)
                ->where('rows.0.review_url', route('admin.reports.grades.show', $grade->id))
            );
    }

    /**
     * @param  array{exam_overrides?: array<string, mixed>, session_overrides?: array<string, mixed>, grade_overrides?: array<string, mixed>}  $overrides
     * @return array{0: Student, 1: Grade, 2: ExamGroup, 3: Question}
     */
    private function createExamAttempt(array $overrides = []): array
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
            'title' => 'Ujian Prioritas '.uniqid(),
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
            'start_time' => now()->subMinute(),
            'end_time' => now()->addHour(),
            'token' => null,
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
            'explanation' => 'Pembahasan: 1 + 1 adalah 2.',
            'difficulty' => 'easy',
            'category' => 'Aritmetika',
        ]);

        Answer::create([
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'question_id' => $question->id,
            'student_id' => $student->id,
            'question_order' => 1,
            'answer_order' => '1,2',
            'answer' => 1,
            'is_correct' => 'Y',
        ]);

        $grade = Grade::create(array_merge([
            'exam_id' => $exam->id,
            'exam_session_id' => $examSession->id,
            'student_id' => $student->id,
            'duration' => 60000,
            'start_time' => null,
            'total_correct' => 0,
            'grade' => 0,
            'anti_cheat_violation_count' => 0,
            'ended_reason' => null,
        ], $overrides['grade_overrides'] ?? []));

        return [$student, $grade, $examGroup, $question];
    }
}
