<?php

namespace App\Http\Controllers;

use App\Models\Deck;
use App\Models\DeckEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class EditorController extends Controller
{
    public const CATEGORIES = [
        'computer_science', 'languages', 'mathematics', 'sciences',
        'humanities', 'medicine', 'business', 'other',
    ];

    /**
     * Step 1: Clean Deck Creation view (Metadata & Locked Mode only).
     */
    public function create(Request $request)
    {
        return Inertia::render('Editor/Create', [
            'folders' => $request->user()->folders()->get(['id', 'name', 'color']),
            'categories' => self::CATEGORIES,
        ]);
    }

    /**
     * Store a new deck (starts as draft) and redirect straight into adding entries.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'folder_id' => [
                'nullable', 'integer',
                Rule::exists('folders', 'id')->where('user_id', $user->id),
            ],
            'tags' => ['nullable', 'array', 'max:8'],
            'tags.*' => ['string', 'min:2', 'max:24'],
            'mode' => ['required', Rule::in(['quiz', 'flashcard'])],
        ]);

        $deck = Deck::create([
            'user_id' => $user->id,
            'folder_id' => $validated['folder_id'] ?? null,
            'title' => strip_tags($validated['title']),
            'description' => isset($validated['description']) ? strip_tags($validated['description']) : null,
            'category' => $validated['category'],
            'tags' => $this->normalizeTags($validated['tags'] ?? []),
            'mode' => $validated['mode'], // Permanently locked at creation (FR-EDIT-01)
            'visibility' => 'draft',
            'entries_count' => 0,
        ]);

        return redirect()->route('editor.entries.create', $deck->id)
            ->with('success', 'Deck created! Now add your first entry.');
    }

    /**
     * Deck Settings, Publishing Gates & Entry List Manager.
     */
    public function edit(Request $request, Deck $deck)
    {
        abort_unless($deck->user_id === $request->user()->id, 403);

        $deck->load(['entries' => fn ($q) => $q->orderBy('sort_order')]);

        return Inertia::render('Editor/Edit', [
            'deck' => $deck,
            'folders' => $request->user()->folders()->get(['id', 'name', 'color']),
            'categories' => self::CATEGORIES,
            'canPublishPublic' => $request->user()->hasVerifiedEmail(),
        ]);
    }

    /**
     * Update Deck Metadata & Visibility Gates.
     */
    public function update(Request $request, Deck $deck)
    {
        $user = $request->user();
        abort_unless($deck->user_id === $user->id, 403);

        if ($request->filled('mode') && $request->input('mode') !== $deck->mode) {
            throw ValidationException::withMessages([
                'mode' => 'Deck mode is locked once created and cannot be changed.',
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'folder_id' => [
                'nullable', 'integer',
                Rule::exists('folders', 'id')->where('user_id', $user->id),
            ],
            'tags' => ['nullable', 'array', 'max:8'],
            'tags.*' => ['string', 'min:2', 'max:24'],
            'visibility' => ['required', Rule::in(['draft', 'private', 'public'])],
        ]);

        $entryCount = $deck->entries()->count();
        $this->enforceVisibilityGates($user, $validated['visibility'], $entryCount);

        $deck->update([
            'folder_id' => $validated['folder_id'] ?? null,
            'title' => strip_tags($validated['title']),
            'description' => isset($validated['description']) ? strip_tags($validated['description']) : null,
            'category' => $validated['category'],
            'tags' => $this->normalizeTags($validated['tags'] ?? []),
            'visibility' => $validated['visibility'],
            'entries_count' => $entryCount,
        ]);

        return back()->with('success', 'Deck settings saved (' . strtoupper($deck->visibility) . ').');
    }

    /**
     * Dedicated Page: Add a single entry to a deck.
     */
    public function createEntry(Request $request, Deck $deck)
    {
        abort_unless($deck->user_id === $request->user()->id, 403);

        return Inertia::render('Editor/EntryForm', [
            'deck' => $deck->only(['id', 'title', 'mode', 'visibility', 'entries_count']),
            'entry' => null,
        ]);
    }

    /**
     * Store a single new entry (supports "Save & Add Another" or "Save & Finish").
     */
    public function storeEntry(Request $request, Deck $deck)
    {
        abort_unless($deck->user_id === $request->user()->id, 403);

        if ($deck->entries()->count() >= 500) {
            throw ValidationException::withMessages([
                'prompt' => 'Maximum limit of 500 entries per deck reached.',
            ]);
        }

        $cleanEntry = $this->validateSingleEntry($request->all(), $deck->mode);
        $nextOrder = ((int) $deck->entries()->max('sort_order')) + 1;

        DB::transaction(function () use ($deck, $cleanEntry, $nextOrder) {
            $deck->entries()->create([
                ...$cleanEntry,
                'sort_order' => $nextOrder,
            ]);

            $newCount = $deck->entries()->count();
            $updates = ['entries_count' => $newCount];
            if ($deck->visibility === 'draft' && $newCount >= 1) {
                $updates['visibility'] = 'private';
            }
            $deck->update($updates);
        });

        if ($request->boolean('add_another')) {
            return redirect()->route('editor.entries.create', $deck->id)
                ->with('success', 'Entry added! Ready for the next one.');
        }

        return redirect()->route('editor.edit', $deck->id)
            ->with('success', 'Entry added to deck.');
    }

    /**
     * Dedicated Page: Edit an existing single entry.
     */
    public function editEntry(Request $request, Deck $deck, DeckEntry $entry)
    {
        abort_unless($deck->user_id === $request->user()->id && $entry->deck_id === $deck->id, 403);

        return Inertia::render('Editor/EntryForm', [
            'deck' => $deck->only(['id', 'title', 'mode', 'visibility', 'entries_count']),
            'entry' => $entry,
        ]);
    }

    /**
     * Update an existing single entry.
     */
    public function updateEntry(Request $request, Deck $deck, DeckEntry $entry)
    {
        abort_unless($deck->user_id === $request->user()->id && $entry->deck_id === $deck->id, 403);

        $cleanEntry = $this->validateSingleEntry($request->all(), $deck->mode);
        $entry->update($cleanEntry);

        return redirect()->route('editor.edit', $deck->id)
            ->with('success', 'Entry updated.');
    }

    /**
     * Delete a single entry and recalculate entries_count & visibility safety.
     */
    public function destroyEntry(Request $request, Deck $deck, DeckEntry $entry)
    {
        abort_unless($deck->user_id === $request->user()->id && $entry->deck_id === $deck->id, 403);

        DB::transaction(function () use ($deck, $entry) {
            $entry->delete();

            // Re-compact sort_order
            $remaining = $deck->entries()->orderBy('sort_order')->get();
            foreach ($remaining as $idx => $item) {
                if ($item->sort_order !== $idx + 1) {
                    $item->update(['sort_order' => $idx + 1]);
                }
            }

            $count = $remaining->count();
            $updates = ['entries_count' => $count];
            if ($count === 0) {
                $updates['visibility'] = 'draft';
            } elseif ($deck->visibility === 'public' && $count < 3) {
                $updates['visibility'] = 'private';
            }
            $deck->update($updates);
        });

        return back()->with('success', 'Entry deleted.');
    }

    /**
     * Reorder entries from the Deck Manager page.
     */
    public function reorderEntries(Request $request, Deck $deck)
    {
        abort_unless($deck->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => ['integer'],
        ]);

        foreach ($validated['ordered_ids'] as $index => $entryId) {
            DeckEntry::where('id', $entryId)
                ->where('deck_id', $deck->id)
                ->update(['sort_order' => $index + 1]);
        }

        return back()->with('success', 'Entry order updated.');
    }

    /**
     * Bulk append parsed CSV/JSON entries (FR-EDIT-03).
     */
    public function bulkStoreEntries(Request $request, Deck $deck)
    {
        abort_unless($deck->user_id === $request->user()->id, 403);

        $request->validate([
            'entries' => ['required', 'array', 'min:1', 'max:500'],
        ]);

        $currentCount = $deck->entries()->count();
        $remainingSlots = 500 - $currentCount;

        if ($remainingSlots <= 0) {
            throw ValidationException::withMessages([
                'entries' => 'This deck has already reached the 500-entry maximum.',
            ]);
        }

        $slice = array_slice($request->input('entries'), 0, $remainingSlots);
        $validatedEntries = [];

        foreach ($slice as $idx => $raw) {
            $validatedEntries[] = $this->validateSingleEntry($raw, $deck->mode, "Row " . ($idx + 1));
        }

        DB::transaction(function () use ($deck, $validatedEntries) {
            $order = ((int) $deck->entries()->max('sort_order')) + 1;
            foreach ($validatedEntries as $item) {
                $deck->entries()->create([
                    ...$item,
                    'sort_order' => $order++,
                ]);
            }

            $newCount = $deck->entries()->count();
            $updates = ['entries_count' => $newCount];
            if ($deck->visibility === 'draft' && $newCount >= 1) {
                $updates['visibility'] = 'private';
            }
            $deck->update($updates);
        });

        return redirect()->route('editor.edit', $deck->id)
            ->with('success', count($validatedEntries) . ' entr' . (count($validatedEntries) === 1 ? 'y' : 'ies') . ' imported.');
    }

    private function validateSingleEntry(array $entry, string $mode, string $prefix = ''): array
    {
        $label = $prefix ? "{$prefix}: " : '';

        if ($mode === 'flashcard') {
            $prompt = trim(strip_tags((string) ($entry['prompt'] ?? '')));
            $back = trim(strip_tags((string) ($entry['back_content'] ?? '')));

            if ($prompt === '') {
                throw ValidationException::withMessages(['prompt' => "{$label}Front content is required."]);
            }
            if ($back === '') {
                throw ValidationException::withMessages(['back_content' => "{$label}Back content is required."]);
            }

            return [
                'entry_type' => 'flashcard',
                'prompt' => mb_substr($prompt, 0, 2000),
                'back_content' => mb_substr($back, 0, 2000),
                'options' => null,
                'correct_answer' => null,
                'explanation' => isset($entry['explanation']) && trim((string) $entry['explanation']) !== ''
                    ? mb_substr(trim(strip_tags((string) $entry['explanation'])), 0, 1500)
                    : null,
                'time_limit_seconds' => null,
            ];
        }

        $type = $entry['entry_type'] ?? '';
        if (! in_array($type, ['mcq', 'multi_select', 'true_false', 'short_answer'], true)) {
            throw ValidationException::withMessages(['entry_type' => "{$label}Invalid quiz entry type."]);
        }

        $prompt = trim(strip_tags((string) ($entry['prompt'] ?? '')));
        if ($prompt === '') {
            throw ValidationException::withMessages(['prompt' => "{$label}Question prompt is required."]);
        }

        [$options, $correctAnswer] = $this->validateQuizAnswer($type, $entry, $label);

        $timeLimit = isset($entry['time_limit_seconds']) && $entry['time_limit_seconds'] !== ''
            ? (int) $entry['time_limit_seconds']
            : null;

        if ($timeLimit !== null && ($timeLimit < 5 || $timeLimit > 300)) {
            throw ValidationException::withMessages(['time_limit_seconds' => "{$label}Time limit must be between 5 and 300 seconds."]);
        }

        return [
            'entry_type' => $type,
            'prompt' => mb_substr($prompt, 0, 2000),
            'back_content' => null,
            'options' => $options,
            'correct_answer' => $correctAnswer,
            'explanation' => isset($entry['explanation']) && trim((string) $entry['explanation']) !== ''
                ? mb_substr(trim(strip_tags((string) $entry['explanation'])), 0, 1500)
                : null,
            'time_limit_seconds' => $timeLimit,
        ];
    }

    private function validateQuizAnswer(string $type, array $entry, string $label): array
    {
        if (in_array($type, ['mcq', 'multi_select'], true)) {
            $rawOptions = is_array($entry['options'] ?? null) ? $entry['options'] : [];
            $options = array_values(array_filter(
                array_map(fn ($o) => trim(strip_tags((string) $o)), $rawOptions),
                fn ($o) => $o !== ''
            ));

            if (count($options) < 2 || count($options) > 6) {
                throw ValidationException::withMessages(['options' => "{$label}Provide 2 to 6 non-empty options."]);
            }

            if ($type === 'mcq') {
                $ans = $entry['correct_answer'] ?? null;
                if (! is_numeric($ans) || (int) $ans < 0 || (int) $ans >= count($options)) {
                    throw ValidationException::withMessages(['correct_answer' => "{$label}Select a valid correct option."]);
                }

                return [$options, (int) $ans];
            }

            $ansArray = is_array($entry['correct_answer'] ?? null) ? $entry['correct_answer'] : [];
            $validIndices = array_values(array_unique(array_filter(
                array_map('intval', $ansArray),
                fn ($i) => $i >= 0 && $i < count($options)
            )));
            sort($validIndices);

            if (count($validIndices) < 1) {
                throw ValidationException::withMessages(['correct_answer' => "{$label}Select at least one correct option."]);
            }

            return [$options, $validIndices];
        }

        if ($type === 'true_false') {
            $ans = filter_var($entry['correct_answer'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($ans === null) {
                throw ValidationException::withMessages(['correct_answer' => "{$label}Select True or False as the correct answer."]);
            }

            return [null, $ans];
        }

        $rawAccepted = is_array($entry['correct_answer'] ?? null)
            ? $entry['correct_answer']
            : explode(',', (string) ($entry['correct_answer'] ?? ''));

        $accepted = array_values(array_filter(
            array_map(fn ($s) => trim(strip_tags((string) $s)), $rawAccepted),
            fn ($s) => $s !== ''
        ));

        if (count($accepted) < 1 || count($accepted) > 5) {
            throw ValidationException::withMessages(['correct_answer' => "{$label}Provide 1 to 5 accepted short-answer strings."]);
        }

        return [null, $accepted];
    }

    private function enforceVisibilityGates($user, string $visibility, int $entryCount): void
    {
        if ($visibility === 'private' && $entryCount < 1) {
            throw ValidationException::withMessages([
                'visibility' => 'Private decks require at least 1 valid entry.',
            ]);
        }

        if ($visibility === 'public') {
            if (! $user->hasVerifiedEmail()) {
                throw ValidationException::withMessages([
                    'visibility' => 'Verify your email address before publishing public decks.',
                ]);
            }

            if ($entryCount < 3) {
                throw ValidationException::withMessages([
                    'visibility' => 'Public decks require at least 3 valid entries.',
                ]);
            }
        }
    }

    private function normalizeTags(array $tags): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn ($t) => strtolower(trim(strip_tags((string) $t))), $tags),
            fn ($t) => strlen($t) >= 2 && strlen($t) <= 24
        )));
    }
}