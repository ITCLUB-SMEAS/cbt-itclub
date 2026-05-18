<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ImportQuestionsRequest extends FormRequest
{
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
            'file' => ['required_unless:use_preview,true', 'file', 'mimes:csv,xls,xlsx', 'extensions:csv,xls,xlsx', 'max:2048'],
            'use_preview' => ['nullable', 'boolean'],
        ];
    }
}
