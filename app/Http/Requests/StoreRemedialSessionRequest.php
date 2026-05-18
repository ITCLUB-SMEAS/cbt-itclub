<?php

namespace App\Http\Requests;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Grade;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRemedialSessionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasAdminRole('admin', 'super_admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'exam_id' => ['required', 'integer', Rule::exists('exams', 'id')],
            'source_exam_session_id' => ['required', 'integer', Rule::exists('exam_sessions', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'session_type' => ['required', 'string', Rule::in(['remedial', 'makeup'])],
            'score_policy' => ['required', 'string', Rule::in(['highest', 'latest'])],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'grade_ids' => ['required', 'array', 'min:1'],
            'grade_ids.*' => ['integer', 'distinct', Rule::exists('grades', 'id')],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $exam = Exam::visibleTo($this->user())
                    ->whereKey($this->integer('exam_id'))
                    ->first();

                if (! $exam) {
                    $validator->errors()->add('exam_id', 'Ujian tidak tersedia untuk akun ini.');

                    return;
                }

                $sourceSession = ExamSession::where('exam_id', $exam->id)
                    ->whereKey($this->integer('source_exam_session_id'))
                    ->first();

                if (! $sourceSession) {
                    $validator->errors()->add('source_exam_session_id', 'Sesi asal tidak valid untuk ujian ini.');

                    return;
                }

                $grades = Grade::with('student')
                    ->whereIn('id', $this->input('grade_ids', []))
                    ->get();

                if ($grades->count() !== count($this->input('grade_ids', []))) {
                    $validator->errors()->add('grade_ids', 'Sebagian nilai peserta tidak ditemukan.');

                    return;
                }

                $studentIds = [];

                foreach ($grades as $grade) {
                    if ((int) $grade->exam_id !== $exam->id || (int) $grade->exam_session_id !== $sourceSession->id) {
                        $validator->errors()->add('grade_ids', 'Peserta remedial harus berasal dari ujian dan sesi yang dipilih.');

                        return;
                    }

                    if ($grade->archived_at !== null || $grade->end_time === null) {
                        $validator->errors()->add('grade_ids', 'Hanya attempt aktif yang sudah selesai yang bisa dijadwalkan remedial/susulan.');

                        return;
                    }

                    $attemptCount = Grade::where('exam_id', $exam->id)
                        ->where('student_id', $grade->student_id)
                        ->count();

                    if ($attemptCount >= $exam->max_attempts) {
                        $validator->errors()->add('grade_ids', "Peserta {$grade->student->name} sudah mencapai batas maksimal attempt.");

                        return;
                    }

                    if (in_array($grade->student_id, $studentIds, true)) {
                        $validator->errors()->add('grade_ids', 'Setiap peserta hanya boleh dipilih satu kali.');

                        return;
                    }

                    $studentIds[] = $grade->student_id;
                }
            },
        ];
    }
}
