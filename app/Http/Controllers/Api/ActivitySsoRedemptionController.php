<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivitySsoTicket;
use App\Services\ActivitySessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivitySsoRedemptionController extends Controller
{
    public function redeem(
        Request $request,
        ActivitySessionService $activitySessionService
    ): JsonResponse {

        // 1. Authenticate the Vercel backend using the shared secret.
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

        // 2. Validate the one-time ticket.
        $validated = $request->validate([
            'ticket' => ['required', 'string', 'size:64'],
        ]);

        // 3. Hash the submitted ticket before looking it up.
        $codeHash = hash('sha256', $validated['ticket']);

        // 4. Redeem the ticket and create a session atomically.
        $redemption = DB::transaction(function () use (
            $codeHash,
            $activitySessionService
        ) {

            $ticket = ActivitySsoTicket::where('code_hash', $codeHash)
                ->where('audience', 'futura-edtech')
                ->whereNull('redeemed_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$ticket) {
                return null;
            }

            // Load the associated student and school.
            $ticket->load(['user', 'tenant']);

            $user = $ticket->user;
            $tenant = $ticket->tenant;

            // Recheck current account and school status.
            if (
                !$user ||
                $user->role !== 'student' ||
                $user->status !== 'active' ||
                $user->tenant_id !== $ticket->tenant_id ||
                !$tenant ||
                $tenant->status !== 'active'
            ) {
                return null;
            }

            // Mark the ticket as used.
            $ticket->redeemed_at = now();
            $ticket->save();

            // Create a persistent activity session.
            $sessionToken = $activitySessionService->createSession($user);

            return [
                'student' => $user,
                'session_token' => $sessionToken,
            ];
        });

        // 5. Reject invalid, expired, or already-used tickets.
        if (!$redemption) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid, expired, or already-used ticket.',
            ], 401);
        }

        // 6. Return the identity and session token to the Vercel backend.
        return response()->json([
            'success' => true,

            'student' => [
                'id' => $redemption['student']->id,
                'name' => $redemption['student']->name,
                'email' => $redemption['student']->email,
                'role' => $redemption['student']->role,
                'tenant_id' => $redemption['student']->tenant_id,
            ],

            'session' => [
                'token' => $redemption['session_token'],
                'token_type' => 'Bearer',
                'expires_in_seconds' => 1800,
            ],
        ]);
    }
}
