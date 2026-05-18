<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamSessionEnrolleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $examSession = $this->route('exam_session');

        return [
            'student_id' => ['required', 'array', 'min:1'],
            'student_id.*' => [
                'integer',
                Rule::exists('students', 'id')
                    ->where('classroom_id', $examSession->exam->classroom_id),
            ],
        ];
    }
}
