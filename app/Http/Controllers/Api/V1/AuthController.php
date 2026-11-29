<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'username' => ['required', 'string', 'min:3', 'max:24', 'regex:/^[a-z0-9_]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()],
            'timezone' => ['nullable', 'timezone:all'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'username' => strtolower($validated['username']),
                'email' => strtolower($validated['email']),
                'password' => Hash::make($validated['password']),
                'role' => 'student',
                'theme_preference' => 'light',
                'timezone' => $validated['timezone'] ?? 'UTC',
            ]);

            $user->marks()->createMany([
                ['name' => 'Red Mark', 'color' => '#EF4444', 'sort_order' => 1],
                ['name' => 'Yellow Mark', 'color' => '#F59E0B', 'sort_order' => 2],
                ['name' => 'Green Mark', 'color' => '#10B981', 'sort_order' => 3],
            ]);

            return $user;
        });

        $user->sendEmailVerificationNotification();
        $token = $user->createToken('postman')->plainTextToken;

        return response()->json([
            'message' => 'Registered successfully. Verification email queued.',
            'token' => $token,
            'user' => $user->load('marks'),
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'string'], // Accepts email or username
            'password' => ['required', 'string'],
        ]);

        $loginField = filter_var($validated['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($loginField, strtolower($validated['email']))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        if ($user->isBanned()) {
            return response()->json([
                'message' => 'Account suspended.',
                'ban_reason' => $user->ban_reason,
                'banned_until' => $user->banned_until,
                'is_permanently_banned' => $user->is_permanently_banned,
            ], 403);
        }

        $token = $user->createToken('postman')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->load('marks'),
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => $user->load(['marks', 'folders']),
            'tier' => $user->isAdmin() ? 3 : ($user->hasVerifiedEmail() ? 2 : 1),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}