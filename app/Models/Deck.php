<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deck extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'folder_id', 'original_deck_id', 'title', 'description',
        'category', 'tags', 'mode', 'visibility', 'is_pinned', 'is_quarantined',
        'entries_count', 'saves_count', 'likes_count', 'dislikes_count', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'is_pinned' => 'boolean',
            'is_quarantined' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function originalDeck(): BelongsTo
    {
        return $this->belongsTo(Deck::class, 'original_deck_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(DeckEntry::class)->orderBy('sort_order');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(UserEntryProgress::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(DeckVote::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DeckComment::class)->latest();
    }
}