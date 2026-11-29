<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Deck;
use App\Models\DeckComment;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    /**
     * Pending Moderation Report Queue (FR-ADMIN-01).
     */
    public function reports(Request $request)
    {
        $status = $request->input('status', 'pending');

        $reports = Report::where('status', $status)
            ->with([
                'reporter:id,name,username',
                'reportable',
            ])
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json($reports);
    }

    /**
     * Resolve or Dismiss a Report (FR-ADMIN-01).
     */
    public function resolveReport(Request $request, Report $report)
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['dismiss', 'quarantine_deck', 'delete_deck', 'delete_comment'])],
        ]);

        $admin = $request->user();

        DB::transaction(function () use ($validated, $report, $admin) {
            $action = $validated['action'];

            if ($action === 'dismiss') {
                $report->update([
                    'status' => 'dismissed',
                    'resolved_by' => $admin->id,
                ]);
            } else {
                if ($action === 'quarantine_deck' && $report->reportable instanceof Deck) {
                    $report->reportable->update(['is_quarantined' => true]);
                } elseif ($action === 'delete_deck' && $report->reportable instanceof Deck) {
                    $report->reportable->update(['is_quarantined' => true]);
                    $report->reportable->delete();
                } elseif ($action === 'delete_comment' && $report->reportable instanceof DeckComment) {
                    $report->reportable->delete();
                }

                // Resolve all pending reports targeting this same entity
                Report::where('reportable_type', $report->reportable_type)
                    ->where('reportable_id', $report->reportable_id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'resolved',
                        'resolved_by' => $admin->id,
                    ]);
            }

            AuditLog::create([
                'admin_id' => $admin->id,
                'action' => "report.{$action}",
                'target_type' => $report->reportable_type,
                'target_id' => $report->reportable_id,
                'metadata' => ['report_id' => $report->id],
            ]);
        });

        return response()->json([
            'message' => 'Report action executed and logged.',
        ]);
    }

    /**
     * User Directory Search & Filter (FR-ADMIN-02).
     */
    public function users(Request $request)
    {
        $query = User::query();

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term) {
                $q->where('id', $term)
                  ->orWhere('username', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%")
                  ->orWhere('name', 'like', "%{$term}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        return response()->json($query->orderByDesc('created_at')->paginate(20));
    }

    /**
     * Edit User Profile, Role, or Verification State (FR-ADMIN-02).
     */
    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:80'],
            'username' => ['sometimes', 'string', 'min:3', 'max:24', 'regex:/^[a-z0-9_]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'role' => ['sometimes', Rule::in(['student', 'admin'])],
            'is_verified' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('is_verified', $validated)) {
            $user->email_verified_at = $validated['is_verified'] ? ($user->email_verified_at ?? now()) : null;
            unset($validated['is_verified']);
        }

        $user->fill($validated);
        $user->save();

        AuditLog::create([
            'admin_id' => $request->user()->id,
            'action' => 'user.update',
            'target_type' => User::class,
            'target_id' => $user->id,
            'metadata' => $request->only(['name', 'username', 'role', 'is_verified']),
        ]);

        return response()->json([
            'message' => 'User account updated.',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Issue Temporary or Permanent Ban & Revoke All Tokens (FR-ADMIN-03).
     */
    public function banUser(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot ban your own administrator account.');

        $validated = $request->validate([
            'type' => ['required', Rule::in(['temporary', 'permanent'])],
            'banned_until' => ['required_if:type,temporary', 'nullable', 'date', 'after:now'],
            'ban_reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        DB::transaction(function () use ($validated, $user, $request) {
            $user->update([
                'is_permanently_banned' => $validated['type'] === 'permanent',
                'banned_until' => $validated['type'] === 'temporary' ? $validated['banned_until'] : null,
                'ban_reason' => $validated['ban_reason'],
            ]);

            // Immediately revoke all active Sanctum API tokens across all devices
            $user->tokens()->delete();

            AuditLog::create([
                'admin_id' => $request->user()->id,
                'action' => 'user.ban',
                'target_type' => User::class,
                'target_id' => $user->id,
                'metadata' => [
                    'type' => $validated['type'],
                    'banned_until' => $validated['banned_until'] ?? null,
                    'ban_reason' => $validated['ban_reason'],
                ],
            ]);
        });

        return response()->json([
            'message' => 'User banned and all active sessions revoked.',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Lift Ban from a User Account (FR-ADMIN-03).
     */
    public function unbanUser(Request $request, User $user)
    {
        $user->update([
            'is_permanently_banned' => false,
            'banned_until' => null,
            'ban_reason' => null,
        ]);

        AuditLog::create([
            'admin_id' => $request->user()->id,
            'action' => 'user.unban',
            'target_type' => User::class,
            'target_id' => $user->id,
            'metadata' => null,
        ]);

        return response()->json([
            'message' => 'User ban lifted.',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Inspect Administrative Audit Logs (FR-ADMIN-01 / RBAC Tier 3).
     */
    public function auditLogs()
    {
        $logs = AuditLog::with('admin:id,name,username')
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json($logs);
    }
}