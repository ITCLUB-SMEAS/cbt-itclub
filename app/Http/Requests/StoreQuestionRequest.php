<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreQuestionRequest extends FormRequest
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
            'type' => ['required', 'in:multiple_choice,essay'],
            'question' => ['required', 'string'],
            'option_1' => ['required_if:type,multiple_choice', 'nullable', 'string'],
            'option_2' => ['required_if:type,multiple_choice', 'nullable', 'string'],
            'option_3' => ['nullable', 'string'],
            'option_4' => ['nullable', 'string'],
            'option_5' => ['nullable', 'string'],
            'answer' => ['required_if:type,multiple_choice', 'nullable', 'integer', 'min:1', 'max:5'],
            'category' => ['nullable', 'string', 'max:100'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'explanation' => ['nullable', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => $this->input('type', $this->route('question')?->type ?? 'multiple_choice'),
        ]);
    }
}
