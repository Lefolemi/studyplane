<?php

use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\DeckController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserMarkController;
use App\Http\Controllers\UserPreferenceController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Public Legal & Documentation Pages (Footer Links)
Route::get('/terms', fn () => Inertia::render('Legal/Terms'))->name('terms');
Route::get('/privacy', fn () => Inertia::render('Legal/Privacy'))->name('privacy');
Route::get('/help', fn () => Inertia::render('Legal/Help'))->name('help');

Route::get('/dashboard', [DashboardController::class, 'page'])
    ->middleware(['auth'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::patch('/user/preferences', [UserPreferenceController::class, 'update'])->name('user.preferences.update');

    // Settings & Notifications
    Route::get('/settings', function (\Illuminate\Http\Request $request) {
        return Inertia::render('Settings/Index', [
            'folders' => $request->user()->folders()->withCount('decks')->orderBy('name')->get(),
            'marks' => $request->user()->marks()->orderBy('id')->get(),
        ]);
    })->name('settings.index');

    Route::get('/notifications', function () {
        return Inertia::render('Notifications/Index');
    })->name('notifications.index');

    // Folders & Custom Marks
    Route::post('/folders', [FolderController::class, 'store'])->name('folders.store');
    Route::patch('/folders/{folder}', [FolderController::class, 'update'])->name('folders.update');
    Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])->name('folders.destroy');

    Route::post('/marks', [UserMarkController::class, 'store'])->name('marks.store');
    Route::patch('/marks/{mark}', [UserMarkController::class, 'update'])->name('marks.update');
    Route::delete('/marks/{mark}', [UserMarkController::class, 'destroy'])->name('marks.destroy');
    Route::post('/entries/{entry}/marks/toggle', [UserMarkController::class, 'toggleEntryMark'])->name('entries.marks.toggle');

    // Personal Library (Decks)
    Route::get('/decks', [DeckController::class, 'index'])->name('decks.index');
    Route::patch('/decks/reorder', [DeckController::class, 'reorder'])->name('decks.reorder');
    Route::get('/decks/{deck}', [DeckController::class, 'show'])->name('decks.show');
    Route::patch('/decks/{deck}/pin', [DeckController::class, 'togglePin'])->name('decks.pin');
    Route::patch('/decks/{deck}/folder', [DeckController::class, 'moveFolder'])->name('decks.folder');
    Route::delete('/decks/{deck}', [DeckController::class, 'destroy'])->name('decks.destroy');

    // Authoring Engine (Editor)
    Route::get('/editor', [EditorController::class, 'create'])->name('editor.create');
    Route::post('/editor', [EditorController::class, 'store'])->name('editor.store');
    Route::get('/editor/{deck}', [EditorController::class, 'edit'])->name('editor.edit');
    Route::put('/editor/{deck}', [EditorController::class, 'update'])->name('editor.update');

    // Dedicated Entry Authoring & Bulk Import Routes
    Route::get('/editor/{deck}/entries/create', [EditorController::class, 'createEntry'])->name('editor.entries.create');
    Route::post('/editor/{deck}/entries', [EditorController::class, 'storeEntry'])->name('editor.entries.store');
    Route::post('/editor/{deck}/entries/bulk', [EditorController::class, 'bulkStoreEntries'])->name('editor.entries.bulk');
    Route::patch('/editor/{deck}/entries/reorder', [EditorController::class, 'reorderEntries'])->name('editor.entries.reorder');
    Route::get('/editor/{deck}/entries/{entry}/edit', [EditorController::class, 'editEntry'])->name('editor.entries.edit');
    Route::put('/editor/{deck}/entries/{entry}', [EditorController::class, 'updateEntry'])->name('editor.entries.update');
    Route::delete('/editor/{deck}/entries/{entry}', [EditorController::class, 'destroyEntry'])->name('editor.entries.destroy');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Study Player (Flashcard SM-2 & Polymorphic Quiz Engine)
    Route::get('/study', function (\Illuminate\Http\Request $request) {
        $deckIds = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('decks', '')))));

        return Inertia::render('Study/Session', [
            'initialDeckIds' => $deckIds,
            'initialShuffle' => $request->boolean('shuffle', true),
            'initialDueOnly' => $request->boolean('due_only', false),
            'initialMarkIds' => array_values(array_filter(array_map('intval', explode(',', (string) $request->query('marks', ''))))),
            'availableDecks' => \App\Models\Deck::where('user_id', $request->user()->id)
                ->withCount('entries')
                ->orderBy('title')
                ->get(['id', 'title', 'mode', 'category']),
        ]);
    })->name('study.session');

    // Hosted Private & Live Sessions (Teacher Dashboard & Student Join)
    Route::get('/host', fn () => Inertia::render('Host/Index'))->name('host.index');
    Route::get('/host/{hostedSession}', fn (int $hostedSession) => Inertia::render('Host/Show', [
        'hostedSessionId' => $hostedSession,
    ]))->whereNumber('hostedSession')->name('host.show');
    Route::get('/join/{code?}', fn (?string $code = null) => Inertia::render('Study/Join', [
        'initialCode' => $code ? strtoupper($code) : '',
    ]))->name('study.join');

    // Community Marketplace (Explore)
    Route::get('/explore', function (\Illuminate\Http\Request $request) {
        return Inertia::render('Explore/Index', [
            'initialQuery' => (string) $request->query('q', ''),
            'initialCategory' => (string) $request->query('category', ''),
            'initialMode' => (string) $request->query('mode', ''),
        ]);
    })->name('explore.index');

    Route::get('/explore/{deck}', function (int $deck) {
        return Inertia::render('Explore/Show', [
            'deckId' => $deck,
        ]);
    })->whereNumber('deck')->name('explore.show');

    // Analytics & Telemetry (Statistics)
    Route::get('/statistics', function () {
        return Inertia::render('Statistics/Index');
    })->name('statistics.index');

    // Tier 3 Administration & Moderation Console
    Route::middleware('admin')->group(function () {
        Route::get('/admin', function () {
            return Inertia::render('Admin/Index');
        })->name('admin.index');
    });

    // Email Verification Notice (Laravel Breeze)
    Route::post('/profile/email-change', [ProfileController::class, 'requestEmailChange'])
        ->middleware('auth')
        ->name('profile.email.request');

    Route::get('/confirm-email-change/{token}', [ProfileController::class, 'confirmEmailChange'])
        ->name('profile.email.confirm');

    Route::post('/profile/username', [ProfileController::class, 'updateUsername'])
        ->middleware('auth')
        ->name('profile.username.update');

    // Avatar Upload & Removal
    Route::post('/profile/avatar', [\App\Http\Controllers\ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [\App\Http\Controllers\ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
});

require __DIR__.'/auth.php';