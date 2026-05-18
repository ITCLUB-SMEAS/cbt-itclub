<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Ujian '.fake()->unique()->words(3, true),
            'lesson_id' => Lesson::factory(),
            'classroom_id' => Classroom::factory(),
            'duration' => 60,
            'passing_grade' => 75,
            'max_attempts' => 1,
            'late_entry_limit_minutes' => null,
            'description' => fake()->paragraph(),
            'random_question' => 'N',
            'random_answer' => 'N',
            'show_answer' => 'Y',
            'result_visibility' => 'score_and_review',
            'anti_cheat_enabled' => 'Y',
            'anti_cheat_violation_limit' => 3,
            'audio_monitoring_enabled' => false,
            'audio_noise_threshold' => 0.65,
            'audio_noise_duration_seconds' => 3,
            'audio_noise_cooldown_seconds' => 30,
        ];
    }
}
