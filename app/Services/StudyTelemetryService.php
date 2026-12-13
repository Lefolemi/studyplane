<?php

namespace App\Services;

use App\Models\DailyStudyLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

use App\Notifications\StudyPlaneNotification;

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

        if (Schema::hasColumn('daily_study_logs', 'entries_reviewed')) {
            $log->entries_reviewed = ($log->entries_reviewed ?? 0) + $itemsCount;
        } elseif ($mode === 'flashcard' && Schema::hasColumn('daily_study_logs', 'cards_reviewed')) {
            $log->cards_reviewed = ($log->cards_reviewed ?? 0) + $itemsCount;
        } elseif (Schema::hasColumn('daily_study_logs', 'questions_answered')) {
            $log->questions_answered = ($log->questions_answered ?? 0) + $itemsCount;
        }

        if ($mode === 'quiz' && Schema::hasColumn('daily_study_logs', 'sessions_completed')) {
            $log->sessions_completed = ($log->sessions_completed ?? 0) + 1;
        }

        $safeSeconds = max(0, $secondsSpent);
        foreach (['total_duration_seconds', 'duration_seconds', 'seconds_studied', 'study_seconds'] as $durationCol) {
            if (Schema::hasColumn('daily_study_logs', $durationCol)) {
                $log->{$durationCol} = ($log->{$durationCol} ?? 0) + $safeSeconds;
                break;
            }
        }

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

        $milestones = [3, 7, 14, 30, 50, 100, 365];

        if (in_array((int) $user->current_streak, $milestones, true)) {
            $user->notify(new StudyPlaneNotification(
                title: "{$user->current_streak}-Day Study Streak!",
                message: "You've studied {$user->current_streak} days in a row. Keep the momentum going!",
                url: '/dashboard',
            ));
        }
    }
}