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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AntiCheatEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_record_an_anti_cheat_event_for_their_active_exam(): void
    {
        [$student, $grade] = $this->createExamAttempt();

        $response = $this
            ->actingAs($student, 'student')
            ->postJson("/student/exams/{$grade->id}/anti-cheat-events", [
                'event_type' => 'tab_hidden',
                'metadata' => [
                    'source' => 'visibilitychange',
                ],
            ]);

        $response
            ->assertOk()
            ->assertJson([
                'ended' => false,
                'violation_count' => 1,
                'violation_limit' => 3,
            ]);

        $this->assertDatabaseHas('exam_cheat_events', [
            'grade_id' => $grade->id,
            'student_id' => $student->id,
            'event_type' => 'tab_hidden',
        ]);

        $this->assertSame(1, $grade->fresh()->anti_cheat_violation_count);
    }

    public function test_third_anti_cheat_event_automatically_ends_the_exam(): void
    {
        [$student, $grade, $examGroup] = $this->createExamAttempt([
            'anti_cheat_violation_count' => 2,
        ]);

        $response = $this
            ->actingAs($student, 'student')
            ->postJson("/student/exams/{$grade->id}/anti-cheat-events", [
                'event_type' => 'window_blur',
            ]);

        $grade->refresh();

        $response
            ->assertOk()
            ->assertJson([
                'ended' => true,
                'violation_count' => 3,
                'violation_limit' => 3,
                'redirect_url' => route('student.exams.resultExam', $examGroup->id),
            ]);

        $this->assertNotNull($grade->end_time);
        $this->assertSame('anti_cheat', $grade->ended_reason);
        $this->assertSame(1, $grade->total_correct);
        $this->assertEquals(100.00, (float) $grade->grade);
    }

    public function test_student_cannot_record_an_anti_cheat_event_for_another_students_exam(): void
    {
        [, $grade] = $this->createExamAttempt();
        [$otherStudent] = $this->createExamAttempt();

        $response = $this
            ->actingAs($otherStudent, 'student')
            ->postJson("/student/exams/{$grade->id}/anti-cheat-events", [
                'event_type' => 'tab_hidden',
            ]);

        $response->assertNotFound();

        $this->assertDatabaseCount('exam_cheat_events', 0);
    }

    public function test_anti_cheat_event_type_must_be_known(): void
    {
        [$student, $grade] = $this->createExamAttempt();

        $this
            ->actingAs($student, 'student')
            ->postJson("/student/exams/{$grade->id}/anti-cheat-events", [
                'event_type' => 'fake_event',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('event_type');

        $this->assertDatabaseCount('exam_cheat_events', 0);
        $this->assertSame(0, $grade->fresh()->anti_cheat_violation_count);
    }

    public function test_audio_activity_events_are_recorded_with_expected_severity(): void
    {
        [$student, $grade] = $this->createExamAttempt();

        $this
            ->actingAs($student, 'student')
            ->postJson("/student/exams/{$grade->id}/anti-cheat-events", [
                'event_type' => 'audio_noise',
                'metadata' => [
                    'peak' => 0.82,
                    'average' => 0.64,
                    'duration_ms' => 3500,
                ],
            ])
            ->assertOk()
            ->assertJson([
                'accepted' => true,
                'violation_count' => 1,
            ]);

        $this->assertDatabaseHas('exam_cheat_events', [
            'grade_id' => $grade->id,
            'event_type' => 'audio_noise',
            'severity' => 'medium',
        ]);
    }

    public function test_microphone_denied_event_is_high_severity(): void
    {
        [$student, $grade] = $this->createExamAttempt();

        $this
            ->actingAs($student, 'student')
            ->postJson("/student/exams/{$grade->id}/anti-cheat-events", [
                'event_type' => 'microphone_denied',
                'metadata' => [
                    'reason' => 'permission_denied',
                ],
            ])
            ->assertOk()
            ->assertJson([
                'accepted' => true,
                'violation_count' => 1,
            ]);

        $this->assertDatabaseHas('exam_cheat_events', [
            'grade_id' => $grade->id,
            'event_type' => 'microphone_denied',
            'severity' => 'high',
        ]);
    }

    public function test_exam_page_exposes_audio_monitoring_settings(): void
    {
        [$student, $grade, $examGroup] = $this->createExamAttempt([], [
            'audio_monitoring_enabled' => true,
            'audio_noise_threshold' => 0.7,
            'audio_noise_duration_seconds' => 4,
            'audio_noise_cooldown_seconds' => 45,
        ]);

        $this
            ->actingAs($student, 'student')
            ->get(route('student.exams.show', [
                'id' => $examGroup->id,
                'page' => 1,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('anti_cheat.audio_monitoring.enabled', true)
                ->where('anti_cheat.audio_monitoring.threshold', '0.70')
                ->where('anti_cheat.audio_monitoring.duration_seconds', 4)
                ->where('anti_cheat.audio_monitoring.cooldown_seconds', 45)
            );
    }

    public function test_duplicate_anti_cheat_event_is_ignored_by_server_cooldown(): void
    {
        [$student, $grade] = $this->createExamAttempt();

        $payload = [
            'event_type' => 'tab_hidden',
            'metadata' => [
                'source' => 'visibilitychange',
            ],
        ];

        $this->actingAs($student, 'student');

        $this
            ->postJson("/student/exams/{$grade->id}/anti-cheat-events", $payload)
            ->assertOk()
            ->assertJson([
                'accepted' => true,
                'violation_count' => 1,
            ]);

        $grade->forceFill(['locked_session_id' => null])->save();

        $this
            ->postJson("/student/exams/{$grade->id}/anti-cheat-events", $payload)
            ->assertOk()
            ->assertJson([
                'accepted' => false,
                'violation_count' => 1,
            ]);

        $this->assertDatabaseCount('exam_cheat_events', 1);
        $this->assertDatabaseHas('exam_cheat_events', [
            'grade_id' => $grade->id,
            'event_type' => 'tab_hidden',
            'severity' => 'medium',
        ]);
        $this->assertSame(1, $grade->fresh()->anti_cheat_violation_count);
    }

    public function test_exam_attempt_is_locked_to_first_browser_session(): void
    {
        [$student, $grade, $examGroup] = $this->createExamAttempt([
            'start_time' => null,
        ]);

        $this
            ->actingAs($student, 'student')
            ->post(route('student.exams.startExam', $examGroup->id))
            ->assertRedirect(route('student.exams.show', [
                'id' => $examGroup->id,
                'page' => 1,
            ]));

        $grade->refresh();

        $this->assertNotNull($grade->locked_session_id);
        $this->assertNotNull($grade->locked_at);

        $lockedSessionId = $grade->locked_session_id;

        $this->flushSession();

        $this
            ->actingAs($student, 'student')
            ->get(route('student.exams.show', [
                'id' => $examGroup->id,
                'page' => 1,
            ]))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHasErrors('exam_device');

        $this->assertSame($lockedSessionId, $grade->fresh()->locked_session_id);
    }

    /**
     * @param  array<string, mixed>  $gradeOverrides
     * @return array{0: Student, 1: Grade, 2: ExamGroup}
     */
    private function createExamAttempt(array $gradeOverrides = [], array $examOverrides = []): array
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
            'title' => 'Ujian Anti Cheat '.uniqid(),
            'lesson_id' => $lesson->id,
            'classroom_id' => $classroom->id,
            'duration' => 60,
            'description' => 'Ujian test',
            'random_question' => 'N',
            'random_answer' => 'N',
            'show_answer' => 'N',
            'anti_cheat_enabled' => 'Y',
            'anti_cheat_violation_limit' => 3,
        ], $examOverrides));

        $examSession = ExamSession::create([
            'exam_id' => $exam->id,
            'title' => 'Sesi '.uniqid(),
            'start_time' => now()->subMinute(),
            'end_time' => now()->addHour(),
        ]);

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
            'start_time' => now(),
            'total_correct' => 0,
            'grade' => 0,
            'anti_cheat_violation_count' => 0,
            'ended_reason' => null,
        ], $gradeOverrides));

        DB::table('exam_cheat_events')->delete();

        return [$student, $grade, $examGroup];
    }
}
