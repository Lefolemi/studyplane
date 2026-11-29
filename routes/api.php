<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\StudyController;
use App\Http\Controllers\DeckController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\UserMarkController;
use App\Http\Controllers\UserPreferenceController;
use App\Http\Middleware\EnsureUserIsNotBanned;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Authentication
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // Protected Routes (Sanctum Token + Ban Guard)
    Route::middleware(['auth:sanctum', EnsureUserIsNotBanned::class])->group(function () {
        Route::get('/user/me', [AuthController::class, 'me']);
        Route::patch('/user/preferences', [UserPreferenceController::class, 'update']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Folders
        Route::post('/folders', [FolderController::class, 'store']);
        Route::patch('/folders/{folder}', [FolderController::class, 'update']);
        Route::delete('/folders/{folder}', [FolderController::class, 'destroy']);

        // Persistent Marks & Cross-Mode Entry Toggling
        Route::post('/marks', [UserMarkController::class, 'store']);
        Route::patch('/marks/{mark}', [UserMarkController::class, 'update']);
        Route::delete('/marks/{mark}', [UserMarkController::class, 'destroy']);
        Route::post('/entries/{entry}/marks/toggle', [UserMarkController::class, 'toggleEntryMark']);

        // Personal Library & Authoring Engine
        Route::get('/decks', [DeckController::class, 'index']);
        Route::post('/decks', [EditorController::class, 'store']);
        Route::patch('/decks/reorder', [DeckController::class, 'reorder']);
        Route::get('/decks/{deck}', [DeckController::class, 'show']);
        Route::patch('/decks/{deck}', [EditorController::class, 'update']);
        Route::patch('/decks/{deck}/pin', [DeckController::class, 'togglePin']);
        Route::patch('/decks/{deck}/folder', [DeckController::class, 'moveFolder']);
        Route::delete('/decks/{deck}', [DeckController::class, 'destroy']);

        // Polymorphic Study & Assessment Engine
        Route::post('/study/sessions', [StudyController::class, 'start']);
        Route::post('/study/sessions/{session}/rate', [StudyController::class, 'rateFlashcard']);
        Route::post('/study/sessions/{session}/submit-quiz', [StudyController::class, 'submitQuiz']);
    });
});