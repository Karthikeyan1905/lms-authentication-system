<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ActivityLaunchService;
use Illuminate\Http\Request;
use RuntimeException;

class ActivityLaunchController extends Controller
{
    public function create(
        Request $request,
        ActivityLaunchService $launchService
    ) {
        // 1. Verify the Vercel-to-Laravel shared secret.
        $providedSecret = $request->header('X-Activity-SSO-Secret');
        $configuredSecret = config('services.activity_sso.secret');

        if (
            !is_string($providedSecret) ||
            !is_string($configuredSecret) ||
            $configuredSecret === '' ||
            !hash_equals($configuredSecret, $providedSecret)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized request.',
            ], 401);
        }

        // 2. Validate the existing activity session token.
        $validated = $request->validate([
            'session_token' => ['required', 'string', 'size:64'],
        ]);

        try {
            // 3. Create a short-lived launch authorization.
            $launch = $launchService->createLaunch(
                $validated['session_token']
            );

            return response()->json([
                'success' => true,
                'launch_token' => $launch['launch_token'],
                'expires_in_seconds' => $launch['expires_in_seconds'],
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 401);
        }
    }
}
