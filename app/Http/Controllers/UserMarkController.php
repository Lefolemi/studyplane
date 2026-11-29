<?php

namespace App\Http\Controllers;

use App\Models\DeckEntry;
use App\Models\EntryMarkAssignment;
use App\Models\UserMark;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserMarkController extends Controller
{
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->marks()->count() >= 15) {
            return back()->withErrors(['name' => 'You can create a maximum of 15 custom marks.']);
        }

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'min:1', 'max:30',
                Rule::unique('user_marks')->where('user_id', $user->id),
            ],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $maxOrder = $user->marks()->max('sort_order') ?? 0;

        $user->marks()->create([
            'name' => strip_tags($validated['name']),
            'color' => strtoupper($validated['color']),
            'sort_order' => $maxOrder + 1,
        ]);

        return back()->with('success', 'Mark created.');
    }

    public function update(Request $request, UserMark $mark)
    {
        abort_unless($mark->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'min:1', 'max:30',
                Rule::unique('user_marks')->where('user_id', $request->user()->id)->ignore($mark->id),
            ],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $mark->update([
            'name' => strip_tags($validated['name']),
            'color' => strtoupper($validated['color']),
        ]);

        return back()->with('success', 'Mark updated.');
    }

    public function destroy(Request $request, UserMark $mark)
    {
        abort_unless($mark->user_id === $request->user()->id, 403);

        $mark->delete();

        return back()->with('success', 'Mark deleted.');
    }

    public function toggleEntryMark(Request $request, DeckEntry $entry)
    {
        $user = $request->user();

        $validated = $request->validate([
            'user_mark_id' => ['required', 'integer'],
        ]);

        $mark = UserMark::where('id', $validated['user_mark_id'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        // Ensure entry belongs to an owned deck or a non-quarantined public deck
        $deck = $entry->deck;
        abort_unless(
            $deck && ($deck->user_id === $user->id || ($deck->visibility === 'public' && ! $deck->is_quarantined)),
            403
        );

        $existing = EntryMarkAssignment::where('user_id', $user->id)
            ->where('user_mark_id', $mark->id)
            ->where('deck_entry_id', $entry->id)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            EntryMarkAssignment::create([
                'user_id' => $user->id,
                'user_mark_id' => $mark->id,
                'deck_entry_id' => $entry->id,
                'created_at' => now(),
            ]);
        }

        return back();
    }
}