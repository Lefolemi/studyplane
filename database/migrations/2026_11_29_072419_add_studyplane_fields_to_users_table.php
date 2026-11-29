<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 24)->unique()->after('name');
            $table->enum('role', ['student', 'admin'])->default('student')->after('password');
            $table->enum('theme_preference', ['light', 'dark', 'sepia'])->default('light')->after('role');
            $table->string('timezone', 64)->default('UTC')->after('theme_preference');
            $table->boolean('email_reminders_enabled')->default(false)->after('timezone');
            $table->unsignedTinyInteger('reminder_hour')->default(19)->after('email_reminders_enabled');
            $table->unsignedInteger('current_streak')->default(0)->after('reminder_hour');
            $table->unsignedInteger('longest_streak')->default(0)->after('current_streak');
            $table->date('last_studied_date')->nullable()->after('longest_streak');
            $table->timestamp('username_changed_at')->nullable()->after('last_studied_date');
            $table->timestamp('banned_until')->nullable()->after('username_changed_at');
            $table->boolean('is_permanently_banned')->default(false)->after('banned_until');
            $table->string('ban_reason', 500)->nullable()->after('is_permanently_banned');
            $table->softDeletes();

            $table->index(['email_reminders_enabled', 'reminder_hour', 'is_permanently_banned'], 'idx_users_reminders');
            $table->index(['role', 'is_permanently_banned', 'banned_until'], 'idx_users_moderation');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_reminders');
            $table->dropIndex('idx_users_moderation');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'username', 'role', 'theme_preference', 'timezone',
                'email_reminders_enabled', 'reminder_hour', 'current_streak',
                'longest_streak', 'last_studied_date', 'username_changed_at',
                'banned_until', 'is_permanently_banned', 'ban_reason',
            ]);
        });
    }
};