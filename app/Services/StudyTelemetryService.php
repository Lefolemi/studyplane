<?php

namespace App\Services;

use App\Models\DailyStudyLog;
use App\Models\User;
use Carbon\Carbon;

class StudyTelemetryService
{
    public function recordActivity(User $user, string $mode, int $itemsCount, int $secondsSpent = 0): void
    {
        $tz = $user->timezone ?: 'UTC';
        $today = Carbon::now($tz)->toDateString();
        $yesterday = Carbon::now($tz)->subDay()->toDateString();

        // 1. Upsert Daily Study Log in user's local date
        $log = DailyStudyLog::firstOrNew([
            'user_id' => $user->id,
            'study_date' => $today,
        ]);

        if ($mode === 'flashcard') {
            $log->cards_reviewed = ($log->cards_reviewed ?? 0) + $itemsCount;
        } else {
            $log->questions_answered = ($log->questions_answered ?? 0) + $itemsCount;
        }

        $log->seconds_studied = ($log->seconds_studied ?? 0) + max(0, $secondsSpent);
        $log->save();

        // 2. Update User Streak
        $lastDate = $user->last_studied_date?->toDateString();

        if ($lastDate === $today) {
            return;
        }

        if ($lastDate === $yesterday) {
            $user->current_streak += 1;
        } else {
            $user->current_streak = 1;
        }

        if ($user->current_streak > $user->longest_streak) {
            $user->longest_streak = $user->current_streak;
        }

        $user->last_studied_date = $today;
        $user->save();
    }
}