<?php

namespace App\Services;

use App\Models\ActivitySsoTicket;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ActivitySsoService
{
    public function createTicket(User $user): string
    {
        // Only active students with a school can access activities.
        if (
            $user->role !== 'student' ||
            $user->status !== 'active' ||
            !$user->tenant_id
        ) {
            throw ValidationException::withMessages([
                'access' => 'You are not authorized to access learning activities.',
            ]);
        }

        // Confirm that the student's school is active.
        $tenant = $user->tenant;

        if (!$tenant || $tenant->status !== 'active') {
            throw ValidationException::withMessages([
                'access' => 'Your school account is not active.',
            ]);
        }

        // Generate a cryptographically secure random ticket.
        $plainCode = Str::random(64);

        // Store only the SHA-256 hash, never the original code.
        ActivitySsoTicket::create([
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'code_hash' => hash('sha256', $plainCode),
            'audience' => 'futura-edtech',
            'expires_at' => now()->addSeconds(60),
        ]);

        // Return the original code once to the caller.
        return $plainCode;
    }
}
