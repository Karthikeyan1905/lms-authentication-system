<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivitySession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivitySsoSessionController extends Controller
{
    /**
     * Validate an existing activity session.
     */
    public function validateSession(Request $request): JsonResponse
    {
        // 1. Authenticate the Vercel backend.
        $expectedSecret = config('services.activity_sso.secret');
        $providedSecret = $request->header('X-Activity-SSO-Secret');

        if (
            !is_string($expectedSecret) ||
            $expectedSecret === '' ||
            !is_string($providedSecret) ||
            !hash_equals($expectedSecret, $providedSecret)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized request.',
            ], 401);
        }

        // 2. Validate the session token.
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64'],
        ]);

        // 3. Hash the token before searching.
        $tokenHash = hash('sha256', $validated['token']);

        // 4. Find a valid session.
        $session = ActivitySession::with(['user', 'tenant'])
            ->where('token_hash', $tokenHash)
            ->where('audience', 'futura-edtech')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid, expired, or revoked session.',
            ], 401);
        }

        // 5. Recheck student and school status.
        $student = $session->user;
        $tenant = $session->tenant;

        if (
            !$student ||
            $student->role !== 'student' ||
            $student->status !== 'active' ||
            $student->tenant_id !== $session->tenant_id ||
            !$tenant ||
            $tenant->status !== 'active'
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Student or school access is no longer active.',
            ], 403);
        }

        // 6. Update last activity time.
        $session->last_seen_at = now();
        $session->save();

        // 7. Return verified student information.
        return response()->json([
            'success' => true,
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'role' => $student->role,
                'tenant_id' => $student->tenant_id,
            ],
            'expires_at' => $session->expires_at,
        ]);
    }

    /**
     * Revoke an existing activity session.
     */
    public function revokeSession(Request $request): JsonResponse
    {
        // 1. Authenticate the Vercel backend.
        $expectedSecret = config('services.activity_sso.secret');
        $providedSecret = $request->header('X-Activity-SSO-Secret');

        if (
            !is_string($expectedSecret) ||
            $expectedSecret === '' ||
            !is_string($providedSecret) ||
            !hash_equals($expectedSecret, $providedSecret)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized request.',
            ], 401);
        }

        // 2. Validate the session token.
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64'],
        ]);

        // 3. Hash the token.
        $tokenHash = hash('sha256', $validated['token']);

        // 4. Find the session.
        $session = ActivitySession::where('token_hash', $tokenHash)
            ->where('audience', 'futura-edtech')
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Activity session not found.',
            ], 404);
        }

        // 5. Revoke the session if not already revoked.
        if (!$session->revoked_at) {
            $session->revoked_at = now();
            $session->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Activity session revoked successfully.',
        ]);
    }
}
