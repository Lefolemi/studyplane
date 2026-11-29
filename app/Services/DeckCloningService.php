<?php

namespace App\Services;

use App\Models\Deck;
use App\Models\DeckEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeckCloningService
{
    public function cloneDeck(Deck $sourceDeck, User $targetUser): Deck
    {
        return DB::transaction(function () use ($sourceDeck, $targetUser) {
            $maxOrder = $targetUser->decks()->max('sort_order') ?? 0;

            $clonedDeck = Deck::create([
                'user_id' => $targetUser->id,
                'folder_id' => null,
                'original_deck_id' => $sourceDeck->id,
                'title' => $sourceDeck->title,
                'description' => $sourceDeck->description,
                'category' => $sourceDeck->category,
                'tags' => $sourceDeck->tags,
                'mode' => $sourceDeck->mode, // Preserves locked mode
                'visibility' => 'private',
                'is_pinned' => false,
                'is_quarantined' => false,
                'entries_count' => $sourceDeck->entries()->count(),
                'saves_count' => 0,
                'likes_count' => 0,
                'dislikes_count' => 0,
                'sort_order' => $maxOrder + 1,
            ]);

            $sourceEntries = $sourceDeck->entries()->orderBy('sort_order')->get();

            foreach ($sourceEntries as $entry) {
                DeckEntry::create([
                    'deck_id' => $clonedDeck->id,
                    'entry_type' => $entry->entry_type,
                    'prompt' => $entry->prompt,
                    'back_content' => $entry->back_content,
                    'options' => $entry->options,
                    'correct_answer' => $entry->correct_answer,
                    'explanation' => $entry->explanation,
                    'time_limit_seconds' => $entry->time_limit_seconds,
                    'sort_order' => $entry->sort_order,
                ]);
            }

            $sourceDeck->increment('saves_count');

            return $clonedDeck->load(['entries' => fn ($q) => $q->orderBy('sort_order')]);
        });
    }
}