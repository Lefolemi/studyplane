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
        $todayLocal = Carbon::now($tz)->toDateString();

        $todayLog = $user->dailyStudyLogs()
            ->whereDate('study_date', $todayLocal)
            ->first();

        $dueEntriesCount = $user->entryProgress()
            ->whereHas('entry.deck', fn ($q) => $q->where('mode', 'flashcard'))
            ->where(function ($q) {
                $q->whereNull('next_review_at')
                  ->orWhere('next_review_at', '<=', now());
            })
            ->count();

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
            ],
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