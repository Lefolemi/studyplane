<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailChangeConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300, 900];

    public function __construct(
        public User $user,
        public string $confirmUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirm your new StudyPlane email address'
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: <<<HTML
                <div style="font-family: sans-serif; max-width: 520px; margin: 0 auto; color: #0F172A;">
                    <h2>Confirm Email Change</h2>
                    <p>Hi {$this->user->name}, click the button below within 60 minutes to confirm this email address for your StudyPlane account:</p>
                    <p style="margin: 24px 0;">
                        <a href="{$this->confirmUrl}" style="background: #4F46E5; color: #FFFFFF; padding: 12px 20px; border-radius: 6px; text-decoration: none; font-weight: bold;">
                            Confirm New Email
                        </a>
                    </p>
                    <p style="font-size: 12px; color: #64748B;">If you did not request this change, you can safely ignore this email.</p>
                </div>
            HTML
        );
    }
}