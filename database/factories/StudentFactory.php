<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'classroom_id' => Classroom::factory(),
            'nisn' => fake()->unique()->numberBetween(100000, 999999),
            'name' => fake()->name(),
            'password' => 'password',
            'gender' => fake()->randomElement(['L', 'P']),
        ];
    }
}
