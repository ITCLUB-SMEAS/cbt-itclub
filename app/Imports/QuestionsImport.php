<?php

namespace App\Imports;

use App\Models\Exam;
use App\Models\Question;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class QuestionsImport implements ToModel, WithHeadingRow, WithValidation
{
    public function __construct(private Exam $exam) {}

    /**
     * @return Model|null
     */
    public function model(array $row)
    {
        $type = $row['type'] ?? 'multiple_choice';

        return new Question([
            'exam_id' => $this->exam->id,
            'type' => $type,
            'question' => $row['question'],
            'option_1' => $type === 'essay' ? null : ($row['option_1'] ?? null),
            'option_2' => $type === 'essay' ? null : ($row['option_2'] ?? null),
            'option_3' => $type === 'essay' ? null : ($row['option_3'] ?? null),
            'option_4' => $type === 'essay' ? null : ($row['option_4'] ?? null),
            'option_5' => $type === 'essay' ? null : ($row['option_5'] ?? null),
            'answer' => $type === 'essay' ? null : ($row['answer'] ?? null),
            'category' => $row['category'] ?? null,
            'difficulty' => $row['difficulty'] ?? 'medium',
            'explanation' => $row['explanation'] ?? null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            '*.type' => ['nullable', 'in:multiple_choice,essay'],
            '*.question' => ['required', 'string'],
            '*.option_1' => ['required_if:*.type,multiple_choice', 'nullable', 'string'],
            '*.option_2' => ['required_if:*.type,multiple_choice', 'nullable', 'string'],
            '*.option_3' => ['nullable', 'string'],
            '*.option_4' => ['nullable', 'string'],
            '*.option_5' => ['nullable', 'string'],
            '*.answer' => ['required_if:*.type,multiple_choice', 'nullable', 'integer', 'min:1', 'max:5'],
            '*.category' => ['nullable', 'string', 'max:100'],
            '*.difficulty' => ['nullable', 'in:easy,medium,hard'],
            '*.explanation' => ['nullable', 'string'],
        ];
    }
}
