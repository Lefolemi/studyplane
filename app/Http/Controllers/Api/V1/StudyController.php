<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use App\Models\DeckEntry;
use App\Models\EntryMarkAssignment;
use App\Models\SessionEntry;
use App\Models\StudySession;
use App\Models\UserEntryProgress;
use App\Services\StudyTelemetryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Notifications\StudyPlaneNotification;

class StudyController extends Controller
{
    public function __construct(private StudyTelemetryService $telemetry) {}

    /**
     * Start a single-deck, mixed-deck, or missed-retry study session.
     */
    public function start(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'deck_ids' => ['required', 'array', 'min:1', 'max:10'],
            'deck_ids.*' => ['integer', 'distinct'],
            'shuffle' => ['nullable', 'boolean'],
            'due_only' => ['nullable', 'boolean'],
            'mark_ids' => ['nullable', 'array', 'max:15'],
            'mark_ids.*' => ['integer'],
            'entry_ids' => ['nullable', 'array', 'min:1', 'max:200'],
            'entry_ids.*' => ['integer', 'distinct'],
            'filter_type' => ['nullable', Rule::in(['all', 'due', 'marked', 'missed_retry'])],
        ]);

        $decks = Deck::whereIn('id', $validated['deck_ids'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere(fn ($pub) => $pub->where('visibility', 'public')->where('is_quarantined', false));
            })
            ->get()
            ->keyBy('id');

        if ($decks->count() !== count($validated['deck_ids'])) {
            throw ValidationException::withMessages([
                'deck_ids' => 'One or more selected decks do not exist or are inaccessible.',
            ]);
        }

        // Enforce homogeneous mode across all mixed decks
        $modes = $decks->pluck('mode')->unique();
        if ($modes->count() > 1) {
            throw ValidationException::withMessages([
                'deck_ids' => 'Cannot mix Quiz and Flashcard decks in the same session.',
            ]);
        }

        $mode = $modes->first();

        $entriesQuery = DeckEntry::whereIn('deck_id', $decks->keys())
            ->with([
                'deck:id,title,mode',
                'markAssignments' => fn ($q) => $q->where('user_id', $user->id),
                'progress' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->orderBy('deck_id')
            ->orderBy('sort_order');

        $filterType = $validated['filter_type'] ?? 'all';
        $filterMarkId = null;

        if (! empty($validated['entry_ids'])) {
            $filterType = $validated['filter_type'] ?? 'missed_retry';
            $entriesQuery->whereIn('id', $validated['entry_ids']);
        } elseif (! empty($validated['mark_ids'])) {
            $filterType = 'marked';
            $filterMarkId = $validated['mark_ids'][0];
            $entriesQuery->whereHas('markAssignments', function ($q) use ($user, $validated) {
                $q->where('user_id', $user->id)->whereIn('user_mark_id', $validated['mark_ids']);
            });
        } elseif ($mode === 'flashcard' && ! empty($validated['due_only'])) {
            $filterType = 'due';
            $entriesQuery->where(function ($q) use ($user) {
                $q->whereDoesntHave('progress', fn ($sub) => $sub->where('user_id', $user->id))
                  ->orWhereHas('progress', fn ($sub) => $sub->where('user_id', $user->id)->where('next_review_at', '<=', now()));
            });
        }

        $entries = $entriesQuery->get();

        if ($entries->isEmpty()) {
            throw ValidationException::withMessages([
                'deck_ids' => 'No study entries match your selected filters.',
            ]);
        }

        if ($validated['shuffle'] ?? true) {
            $entries = $entries->shuffle()->values();
        }

        $session = DB::transaction(function () use ($user, $mode, $decks, $filterType, $filterMarkId, $entries) {
            $session = StudySession::create([
                'user_id' => $user->id,
                'mode' => $mode,
                'source_deck_ids' => $decks->keys()->values()->all(),
                'filter_type' => $filterType,
                'filter_mark_id' => $filterMarkId,
                'total_entries' => $entries->count(),
                'correct_count' => 0,
                'wrong_count' => 0,
                'max_streak' => 0,
                'score_points' => 0,
                'duration_seconds' => 0,
                'started_at' => now(),
            ]);

            if (Schema::hasTable('session_entries')) {
                foreach ($entries as $idx => $entry) {
                    SessionEntry::create([
                        'study_session_id' => $session->id,
                        'deck_entry_id' => $entry->id,
                        'source_deck_id' => $entry->deck_id,
                        'entry_snapshot' => [
                            'entry_type' => $entry->entry_type,
                            'prompt' => $entry->prompt,
                            'back_content' => $entry->back_content,
                            'options' => $entry->options,
                            'correct_answer' => $entry->correct_answer,
                            'explanation' => $entry->explanation,
                            'time_limit_seconds' => $entry->time_limit_seconds,
                        ],
                        'position' => $idx + 1,
                        'is_flagged' => false,
                    ]);
                }
            }

            return $session;
        });

        // Sanitize payload: hide quiz correct_answer until graded
        $sanitizedEntries = $entries->map(function (DeckEntry $entry) use ($mode) {
            $data = [
                'id' => $entry->id,
                'deck_id' => $entry->deck_id,
                'deck_title' => $entry->deck->title,
                'entry_type' => $entry->entry_type,
                'prompt' => $entry->prompt,
                'explanation' => $entry->explanation,
                'time_limit_seconds' => $entry->time_limit_seconds,
                'marks' => $entry->markAssignments->pluck('user_mark_id')->values(),
                'progress' => $entry->progress->first(),
            ];

            if ($mode === 'flashcard') {
                $data['back_content'] = $entry->back_content;
            } else {
                $data['options'] = $entry->options;
            }

            return $data;
        });

        return response()->json([
            'session' => $session,
            'entries' => $sanitizedEntries,
        ], 201);
    }

    /**
     * Save a multi-deck mix (or subset of entries) as a standalone private deck.
     */
    public function materializeMix(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'deck_ids' => ['required', 'array', 'min:1', 'max:10'],
            'deck_ids.*' => ['integer', 'distinct'],
            'entry_ids' => ['nullable', 'array', 'min:1', 'max:500'],
            'entry_ids.*' => ['integer', 'distinct'],
            'mark_ids' => ['nullable', 'array', 'max:15'],
            'mark_ids.*' => ['integer'],
            'due_only' => ['nullable', 'boolean'],
        ]);

        $decks = Deck::whereIn('id', $validated['deck_ids'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere(fn ($pub) => $pub->where('visibility', 'public')->where('is_quarantined', false));
            })
            ->get();

        if ($decks->count() !== count($validated['deck_ids'])) {
            throw ValidationException::withMessages([
                'deck_ids' => 'One or more selected decks are inaccessible.',
            ]);
        }

        $modes = $decks->pluck('mode')->unique();
        if ($modes->count() > 1) {
            throw ValidationException::withMessages([
                'deck_ids' => 'Cannot combine Quiz and Flashcard decks into a single deck.',
            ]);
        }

        $mode = $modes->first();
        $entriesQuery = DeckEntry::whereIn('deck_id', $decks->pluck('id'))
            ->orderBy('deck_id')
            ->orderBy('sort_order');

        if (! empty($validated['entry_ids'])) {
            $entriesQuery->whereIn('id', $validated['entry_ids']);
        } else {
            if (! empty($validated['mark_ids'])) {
                $entriesQuery->whereHas('markAssignments', function ($q) use ($user, $validated) {
                    $q->where('user_id', $user->id)->whereIn('user_mark_id', $validated['mark_ids']);
                });
            }
            if ($mode === 'flashcard' && ! empty($validated['due_only'])) {
                $entriesQuery->where(function ($q) use ($user) {
                    $q->whereDoesntHave('progress', fn ($sub) => $sub->where('user_id', $user->id))
                      ->orWhereHas('progress', fn ($sub) => $sub->where('user_id', $user->id)->where('next_review_at', '<=', now()));
                });
            }
        }

        $sourceEntries = $entriesQuery->get();

        if ($sourceEntries->isEmpty()) {
            throw ValidationException::withMessages([
                'deck_ids' => 'No entries available to save into the mixed deck.',
            ]);
        }

        $newDeck = DB::transaction(function () use ($user, $validated, $decks, $mode, $sourceEntries) {
            $newDeck = Deck::create([
                'user_id' => $user->id,
                'title' => trim($validated['title']),
                'description' => 'Mixed deck created from ' . $decks->pluck('title')->implode(', '),
                'category' => $decks->first()->category ?? 'other',
                'tags' => $decks->pluck('tags')->flatten()->filter()->unique()->take(8)->values()->all(),
                'mode' => $mode,
                'visibility' => 'private',
                'entries_count' => $sourceEntries->count(),
            ]);

            foreach ($sourceEntries as $index => $src) {
                DeckEntry::create([
                    'deck_id' => $newDeck->id,
                    'entry_type' => $src->entry_type,
                    'prompt' => $src->prompt,
                    'back_content' => $src->back_content,
                    'options' => $src->options,
                    'correct_answer' => $src->correct_answer,
                    'explanation' => $src->explanation,
                    'time_limit_seconds' => $src->time_limit_seconds,
                    'sort_order' => $index + 1,
                ]);
            }

            return $newDeck;
        });

        return response()->json([
            'message' => 'Mixed deck saved to your library.',
            'deck' => $newDeck,
        ], 201);
    }

    /**
     * SM-2 Spaced Repetition Rating for a Flashcard entry (SRS FR-STUDY-03).
     */
    public function rateFlashcard(Request $request, StudySession $session)
    {
        $user = $request->user();
        abort_unless($session->user_id === $user->id && $session->mode === 'flashcard', 403);

        $validated = $request->validate([
            'deck_entry_id' => ['required', 'integer'],
            'rating' => ['required', Rule::in(['again', 'hard', 'good', 'easy'])],
            'seconds_spent' => ['nullable', 'integer', 'min:0', 'max:3600'],
        ]);

        $entry = DeckEntry::where('id', $validated['deck_entry_id'])
            ->whereIn('deck_id', $session->source_deck_ids)
            ->firstOrFail();

        $progress = UserEntryProgress::firstOrNew([
            'user_id' => $user->id,
            'deck_entry_id' => $entry->id,
        ]);

        $wasMastered = ($progress->mastery_level === 'mastered');
        $ef = (float) ($progress->ease_factor ?? 2.50);
        $reps = (int) ($progress->repetitions ?? 0);
        $interval = (int) ($progress->interval_days ?? 0);
        $requeueInSession = false;

        switch ($validated['rating']) {
            case 'again':
                $reps = 0;
                $interval = 0;
                $mastery = $wasMastered ? 'lapsed' : 'learning';
                $requeueInSession = true;
                break;

            case 'hard':
                $interval = max(1, (int) round(max(1, $interval) * 1.2));
                $ef = max(1.30, round($ef - 0.15, 2));
                $reps += 1;
                $mastery = ($reps >= 2 && $interval >= 7) ? 'mastered' : 'learning';
                break;

            case 'good':
                if ($reps === 0) {
                    $interval = 1;
                } elseif ($reps === 1) {
                    $interval = 6;
                } else {
                    $interval = (int) round($interval * $ef);
                }
                $reps += 1;
                $mastery = ($reps >= 2 && $interval >= 7) ? 'mastered' : 'learning';
                break;

            case 'easy':
                $base = $reps === 0 ? 1 : ($reps === 1 ? 6 : $interval);
                $interval = max(2, (int) round($base * $ef * 1.3));
                $ef = round($ef + 0.15, 2);
                $reps += 1;
                $mastery = ($reps >= 2 && $interval >= 7) ? 'mastered' : 'learning';
                break;
        }

        $progress->fill([
            'deck_id' => $entry->deck_id,
            'ease_factor' => $ef,
            'interval_days' => $interval,
            'repetitions' => $reps,
            'mastery_level' => $mastery,
            'times_correct' => ($progress->times_correct ?? 0) + ($validated['rating'] !== 'again' ? 1 : 0),
            'times_wrong' => ($progress->times_wrong ?? 0) + ($validated['rating'] === 'again' ? 1 : 0),
            'last_reviewed_at' => now(),
            'next_review_at' => $interval === 0 ? now() : now()->addDays($interval),
        ])->save();

        $secondsSpent = (int) ($validated['seconds_spent'] ?? 5);

        if ($validated['rating'] !== 'again') {
            $session->increment('correct_count');
        } else {
            $session->increment('wrong_count');
        }
        $session->increment('duration_seconds', $secondsSpent);

        if (Schema::hasTable('session_entries')) {
            SessionEntry::where('study_session_id', $session->id)
                ->where('deck_entry_id', $entry->id)
                ->update([
                    'user_answer' => json_encode($validated['rating']),
                    'is_correct' => $validated['rating'] !== 'again',
                    'answered_at' => now(),
                ]);
        }

        if (! $requeueInSession) {
            $answeredSoFar = $session->correct_count + $session->wrong_count;
            if ($answeredSoFar >= $session->total_entries && ! $session->completed_at) {
                $session->update(['completed_at' => now()]);
                $session->loadMissing('hostedSession');

                if ($session->hostedSession && $session->hostedSession->host_id !== $user->id) {
                    $label = $session->participant_label ?: "@{$user->username}";
                    $session->hostedSession->host?->notify(new StudyPlaneNotification(
                        title: 'Participant Finished Room',
                        message: "{$label} completed \"{$session->hostedSession->title}\".",
                        url: "/host/{$session->hostedSession->id}",
                    ));
                }
            }
        }

        $this->telemetry->recordActivity($user, 'flashcard', 1, $secondsSpent);

        return response()->json([
            'message' => 'Flashcard rated (' . $validated['rating'] . ').',
            'requeue' => $requeueInSession,
            'progress' => $progress,
            'session' => $session->fresh(),
            'streak' => [
                'current_streak' => $user->fresh()->current_streak,
                'longest_streak' => $user->fresh()->longest_streak,
            ],
        ]);
    }

    /**
     * Grade a completed Quiz session & optionally convert ephemeral flags to a persistent Mark.
     */
    public function submitQuiz(Request $request, StudySession $session)
    {
        $user = $request->user();
        abort_unless($session->user_id === $user->id && $session->mode === 'quiz', 403);

        if ($session->completed_at) {
            throw ValidationException::withMessages([
                'session' => 'This quiz session has already been graded.',
            ]);
        }

        // Respect teacher/host answer-reveal toggle for hosted private sessions
        $session->loadMissing('hostedSession');
        $revealAnswers = ! $session->hostedSession || (bool) $session->hostedSession->show_answers_after;

        $validated = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.deck_entry_id' => ['required', 'integer'],
            'answers.*.answer' => ['nullable'],
            'flagged_entry_ids' => ['nullable', 'array'],
            'flagged_entry_ids.*' => ['integer'],
            'convert_flags_to_mark_id' => ['nullable', 'integer'],
            'seconds_spent' => ['nullable', 'integer', 'min:1', 'max:7200'],
        ]);

        $submittedMap = collect($validated['answers'])->keyBy('deck_entry_id');
        $sessionEntryIds = $submittedMap->keys()->all();

        $entries = DeckEntry::whereIn('deck_id', $session->source_deck_ids)
            ->whereIn('id', $sessionEntryIds)
            ->get()
            ->keyBy('id');

        $flaggedSet = array_flip($validated['flagged_entry_ids'] ?? []);

        $results = [];
        $missedEntryIds = [];
        $correctCount = 0;
        $wrongCount = 0;
        $currentRun = 0;
        $maxStreak = 0;
        $scorePoints = 0;

        DB::transaction(function () use (
            $user, $session, $sessionEntryIds, $entries, $submittedMap, $flaggedSet, $validated, $revealAnswers,
            &$results, &$missedEntryIds, &$correctCount, &$wrongCount, &$currentRun, &$maxStreak, &$scorePoints
        ) {
            foreach ($sessionEntryIds as $entryId) {
                $entry = $entries->get($entryId);
                if (! $entry) {
                    continue;
                }

                $rawAnswer = $submittedMap->get($entryId)['answer'] ?? null;
                $isCorrect = $this->gradeEntry($entry, $rawAnswer);
                $wasFlagged = isset($flaggedSet[$entryId]);

                if ($isCorrect) {
                    $correctCount++;
                    $currentRun++;
                    $maxStreak = max($maxStreak, $currentRun);
                    // Base 100 pts + 10 pt consecutive streak bonus
                    $scorePoints += 100 + (($currentRun - 1) * 10);
                } else {
                    $wrongCount++;
                    $currentRun = 0;
                    $missedEntryIds[] = $entry->id;
                }

                $progress = UserEntryProgress::firstOrNew([
                    'user_id' => $user->id,
                    'deck_entry_id' => $entry->id,
                ]);

                $wasMastered = ($progress->mastery_level === 'mastered');
                $reps = $isCorrect ? ($progress->repetitions ?? 0) + 1 : 0;
                $mastery = $isCorrect
                    ? ($reps >= 2 ? 'mastered' : 'learning')
                    : ($wasMastered ? 'lapsed' : 'new');

                $progress->fill([
                    'deck_id' => $entry->deck_id,
                    'repetitions' => $reps,
                    'mastery_level' => $mastery,
                    'times_correct' => ($progress->times_correct ?? 0) + ($isCorrect ? 1 : 0),
                    'times_wrong' => ($progress->times_wrong ?? 0) + ($isCorrect ? 0 : 1),
                    'last_reviewed_at' => now(),
                ])->save();

                if (Schema::hasTable('session_entries')) {
                    SessionEntry::where('study_session_id', $session->id)
                        ->where('deck_entry_id', $entry->id)
                        ->update([
                            'is_flagged' => $wasFlagged,
                            'user_answer' => $rawAnswer === null ? null : json_encode($rawAnswer),
                            'is_correct' => $isCorrect,
                            'answered_at' => now(),
                        ]);
                }

                $results[] = [
                    'deck_entry_id' => $entry->id,
                    'entry_type' => $entry->entry_type,
                    'prompt' => $entry->prompt,
                    'user_answer' => $this->formatAnswerDisplay($entry, $rawAnswer),
                    'correct_answer' => $revealAnswers ? $this->formatAnswerDisplay($entry, $entry->correct_answer) : null,
                    'is_correct' => $isCorrect,
                    'explanation' => $revealAnswers ? $entry->explanation : null,
                    'was_flagged' => $wasFlagged,
                ];
            }

            $session->update([
                'total_entries' => count($results),
                'correct_count' => $correctCount,
                'wrong_count' => $wrongCount,
                'max_streak' => $maxStreak,
                'score_points' => $scorePoints,
                'duration_seconds' => (int) ($validated['seconds_spent'] ?? 60),
                'completed_at' => now(),
            ]);
        });

        // Optional: Convert ephemeral session flags into a persistent UserMark
        $convertedCount = 0;
        if (! empty($validated['flagged_entry_ids']) && ! empty($validated['convert_flags_to_mark_id'])) {
            $mark = $user->marks()->where('id', $validated['convert_flags_to_mark_id'])->first();
            if ($mark) {
                foreach ($validated['flagged_entry_ids'] as $flaggedId) {
                    if ($entries->has($flaggedId)) {
                        EntryMarkAssignment::firstOrCreate([
                            'user_id' => $user->id,
                            'user_mark_id' => $mark->id,
                            'deck_entry_id' => $flaggedId,
                        ], ['created_at' => now()]);
                        $convertedCount++;
                    }
                }
            }
        }

        $this->telemetry->recordActivity($user, 'quiz', count($results), (int) ($validated['seconds_spent'] ?? 60));

        $totalGraded = count($results);
        $scorePercent = $totalGraded > 0 ? round(($correctCount / $totalGraded) * 100, 1) : 0;

        if ($session->hostedSession && $session->hostedSession->host_id !== $user->id) {
            $label = $session->participant_label ?: "@{$user->username}";
            $session->hostedSession->host?->notify(new StudyPlaneNotification(
                title: 'Participant Finished Quiz Room',
                message: "{$label} scored {$scorePercent}% ({$scorePoints} pts) in \"{$session->hostedSession->title}\".",
                url: "/host/{$session->hostedSession->id}",
            ));
        }

        return response()->json([
            'message' => 'Quiz graded.',
            'answers_revealed' => $revealAnswers,
            'score' => [
                'correct' => $correctCount,
                'wrong' => $wrongCount,
                'total' => $totalGraded,
                'percent' => $scorePercent,
                'max_streak' => $maxStreak,
                'score_points' => $scorePoints,
            ],
            'missed_entry_ids' => $missedEntryIds,
            'converted_flags_count' => $convertedCount,
            'streak' => [
                'current_streak' => $user->fresh()->current_streak,
                'longest_streak' => $user->fresh()->longest_streak,
            ],
            'results' => $results,
        ]);
    }

    private function gradeEntry(DeckEntry $entry, mixed $userAnswer): bool
    {
        if ($userAnswer === null || $userAnswer === '' || (is_array($userAnswer) && count($userAnswer) === 0)) {
            return false;
        }

        $expected = $entry->correct_answer;

        return match ($entry->entry_type) {
            'mcq' => $this->gradeMcq($expected, $userAnswer),
            'multi_select' => $this->gradeMultiSelect($expected, $userAnswer),
            'true_false' => $this->gradeTrueFalse($expected, $userAnswer),
            'short_answer' => $this->gradeShortAnswer($expected, $userAnswer),
            default => false,
        };
    }

    private function gradeMcq(mixed $expected, mixed $actual): bool
    {
        $expVal = is_array($expected) ? ($expected[0] ?? null) : $expected;
        if ($expVal === null || ! is_numeric($actual)) {
            return false;
        }

        return (int) $expVal === (int) $actual;
    }

    private function gradeTrueFalse(mixed $expected, mixed $actual): bool
    {
        $expVal = is_array($expected) ? ($expected[0] ?? null) : $expected;
        $expBool = filter_var($expVal, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $actBool = filter_var($actual, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $expBool !== null && $expBool === $actBool;
    }

    private function gradeMultiSelect(mixed $expected, mixed $actual): bool
    {
        $expArr = is_array($expected) ? $expected : [$expected];
        if (! is_array($actual)) {
            return false;
        }

        $exp = array_values(array_unique(array_map('intval', $expArr)));
        $act = array_values(array_unique(array_map('intval', $actual)));
        sort($exp);
        sort($act);

        return $exp === $act;
    }

    private function gradeShortAnswer(mixed $acceptedList, mixed $actual): bool
    {
        if (! is_string($actual) && ! is_numeric($actual)) {
            return false;
        }

        $acceptedItems = is_array($acceptedList) ? $acceptedList : [$acceptedList];
        $normalizedActual = mb_strtolower(trim((string) $actual));

        foreach ($acceptedItems as $accepted) {
            if (mb_strtolower(trim((string) $accepted)) === $normalizedActual) {
                return true;
            }
        }

        return false;
    }

    private function formatAnswerDisplay(DeckEntry $entry, mixed $value): ?string
    {
        if ($value === null || $value === '' || (is_array($value) && count($value) === 0)) {
            return null;
        }

        $options = is_array($entry->options) ? $entry->options : [];

        if ($entry->entry_type === 'mcq') {
            $idx = is_array($value) ? ($value[0] ?? null) : $value;
            return is_numeric($idx) && isset($options[(int) $idx])
                ? $options[(int) $idx]
                : (string) $idx;
        }

        if ($entry->entry_type === 'multi_select') {
            $indices = is_array($value) ? $value : [$value];
            $labels = array_map(fn ($idx) => is_numeric($idx) && isset($options[(int) $idx]) ? $options[(int) $idx] : (string) $idx, $indices);
            return implode(', ', $labels);
        }

        if ($entry->entry_type === 'true_false') {
            $raw = is_array($value) ? ($value[0] ?? null) : $value;
            $bool = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            return $bool === null ? (string) $raw : ($bool ? 'True' : 'False');
        }

        return is_array($value) ? implode(' / ', array_map('strval', $value)) : (string) $value;
    }
}