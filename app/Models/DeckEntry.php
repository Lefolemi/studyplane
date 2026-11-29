<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeckEntry extends Model
{
    protected $fillable = [
        'deck_id', 'entry_type', 'prompt', 'back_content',
        'options', 'correct_answer', 'explanation', 'time_limit_seconds', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'correct_answer' => 'array',
            'time_limit_seconds' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(UserEntryProgress::class, 'deck_entry_id');
    }

    public function markAssignments(): HasMany
    {
        return $this->hasMany(EntryMarkAssignment::class);
    }
}