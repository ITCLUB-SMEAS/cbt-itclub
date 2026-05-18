<?php

namespace App\Models;

use Database\Factories\GradeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    /** @use HasFactory<GradeFactory> */
    use HasFactory;

    /**
     * fillable
     *
     * @var array
     */
    protected $fillable = [
        'exam_id',
        'exam_session_id',
        'student_id',
        'attempt_number',
        'previous_grade_id',
        'archived_at',
        'active_attempt_key',
        'duration',
        'start_time',
        'end_time',
        'total_correct',
        'grade',
        'anti_cheat_violation_count',
        'ended_reason',
        'result_published_at',
        'locked_session_id',
        'locked_ip_address',
        'locked_user_agent',
        'locked_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'active_attempt_key',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'archived_at' => 'datetime',
            'result_published_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Grade $grade): void {
            if ($grade->archived_at !== null) {
                $grade->active_attempt_key = null;

                return;
            }

            $grade->active_attempt_key = self::activeAttemptKeyFor(
                (int) $grade->exam_id,
                (int) $grade->exam_session_id,
                (int) $grade->student_id,
            );
        });
    }

    public static function activeAttemptKeyFor(int $examId, int $examSessionId, int $studentId): string
    {
        return "{$examId}:{$examSessionId}:{$studentId}";
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function resultIsPublished(): bool
    {
        return $this->result_published_at !== null;
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function exam_session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function previousGrade(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_grade_id');
    }
}
