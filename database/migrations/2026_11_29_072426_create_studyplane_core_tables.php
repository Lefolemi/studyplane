<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('email_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('new_email');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'expires_at']);
        });

        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('color', 7)->default('#4F46E5');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'sort_order']);
        });

        Schema::create('decks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('original_deck_id')->nullable()->constrained('decks')->nullOnDelete();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->enum('category', [
                'computer_science', 'languages', 'mathematics', 'sciences',
                'humanities', 'medicine', 'business', 'other',
            ])->default('other');
            $table->json('tags')->nullable();
            $table->enum('mode', ['quiz', 'flashcard']);
            $table->enum('visibility', ['draft', 'private', 'public'])->default('draft');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_quarantined')->default(false);
            $table->unsignedInteger('entries_count')->default(0);
            $table->unsignedInteger('saves_count')->default(0);
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('dislikes_count')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['visibility', 'is_quarantined', 'category', 'mode'], 'idx_decks_explore_filter');
            $table->index(['visibility', 'is_quarantined', 'saves_count'], 'idx_decks_explore_popular');
            $table->index(['user_id', 'folder_id', 'is_pinned', 'sort_order'], 'idx_decks_library');
        });

        Schema::create('deck_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->enum('entry_type', ['mcq', 'multi_select', 'true_false', 'short_answer', 'flashcard']);
            $table->text('prompt');
            $table->text('back_content')->nullable();
            $table->json('options')->nullable();
            $table->json('correct_answer')->nullable();
            $table->text('explanation')->nullable();
            $table->unsignedSmallInteger('time_limit_seconds')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['deck_id', 'sort_order']);
        });

        Schema::create('user_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            $table->string('color', 7);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'name']);
        });

        Schema::create('entry_mark_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_mark_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deck_entry_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'user_mark_id', 'deck_entry_id'], 'uq_user_mark_entry');
            $table->index(['user_id', 'deck_entry_id'], 'idx_user_entry_marks');
        });

        Schema::create('user_entry_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deck_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->enum('mastery_level', ['new', 'learning', 'mastered', 'lapsed'])->default('new');
            $table->decimal('ease_factor', 4, 2)->default(2.50);
            $table->unsignedInteger('interval_days')->default(0);
            $table->unsignedInteger('repetitions')->default(0);
            $table->timestamp('next_review_at')->nullable();
            $table->unsignedInteger('times_correct')->default(0);
            $table->unsignedInteger('times_wrong')->default(0);
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'deck_entry_id']);
            $table->index(['user_id', 'deck_id', 'mastery_level'], 'idx_progress_deck_mastery');
            $table->index(['user_id', 'next_review_at'], 'idx_progress_due');
        });

        Schema::create('study_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('mode', ['quiz', 'flashcard']);
            $table->json('source_deck_ids');
            $table->enum('filter_type', ['all', 'due', 'marked', 'missed_retry'])->default('all');
            $table->foreignId('filter_mark_id')->nullable()->constrained('user_marks')->nullOnDelete();
            $table->unsignedInteger('total_entries');
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('wrong_count')->default(0);
            $table->unsignedInteger('max_streak')->default(0);
            $table->unsignedInteger('score_points')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();

            $table->index(['user_id', 'completed_at']);
            $table->index(['user_id', 'mode', 'completed_at']);
        });

        Schema::create('session_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deck_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('source_deck_id')->nullable();
            $table->json('entry_snapshot');
            $table->unsignedInteger('position');
            $table->boolean('is_flagged')->default(false);
            $table->json('user_answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->timestamp('answered_at')->nullable();

            $table->index(['study_session_id', 'position']);
        });

        Schema::create('daily_study_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('study_date');
            $table->unsignedInteger('entries_reviewed')->default(0);
            $table->unsignedInteger('sessions_completed')->default(0);
            $table->unsignedInteger('study_seconds')->default(0);
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['user_id', 'study_date']);
        });

        Schema::create('deck_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('vote'); // +1 or -1
            $table->timestamps();

            $table->unique(['user_id', 'deck_id']);
        });

        Schema::create('deck_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['deck_id', 'created_at']);
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->string('reportable_type', 50);
            $table->unsignedBigInteger('reportable_id');
            $table->enum('reason', ['spam', 'incorrect_info', 'offensive', 'copyright', 'other']);
            $table->string('details', 500)->nullable();
            $table->enum('status', ['pending', 'resolved', 'dismissed'])->default('pending');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['reporter_id', 'reportable_type', 'reportable_id', 'status'], 'uq_user_target_report');
            $table->index(['status', 'created_at']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'idx_notifications_unread');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 64);
            $table->string('target_type', 50);
            $table->unsignedBigInteger('target_id');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['admin_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('deck_comments');
        Schema::dropIfExists('deck_votes');
        Schema::dropIfExists('daily_study_logs');
        Schema::dropIfExists('session_entries');
        Schema::dropIfExists('study_sessions');
        Schema::dropIfExists('user_entry_progress');
        Schema::dropIfExists('entry_mark_assignments');
        Schema::dropIfExists('user_marks');
        Schema::dropIfExists('deck_entries');
        Schema::dropIfExists('decks');
        Schema::dropIfExists('folders');
        Schema::dropIfExists('email_change_requests');
    }
};