<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserEntryProgress extends Model
{
    protected $table = 'user_entry_progress';

    protected $fillable = [
        'user_id', 'deck_entry_id', 'deck_id', 'mastery_level',
        'ease_factor', 'interval_days', 'repetitions', 'next_review_at',
        'times_correct', 'times_wrong', 'last_reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'ease_factor' => 'float',
            'interval_days' => 'integer',
            'repetitions' => 'integer',
            'next_review_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(DeckEntry::class, 'deck_entry_id');
    }
}