<?php

namespace ElgiborSolution\Vira\Tickets;

use RuntimeException;

/**
 * Signs the short-lived HS256 ticket the browser presents to vira-proxy (proxy driver).
 * Format is a compact JWT {alg:HS256} verified by @elgiborsolution/vira-proxy with the SAME secret.
 * Claims: { sub, tenant, model, max_seconds, iat, exp }.
 */
final class TicketSigner
{
    public function __construct(private string $secret)
    {
        if ($secret === '') {
            throw new RuntimeException('vira.proxy.secret is not configured.');
        }
    }

    /**
     * @param  array{sub:int|string, tenant:mixed, model:string, max_seconds:int, iat:int, exp:int}  $claims
     */
    public function sign(array $claims): string
    {
        $header = $this->b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $payload = $this->b64(json_encode($claims, JSON_THROW_ON_ERROR));
        $sig = $this->b64(hash_hmac('sha256', "$header.$payload", $this->secret, true));

        return "$header.$payload.$sig";
    }

    private function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
