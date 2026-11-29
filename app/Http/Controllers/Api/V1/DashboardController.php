<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tz = $user->timezone ?: 'UTC';
        $todayLocal = Carbon::now($tz)->toDateString();

        $todayLog = $user->dailyStudyLogs()
            ->whereDate('study_date', $todayLocal)
            ->first();

        $dueEntriesCount = $user->entryProgress()
            ->whereHas('deck', fn ($q) => $q->where('mode', 'flashcard'))
            ->where(function ($q) {
                $q->whereNull('next_review_at')
                  ->orWhere('next_review_at', '<=', now());
            })
            ->count();

        $recentDecks = $user->decks()
            ->with(['folder:id,name,color'])
            ->orderByDesc('updated_at')
            ->limit(4)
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
            ->orderByRaw('(saves_count * 3 + likes_count) DESC')
            ->limit(4)
            ->get();

        return response()->json([
            'streak' => [
                'current_streak' => $user->current_streak,
                'longest_streak' => $user->longest_streak,
                'studied_today' => $todayLog !== null && $todayLog->sessions_completed > 0,
                'entries_reviewed_today' => $todayLog?->entries_reviewed ?? 0,
            ],
            'due_entries_count' => $dueEntriesCount,
            'recent_decks' => $recentDecks,
            'recommended_decks' => $recommendedDecks,
        ]);
    }
}