<?php

namespace App\Http\Controllers;

use App\Models\Deck;
use App\Models\DeckEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DeckController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($request->boolean('picker')) {
            $decks = Deck::where('user_id', $user->id)
                ->where('visibility', '!=', 'draft')
                ->where('entries_count', '>', 0)
                ->with('folder:id,name')
                ->orderByDesc('is_pinned')
                ->orderByDesc('updated_at')
                ->get(['id', 'folder_id', 'title', 'category', 'tags', 'mode', 'visibility', 'entries_count', 'updated_at']);

            return response()->json([
                'decks' => $decks,
            ]);
        }

        $query = Deck::where('user_id', $user->id)
            ->with(['folder:id,name,color'])
            ->orderByDesc('is_pinned')
            ->orderBy('sort_order')
            ->orderByDesc('updated_at');

        if ($request->filled('folder_id')) {
            if ($request->folder_id === 'unfiled') {
                $query->whereNull('folder_id');
            } else {
                $query->where('folder_id', (int) $request->folder_id);
            }
        }

        if ($request->filled('mode')) {
            $query->where('mode', $request->mode);
        }

        if ($request->filled('visibility')) {
            $query->where('visibility', $request->visibility);
        }

        if ($request->filled('tag')) {
            $query->whereJsonContains('tags', strtolower($request->tag));
        }

        if ($request->filled('mark_id')) {
            $markId = (int) $request->mark_id;
            $query->whereHas('entries.markAssignments', function ($q) use ($user, $markId) {
                $q->where('user_id', $user->id)->where('user_mark_id', $markId);
            });
        }

        $decks = $query->get()->map(function (Deck $deck) use ($user) {
            $dueCount = $deck->mode === 'flashcard'
                ? $deck->entries()->where(function ($q) use ($user) {
                    $q->whereDoesntHave('progress', fn ($sub) => $sub->where('user_id', $user->id))
                      ->orWhereHas('progress', fn ($sub) => $sub->where('user_id', $user->id)->where('next_review_at', '<=', now()));
                })->count()
                : 0;

            $masteredCount = $deck->progress()
                ->where('user_id', $user->id)
                ->where('mastery_level', 'mastered')
                ->count();

            $deck->due_count = $dueCount;
            $deck->mastery_percent = $deck->entries_count > 0
                ? round(($masteredCount / $deck->entries_count) * 100)
                : 0;

            return $deck;
        });

        // Also fetch marked entries if a mark filter is active
        $markedEntries = [];
        if ($request->filled('mark_id')) {
            $markId = (int) $request->mark_id;
            $markedEntries = DeckEntry::whereHas('deck', fn ($q) => $q->where('user_id', $user->id))
                ->whereHas('markAssignments', fn ($q) => $q->where('user_id', $user->id)->where('user_mark_id', $markId))
                ->with(['deck:id,title,mode'])
                ->get(['id', 'deck_id', 'entry_type', 'prompt', 'back_content']);
        }

        $payload = [
            'decks' => $decks,
            'folders' => $user->folders()->get(['id', 'name', 'color', 'sort_order']),
            'markedEntries' => $markedEntries,
            'filters' => $request->only(['folder_id', 'mode', 'visibility', 'tag', 'mark_id']),
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Decks/Index', $payload);
    }

    public function show(Request $request, Deck $deck)
    {
        abort_unless($deck->user_id === $request->user()->id, 403);

        $user = $request->user();
        $deck->load([
            'folder:id,name,color',
            'entries' => fn ($q) => $q->orderBy('sort_order'),
            'entries.markAssignments' => fn ($q) => $q->where('user_id', $user->id),
        ]);

        $payload = [
            'deck' => $deck,
            'folders' => $user->folders()->get(['id', 'name', 'color']),
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Decks/Show', $payload);
    }

    public function togglePin(Request $request, Deck $deck)
    {
        abort_unless($deck->user_id === $request->user()->id, 403);

        $deck->update(['is_pinned' => ! $deck->is_pinned]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $deck->is_pinned ? 'Deck pinned.' : 'Deck unpinned.',
                'is_pinned' => $deck->is_pinned,
            ]);
        }

        return back();
    }

    public function moveFolder(Request $request, Deck $deck)
    {
        abort_unless($deck->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'folder_id' => ['nullable', 'integer'],
        ]);

        if (! empty($validated['folder_id'])) {
            abort_unless(
                $request->user()->folders()->where('id', $validated['folder_id'])->exists(),
                403
            );
        }

        $deck->update(['folder_id' => $validated['folder_id'] ?? null]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Deck folder updated.',
                'deck' => $deck->load('folder:id,name,color'),
            ]);
        }

        return back()->with('success', 'Deck folder updated.');
    }

    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => ['integer'],
        ]);

        foreach ($validated['ordered_ids'] as $index => $deckId) {
            Deck::where('id', $deckId)
                ->where('user_id', $request->user()->id)
                ->update(['sort_order' => $index + 1]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Decks reordered.',
            ]);
        }

        return back();
    }

    public function destroy(Request $request, Deck $deck)
    {
        abort_unless($deck->user_id === $request->user()->id, 403);

        $deck->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Deck deleted.',
            ]);
        }

        return redirect()->route('decks.index')->with('success', 'Deck deleted.');
    }
}