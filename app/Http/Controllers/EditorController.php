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

    public function create(Request $request)
    {
        return Inertia::render('Editor/Edit', [
            'deck' => null,
            'folders' => $request->user()->folders()->get(['id', 'name', 'color']),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function edit(Request $request, Deck $deck)
    {
        abort_unless($deck->user_id === $request->user()->id, 403);

        $deck->load(['entries' => fn ($q) => $q->orderBy('sort_order')]);

        return Inertia::render('Editor/Edit', [
            'deck' => $deck,
            'folders' => $request->user()->folders()->get(['id', 'name', 'color']),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $validated = $this->validateDeckPayload($request, isCreate: true);
        $this->enforceVisibilityGates($user, $validated['visibility'], $validated['entries']);

        $deck = DB::transaction(function () use ($user, $validated) {
            $deck = Deck::create([
                'user_id' => $user->id,
                'folder_id' => $validated['folder_id'] ?? null,
                'title' => strip_tags($validated['title']),
                'description' => isset($validated['description']) ? strip_tags($validated['description']) : null,
                'category' => $validated['category'],
                'tags' => $this->normalizeTags($validated['tags'] ?? []),
                'mode' => $validated['mode'], // Permanently locked at creation
                'visibility' => $validated['visibility'],
                'entries_count' => count($validated['entries']),
            ]);

            $this->syncEntries($deck, $validated['entries']);

            return $deck;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Deck saved (' . strtoupper($deck->visibility) . ').',
                'deck' => $deck->load(['entries' => fn ($q) => $q->orderBy('sort_order')]),
            ], 201);
        }

        return redirect()->route('editor.edit', $deck->id)
            ->with('success', 'Deck saved (' . strtoupper($deck->visibility) . ').');
    }

    public function update(Request $request, Deck $deck)
    {
        $user = $request->user();
        abort_unless($deck->user_id === $user->id, 403);

        // Reject any attempt to mutate immutable deck.mode (FR-EDIT-01)
        if ($request->filled('mode') && $request->input('mode') !== $deck->mode) {
            throw ValidationException::withMessages([
                'mode' => 'Deck mode is locked once created and cannot be changed.',
            ]);
        }

        $validated = $this->validateDeckPayload($request, isCreate: false, lockedMode: $deck->mode);
        $this->enforceVisibilityGates($user, $validated['visibility'], $validated['entries']);

        DB::transaction(function () use ($deck, $validated) {
            $deck->update([
                'folder_id' => $validated['folder_id'] ?? null,
                'title' => strip_tags($validated['title']),
                'description' => isset($validated['description']) ? strip_tags($validated['description']) : null,
                'category' => $validated['category'],
                'tags' => $this->normalizeTags($validated['tags'] ?? []),
                'visibility' => $validated['visibility'],
                'entries_count' => count($validated['entries']),
            ]);

            $this->syncEntries($deck, $validated['entries']);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Deck updated (' . strtoupper($deck->visibility) . ').',
                'deck' => $deck->fresh()->load(['entries' => fn ($q) => $q->orderBy('sort_order')]),
            ]);
        }

        return back()->with('success', 'Deck updated (' . strtoupper($deck->visibility) . ').');
    }

    private function validateDeckPayload(Request $request, bool $isCreate, ?string $lockedMode = null): array
    {
        $user = $request->user();

        $rules = [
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
            'entries' => ['present', 'array', 'max:500'],
        ];

        if ($isCreate) {
            $rules['mode'] = ['required', Rule::in(['quiz', 'flashcard'])];
        }

        $validated = $request->validate($rules);
        $mode = $isCreate ? $validated['mode'] : $lockedMode;

        // Validate every entry strictly against the deck's locked mode
        $validatedEntries = [];
        foreach ($validated['entries'] as $idx => $entry) {
            $num = $idx + 1;

            if ($mode === 'flashcard') {
                $prompt = trim(strip_tags((string) ($entry['prompt'] ?? '')));
                $back = trim(strip_tags((string) ($entry['back_content'] ?? '')));
                if ($prompt === '' || $back === '') {
                    throw ValidationException::withMessages([
                        "entries.{$idx}" => "Entry {$num}: Flashcards require both front prompt and back answer.",
                    ]);
                }

                $validatedEntries[] = [
                    'id' => $entry['id'] ?? null,
                    'entry_type' => 'flashcard',
                    'prompt' => mb_substr($prompt, 0, 2000),
                    'back_content' => mb_substr($back, 0, 2000),
                    'options' => null,
                    'correct_answer' => null,
                    'explanation' => isset($entry['explanation']) && trim($entry['explanation']) !== ''
                        ? mb_substr(trim(strip_tags($entry['explanation'])), 0, 1500)
                        : null,
                    'time_limit_seconds' => null,
                ];
            } else {
                $type = $entry['entry_type'] ?? '';
                if (! in_array($type, ['mcq', 'multi_select', 'true_false', 'short_answer'], true)) {
                    throw ValidationException::withMessages([
                        "entries.{$idx}" => "Entry {$num}: Invalid quiz entry type.",
                    ]);
                }

                $prompt = trim(strip_tags((string) ($entry['prompt'] ?? '')));
                if ($prompt === '') {
                    throw ValidationException::withMessages([
                        "entries.{$idx}" => "Entry {$num}: Question prompt is required.",
                    ]);
                }

                [$options, $correctAnswer] = $this->validateQuizAnswer($type, $entry, $idx, $num);

                $timeLimit = isset($entry['time_limit_seconds']) && $entry['time_limit_seconds'] !== ''
                    ? (int) $entry['time_limit_seconds']
                    : null;

                if ($timeLimit !== null && ($timeLimit < 5 || $timeLimit > 300)) {
                    throw ValidationException::withMessages([
                        "entries.{$idx}" => "Entry {$num}: Time limit must be between 5 and 300 seconds.",
                    ]);
                }

                $validatedEntries[] = [
                    'id' => $entry['id'] ?? null,
                    'entry_type' => $type,
                    'prompt' => mb_substr($prompt, 0, 2000),
                    'back_content' => null,
                    'options' => $options,
                    'correct_answer' => $correctAnswer,
                    'explanation' => isset($entry['explanation']) && trim($entry['explanation']) !== ''
                        ? mb_substr(trim(strip_tags($entry['explanation'])), 0, 1500)
                        : null,
                    'time_limit_seconds' => $timeLimit,
                ];
            }
        }

        $validated['entries'] = $validatedEntries;

        return $validated;
    }

    private function validateQuizAnswer(string $type, array $entry, int $idx, int $num): array
    {
        if (in_array($type, ['mcq', 'multi_select'], true)) {
            $rawOptions = is_array($entry['options'] ?? null) ? $entry['options'] : [];
            $options = array_values(array_filter(
                array_map(fn ($o) => trim(strip_tags((string) $o)), $rawOptions),
                fn ($o) => $o !== ''
            ));

            if (count($options) < 2 || count($options) > 6) {
                throw ValidationException::withMessages([
                    "entries.{$idx}" => "Entry {$num}: Provide 2 to 6 non-empty options.",
                ]);
            }

            if ($type === 'mcq') {
                $ans = $entry['correct_answer'] ?? null;
                if (! is_numeric($ans) || (int) $ans < 0 || (int) $ans >= count($options)) {
                    throw ValidationException::withMessages([
                        "entries.{$idx}" => "Entry {$num}: Select a valid correct option.",
                    ]);
                }

                return [$options, (int) $ans];
            }

            // multi_select
            $ansArray = is_array($entry['correct_answer'] ?? null) ? $entry['correct_answer'] : [];
            $validIndices = array_values(array_unique(array_filter(
                array_map('intval', $ansArray),
                fn ($i) => $i >= 0 && $i < count($options)
            )));
            sort($validIndices);

            if (count($validIndices) < 1) {
                throw ValidationException::withMessages([
                    "entries.{$idx}" => "Entry {$num}: Select at least one correct option.",
                ]);
            }

            return [$options, $validIndices];
        }

        if ($type === 'true_false') {
            $ans = filter_var($entry['correct_answer'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($ans === null) {
                throw ValidationException::withMessages([
                    "entries.{$idx}" => "Entry {$num}: Select True or False as the correct answer.",
                ]);
            }

            return [null, $ans];
        }

        // short_answer
        $rawAccepted = is_array($entry['correct_answer'] ?? null)
            ? $entry['correct_answer']
            : explode(',', (string) ($entry['correct_answer'] ?? ''));

        $accepted = array_values(array_filter(
            array_map(fn ($s) => trim(strip_tags((string) $s)), $rawAccepted),
            fn ($s) => $s !== ''
        ));

        if (count($accepted) < 1 || count($accepted) > 5) {
            throw ValidationException::withMessages([
                "entries.{$idx}" => "Entry {$num}: Provide 1 to 5 accepted short-answer strings.",
            ]);
        }

        return [null, $accepted];
    }

    private function enforceVisibilityGates($user, string $visibility, array $entries): void
    {
        if ($visibility === 'private' && count($entries) < 1) {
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

            if (count($entries) < 3) {
                throw ValidationException::withMessages([
                    'visibility' => 'Public decks require at least 3 valid entries.',
                ]);
            }
        }
    }

    private function syncEntries(Deck $deck, array $entries): void
    {
        $keptIds = [];

        foreach ($entries as $index => $item) {
            $payload = [
                'deck_id' => $deck->id,
                'entry_type' => $item['entry_type'],
                'prompt' => $item['prompt'],
                'back_content' => $item['back_content'],
                'options' => $item['options'],
                'correct_answer' => $item['correct_answer'],
                'explanation' => $item['explanation'],
                'time_limit_seconds' => $item['time_limit_seconds'],
                'sort_order' => $index + 1,
            ];

            if (! empty($item['id'])) {
                $existing = DeckEntry::where('id', $item['id'])->where('deck_id', $deck->id)->first();
                if ($existing) {
                    $existing->update($payload);
                    $keptIds[] = $existing->id;
                    continue;
                }
            }

            $created = DeckEntry::create($payload);
            $keptIds[] = $created->id;
        }

        // Remove deleted entries (preserves progress & marks on kept entry IDs)
        DeckEntry::where('deck_id', $deck->id)
            ->when(count($keptIds) > 0, fn ($q) => $q->whereNotIn('id', $keptIds))
            ->delete();
    }

    private function normalizeTags(array $tags): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn ($t) => strtolower(trim(strip_tags((string) $t))), $tags),
            fn ($t) => strlen($t) >= 2 && strlen($t) <= 24
        )));
    }
}