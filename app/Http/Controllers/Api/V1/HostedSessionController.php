<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use App\Models\DeckEntry;
use App\Models\HostedSession;
use App\Models\SessionEntry;
use App\Models\StudySession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HostedSessionController extends Controller
{
    /**
     * List all sessions hosted by the authenticated teacher/creator.
     */
    public function index(Request $request)
    {
        $sessions = HostedSession::where('host_user_id', $request->user()->id)
            ->withCount([
                'studySessions as participants_count',
                'studySessions as completed_count' => fn ($q) => $q->whereNotNull('completed_at'),
            ])
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json($sessions);
    }

    /**
     * Create a new private/live hosted session with a unique join code.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'deck_ids' => ['required', 'array', 'min:1', 'max:10'],
            'deck_ids.*' => ['integer', 'distinct'],
            'pacing' => ['nullable', Rule::in(['self_paced', 'live'])],
            'show_answers_after' => ['nullable', 'boolean'],
            'max_attempts_per_user' => ['nullable', 'integer', 'min:1', 'max:10'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        // Host can host their own private/public decks (drafts excluded) or public decks
        $decks = Deck::whereIn('id', $validated['deck_ids'])
            ->where(function ($q) use ($user) {
                $q->where(fn ($own) => $own->where('user_id', $user->id)->whereIn('visibility', ['private', 'public']))
                  ->orWhere(fn ($pub) => $pub->where('visibility', 'public')->where('is_quarantined', false));
            })
            ->get();

        if ($decks->count() !== count($validated['deck_ids'])) {
            throw ValidationException::withMessages([
                'deck_ids' => 'One or more decks are unavailable or still in draft mode.',
            ]);
        }

        $modes = $decks->pluck('mode')->unique();
        if ($modes->count() > 1) {
            throw ValidationException::withMessages([
                'deck_ids' => 'Cannot mix Quiz and Flashcard decks in the same hosted session.',
            ]);
        }

        $entryCount = DeckEntry::whereIn('deck_id', $decks->pluck('id'))->count();
        if ($entryCount === 0) {
            throw ValidationException::withMessages([
                'deck_ids' => 'Selected decks contain zero entries.',
            ]);
        }

        $pacing = $validated['pacing'] ?? 'self_paced';

        $hosted = HostedSession::create([
            'host_user_id' => $user->id,
            'title' => trim($validated['title']),
            'mode' => $modes->first(),
            'source_deck_ids' => $decks->pluck('id')->values()->all(),
            'join_code' => HostedSession::generateUniqueCode(6),
            'pacing' => $pacing,
            'status' => $pacing === 'live' ? 'lobby' : 'active',
            'show_answers_after' => (bool) ($validated['show_answers_after'] ?? false),
            'max_attempts_per_user' => (int) ($validated['max_attempts_per_user'] ?? 1),
            'expires_at' => $validated['expires_at'] ?? null,
            'started_at' => $pacing === 'self_paced' ? now() : null,
        ]);

        return response()->json([
            'message' => 'Hosted session created.',
            'hosted_session' => $hosted,
        ], 201);
    }

    /**
     * Teacher/Host live room & leaderboard view.
     */
    public function show(Request $request, HostedSession $hostedSession)
    {
        abort_unless($hostedSession->host_user_id === $request->user()->id, 403);

        $decks = Deck::whereIn('id', $hostedSession->source_deck_ids)
            ->get(['id', 'title', 'mode', 'entries_count']);

        $attempts = StudySession::where('hosted_session_id', $hostedSession->id)
            ->with('user:id,name,username,avatar_path')
            ->orderByDesc('score_points')
            ->orderByDesc('correct_count')
            ->orderBy('duration_seconds')
            ->get();

        $leaderboard = $attempts->values()->map(function (StudySession $s, int $idx) {
            $answered = $s->correct_count + $s->wrong_count;
            $percent = $s->total_entries > 0
                ? round(($s->correct_count / $s->total_entries) * 100, 1)
                : 0;

            return [
                'rank' => $idx + 1,
                'session_id' => $s->id,
                'user' => $s->user,
                'participant_label' => $s->participant_label ?: ($s->user?->name ?? 'Student'),
                'status' => $s->completed_at ? 'completed' : 'in_progress',
                'total_entries' => $s->total_entries,
                'answered_count' => $answered,
                'correct_count' => $s->correct_count,
                'wrong_count' => $s->wrong_count,
                'accuracy_percent' => $percent,
                'max_streak' => $s->max_streak,
                'score_points' => $s->score_points,
                'duration_seconds' => $s->duration_seconds,
                'started_at' => $s->started_at,
                'completed_at' => $s->completed_at,
            ];
        });

        // Per-item accuracy breakdown across all submitted session_entries
        $itemBreakdown = [];
        if (Schema::hasTable('session_entries') && $attempts->isNotEmpty()) {
            $rawStats = SessionEntry::whereIn('study_session_id', $attempts->pluck('id'))
                ->whereNotNull('answered_at')
                ->get(['deck_entry_id', 'entry_snapshot', 'is_correct'])
                ->groupBy('deck_entry_id');

            foreach ($rawStats as $entryId => $rows) {
                $total = $rows->count();
                $correct = $rows->where('is_correct', true)->count();
                $snapshot = $rows->first()->entry_snapshot ?? [];

                $itemBreakdown[] = [
                    'deck_entry_id' => $entryId,
                    'prompt' => $snapshot['prompt'] ?? 'Entry #' . $entryId,
                    'entry_type' => $snapshot['entry_type'] ?? $hostedSession->mode,
                    'attempts' => $total,
                    'correct_count' => $correct,
                    'accuracy_percent' => $total > 0 ? round(($correct / $total) * 100, 1) : 0,
                ];
            }
        }

        return response()->json([
            'hosted_session' => $hostedSession,
            'decks' => $decks,
            'summary' => [
                'participants' => $leaderboard->count(),
                'completed' => $leaderboard->where('status', 'completed')->count(),
                'average_accuracy' => $leaderboard->where('status', 'completed')->avg('accuracy_percent')
                    ? round($leaderboard->where('status', 'completed')->avg('accuracy_percent'), 1)
                    : 0,
            ],
            'leaderboard' => $leaderboard,
            'item_breakdown' => $itemBreakdown,
        ]);
    }

    /**
     * Transition room status (lobby -> active -> ended) or toggle answer reveal.
     */
    public function update(Request $request, HostedSession $hostedSession)
    {
        abort_unless($hostedSession->host_user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['lobby', 'active', 'ended'])],
            'show_answers_after' => ['nullable', 'boolean'],
            'title' => ['nullable', 'string', 'min:3', 'max:120'],
        ]);

        if (isset($validated['status'])) {
            $hostedSession->status = $validated['status'];
            if ($validated['status'] === 'active' && ! $hostedSession->started_at) {
                $hostedSession->started_at = now();
            }
            if ($validated['status'] === 'ended' && ! $hostedSession->ended_at) {
                $hostedSession->ended_at = now();
            }
        }

        if (array_key_exists('show_answers_after', $validated)) {
            $hostedSession->show_answers_after = (bool) $validated['show_answers_after'];
        }

        if (isset($validated['title'])) {
            $hostedSession->title = trim($validated['title']);
        }

        $hostedSession->save();

        return response()->json([
            'message' => 'Hosted session updated.',
            'hosted_session' => $hostedSession,
        ]);
    }

    /**
     * Export hosted session gradebook as UTF-8 CSV.
     */
    public function exportCsv(Request $request, HostedSession $hostedSession): StreamedResponse
    {
        abort_unless($hostedSession->host_user_id === $request->user()->id, 403);

        $attempts = StudySession::where('hosted_session_id', $hostedSession->id)
            ->with('user:id,name,username,email')
            ->orderByDesc('score_points')
            ->orderByDesc('correct_count')
            ->orderBy('duration_seconds')
            ->get();

        $filename = 'studyplane-session-' . strtolower($hostedSession->join_code) . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($attempts) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Excel opens international student names cleanly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Rank',
                'Participant Name',
                'Username',
                'Email',
                'Status',
                'Score (%)',
                'Points',
                'Correct',
                'Wrong',
                'Total Entries',
                'Max Streak',
                'Duration (sec)',
                'Completed At',
            ]);

            foreach ($attempts as $idx => $s) {
                $percent = $s->total_entries > 0
                    ? round(($s->correct_count / $s->total_entries) * 100, 1)
                    : 0;

                fputcsv($handle, [
                    $idx + 1,
                    $s->participant_label ?: ($s->user?->name ?? 'Student'),
                    $s->user?->username ?? '',
                    $s->user?->email ?? '',
                    $s->completed_at ? 'Completed' : 'In Progress',
                    $percent,
                    $s->score_points,
                    $s->correct_count,
                    $s->wrong_count,
                    $s->total_entries,
                    $s->max_streak,
                    $s->duration_seconds,
                    $s->completed_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Student joins a hosted session via 6-character code (grants scoped play access even for private decks).
     */
    public function join(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'join_code' => ['required', 'string', 'min:4', 'max:12'],
            'participant_label' => ['nullable', 'string', 'min:1', 'max:80'],
            'shuffle' => ['nullable', 'boolean'],
        ]);

        $code = strtoupper(trim($validated['join_code']));
        $hosted = HostedSession::where('join_code', $code)->first();

        if (! $hosted) {
            throw ValidationException::withMessages([
                'join_code' => 'No hosted session matches that join code.',
            ]);
        }

        if (! $hosted->isJoinable()) {
            throw ValidationException::withMessages([
                'join_code' => 'This hosted session has ended or expired.',
            ]);
        }

        // Check existing incomplete session first so refreshing the browser resumes cleanly
        $existingActive = StudySession::where('hosted_session_id', $hosted->id)
            ->where('user_id', $user->id)
            ->whereNull('completed_at')
            ->first();

        if ($existingActive) {
            return $this->buildStudentSessionResponse($hosted, $existingActive);
        }

        $completedAttempts = StudySession::where('hosted_session_id', $hosted->id)
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->count();

        if ($completedAttempts >= $hosted->max_attempts_per_user) {
            throw ValidationException::withMessages([
                'join_code' => 'You have already reached the maximum attempts (' . $hosted->max_attempts_per_user . ') for this session.',
            ]);
        }

        $entries = DeckEntry::whereIn('deck_id', $hosted->source_deck_ids)
            ->with([
                'deck:id,title,mode',
                'markAssignments' => fn ($q) => $q->where('user_id', $user->id),
                'progress' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->orderBy('deck_id')
            ->orderBy('sort_order')
            ->get();

        if ($entries->isEmpty()) {
            throw ValidationException::withMessages([
                'join_code' => 'This hosted session has no entries available.',
            ]);
        }

        if ($validated['shuffle'] ?? true) {
            $entries = $entries->shuffle()->values();
        }

        $label = trim((string) ($validated['participant_label'] ?? '')) ?: $user->name;

        $session = DB::transaction(function () use ($user, $hosted, $entries, $label) {
            $session = StudySession::create([
                'user_id' => $user->id,
                'hosted_session_id' => $hosted->id,
                'participant_label' => $label,
                'mode' => $hosted->mode,
                'source_deck_ids' => $hosted->source_deck_ids,
                'filter_type' => 'all',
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

        return $this->buildStudentSessionResponse($hosted, $session, $entries, 201);
    }

    /**
     * Poll room status while a student is waiting in a live lobby.
     */
    public function lobbyStatus(Request $request, HostedSession $hostedSession)
    {
        $hasAccess = $hostedSession->host_user_id === $request->user()->id
            || StudySession::where('hosted_session_id', $hostedSession->id)
                ->where('user_id', $request->user()->id)
                ->exists();

        abort_unless($hasAccess, 403);

        $participantsCount = StudySession::where('hosted_session_id', $hostedSession->id)->count();

        return response()->json([
            'id' => $hostedSession->id,
            'title' => $hostedSession->title,
            'join_code' => $hostedSession->join_code,
            'pacing' => $hostedSession->pacing,
            'status' => $hostedSession->status,
            'participants_count' => $participantsCount,
        ]);
    }

    private function buildStudentSessionResponse(
        HostedSession $hosted,
        StudySession $session,
        $entries = null,
        int $statusCode = 200
    ) {
        if (! $entries) {
            $entries = DeckEntry::whereIn('deck_id', $hosted->source_deck_ids)
                ->with('deck:id,title,mode')
                ->orderBy('deck_id')
                ->orderBy('sort_order')
                ->get();
        }

        $mode = $hosted->mode;
        $sanitizedEntries = $entries->map(function (DeckEntry $entry) use ($mode) {
            $data = [
                'id' => $entry->id,
                'deck_id' => $entry->deck_id,
                'deck_title' => $entry->deck?->title ?? 'Hosted Deck',
                'entry_type' => $entry->entry_type,
                'prompt' => $entry->prompt,
                'time_limit_seconds' => $entry->time_limit_seconds,
                'marks' => [],
                'progress' => null,
            ];

            if ($mode === 'flashcard') {
                $data['back_content'] = $entry->back_content;
                $data['explanation'] = $entry->explanation;
            } else {
                $data['options'] = $entry->options;
            }

            return $data;
        });

        return response()->json([
            'hosted_session' => [
                'id' => $hosted->id,
                'title' => $hosted->title,
                'join_code' => $hosted->join_code,
                'pacing' => $hosted->pacing,
                'status' => $hosted->status,
                'show_answers_after' => $hosted->show_answers_after,
            ],
            'session' => $session,
            'entries' => $sanitizedEntries,
        ], $statusCode);
    }
}