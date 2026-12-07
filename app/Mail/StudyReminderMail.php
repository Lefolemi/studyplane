<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudyReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300, 900];

    public function __construct(
        public User $user,
        public int $dueCount
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "StudyPlane: {$this->dueCount} card(s) due for review today"
        );
    }

    public function content(): Content
    {
        $studyUrl = rtrim(config('app.url'), '/') . '/study?due_only=1';

        return new Content(
            htmlString: <<<HTML
                <div style="font-family: sans-serif; max-width: 520px; margin: 0 auto; color: #0F172A;">
                    <h2>Hi {$this->user->name},</h2>
                    <p>You have <strong>{$this->dueCount}</strong> spaced-repetition entry(s) due for review today on StudyPlane.</p>
                    <p>Current daily streak: <strong>{$this->user->current_streak} day(s)</strong>.</p>
                    <p style="margin: 24px 0;">
                        <a href="{$studyUrl}" style="background: #4F46E5; color: #FFFFFF; padding: 12px 20px; border-radius: 6px; text-decoration: none; font-weight: bold;">
                            Start Today's Review
                        </a>
                    </p>
                    <p style="font-size: 12px; color: #64748B;">You can adjust reminder hours or disable daily reminders anytime in Settings.</p>
                </div>
            HTML
        );
    }
}