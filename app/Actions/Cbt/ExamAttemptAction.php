<?php

namespace App\Actions\Cbt;

use App\Models\Answer;
use App\Models\ExamGroup;
use App\Models\Grade;
use App\Models\Question;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ExamAttemptAction
{
    public function __construct(private ExamScoringAction $scoring)
    {
    }

    public function examGroupForStudent(int|string $examGroupId, Student $student): ?ExamGroup
    {
        return ExamGroup::with('exam.lesson', 'exam_session', 'student.classroom')
            ->where('student_id', $student->id)
            ->where('id', $examGroupId)
            ->first();
    }

    public function activeGradeFor(ExamGroup $examGroup, Student $student): ?Grade
    {
        return Grade::where('exam_id', $examGroup->exam_id)
            ->where('exam_session_id', $examGroup->exam_session_id)
            ->where('student_id', $student->id)
            ->active()
            ->first();
    }

    public function start(ExamGroup $examGroup, Grade $grade, Student $student): void
    {
        DB::transaction(function () use ($examGroup, $grade, $student): void {
            $lockedGrade = Grade::whereKey($grade->id)->lockForUpdate()->firstOrFail();

            if ($lockedGrade->start_time === null) {
                $lockedGrade->start_time = Carbon::now();
                $lockedGrade->save();
            }

            $questions = Question::where('exam_id', $examGroup->exam_id)
                ->when(
                    $examGroup->exam->random_question === 'Y',
                    fn ($query) => $query->inRandomOrder(),
                )
                ->get();

            $questionOrder = 1;

            foreach ($questions as $question) {
                $options = $this->answerOptionsFor($question);

                if ($examGroup->exam->random_answer === 'Y' && $options !== []) {
                    shuffle($options);
                }

                $answer = Answer::where('student_id', $student->id)
                    ->where('exam_id', $examGroup->exam_id)
                    ->where('exam_session_id', $examGroup->exam_session_id)
                    ->where(function ($query) use ($lockedGrade) {
                        $query->where('grade_id', $lockedGrade->id)->orWhereNull('grade_id');
                    })
                    ->where('question_id', $question->id)
                    ->lockForUpdate()
                    ->first();

                if ($answer) {
                    $answer->grade_id = $lockedGrade->id;
                    $answer->question_order = $questionOrder;
                    $answer->save();
                } else {
                    Answer::create([
                        'grade_id' => $lockedGrade->id,
                        'exam_id' => $examGroup->exam_id,
                        'exam_session_id' => $examGroup->exam_session_id,
                        'question_id' => $question->id,
                        'student_id' => $student->id,
                        'question_order' => $questionOrder,
                        'answer_order' => implode(',', $options),
                        'answer' => 0,
                        'is_correct' => 'N',
                    ]);
                }

                $questionOrder++;
            }
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function answer(Grade $grade, Question $question, array $validated): void
    {
        DB::transaction(function () use ($grade, $question, $validated): void {
            $lockedGrade = Grade::whereKey($grade->id)->lockForUpdate()->firstOrFail();

            if ($lockedGrade->end_time !== null) {
                return;
            }

            $answer = Answer::where('exam_id', $lockedGrade->exam_id)
                ->where('exam_session_id', $lockedGrade->exam_session_id)
                ->where('student_id', $lockedGrade->student_id)
                ->where(function ($query) use ($lockedGrade) {
                    $query->where('grade_id', $lockedGrade->id)->orWhereNull('grade_id');
                })
                ->where('question_id', $question->id)
                ->lockForUpdate()
                ->firstOrFail();

            $answer->grade_id = $lockedGrade->id;
            $answer->answer = $question->isEssay() ? 0 : (int) $validated['answer'];
            $answer->essay_answer = $question->isEssay() ? ($validated['essay_answer'] ?? null) : null;
            $answer->is_correct = ! $question->isEssay() && (int) $question->answer === (int) $validated['answer'] ? 'Y' : 'N';
            $answer->score = $question->isEssay() ? null : $answer->score;
            $answer->graded_at = $question->isEssay() ? null : $answer->graded_at;
            $answer->graded_by = $question->isEssay() ? null : $answer->graded_by;
            $answer->save();
        }, attempts: 3);
    }

    public function ensureTimerIsActive(Grade $grade, ExamGroup $examGroup): bool
    {
        $remainingDuration = $this->syncRemainingDuration($grade, $examGroup);

        if ($remainingDuration > 0) {
            return true;
        }

        if ($grade->end_time === null) {
            $this->scoring->finish($grade, 'time_expired');
        }

        return false;
    }

    public function syncRemainingDuration(Grade $grade, ExamGroup $examGroup): int
    {
        if ($grade->end_time !== null) {
            return (int) $grade->duration;
        }

        $now = now();
        $startedAt = $grade->start_time ?? $now;
        $examDeadline = $startedAt->copy()->addMinutes($examGroup->exam->duration);
        $sessionDeadline = $examGroup->exam_session->end_time;
        $deadline = $examDeadline->lessThan($sessionDeadline) ? $examDeadline : $sessionDeadline;
        $remainingDuration = $deadline->greaterThan($now) ? (int) floor($now->diffInMilliseconds($deadline)) : 0;

        if ((int) $grade->duration !== $remainingDuration) {
            $grade->duration = $remainingDuration;
            $grade->save();
        }

        return $remainingDuration;
    }

    /**
     * @return array<string, int>
     */
    public function progress(Grade $grade): array
    {
        $answers = Answer::with('question')
            ->where(function ($query) use ($grade) {
                $query->where('grade_id', $grade->id)->orWhereNull('grade_id');
            })
            ->orderBy('question_order')
            ->get();

        return [
            'total_questions' => $answers->count(),
            'answered_count' => $answers->filter(fn (Answer $answer): bool => $answer->answer !== 0 || filled($answer->essay_answer))->count(),
            'unanswered_count' => $answers->filter(fn (Answer $answer): bool => $answer->answer === 0 && blank($answer->essay_answer))->count(),
            'flagged_count' => $answers->where('is_flagged', true)->count(),
            'empty_essay_count' => $answers->filter(fn (Answer $answer): bool => $answer->question->isEssay() && blank($answer->essay_answer))->count(),
        ];
    }

    /**
     * @return array<int, int>
     */
    private function answerOptionsFor(Question $question): array
    {
        if ($question->isEssay()) {
            return [];
        }

        $options = [1, 2];

        if (! empty($question->option_3)) {
            $options[] = 3;
        }

        if (! empty($question->option_4)) {
            $options[] = 4;
        }

        if (! empty($question->option_5)) {
            $options[] = 5;
        }

        return $options;
    }
}
