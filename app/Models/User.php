<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'avatar_path',
        'password',
        'role',
        'theme_preference',
        'timezone',
        'email_reminders_enabled',
        'reminder_hour',
        'current_streak',
        'longest_streak',
        'last_studied_date',
        'username_changed_at',
        'banned_until',
        'is_permanently_banned',
        'ban_reason',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'avatar_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'email_reminders_enabled' => 'boolean',
            'reminder_hour' => 'integer',
            'current_streak' => 'integer',
            'longest_streak' => 'integer',
            'last_studied_date' => 'date',
            'username_changed_at' => 'datetime',
            'banned_until' => 'datetime',
            'is_permanently_banned' => 'boolean',
        ];
    }

    /**
     * Boot model events: seed the 3 default persistent Marks upon account creation (FR-AUTH-01).
     */
    protected static function booted(): void
    {
        static::created(function (User $user) {
            $defaultMarks = [
                ['name' => 'Red Mark', 'color' => '#EF4444', 'sort_order' => 1],
                ['name' => 'Yellow Mark', 'color' => '#F59E0B', 'sort_order' => 2],
                ['name' => 'Green Mark', 'color' => '#10B981', 'sort_order' => 3],
            ];

            foreach ($defaultMarks as $mark) {
                $user->marks()->firstOrCreate(
                    ['name' => $mark['name']],
                    ['color' => $mark['color'], 'sort_order' => $mark['sort_order']]
                );
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->avatar_path, '/'));
    }

    /*
    |--------------------------------------------------------------------------
    | Role & Ban Helpers (RBAC Tiers 1–3)
    |--------------------------------------------------------------------------
    */

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isBanned(): bool
    {
        if ($this->is_permanently_banned) {
            return true;
        }

        return $this->banned_until !== null && $this->banned_until->isFuture();
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class)->orderBy('sort_order');
    }

    public function decks(): HasMany
    {
        return $this->hasMany(Deck::class)->orderByDesc('is_pinned')->orderBy('sort_order');
    }

    public function marks(): HasMany
    {
        return $this->hasMany(UserMark::class)->orderBy('sort_order');
    }

    public function entryProgress(): HasMany
    {
        return $this->hasMany(UserEntryProgress::class);
    }

    public function studySessions(): HasMany
    {
        return $this->hasMany(StudySession::class);
    }

    public function dailyStudyLogs(): HasMany
    {
        return $this->hasMany(DailyStudyLog::class);
    }

    public function deckVotes(): HasMany
    {
        return $this->hasMany(DeckVote::class);
    }

    public function deckComments(): HasMany
    {
        return $this->hasMany(DeckComment::class);
    }

    public function emailChangeRequests(): HasMany
    {
        return $this->hasMany(EmailChangeRequest::class);
    }
}