<?php

namespace App\Services;

use App\Models\ActivitySession;
use App\Models\User;
use Illuminate\Support\Str;

class ActivitySessionService
{
    public function createSession(User $user): string
    {
        // Generate a cryptographically secure random session token.
        $plainToken = Str::random(64);

        // Store only the SHA-256 hash in the database.
        ActivitySession::create([
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'token_hash' => hash('sha256', $plainToken),
            'audience' => 'futura-edtech',
            'expires_at' => now()->addMinutes(30),
        ]);

        // Return the original token once to the Vercel backend.
        return $plainToken;
    }
}
