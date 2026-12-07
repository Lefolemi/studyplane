<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'avatar_path' => $user->avatar_path,
                    'avatar_url' => $user->avatar_url,
                    'role' => $user->role,
                    'is_verified' => $user->hasVerifiedEmail(),
                    'tier' => $user->isAdmin() ? 3 : ($user->hasVerifiedEmail() ? 2 : 1),
                    'theme_preference' => $user->theme_preference,
                    'timezone' => $user->timezone,
                    'current_streak' => $user->current_streak,
                    'longest_streak' => $user->longest_streak,
                    'marks' => $user->marks()->get(['id', 'name', 'color', 'sort_order']),
                    'unread_notifications_count' => $user->unreadNotifications()->count(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}