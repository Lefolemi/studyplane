<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use Illuminate\Http\Request;

class FolderController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:60'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $maxOrder = $request->user()->folders()->max('sort_order') ?? 0;

        $request->user()->folders()->create([
            'name' => strip_tags($validated['name']),
            'color' => $validated['color'] ?? '#4F46E5',
            'sort_order' => $maxOrder + 1,
        ]);

        return back()->with('success', 'Folder created.');
    }

    public function update(Request $request, Folder $folder)
    {
        abort_unless($folder->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:60'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $folder->update([
            'name' => strip_tags($validated['name']),
            'color' => $validated['color'] ?? $folder->color,
        ]);

        return back()->with('success', 'Folder updated.');
    }

    public function destroy(Request $request, Folder $folder)
    {
        abort_unless($folder->user_id === $request->user()->id, 403);

        // Foreign key ON DELETE SET NULL automatically moves decks to Unfiled
        $folder->delete();

        return back()->with('success', 'Folder deleted; decks moved to Unfiled.');
    }
}