<?php

namespace ElgiborSolution\Vira\Http\Controllers;

use ElgiborSolution\Vira\Gemini\EphemeralTokenClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

/**
 * POST /ai/vira/token — mint a Gemini ephemeral auth token for the Live WebSocket.
 * Gated by the group's auth middleware + permission vira.permissions.sessions.create.
 */
final class TokenController
{
    public function __invoke(Request $request, EphemeralTokenClient $client): JsonResponse
    {
        Gate::authorize((string) config('vira.permissions.sessions.create'));

        if (config('vira.driver') !== 'ephemeral') {
            // proxy driver seam: the server would relay the WebSocket itself. Not built in 1.0.
            return response()->json([
                'message' => "Vira driver '".config('vira.driver')."' is not implemented; set VIRA_DRIVER=ephemeral.",
            ], 501);
        }

        $cap = (int) config('vira.session_caps.per_hour', 20);
        $limiterKey = 'vira-token:'.$request->user()->getAuthIdentifier();
        if (RateLimiter::tooManyAttempts($limiterKey, $cap)) {
            return response()->json([
                'message' => 'Session limit reached. Try again later.',
                'retryAfter' => RateLimiter::availableIn($limiterKey),
            ], 429);
        }
        RateLimiter::hit($limiterKey, 3600);

        $minted = $client->mint();

        return response()->json([
            'token' => $minted['token'],
            'expiresAt' => $minted['expiresAt'],
            'model' => config('vira.model'),
            'wsBaseUrl' => config('vira.ws_base_url'),
            'voice' => config('vira.voice'),
        ]);
    }
}
