<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'nisn' => ['required', 'integer', 'unique:students,nisn'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
        ];
    }
}
