<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Grade;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Grade>
 */
class GradeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'exam_session_id' => ExamSession::factory(),
            'student_id' => Student::factory(),
            'attempt_number' => 1,
            'previous_grade_id' => null,
            'archived_at' => null,
            'duration' => 3600000,
            'start_time' => null,
            'end_time' => null,
            'total_correct' => 0,
            'grade' => 0,
            'anti_cheat_violation_count' => 0,
            'ended_reason' => null,
            'result_published_at' => null,
        ];
    }
}
