<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use App\Models\DeckComment;
use App\Models\DeckVote;
use App\Models\Report;
use App\Models\User;
use App\Notifications\StudyPlaneNotification;
use App\Services\DeckCloningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExploreController extends Controller
{
    public function __construct(private DeckCloningService $cloningService) {}

    /**
     * Public Explore Search, Filtering & Sorting (Tier 0+).
     */
    public function index(Request $request)
    {
        $query = Deck::where('visibility', 'public')
            ->where('is_quarantined', false)
            ->with(['user:id,name,username,avatar_path']);

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('description', 'like', "%{$term}%")
                  ->orWhereJsonContains('tags', strtolower($term));
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('mode')) {
            $query->where('mode', $request->input('mode'));
        }

        if ($request->filled('min_entries')) {
            $query->where('entries_count', '>=', (int) $request->input('min_entries'));
        }

        $sort = $request->input('sort', 'trending');
        match ($sort) {
            'most_saved' => $query->orderByDesc('saves_count')->orderByDesc('created_at'),
            'highest_liked' => $query->orderByDesc('likes_count')->orderByDesc('created_at'),
            'newest' => $query->orderByDesc('created_at'),
            default => $query->orderByRaw('(saves_count * 3 + likes_count) DESC')->orderByDesc('created_at'),
        };

        return response()->json($query->paginate(18));
    }

    /**
     * Personalized Tag & Category Recommendations (Authenticated).
     */
    public function recommended(Request $request)
    {
        $user = $request->user();

        $ownedDecks = $user->decks()->get(['id', 'original_deck_id', 'category', 'tags']);
        $excludedIds = $ownedDecks->pluck('id')
            ->merge($ownedDecks->pluck('original_deck_id')->filter())
            ->unique()
            ->values()
            ->all();

        $preferredCategories = $ownedDecks->pluck('category')->filter()->unique()->values()->all();
        $preferredTags = $ownedDecks->pluck('tags')->flatten()->filter()->unique()->values()->all();

        $candidates = Deck::where('visibility', 'public')
            ->where('is_quarantined', false)
            ->where('user_id', '!=', $user->id)
            ->when(count($excludedIds) > 0, fn ($q) => $q->whereNotIn('id', $excludedIds))
            ->with(['user:id,name,username,avatar_path'])
            ->orderByDesc('saves_count')
            ->limit(40)
            ->get();

        $ranked = $candidates->map(function (Deck $deck) use ($preferredCategories, $preferredTags) {
            $score = 0;
            if (in_array($deck->category, $preferredCategories, true)) {
                $score += 5;
            }
            $deckTags = is_array($deck->tags) ? $deck->tags : [];
            $score += count(array_intersect($preferredTags, $deckTags)) * 3;
            $deck->relevance_score = $score;

            return $deck;
        })->sortByDesc('relevance_score')->take(12)->values();

        return response()->json([
            'recommended' => $ranked,
        ]);
    }

    /**
     * Public Deck Detail & Entry Preview (5 entries for Guests, full for Authenticated).
     */
    public function show(Request $request, Deck $deck)
    {
        abort_unless($deck->visibility === 'public' && ! $deck->is_quarantined, 404);

        $user = $request->user('sanctum');
        $isAuthenticated = $user !== null;

        $deck->load([
            'user:id,name,username,avatar_path',
            'entries' => function ($q) use ($isAuthenticated) {
                $q->orderBy('sort_order');
                if (! $isAuthenticated) {
                    $q->limit(5);
                }
            },
        ]);

        // Hide quiz answers on public preview so viewers don't spoil answers before studying
        $entries = $deck->entries->map(function ($entry) use ($deck) {
            $item = [
                'id' => $entry->id,
                'entry_type' => $entry->entry_type,
                'prompt' => $entry->prompt,
                'options' => $entry->options,
                'time_limit_seconds' => $entry->time_limit_seconds,
                'sort_order' => $entry->sort_order,
            ];
            if ($deck->mode === 'flashcard') {
                $item['back_content'] = $entry->back_content;
            }

            return $item;
        });

        $deck->setRelation('entries', $entries);

        $userVote = $isAuthenticated
            ? DeckVote::where('user_id', $user->id)->where('deck_id', $deck->id)->value('vote') ?? 0
            : 0;

        return response()->json([
            'deck' => $deck,
            'entries' => $entries,
            'is_truncated_preview' => ! $isAuthenticated && $deck->entries_count > 5,
            'user_vote' => $userVote,
        ]);
    }

    /**
     * Clone Public Deck into Personal Library (Tier 2+).
     */
    public function clone(Request $request, Deck $deck)
    {
        abort_unless($deck->visibility === 'public' && ! $deck->is_quarantined, 404);

        $user = $request->user();
        $cloned = $this->cloningService->cloneDeck($deck, $user);

        if ($deck->user_id !== $user->id) {
            $deck->user?->notify(new StudyPlaneNotification(
                title: 'Deck Saved to a Library',
                message: "@{$user->username} saved a copy of \"{$deck->title}\".",
                url: route('explore.show', $deck->id),
                deckId: $deck->id,
            ));
        }

        return response()->json([
            'message' => 'Deck saved to your personal library.',
            'deck' => $cloned,
        ], 201);
    }

    /**
     * Mutually Exclusive +1 / -1 Vote Toggle (Tier 2+).
     */
    public function vote(Request $request, Deck $deck)
    {
        abort_unless($deck->visibility === 'public' && ! $deck->is_quarantined, 404);

        $validated = $request->validate([
            'vote' => ['required', 'integer', Rule::in([-1, 1])],
        ]);

        $user = $request->user();
        $targetVote = (int) $validated['vote'];

        [$activeVote, $isNewUpvote] = DB::transaction(function () use ($user, $deck, $targetVote) {
            $existing = DeckVote::where('user_id', $user->id)
                ->where('deck_id', $deck->id)
                ->first();

            $newUpvote = false;

            if ($existing && $existing->vote === $targetVote) {
                $existing->delete();
                $resultVote = 0;
            } elseif ($existing) {
                $newUpvote = ($existing->vote !== 1 && $targetVote === 1);
                $existing->update(['vote' => $targetVote]);
                $resultVote = $targetVote;
            } else {
                DeckVote::create([
                    'user_id' => $user->id,
                    'deck_id' => $deck->id,
                    'vote' => $targetVote,
                ]);
                $resultVote = $targetVote;
                $newUpvote = ($targetVote === 1);
            }

            $deck->update([
                'likes_count' => DeckVote::where('deck_id', $deck->id)->where('vote', 1)->count(),
                'dislikes_count' => DeckVote::where('deck_id', $deck->id)->where('vote', -1)->count(),
            ]);

            return [$resultVote, $newUpvote];
        });

        if ($isNewUpvote && $deck->user_id !== $user->id) {
            $deck->user?->notify(new StudyPlaneNotification(
                title: 'New Upvote on Your Deck',
                message: "@{$user->username} upvoted \"{$deck->title}\".",
                url: route('explore.show', $deck->id),
                deckId: $deck->id,
            ));
        }

        $deck->refresh();

        return response()->json([
            'message' => 'Vote updated.',
            'user_vote' => $activeVote,
            'likes_count' => $deck->likes_count,
            'dislikes_count' => $deck->dislikes_count,
        ]);
    }

    /**
     * List Paginated Comments on a Public Deck (Tier 0+).
     */
    public function comments(Deck $deck)
    {
        abort_unless($deck->visibility === 'public' && ! $deck->is_quarantined, 404);

        $comments = $deck->comments()
            ->with(['user:id,name,username,avatar_path'])
            ->latest()
            ->paginate(20);

        return response()->json($comments);
    }

    /**
     * Post a Plain-Text Comment on a Public Deck (Tier 2+).
     */
    public function storeComment(Request $request, Deck $deck)
    {
        abort_unless($deck->visibility === 'public' && ! $deck->is_quarantined, 404);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $cleanBody = trim(strip_tags($validated['body']));
        if ($cleanBody === '') {
            throw ValidationException::withMessages([
                'body' => 'Comment text cannot be empty.',
            ]);
        }

        $user = $request->user();

        $comment = DeckComment::create([
            'user_id' => $user->id,
            'deck_id' => $deck->id,
            'body' => $cleanBody,
        ]);

        if ($deck->user_id !== $user->id) {
            $deck->user?->notify(new StudyPlaneNotification(
                title: 'New Comment on Your Deck',
                message: "@{$user->username} commented on \"{$deck->title}\": \"" . str($cleanBody)->limit(80) . "\"",
                url: route('explore.show', $deck->id),
                deckId: $deck->id,
            ));
        }

        return response()->json([
            'message' => 'Comment posted.',
            'comment' => $comment->load('user:id,name,username,avatar_path'),
        ], 201);
    }

    /**
     * Delete Comment (Allowed for Comment Author, Deck Owner, or Admin).
     */
    public function destroyComment(Request $request, DeckComment $comment)
    {
        $user = $request->user();
        $deck = $comment->deck;

        abort_unless(
            $comment->user_id === $user->id || ($deck && $deck->user_id === $user->id) || $user->isAdmin(),
            403
        );

        $comment->delete();

        return response()->json([
            'message' => 'Comment deleted.',
        ]);
    }

    /**
     * Submit a Duplicate-Guarded Moderation Report (Tier 2+).
     */
    public function report(Request $request)
    {
        $request->merge([
            'target_type' => $request->input('target_type', $request->input('reportable_type')),
            'target_id' => $request->input('target_id', $request->input('reportable_id')),
        ]);

        $validated = $request->validate([
            'target_type' => ['required', Rule::in(['deck', 'comment'])],
            'target_id' => ['required', 'integer'],
            'reason' => ['required', Rule::in(['spam', 'incorrect_info', 'offensive', 'copyright', 'other'])],
            'details' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        if ($validated['target_type'] === 'deck') {
            $target = Deck::where('id', $validated['target_id'])
                ->where('visibility', 'public')
                ->where('is_quarantined', false)
                ->firstOrFail();
            $morphType = Deck::class;
        } else {
            $target = DeckComment::findOrFail($validated['target_id']);
            $morphType = DeckComment::class;
        }

        $alreadyPending = Report::where('reporter_id', $user->id)
            ->where('reportable_type', $morphType)
            ->where('reportable_id', $target->id)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            throw ValidationException::withMessages([
                'target_id' => 'You already have an active pending report for this item.',
            ]);
        }

        $report = Report::create([
            'reporter_id' => $user->id,
            'reportable_type' => $morphType,
            'reportable_id' => $target->id,
            'reason' => $validated['reason'],
            'details' => isset($validated['details']) ? trim(strip_tags($validated['details'])) : null,
            'status' => 'pending',
        ]);

        User::where('role', 'admin')
            ->where('id', '!=', $user->id)
            ->get()
            ->each(function (User $admin) use ($user, $validated) {
                $admin->notify(new StudyPlaneNotification(
                    title: 'New Moderation Report',
                    message: "@{$user->username} reported a {$validated['target_type']} for {$validated['reason']}.",
                    url: '/admin',
                ));
            });

        return response()->json([
            'message' => 'Report submitted for administrative review.',
            'report' => $report,
        ], 201);
    }
}