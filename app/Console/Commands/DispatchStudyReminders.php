<?php

namespace App\Console\Commands;

use App\Mail\StudyReminderMail;
use App\Models\DeckEntry;
use App\Models\StudySession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

use App\Notifications\StudyPlaneNotification;

class DispatchStudyReminders extends Command
{
    protected $signature = 'studyplane:dispatch-study-reminders';
    protected $description = 'Queue hourly SMTP study reminders for verified users in their local reminder hour.';

    public function handle(): int
    {
        $candidates = User::query()
            ->whereNotNull('email_verified_at')
            ->where('email_reminders_enabled', true)
            ->where('is_permanently_banned', false)
            ->where(function ($q) {
                $q->whereNull('banned_until')
                  ->orWhere('banned_until', '<=', now());
            })
            ->get();

        $queuedCount = 0;

        foreach ($candidates as $user) {
            $tz = $user->timezone ?: 'UTC';
            try {
                $localNow = Carbon::now($tz);
            } catch (\Throwable) {
                $tz = 'UTC';
                $localNow = Carbon::now('UTC');
            }

            if ((int) $localNow->hour !== (int) ($user->reminder_hour ?? 19)) {
                continue;
            }

            $localToday = $localNow->toDateString();
            if ($user->last_studied_date?->toDateString() === $localToday) {
                continue;
            }

            $localStartUtc = $localNow->copy()->startOfDay()->utc();
            $studiedToday = StudySession::where('user_id', $user->id)
                ->whereNotNull('completed_at')
                ->where('completed_at', '>=', $localStartUtc)
                ->exists();

            if ($studiedToday) {
                continue;
            }

            $dueCount = DeckEntry::whereHas('deck', fn ($q) => $q->where('user_id', $user->id)->where('mode', 'flashcard'))
                ->where(function ($q) use ($user) {
                    $q->whereDoesntHave('progress', fn ($sub) => $sub->where('user_id', $user->id))
                      ->orWhereHas('progress', fn ($sub) => $sub->where('user_id', $user->id)->where('next_review_at', '<=', now()));
                })
                ->count();

            if ($dueCount < 1) {
                continue;
            }

            Mail::to($user->email)->queue(new StudyReminderMail($user, $dueCount));

            $streakNote = $user->current_streak > 0
                ? " Keep your {$user->current_streak}-day streak alive!"
                : '';

            $user->notify(new StudyPlaneNotification(
                title: 'Daily Study Reminder',
                message: "You have {$dueCount} card(s) due for review today.{$streakNote}",
                url: '/study?due_only=1',
            ));
            
            $queuedCount++;
        }

        $this->info("Queued {$queuedCount} study reminder email(s).");

        return self::SUCCESS;
    }
}