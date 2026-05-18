<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\ExamSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamSession>
 */
class ExamSessionFactory extends Factory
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
            'title' => 'Sesi '.fake()->unique()->word(),
            'start_time' => now()->subMinute(),
            'end_time' => now()->addHour(),
            'token' => null,
            'session_type' => 'regular',
            'source_exam_session_id' => null,
            'score_policy' => 'latest',
        ];
    }
}
