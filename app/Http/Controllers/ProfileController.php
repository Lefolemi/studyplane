<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Mail\EmailChangeConfirmationMail;
use App\Mail\SecurityAlertMail;
use App\Models\EmailChangeRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        $pendingEmailChange = EmailChangeRequest::where('user_id', $user->id)
            ->where('expires_at', '>', now())
            ->first(['new_email', 'expires_at']);

        $nextUsernameChangeAt = ($user->username_changed_at && $user->username_changed_at->gt(now()->subDays(14)))
            ? $user->username_changed_at->copy()->addDays(14)->toDateTimeString()
            : null;

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'pendingEmailChange' => $pendingEmailChange,
            'nextUsernameChangeAt' => $nextUsernameChangeAt,
        ]);
    }

    /**
     * Update general profile information (name).
     * Sensitive email and username mutations use dedicated confirmed endpoints (FR-AUTH-05).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $request->user()->fill([
            'name' => $validated['name'],
        ])->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Upload or replace the user's profile picture.
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $request->file('avatar')->store('avatars', 'public');

        $user->forceFill([
            'avatar_path' => $path,
        ])->save();

        return Redirect::route('profile.edit')->with('status', 'avatar-updated');
    }

    /**
     * Remove the user's profile picture and revert to initials.
     */
    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->forceFill([
            'avatar_path' => null,
        ])->save();

        return Redirect::route('profile.edit')->with('status', 'avatar-removed');
    }

    /**
     * Step 1 of 2-step email change: store 60-minute hashed token,
     * send confirmation link to new_email, and send security alert to current email.
     */
    public function requestEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
        ]);

        $normalizedNewEmail = strtolower(trim($validated['new_email']));
        $plainToken = Str::random(64);

        EmailChangeRequest::where('user_id', $user->id)->delete();

        EmailChangeRequest::create([
            'user_id' => $user->id,
            'new_email' => $normalizedNewEmail,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes(60),
            'created_at' => now(),
        ]);

        $confirmUrl = route('profile.email.confirm', ['token' => $plainToken]);

        Mail::to($normalizedNewEmail)->queue(new EmailChangeConfirmationMail($user, $confirmUrl));
        Mail::to($user->email)->queue(new SecurityAlertMail(
            $user,
            'Email Change Requested',
            "A request was made to change your StudyPlane email address to {$normalizedNewEmail}. Your current email remains active until the new inbox confirms within 60 minutes."
        ));

        return Redirect::route('profile.edit')->with('status', 'email-change-sent');
    }

    /**
     * Step 2 of 2-step email change: verify token from new inbox and commit email update.
     */
    public function confirmEmailChange(string $token): RedirectResponse
    {
        $record = EmailChangeRequest::where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->first();

        if (! $record) {
            return Redirect::route('login')->withErrors([
                'email' => 'This email confirmation link is invalid or has expired.',
            ]);
        }

        $user = $record->user;

        if (! $user) {
            $record->delete();
            return Redirect::route('login')->withErrors([
                'email' => 'The associated account no longer exists.',
            ]);
        }

        if (User::where('email', $record->new_email)->where('id', '!=', $user->id)->exists()) {
            $record->delete();
            return Redirect::route('profile.edit')->withErrors([
                'new_email' => 'That email address is already registered to another account.',
            ]);
        }

        $oldEmail = $user->email;

        $user->forceFill([
            'email' => $record->new_email,
            'email_verified_at' => now(),
        ])->save();

        $record->delete();

        Mail::to($oldEmail)->queue(new SecurityAlertMail(
            $user,
            'Email Address Changed',
            "Your StudyPlane account email address has been changed to {$user->email}."
        ));

        return Redirect::route('profile.edit')->with('status', 'email-changed');
    }

    /**
     * Update username with current_password confirmation, 14-day cooldown, and email notice.
     */
    public function updateUsername(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->username_changed_at && $user->username_changed_at->gt(now()->subDays(14))) {
            $nextAvailable = $user->username_changed_at->copy()->addDays(14)->toDateString();
            throw ValidationException::withMessages([
                'username' => "You can only change your username once every 14 days (next eligible: {$nextAvailable}).",
            ]);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:24',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
        ]);

        $oldUsername = $user->username;
        $newUsername = strtolower(trim($validated['username']));

        $user->forceFill([
            'username' => $newUsername,
            'username_changed_at' => now(),
        ])->save();

        Mail::to($user->email)->queue(new SecurityAlertMail(
            $user,
            'Username Updated',
            "Your StudyPlane username was changed from @{$oldUsername} to @{$newUsername}."
        ));

        return Redirect::route('profile.edit')->with('status', 'username-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}