<?php

namespace App\Http\Requests;

use App\Models\ExamGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class EndStudentExamRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->guard('student')->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'exam_group_id' => ['required', 'integer', 'exists:exam_groups,id'],
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'exam_session_id' => ['required', 'integer', 'exists:exam_sessions,id'],
            'ended_reason' => ['nullable', 'in:submitted,time_expired'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $student = auth()->guard('student')->user();

                if (! $student || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $examGroup = ExamGroup::whereKey($this->integer('exam_group_id'))
                    ->where('student_id', $student->id)
                    ->where('exam_id', $this->integer('exam_id'))
                    ->where('exam_session_id', $this->integer('exam_session_id'))
                    ->exists();

                if (! $examGroup) {
                    $validator->errors()->add('exam_group_id', 'Data ujian tidak sesuai dengan peserta aktif.');
                }
            },
        ];
    }
}
