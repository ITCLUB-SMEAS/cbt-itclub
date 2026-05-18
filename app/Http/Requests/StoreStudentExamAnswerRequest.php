<?php

namespace App\Http\Requests;

use App\Models\Answer;
use App\Models\Grade;
use App\Models\Question;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStudentExamAnswerRequest extends FormRequest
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
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'exam_session_id' => ['required', 'integer', 'exists:exam_sessions,id'],
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'answer' => ['nullable', 'integer', 'min:1', 'max:5'],
            'essay_answer' => ['nullable', 'string', 'max:20000'],
            'duration' => ['nullable', 'integer', 'min:0'],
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

                if (! $student) {
                    return;
                }

                $grade = Grade::where('exam_id', $this->integer('exam_id'))
                    ->where('exam_session_id', $this->integer('exam_session_id'))
                    ->where('student_id', $student->id)
                    ->active()
                    ->first();

                if (! $grade || $grade->end_time !== null) {
                    $validator->errors()->add('exam_id', 'Tidak ada attempt ujian aktif.');

                    return;
                }

                $question = Question::whereKey($this->integer('question_id'))
                    ->where('exam_id', $this->integer('exam_id'))
                    ->first();

                if (! $question) {
                    $validator->errors()->add('question_id', 'Soal tidak sesuai dengan ujian aktif.');

                    return;
                }

                $answerExists = Answer::where('exam_id', $grade->exam_id)
                    ->where('exam_session_id', $grade->exam_session_id)
                    ->where('student_id', $student->id)
                    ->where(function ($query) use ($grade) {
                        $query->where('grade_id', $grade->id)->orWhereNull('grade_id');
                    })
                    ->where('question_id', $question->id)
                    ->exists();

                if (! $answerExists) {
                    $validator->errors()->add('question_id', 'Soal belum terdaftar pada attempt aktif.');
                }

                if (! $question->isEssay() && blank($this->input('answer'))) {
                    $validator->errors()->add('answer', 'Jawaban pilihan ganda wajib diisi.');
                }
            },
        ];
    }
}
