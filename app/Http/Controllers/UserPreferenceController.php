<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserPreferenceController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'theme_preference' => ['sometimes', Rule::in(['light', 'dark', 'sepia'])],
            'timezone' => ['sometimes', 'timezone:all'],
            'email_reminders_enabled' => ['sometimes', 'boolean'],
            'reminder_hour' => ['sometimes', 'integer', 'min:0', 'max:23'],
        ]);

        $request->user()->update($validated);

        return back();
    }
}