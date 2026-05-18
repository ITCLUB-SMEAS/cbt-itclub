<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportJob extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'status',
        'payload',
        'disk',
        'path',
        'filename',
        'error',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isFinished(): bool
    {
        return $this->status === 'finished' && filled($this->path);
    }
}
