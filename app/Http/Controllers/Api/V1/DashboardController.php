<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function buildPayload($user): array
    {
        $tz = $user->timezone ?: 'UTC';
        $nowLocal = Carbon::now($tz);
        $todayLocal = $nowLocal->toDateString();
        $fourteenDaysAgo = $nowLocal->copy()->subDays(13)->toDateString();

        $todayLog = $user->dailyStudyLogs()
            ->whereDate('study_date', $todayLocal)
            ->first();

        // Last 14 days of study logs for the Dashboard Dot Progression Chart
        $recentLogs = $user->dailyStudyLogs()
            ->whereDate('study_date', '>=', $fourteenDaysAgo)
            ->orderBy('study_date')
            ->get(['study_date', 'entries_reviewed', 'sessions_completed', 'study_seconds'])
            ->map(fn ($log) => [
                'date' => Carbon::parse($log->study_date)->toDateString(),
                'entries_reviewed' => (int) $log->entries_reviewed,
                'sessions_completed' => (int) $log->sessions_completed,
                'study_seconds' => (int) $log->study_seconds,
            ])
            ->values();

        // Aggregate Telemetry Totals
        $totalStudySeconds = (int) $user->dailyStudyLogs()->sum('study_seconds');
        $activeDays30 = (int) $user->dailyStudyLogs()
            ->whereDate('study_date', '>=', $nowLocal->copy()->subDays(29)->toDateString())
            ->where('entries_reviewed', '>', 0)
            ->count();

        $quizCorrect = (int) ($user->total_quiz_correct ?? 0);
        $quizAnswered = (int) ($user->total_quiz_answered ?? 0);
        $quizAccuracy = $quizAnswered > 0 ? round(($quizCorrect / $quizAnswered) * 100) : 0;

        // Due Flashcards (via entry.deck relation)
        $dueEntriesCount = $user->entryProgress()
            ->whereHas('entry.deck', fn ($q) => $q->where('mode', 'flashcard'))
            ->where(function ($q) {
                $q->whereNull('next_review_at')
                  ->orWhere('next_review_at', '<=', now());
            })
            ->count();

        // Library Mastery Distribution (uses Deck::entries() without hardcoding entry model class)
        $totalEntries = (int) $user->decks()
            ->withCount('entries')
            ->get()
            ->sum('entries_count');

        $progressRows = $user->entryProgress()
            ->whereHas('entry.deck', fn ($q) => $q->where('user_id', $user->id))
            ->get();

        $masteredCount = 0;
        $learningCount = 0;
        $lapsedCount = 0;

        foreach ($progressRows as $row) {
            $reps = (int) ($row->repetitions ?? 0);
            $interval = (int) ($row->interval_days ?? $row->interval ?? 0);
            $lapses = (int) ($row->lapses ?? $row->lapse_count ?? 0);

            if ($lapses > 0 && $reps === 0) {
                $lapsedCount++;
            } elseif ($reps >= 2 && $interval >= 6) {
                $masteredCount++;
            } elseif ($reps === 0 && ($row->last_reviewed_at ?? $row->updated_at)) {
                $lapsedCount++;
            } else {
                $learningCount++;
            }
        }
        $newCount = max(0, $totalEntries - ($masteredCount + $learningCount + $lapsedCount));

        $recentDecks = $user->decks()
            ->with(['folder:id,name,color'])
            ->withCount('entries')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get();

        $ownedDecks = $user->decks()->get(['id', 'original_deck_id', 'category', 'tags']);
        $excludedIds = $ownedDecks->pluck('id')
            ->merge($ownedDecks->pluck('original_deck_id')->filter())
            ->unique()
            ->all();

        $recommendedDecks = Deck::where('visibility', 'public')
            ->where('is_quarantined', false)
            ->where('user_id', '!=', $user->id)
            ->when(count($excludedIds) > 0, fn ($q) => $q->whereNotIn('id', $excludedIds))
            ->with(['user:id,name,username'])
            ->withCount('entries')
            ->orderByRaw('(saves_count * 3 + likes_count) DESC')
            ->limit(8)
            ->get();

        return [
            'streak' => [
                'current_streak' => $user->current_streak ?? 0,
                'longest_streak' => $user->longest_streak ?? 0,
                'studied_today' => $todayLog !== null && $todayLog->sessions_completed > 0,
                'entries_reviewed_today' => $todayLog?->entries_reviewed ?? 0,
                'daily_goal' => $user->daily_goal ?? 20,
            ],
            'summary' => [
                'total_decks' => $user->decks()->count(),
                'total_entries' => $totalEntries,
                'total_study_seconds' => $totalStudySeconds,
                'active_days_30' => $activeDays30,
                'quiz_accuracy_percent' => $quizAccuracy,
                'total_quiz_correct' => $quizCorrect,
                'total_quiz_answered' => $quizAnswered,
                'mastery' => [
                    'mastered' => $masteredCount,
                    'learning' => $learningCount,
                    'lapsed' => $lapsedCount,
                    'new' => $newCount,
                ],
            ],
            'recent_logs' => $recentLogs,
            'due_entries_count' => $dueEntriesCount,
            'recent_decks' => $recentDecks,
            'recommended_decks' => $recommendedDecks,
        ];
    }

    public function index(Request $request)
    {
        return response()->json($this->buildPayload($request->user()));
    }

    public function page(Request $request)
    {
        return Inertia::render('Dashboard', [
            'dashboardData' => $this->buildPayload($request->user()),
        ]);
    }
}