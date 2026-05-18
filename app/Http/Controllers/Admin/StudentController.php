<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportStudentsRequest;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Imports\StudentsImport;
use App\Jobs\ImportStudentsJob;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        // get students
        $students = Student::when(request()->q, function ($students) {
            $students = $students->where('name', 'like', '%'.request()->q.'%');
        })
            ->when(! auth()->user()->hasUnrestrictedAcademicScope(), function ($students) {
                $students->whereIn('classroom_id', auth()->user()->scopedClassroomIds());
            })
            ->with('classroom')->latest()->paginate(5);

        // append query string to pagination links
        $students->appends(['q' => request()->q]);

        // render with inertia
        return inertia('Admin/Students/Index', [
            'students' => $students,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        // get classrooms
        $classrooms = $this->classroomsForUser();

        // render with inertia
        return inertia('Admin/Students/Create', [
            'classrooms' => $classrooms,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(StoreStudentRequest $request)
    {
        $validated = $request->validated();
        abort_unless($this->canUseClassroom((int) $validated['classroom_id']), 403);

        // create student
        $student = Student::create($validated);

        AuditLog::record('student.created', $student, 'Siswa dibuat.', [
            'student_id' => $student->id,
            'classroom_id' => $student->classroom_id,
        ]);

        // redirect
        return redirect()->route('admin.students.index');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        // get student
        $student = Student::findOrFail($id);
        abort_unless($this->canUseClassroom((int) $student->classroom_id), 403);

        // get classrooms
        $classrooms = $this->classroomsForUser();

        // render with inertia
        return inertia('Admin/Students/Edit', [
            'student' => $student,
            'classrooms' => $classrooms,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function update(UpdateStudentRequest $request, Student $student)
    {
        $validated = $request->validated();
        abort_unless($this->canUseClassroom((int) $student->classroom_id), 403);
        abort_unless($this->canUseClassroom((int) $validated['classroom_id']), 403);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $student->update($validated);

        AuditLog::record('student.updated', $student, 'Siswa diperbarui.', [
            'student_id' => $student->id,
            'classroom_id' => $student->classroom_id,
        ]);

        // redirect
        return redirect()->route('admin.students.index');

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        // get student
        $student = Student::findOrFail($id);
        abort_unless($this->canUseClassroom((int) $student->classroom_id), 403);

        AuditLog::record('student.deleted', $student, 'Siswa dihapus.', [
            'student_id' => $student->id,
            'nisn' => $student->nisn,
            'name' => $student->name,
        ]);

        // delete student
        $student->delete();

        // redirect
        return redirect()->route('admin.students.index');
    }

    public function resetPassword(Request $request, Student $student)
    {
        abort_unless($this->canUseClassroom((int) $student->classroom_id), 403);

        $request->validate([
            'password' => 'required|confirmed|min:6',
        ]);

        $student->update([
            'password' => $request->password,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        AuditLog::record('student.password_reset', $student, 'Password siswa direset.', [
            'student_id' => $student->id,
        ]);

        return redirect()->route('admin.students.edit', $student->id);
    }

    /**
     * import
     *
     * @return void
     */
    public function import()
    {
        abort_unless(auth()->user()->hasUnrestrictedAcademicScope(), 403);

        return inertia('Admin/Students/Import');
    }

    /**
     * storeImport
     *
     * @param  mixed  $request
     * @return void
     */
    public function storeImport(ImportStudentsRequest $request)
    {
        abort_unless(auth()->user()->hasUnrestrictedAcademicScope(), 403);

        if (config('operations.async_imports')) {
            $path = $request->file('file')->store('imports/students');

            ImportStudentsJob::dispatch($path, auth()->id())->onQueue('imports');

            AuditLog::record('students.import_queued', null, 'Import siswa masuk antrean.', [
                'filename' => $request->file('file')?->getClientOriginalName(),
                'path' => $path,
            ]);

            return redirect()->route('admin.students.index')->with('success', 'Import siswa sedang diproses di background.');
        }

        // import data
        Excel::import(new StudentsImport, $request->file('file'));

        AuditLog::record('students.imported', null, 'Siswa diimport dari file.', [
            'filename' => $request->file('file')?->getClientOriginalName(),
        ]);

        // redirect
        return redirect()->route('admin.students.index');
    }

    private function classroomsForUser()
    {
        $user = auth()->user();

        if ($user->hasUnrestrictedAcademicScope()) {
            return Classroom::all();
        }

        return Classroom::whereIn('id', $user->scopedClassroomIds())->get();
    }

    private function canUseClassroom(int $classroomId): bool
    {
        $user = auth()->user();

        return $user->hasUnrestrictedAcademicScope()
            || in_array($classroomId, $user->scopedClassroomIds(), true);
    }
}
