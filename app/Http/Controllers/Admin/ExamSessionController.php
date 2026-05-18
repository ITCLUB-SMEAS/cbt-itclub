<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExamSessionEnrolleRequest;
use App\Http\Requests\StoreExamSessionRequest;
use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\ExamSession;
use App\Models\Student;
use Illuminate\Http\Response;

class ExamSessionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        // get exam_sessions
        $exam_sessions = ExamSession::when(request()->q, function ($exam_sessions) {
            $exam_sessions = $exam_sessions->where('title', 'like', '%'.request()->q.'%');
        })
            ->whereHas('exam', fn ($query) => $query->visibleTo(auth()->user()))
            ->with('exam.classroom', 'exam.lesson', 'exam_groups', 'sourceSession')->latest()->paginate(5);

        // append query string to pagination links
        $exam_sessions->appends(['q' => request()->q]);

        // render with inertia
        return inertia('Admin/ExamSessions/Index', [
            'exam_sessions' => $exam_sessions,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        // get exams
        $exams = Exam::visibleTo(auth()->user())->get();

        // render with inertia
        return inertia('Admin/ExamSessions/Create', [
            'exams' => $exams,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(StoreExamSessionRequest $request)
    {
        $validated = $request->validated();
        abort_unless($this->canUseExam((int) $validated['exam_id']), 403);

        // create exam_session
        ExamSession::create([
            'title' => $validated['title'],
            'exam_id' => $validated['exam_id'],
            'start_time' => date('Y-m-d H:i:s', strtotime($validated['start_time'])),
            'end_time' => date('Y-m-d H:i:s', strtotime($validated['end_time'])),
            'token' => $validated['token'] ?? null,
        ]);

        // redirect
        return redirect()->route('admin.exam_sessions.index');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $exam_session
     * @return Response
     */
    public function show($id)
    {
        // get exam_session
        $exam_session = ExamSession::with('exam.classroom', 'exam.lesson', 'sourceSession')->whereHas('exam', fn ($query) => $query->visibleTo(auth()->user()))->findOrFail($id);

        // get relation exam_groups with pagination
        $exam_session->setRelation('exam_groups', $exam_session->exam_groups()->with('student.classroom')->paginate(5));

        // render with inertia
        return inertia('Admin/ExamSessions/Show', [
            'exam_session' => $exam_session,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        // get exam_session
        $exam_session = ExamSession::whereHas('exam', fn ($query) => $query->visibleTo(auth()->user()))->findOrFail($id);

        // get exams
        $exams = Exam::visibleTo(auth()->user())->get();

        // render with inertia
        return inertia('Admin/ExamSessions/Edit', [
            'exam_session' => $exam_session,
            'exam_session_token' => $exam_session->token,
            'exams' => $exams,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function update(StoreExamSessionRequest $request, ExamSession $exam_session)
    {
        $validated = $request->validated();
        abort_unless(auth()->user()->canAccessExam($exam_session->exam), 403);
        abort_unless($this->canUseExam((int) $validated['exam_id']), 403);

        // update exam_session
        $exam_session->update([
            'title' => $validated['title'],
            'exam_id' => $validated['exam_id'],
            'start_time' => date('Y-m-d H:i:s', strtotime($validated['start_time'])),
            'end_time' => date('Y-m-d H:i:s', strtotime($validated['end_time'])),
            'token' => $validated['token'] ?? null,
        ]);

        // redirect
        return redirect()->route('admin.exam_sessions.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        // get exam_session
        $exam_session = ExamSession::whereHas('exam', fn ($query) => $query->visibleTo(auth()->user()))->findOrFail($id);

        // delete exam_session
        $exam_session->delete();

        // redirect
        return redirect()->route('admin.exam_sessions.index');
    }

    /**
     * createEnrolle
     *
     * @param  mixed  $exam_session
     * @return void
     */
    public function createEnrolle(ExamSession $exam_session)
    {
        abort_unless(auth()->user()->canAccessExam($exam_session->exam), 403);

        // get exams
        $exam = $exam_session->exam;

        // get students already enrolled
        $students_enrolled = ExamGroup::where('exam_id', $exam->id)->where('exam_session_id', $exam_session->id)->pluck('student_id')->all();

        // get students
        $students = Student::with('classroom')->where('classroom_id', $exam->classroom_id)->whereNotIn('id', $students_enrolled)->get();

        // render with inertia
        return inertia('Admin/ExamGroups/Create', [
            'exam' => $exam,
            'exam_session' => $exam_session,
            'students' => $students,
        ]);
    }

    /**
     * storeEnrolle
     *
     * @param  mixed  $exam_session
     * @return void
     */
    public function storeEnrolle(StoreExamSessionEnrolleRequest $request, ExamSession $exam_session)
    {
        abort_unless(auth()->user()->canAccessExam($exam_session->exam), 403);

        $validated = $request->validated();

        // create exam_group
        foreach ($validated['student_id'] as $student_id) {

            // select student
            $student = Student::findOrFail($student_id);

            // create exam_group
            ExamGroup::firstOrCreate([
                'exam_id' => $exam_session->exam_id,
                'exam_session_id' => $exam_session->id,
                'student_id' => $student->id,
            ]);
        }

        // redirect
        return redirect()->route('admin.exam_sessions.show', $exam_session->id);
    }

    /**
     * destroyEnrolle
     *
     * @param  mixed  $exam_session
     * @param  mixed  $exam_group
     * @return void
     */
    public function destroyEnrolle(ExamSession $exam_session, ExamGroup $exam_group)
    {
        abort_unless(auth()->user()->canAccessExam($exam_session->exam), 403);
        abort_unless($exam_group->exam_session_id === $exam_session->id, 404);

        // delete exam_group
        $exam_group->delete();

        // redirect
        return redirect()->route('admin.exam_sessions.show', $exam_session->id);
    }

    private function canUseExam(int $examId): bool
    {
        return Exam::visibleTo(auth()->user())->whereKey($examId)->exists();
    }
}
