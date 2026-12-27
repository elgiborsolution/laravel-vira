<?php

namespace ElgiborSolution\Vira\Http\Controllers;

use ElgiborSolution\Vira\Gemini\EphemeralTokenClient;
use ElgiborSolution\Vira\Tickets\TicketSigner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

/**
 * POST /ai/vira/token — issue a session credential for the Live WebSocket.
 *
 * driver=proxy (default here): mint a short-lived HS256 ticket the browser presents to vira-proxy,
 *   which relays to Gemini from the whitelisted box (the key stays server-side; works with an
 *   IP-restricted key). wsBaseUrl points at the proxy.
 * driver=ephemeral: mint a Gemini ephemeral auth token (requires the key NOT be IP-locked).
 *
 * Gated by the group's auth middleware + permission vira.permissions.sessions.create.
 */
final class TokenController
{
    public function __invoke(Request $request, EphemeralTokenClient $client): JsonResponse
    {
        Gate::authorize((string) config('vira.permissions.sessions.create'));

        $cap = (int) config('vira.session_caps.per_hour', 20);
        $limiterKey = 'vira-token:'.$request->user()->getAuthIdentifier();
        if (RateLimiter::tooManyAttempts($limiterKey, $cap)) {
            return response()->json([
                'message' => 'Session limit reached. Try again later.',
                'retryAfter' => RateLimiter::availableIn($limiterKey),
            ], 429);
        }
        RateLimiter::hit($limiterKey, 3600);

        $driver = (string) config('vira.driver', 'proxy');

        $session = match ($driver) {
            'proxy' => $this->proxyTicket($request),
            'ephemeral' => $this->ephemeral($client),
            default => null,
        };

        if ($session === null) {
            return response()->json(['message' => "Unknown Vira driver '{$driver}'."], 500);
        }

        return response()->json($session + [
            'model' => config('vira.model'),
            'voice' => config('vira.voice'),
        ]);
    }

    /** @return array{token:string, expiresAt:string, wsBaseUrl:string} */
    private function proxyTicket(Request $request): array
    {
        $maxSeconds = min(
            (int) config('vira.token_ttl', 1800),
            (int) config('vira.session_caps.max_seconds', 1800),
        );
        $connectWindow = (int) config('vira.session_caps.new_session_window_seconds', 120);
        $now = Carbon::now();
        $user = $request->user();

        $ticket = (new TicketSigner((string) config('vira.proxy.secret')))->sign([
            'sub' => $user->getAuthIdentifier(),
            'tenant' => data_get($user, (string) config('vira.tenant_attribute')),
            'model' => (string) config('vira.model'),
            'max_seconds' => max(1, $maxSeconds),
            'iat' => $now->timestamp,
            'exp' => $now->copy()->addSeconds(max(1, $connectWindow))->timestamp,
        ]);

        return [
            'token' => $ticket,
            'expiresAt' => $now->copy()->addSeconds(max(1, $connectWindow))->utc()->format('Y-m-d\TH:i:s\Z'),
            'wsBaseUrl' => (string) config('vira.proxy.ws_url'),
        ];
    }

    /** @return array{token:string, expiresAt:string, wsBaseUrl:string} */
    private function ephemeral(EphemeralTokenClient $client): array
    {
        $minted = $client->mint();

        return [
            'token' => $minted['token'],
            'expiresAt' => $minted['expiresAt'],
            'wsBaseUrl' => (string) config('vira.ws_base_url'),
        ];
    }
}
