<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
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
        $studentId = $this->route('student')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'nisn' => ['required', 'integer', Rule::unique('students', 'nisn')->ignore($studentId)],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ];
    }
}
