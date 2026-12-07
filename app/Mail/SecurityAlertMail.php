<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SecurityAlertMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300, 900];

    public function __construct(
        public User $user,
        public string $headline,
        public string $details
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "StudyPlane Security Notice: {$this->headline}"
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: <<<HTML
                <div style="font-family: sans-serif; max-width: 520px; margin: 0 auto; color: #0F172A;">
                    <h2>{$this->headline}</h2>
                    <p>Hi {$this->user->name},</p>
                    <p>{$this->details}</p>
                    <p style="font-size: 12px; color: #64748B;">If you did not authorize this action, reset your password immediately.</p>
                </div>
            HTML
        );
    }
}