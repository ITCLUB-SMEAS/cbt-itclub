<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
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
            'type' => 'multiple_choice',
            'question' => fake()->sentence(),
            'option_1' => 'Benar',
            'option_2' => 'Salah',
            'option_3' => null,
            'option_4' => null,
            'option_5' => null,
            'answer' => 1,
            'category' => fake()->word(),
            'difficulty' => 'easy',
            'explanation' => fake()->sentence(),
        ];
    }
}
