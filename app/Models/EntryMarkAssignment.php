<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntryMarkAssignment extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'user_mark_id', 'deck_entry_id', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function mark(): BelongsTo
    {
        return $this->belongsTo(UserMark::class, 'user_mark_id');
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(DeckEntry::class, 'deck_entry_id');
    }
}