<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyStudyLog extends Model
{
    public const CREATED_AT = null;

    protected $fillable = [
        'user_id',
        'study_date',
        'entries_reviewed',
        'sessions_completed',
        'study_seconds',
    ];

    protected function casts(): array
    {
        return [
            'study_date' => 'date',
            'entries_reviewed' => 'integer',
            'sessions_completed' => 'integer',
            'study_seconds' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}