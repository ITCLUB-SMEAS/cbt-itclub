<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Exam;
use App\Models\Question;
use Illuminate\Http\Request;

class QuestionBankController extends Controller
{
    public function __invoke()
    {
        $questions = Question::with('exam.lesson', 'exam.classroom')
            ->whereHas('exam', fn ($query) => $query->visibleTo(auth()->user()))
            ->when(request()->q, function ($questions) {
                $questions->where(function ($query) {
                    $query->where('question', 'like', '%'.request()->q.'%')
                        ->orWhere('category', 'like', '%'.request()->q.'%');
                });
            })
            ->when(request()->difficulty, function ($questions) {
                $questions->where('difficulty', request()->difficulty);
            })
            ->when(request()->category, function ($questions) {
                $questions->where('category', request()->category);
            })
            ->latest()
            ->paginate(10);

        $questions->appends([
            'q' => request()->q,
            'difficulty' => request()->difficulty,
            'category' => request()->category,
        ]);

        return inertia('Admin/QuestionBank/Index', [
            'questions' => $questions,
            'categories' => Question::whereHas('exam', fn ($query) => $query->visibleTo(auth()->user()))->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'exams' => Exam::visibleTo(auth()->user())->with('lesson', 'classroom')->orderBy('title')->get(),
            'filters' => [
                'q' => request()->q,
                'difficulty' => request()->difficulty,
                'category' => request()->category,
            ],
        ]);
    }

    public function copy(Request $request, Question $question)
    {
        $request->validate([
            'exam_id' => 'required|exists:exams,id',
        ]);

        abort_unless(auth()->user()->canAccessExam($question->exam), 403);
        abort_unless(Exam::visibleTo(auth()->user())->whereKey($request->exam_id)->exists(), 403);

        $copiedQuestion = Question::create([
            'exam_id' => $request->exam_id,
            'type' => $question->type,
            'question' => $question->question,
            'option_1' => $question->option_1,
            'option_2' => $question->option_2,
            'option_3' => $question->option_3,
            'option_4' => $question->option_4,
            'option_5' => $question->option_5,
            'answer' => $question->answer,
            'category' => $question->category,
            'difficulty' => $question->difficulty,
            'explanation' => $question->explanation,
        ]);

        AuditLog::record('question.copied', $copiedQuestion, 'Soal disalin dari bank soal.', [
            'source_question_id' => $question->id,
            'target_exam_id' => $request->exam_id,
        ]);

        return redirect()->back();
    }
}
