<?php

namespace App\Actions\Cbt;

use App\Models\Answer;
use App\Models\Grade;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ExamScoringAction
{
    public function finish(Grade $grade, string $endedReason): Grade
    {
        return DB::transaction(function () use ($grade, $endedReason): Grade {
            $lockedGrade = Grade::whereKey($grade->id)->lockForUpdate()->firstOrFail();

            if ($lockedGrade->end_time !== null) {
                return $lockedGrade;
            }

            return $this->finishLockedGrade($lockedGrade, $endedReason);
        }, attempts: 3);
    }

    public function finishLockedGrade(Grade $grade, string $endedReason): Grade
    {
        $answers = $this->answersFor($grade);

        $grade->end_time = Carbon::now();
        $grade->total_correct = $answers->where('is_correct', 'Y')->count();
        $grade->grade = $this->scoreFor($answers);
        $grade->ended_reason = $endedReason;

        if ($endedReason === 'time_expired') {
            $grade->duration = 0;
        }

        $grade->save();

        return $grade;
    }

    public function recalculate(Grade $grade): void
    {
        $answers = $this->answersFor($grade);

        $grade->update([
            'total_correct' => $answers->where('is_correct', 'Y')->count(),
            'grade' => $this->scoreFor($answers),
        ]);
    }

    /**
     * @return Collection<int, Answer>
     */
    private function answersFor(Grade $grade): Collection
    {
        return Answer::with('question')
            ->where(function ($query) use ($grade) {
                $query->where('grade_id', $grade->id)->orWhereNull('grade_id');
            })
            ->where('exam_id', $grade->exam_id)
            ->where('exam_session_id', $grade->exam_session_id)
            ->where('student_id', $grade->student_id)
            ->get();
    }

    /**
     * @param  Collection<int, Answer>  $answers
     */
    private function scoreFor(Collection $answers): float
    {
        $totalScore = $answers->sum(function (Answer $answer): float {
            if ($answer->question->isEssay()) {
                return (float) ($answer->score ?? 0);
            }

            return $answer->is_correct === 'Y' ? 100 : 0;
        });

        return $answers->isNotEmpty() ? round($totalScore / $answers->count(), 2) : 0;
    }
}
