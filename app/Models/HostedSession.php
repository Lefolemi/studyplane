<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class HostedSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'host_user_id',
        'title',
        'mode',
        'source_deck_ids',
        'join_code',
        'pacing',
        'status',
        'show_answers_after',
        'max_attempts_per_user',
        'expires_at',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'source_deck_ids' => 'array',
            'show_answers_after' => 'boolean',
            'expires_at' => 'datetime',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public static function generateUniqueCode(int $length = 6): string
    {
        // Unambiguous uppercase alphanumeric characters (excludes 0, O, 1, I, L)
        $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (self::where('join_code', $code)->exists());

        return $code;
    }

    public function isJoinable(): bool
    {
        if ($this->status === 'ended') {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function studySessions(): HasMany
    {
        return $this->hasMany(StudySession::class, 'hosted_session_id');
    }
}