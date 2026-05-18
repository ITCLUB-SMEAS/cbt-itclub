<?php

namespace App\Models;

use App\Support\RichTextSanitizer;
use Database\Factories\ExamFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    /** @use HasFactory<ExamFactory> */
    use HasFactory;

    /**
     * fillable
     *
     * @var array
     */
    protected $fillable = [
        'title',
        'lesson_id',
        'classroom_id',
        'duration',
        'passing_grade',
        'max_attempts',
        'late_entry_limit_minutes',
        'description',
        'random_question',
        'random_answer',
        'show_answer',
        'result_visibility',
        'anti_cheat_enabled',
        'anti_cheat_violation_limit',
        'audio_monitoring_enabled',
        'audio_noise_threshold',
        'audio_noise_duration_seconds',
        'audio_noise_cooldown_seconds',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audio_monitoring_enabled' => 'boolean',
            'audio_noise_threshold' => 'decimal:2',
        ];
    }

    public function setAttribute($key, $value)
    {
        if ($key === 'description' && is_string($value)) {
            $value = RichTextSanitizer::clean($value);
        }

        return parent::setAttribute($key, $value);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('id', 'DESC');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasUnrestrictedAcademicScope()) {
            return $query;
        }

        $classroomIds = $user->scopedClassroomIds();
        $lessonIds = $user->scopedLessonIds();

        if ($classroomIds === [] || $lessonIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->whereIn('classroom_id', $classroomIds)
            ->whereIn('lesson_id', $lessonIds);
    }
}
