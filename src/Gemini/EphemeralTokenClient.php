<?php

namespace ElgiborSolution\Vira\Gemini;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Mints a short-lived Gemini ephemeral auth token from the server-held API key.
 *
 * POST {auth_token_url} with the key in the `x-goog-api-key` header (never in the URL, never logged),
 * a single-use constraint and a short expiry. Google returns the token in the `name` field
 * (e.g. "auth_tokens/xyz"); that whole value is what the client passes to the Live WebSocket.
 *
 * Outbound HTTP has a timeout and is NOT retried (minting a token is not idempotent — a retry could
 * mint a second billable token). A non-2xx response throws; the key never appears in the exception.
 */
final class EphemeralTokenClient
{
    /**
     * @return array{token: string, expiresAt: string}
     */
    public function mint(): array
    {
        $key = (string) config('vira.gemini.api_key');
        if ($key === '') {
            throw new RuntimeException('vira.gemini.api_key is not configured.');
        }

        $ttl = min(
            (int) config('vira.token_ttl', 1800),
            (int) config('vira.session_caps.max_seconds', 1800),
        );
        $expireTime = Carbon::now()->addSeconds(max(1, $ttl));
        $startWindow = Carbon::now()->addSeconds(max(1, (int) config('vira.session_caps.new_session_window_seconds', 120)));

        $response = Http::withHeaders(['x-goog-api-key' => $key])
            ->timeout((int) config('vira.gemini.timeout', 10))
            ->asJson()
            ->post((string) config('vira.gemini.auth_token_url'), [
                'uses' => 1, // single session (reconnects to that session still allowed)
                'expireTime' => $this->rfc3339($expireTime),
                'newSessionExpireTime' => $this->rfc3339($startWindow),
                // Google rejects `liveConnectConstraints`; the accepted field is `bidiGenerateContentSetup`
                // (verified live, 2026-12-27). Pins the token to one model.
                'bidiGenerateContentSetup' => [
                    'model' => 'models/'.config('vira.model'),
                ],
            ]);

        if (! $response->successful()) {
            // Google's error body can echo request fields; log only the status, never the key or body.
            throw new RuntimeException('Gemini ephemeral-token request failed with status '.$response->status().'.');
        }

        $name = $response->json('name');
        if (! is_string($name) || $name === '') {
            throw new RuntimeException('Gemini ephemeral-token response had no token name.');
        }

        return [
            'token' => $name,
            'expiresAt' => $this->rfc3339($expireTime),
        ];
    }

    private function rfc3339(Carbon $time): string
    {
        return $time->utc()->format('Y-m-d\TH:i:s\Z');
    }
}
