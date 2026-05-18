<?php

namespace App\Imports;

use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class StudentsImport implements ToModel, WithHeadingRow, WithValidation
{
    /**
     * @return Model|null
     */
    public function model(array $row)
    {
        return new Student([
            'nisn' => (int) $row['nisn'],
            'name' => $row['name'],
            'password' => $row['password'],
            'gender' => $row['gender'],
            'classroom_id' => (int) $row['classroom_id'],
        ]);
    }

    /**
     * rules
     */
    public function rules(): array
    {
        return [
            '*.nisn' => ['required', 'integer', 'distinct', 'unique:students,nisn'],
            '*.name' => ['required', 'string', 'max:255'],
            '*.password' => ['required', 'string', 'min:6'],
            '*.gender' => ['required', 'in:L,P'],
            '*.classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
        ];
    }
}
