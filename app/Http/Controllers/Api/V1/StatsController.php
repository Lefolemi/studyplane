<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    /**
     * 365-Day Heatmap, Streaks, Quiz Accuracy & Study Time (FR-STAT-01 to FR-STAT-03).
     */
    public function overview(Request $request)
    {
        $user = $request->user();
        $tz = $user->timezone ?: 'UTC';

        $todayLocal = Carbon::now($tz)->startOfDay();
        $startDate = $todayLocal->copy()->subDays(364)->toDateString();
        $endDate = $todayLocal->toDateString();

        $logs = $user->dailyStudyLogs()
            ->whereBetween('study_date', [$startDate, $endDate])
            ->orderBy('study_date')
            ->get(['study_date', 'entries_reviewed', 'sessions_completed', 'study_seconds']);

        $quizTotals = $user->studySessions()
            ->where('mode', 'quiz')
            ->whereNotNull('completed_at')
            ->selectRaw('COALESCE(SUM(correct_count), 0) as total_correct, COALESCE(SUM(total_entries), 0) as total_answered')
            ->first();

        $totalCorrect = (int) ($quizTotals->total_correct ?? 0);
        $totalAnswered = (int) ($quizTotals->total_answered ?? 0);
        $quizAccuracy = $totalAnswered > 0 ? round(($totalCorrect / $totalAnswered) * 100, 1) : 0.0;

        $totalStudySeconds = (int) $user->dailyStudyLogs()->sum('study_seconds');

        return response()->json([
            'timezone' => $tz,
            'current_streak' => $user->current_streak,
            'longest_streak' => $user->longest_streak,
            'last_studied_date' => $user->last_studied_date?->toDateString(),
            'quiz_accuracy_percent' => $quizAccuracy,
            'total_quiz_correct' => $totalCorrect,
            'total_quiz_answered' => $totalAnswered,
            'total_study_seconds' => $totalStudySeconds,
            'heatmap' => $logs->map(fn ($log) => [
                'date' => $log->study_date->toDateString(),
                'entries_reviewed' => $log->entries_reviewed,
                'sessions_completed' => $log->sessions_completed,
                'study_seconds' => $log->study_seconds,
            ]),
        ]);
    }

    /**
     * Per-Deck Mastery Breakdown: new, learning, mastered, lapsed (FR-STAT-03).
     */
    public function decks(Request $request)
    {
        $user = $request->user();

        $decks = $user->decks()
            ->select(['id', 'title', 'mode', 'visibility', 'entries_count'])
            ->get();

        $progressGrouped = $user->entryProgress()
            ->selectRaw('deck_id, mastery_level, COUNT(*) as count')
            ->groupBy('deck_id', 'mastery_level')
            ->get()
            ->groupBy('deck_id');

        $breakdown = $decks->map(function ($deck) use ($progressGrouped) {
            $rows = $progressGrouped->get($deck->id, collect())->pluck('count', 'mastery_level');

            $learning = (int) ($rows['learning'] ?? 0);
            $mastered = (int) ($rows['mastered'] ?? 0);
            $lapsed = (int) ($rows['lapsed'] ?? 0);
            $tracked = $learning + $mastered + $lapsed + (int) ($rows['new'] ?? 0);
            $new = max(0, $deck->entries_count - $tracked) + (int) ($rows['new'] ?? 0);

            return [
                'deck_id' => $deck->id,
                'title' => $deck->title,
                'mode' => $deck->mode,
                'visibility' => $deck->visibility,
                'entries_count' => $deck->entries_count,
                'mastery' => [
                    'new' => $new,
                    'learning' => $learning,
                    'mastered' => $mastered,
                    'lapsed' => $lapsed,
                ],
                'mastery_percent' => $deck->entries_count > 0
                    ? round(($mastered / $deck->entries_count) * 100, 1)
                    : 0.0,
            ];
        });

        return response()->json([
            'decks' => $breakdown,
        ]);
    }
}