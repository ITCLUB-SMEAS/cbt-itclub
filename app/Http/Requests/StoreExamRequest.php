<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'audio_monitoring_enabled' => $this->boolean('audio_monitoring_enabled'),
            'audio_noise_threshold' => $this->input('audio_noise_threshold', 0.65),
            'audio_noise_duration_seconds' => $this->input('audio_noise_duration_seconds', 3),
            'audio_noise_cooldown_seconds' => $this->input('audio_noise_cooldown_seconds', 30),
        ]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasAdminRole('admin', 'teacher', 'super_admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'lesson_id' => ['required', 'integer', Rule::exists('lessons', 'id')],
            'classroom_id' => ['required', 'integer', Rule::exists('classrooms', 'id')],
            'duration' => ['required', 'integer', 'min:1'],
            'passing_grade' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_attempts' => ['required', 'integer', 'min:1'],
            'late_entry_limit_minutes' => ['nullable', 'integer', 'min:1'],
            'description' => ['required', 'string'],
            'random_question' => ['required', 'in:Y,N'],
            'random_answer' => ['required', 'in:Y,N'],
            'show_answer' => ['required', 'in:Y,N'],
            'result_visibility' => ['required', 'in:hidden,score_only,score_and_review'],
            'anti_cheat_enabled' => ['required', 'in:Y,N'],
            'anti_cheat_violation_limit' => ['required', 'integer', 'min:1'],
            'audio_monitoring_enabled' => ['required', 'boolean'],
            'audio_noise_threshold' => ['required', 'numeric', 'min:0.1', 'max:1'],
            'audio_noise_duration_seconds' => ['required', 'integer', 'min:1', 'max:30'],
            'audio_noise_cooldown_seconds' => ['required', 'integer', 'min:5', 'max:300'],
        ];
    }
}
