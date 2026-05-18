<?php

namespace Database\Factories;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Grade;
use App\Models\Question;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Answer>
 */
class AnswerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grade_id' => Grade::factory(),
            'exam_id' => Exam::factory(),
            'exam_session_id' => ExamSession::factory(),
            'question_id' => Question::factory(),
            'student_id' => Student::factory(),
            'question_order' => 1,
            'answer_order' => '1,2',
            'answer' => 0,
            'essay_answer' => null,
            'is_correct' => 'N',
            'is_flagged' => false,
        ];
    }
}
