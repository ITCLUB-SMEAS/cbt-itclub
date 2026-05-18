<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * @var array<int, array{value: string, label: string}>
     */
    private array $roles = [
        ['value' => 'admin', 'label' => 'Admin'],
        ['value' => 'teacher', 'label' => 'Guru'],
        ['value' => 'proctor', 'label' => 'Pengawas'],
        ['value' => 'super_admin', 'label' => 'Super Admin'],
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::when(request()->q, function ($users) {
            $users->where(function ($query) {
                $query->where('name', 'like', '%'.request()->q.'%')
                    ->orWhere('email', 'like', '%'.request()->q.'%')
                    ->orWhere('role', 'like', '%'.request()->q.'%');
            });
        })->latest()->paginate(10);

        $users->appends(['q' => request()->q]);

        return inertia('Admin/Users/Index', [
            'users' => $users,
            'filters' => [
                'q' => request()->q,
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return inertia('Admin/Users/Create', [
            'roles' => $this->roles,
            'classrooms' => Classroom::orderBy('title')->get(),
            'lessons' => Lesson::orderBy('title')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,teacher,proctor,super_admin',
            'classroom_ids' => 'array',
            'classroom_ids.*' => 'integer|exists:classrooms,id',
            'lesson_ids' => 'array',
            'lesson_ids.*' => 'integer|exists:lessons,id',
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create(collect($validated)->except(['classroom_ids', 'lesson_ids'])->all());
            $this->syncScopes($user, $validated['classroom_ids'] ?? [], $validated['lesson_ids'] ?? []);

            return $user;
        });

        AuditLog::record('user.created', $user, 'User admin dibuat.', [
            'role' => $user->role,
            'classroom_ids' => $validated['classroom_ids'] ?? [],
            'lesson_ids' => $validated['lesson_ids'] ?? [],
        ]);

        return redirect()->route('admin.users.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        return inertia('Admin/Users/Edit', [
            'managed_user' => $user->load('scopedClassrooms', 'scopedLessons'),
            'roles' => $this->roles,
            'classrooms' => Classroom::orderBy('title')->get(),
            'lessons' => Lesson::orderBy('title')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => 'nullable|string|min:8',
            'role' => 'required|in:admin,teacher,proctor,super_admin',
            'classroom_ids' => 'array',
            'classroom_ids.*' => 'integer|exists:classrooms,id',
            'lesson_ids' => 'array',
            'lesson_ids.*' => 'integer|exists:lessons,id',
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        DB::transaction(function () use ($user, $validated): void {
            $user->update(collect($validated)->except(['classroom_ids', 'lesson_ids'])->all());
            $this->syncScopes($user, $validated['classroom_ids'] ?? [], $validated['lesson_ids'] ?? []);
        });

        AuditLog::record('user.updated', $user, 'User admin diperbarui.', [
            'role' => $user->role,
            'classroom_ids' => $validated['classroom_ids'] ?? [],
            'lesson_ids' => $validated['lesson_ids'] ?? [],
        ]);

        return redirect()->route('admin.users.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->withErrors([
                'user' => 'User yang sedang login tidak bisa dihapus.',
            ]);
        }

        AuditLog::record('user.deleted', $user, 'User admin dihapus.', [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ]);

        $user->delete();

        return redirect()->route('admin.users.index');
    }

    /**
     * @param  array<int, int|string>  $classroomIds
     * @param  array<int, int|string>  $lessonIds
     */
    private function syncScopes(User $user, array $classroomIds, array $lessonIds): void
    {
        DB::table('user_scope_assignments')->where('user_id', $user->id)->delete();

        $rows = collect($classroomIds)->unique()
            ->map(fn ($id): array => [
                'user_id' => $user->id,
                'scope_type' => 'classroom',
                'scope_id' => (int) $id,
                'created_at' => now(),
                'updated_at' => now(),
            ])
            ->merge(collect($lessonIds)->unique()->map(fn ($id): array => [
                'user_id' => $user->id,
                'scope_type' => 'lesson',
                'scope_id' => (int) $id,
                'created_at' => now(),
                'updated_at' => now(),
            ]))
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('user_scope_assignments')->insert($rows);
        }
    }
}
