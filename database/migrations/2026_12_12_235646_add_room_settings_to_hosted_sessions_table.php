<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hosted_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('hosted_sessions', 'host_user_id')) {
                $table->foreignId('host_user_id')->after('id')->constrained('users')->cascadeOnDelete();
            }
            if (! Schema::hasColumn('hosted_sessions', 'title')) {
                $table->string('title', 140)->after('host_user_id');
            }
            if (! Schema::hasColumn('hosted_sessions', 'join_code')) {
                $table->string('join_code', 12)->unique()->after('title');
            }
            if (! Schema::hasColumn('hosted_sessions', 'mode')) {
                $table->string('mode', 20)->default('quiz')->after('join_code');
            }
            if (! Schema::hasColumn('hosted_sessions', 'source_deck_ids')) {
                $table->json('source_deck_ids')->after('mode');
            }
            if (! Schema::hasColumn('hosted_sessions', 'pacing')) {
                $table->string('pacing', 20)->default('self_paced')->after('source_deck_ids');
            }
            if (! Schema::hasColumn('hosted_sessions', 'status')) {
                $table->string('status', 20)->default('active')->after('pacing');
            }
            if (! Schema::hasColumn('hosted_sessions', 'show_answers_after')) {
                $table->boolean('show_answers_after')->default(false)->after('status');
            }
            if (! Schema::hasColumn('hosted_sessions', 'max_attempts_per_user')) {
                $table->unsignedTinyInteger('max_attempts_per_user')->default(1)->after('show_answers_after');
            }
            if (! Schema::hasColumn('hosted_sessions', 'started_at')) {
                $table->timestamp('started_at')->nullable()->after('max_attempts_per_user');
            }
            if (! Schema::hasColumn('hosted_sessions', 'ended_at')) {
                $table->timestamp('ended_at')->nullable()->after('started_at');
            }
            if (! Schema::hasColumn('hosted_sessions', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('ended_at');
            }
        });

        Schema::table('study_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('study_sessions', 'hosted_session_id')) {
                $table->foreignId('hosted_session_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('hosted_sessions')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('study_sessions', 'participant_label')) {
                $table->string('participant_label', 80)->nullable()->after('hosted_session_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('study_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('study_sessions', 'hosted_session_id')) {
                $table->dropConstrainedForeignId('hosted_session_id');
            }
            if (Schema::hasColumn('study_sessions', 'participant_label')) {
                $table->dropColumn('participant_label');
            }
        });
    }
};