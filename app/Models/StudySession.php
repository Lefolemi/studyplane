<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudySession extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'hosted_session_id',
        'participant_label',
        'mode',
        'source_deck_ids',
        'filter_type',
        'filter_mark_id',
        'total_entries',
        'correct_count',
        'wrong_count',
        'max_streak',
        'score_points',
        'duration_seconds',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'source_deck_ids' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hostedSession(): BelongsTo
    {
        return $this->belongsTo(HostedSession::class, 'hosted_session_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(SessionEntry::class)->orderBy('position');
    }
}