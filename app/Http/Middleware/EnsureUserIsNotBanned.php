<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isBanned()) {
            $reason = $user->ban_reason ?? 'Violation of community guidelines.';
            $until = $user->is_permanently_banned
                ? 'permanently'
                : 'until ' . $user->banned_until->toDayDateTimeString();

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => "Your account is suspended {$until}. Reason: {$reason}",
                    'ban_reason' => $reason,
                    'banned_until' => $user->banned_until,
                    'is_permanently_banned' => $user->is_permanently_banned,
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => "Your account is suspended {$until}. Reason: {$reason}",
            ]);
        }

        return $next($request);
    }
}