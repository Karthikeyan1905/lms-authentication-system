<?php

namespace App\Services;

use App\Models\ActivityLaunch;
use App\Models\ActivitySession;
use Illuminate\Support\Str;
use RuntimeException;

class ActivityLaunchService
{
    /**
     * Create a one-time launch authorization
     * for an existing activity session.
     */
    public function createLaunch(string $sessionToken): array
    {
        // 1. Hash the original session token.
        $sessionHash = hash('sha256', $sessionToken);

        // 2. Find the existing active activity session.
        $session = ActivitySession::with(['user', 'tenant'])
            ->where('token_hash', $sessionHash)
            ->where('audience', 'futura-edtech')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$session) {
            throw new RuntimeException(
                'Activity session is invalid or expired.'
            );
        }

        // 3. Recheck student and school status.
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
            throw new RuntimeException(
                'Student or school access is no longer active.'
            );
        }

        // 4. Generate a cryptographically secure launch token.
        $plainToken = bin2hex(random_bytes(32));

        // 5. Give the launch token a short lifetime.
        $launchExpiresAt = now()->addMinute();

        // 6. Store only its SHA-256 hash.
        ActivityLaunch::create([
            'activity_session_id' => $session->id,
            'launch_token_hash' => hash('sha256', $plainToken),
            'launch_expires_at' => $launchExpiresAt,
            'expires_at' => $session->expires_at,
        ]);

        // 7. Return the original token once.
        return [
            'launch_token' => $plainToken,
            'expires_at' => $launchExpiresAt,
            'expires_in_seconds' => 60,
        ];
    }
}
