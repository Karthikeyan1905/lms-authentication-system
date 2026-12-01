<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Services\ActivitySsoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivitySsoController extends Controller
{
    public function createTicket(
        Request $request,
        ActivitySsoService $ssoService
    ): JsonResponse {
        // Get the authenticated student from Sanctum.
        $user = $request->user();

        // Generate a short-lived, single-use SSO ticket.
        $ticket = $ssoService->createTicket($user);

        return response()->json([
            'success' => true,
            'message' => 'Activity access ticket generated.',
            'ticket' => $ticket,
            'expires_in' => 60,
        ]);
    }
}
