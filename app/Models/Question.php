<?php

namespace App\Models;

use App\Support\RichTextSanitizer;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    /**
     * fillable
     *
     * @var array
     */
    protected $fillable = [
        'exam_id',
        'type',
        'question',
        'option_1',
        'option_2',
        'option_3',
        'option_4',
        'option_5',
        'answer',
        'category',
        'difficulty',
        'explanation',
    ];

    /**
     * @var array<int, string>
     */
    private array $richTextAttributes = [
        'question',
        'option_1',
        'option_2',
        'option_3',
        'option_4',
        'option_5',
        'explanation',
    ];

    public function setAttribute($key, $value)
    {
        if (in_array($key, $this->richTextAttributes, true) && is_string($value)) {
            $value = RichTextSanitizer::clean($value);
        }

        return parent::setAttribute($key, $value);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function isEssay(): bool
    {
        return $this->type === 'essay';
    }
}
