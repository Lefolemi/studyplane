<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionEntry extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'study_session_id', 'deck_entry_id', 'source_deck_id', 'entry_snapshot',
        'position', 'is_flagged', 'user_answer', 'is_correct', 'answered_at',
    ];

    protected function casts(): array
    {
        return [
            'entry_snapshot' => 'array',
            'is_flagged' => 'boolean',
            'user_answer' => 'array',
            'is_correct' => 'boolean',
            'answered_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(StudySession::class, 'study_session_id');
    }

    public function deckEntry(): BelongsTo
    {
        return $this->belongsTo(DeckEntry::class);
    }
}