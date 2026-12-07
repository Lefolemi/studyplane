<?php

namespace App\Console\Commands;

use App\Models\Deck;
use App\Models\EmailChangeRequest;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PruneStaleData extends Command
{
    protected $signature = 'studyplane:prune-stale-data';
    protected $description = 'Nightly retention cleanup for expired tokens, unverified inactive accounts, old notifications, and empty drafts.';

    public function handle(): int
    {
        $expiredTokens = 0;
        if (Schema::hasTable('email_change_requests')) {
            $expiredTokens = EmailChangeRequest::where('expires_at', '<', now())->delete();
        }

        // Purge unverified accounts > 14 days old with 0 study sessions
        $staleUsers = User::whereNull('email_verified_at')
            ->where('created_at', '<', now()->subDays(14))
            ->whereDoesntHave('studySessions')
            ->forceDelete();

        // Prune read notifications > 90 days old
        $oldNotifications = 0;
        if (Schema::hasTable('notifications')) {
            $oldNotifications = DB::table('notifications')
                ->whereNotNull('read_at')
                ->where('read_at', '<', now()->subDays(90))
                ->delete();
        }

        // Clean up empty cloud drafts untouched > 60 days
        $abandonedDrafts = Deck::where('visibility', 'draft')
            ->where('entries_count', 0)
            ->where('updated_at', '<', now()->subDays(60))
            ->forceDelete();

        $this->info("Pruned: {$expiredTokens} email requests, {$staleUsers} unverified users, {$oldNotifications} notifications, {$abandonedDrafts} empty drafts.");

        return self::SUCCESS;
    }
}