<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function hasAdminRole(string ...$roles): bool
    {
        return in_array($this->role ?? 'admin', $roles, true);
    }

    public function scopedClassrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'user_scope_assignments', 'user_id', 'scope_id')
            ->wherePivot('scope_type', 'classroom')
            ->withTimestamps();
    }

    public function scopedLessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'user_scope_assignments', 'user_id', 'scope_id')
            ->wherePivot('scope_type', 'lesson')
            ->withTimestamps();
    }

    public function hasUnrestrictedAcademicScope(): bool
    {
        return ! config('permissions.restrict_staff_scope') || $this->hasAdminRole('admin', 'super_admin');
    }

    /**
     * @return list<int>
     */
    public function scopedClassroomIds(): array
    {
        return $this->scopedClassrooms()->pluck('classrooms.id')->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * @return list<int>
     */
    public function scopedLessonIds(): array
    {
        return $this->scopedLessons()->pluck('lessons.id')->map(fn ($id): int => (int) $id)->all();
    }

    public function canAccessExam(Exam $exam): bool
    {
        if ($this->hasUnrestrictedAcademicScope()) {
            return true;
        }

        return in_array((int) $exam->classroom_id, $this->scopedClassroomIds(), true)
            && in_array((int) $exam->lesson_id, $this->scopedLessonIds(), true);
    }
}
