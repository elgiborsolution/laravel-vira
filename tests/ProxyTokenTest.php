<?php

namespace ElgiborSolution\Vira\Tests;

use Illuminate\Support\Facades\Http;

class ProxyTokenTest extends TestCase
{
    /** Decode + HS256-verify a ticket exactly as vira-proxy does. */
    private function verify(string $jwt, string $secret): array
    {
        [$h, $p, $sig] = explode('.', $jwt);
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "$h.$p", $secret, true)), '+/', '-_'), '=');
        $this->assertTrue(hash_equals($expected, $sig), 'ticket signature must verify with the shared secret');

        return json_decode(base64_decode(strtr($p, '-_', '+/')), true);
    }

    public function test_proxy_driver_mints_a_verifiable_ticket_without_calling_google(): void
    {
        // driver defaults to 'proxy'
        Http::fake(); // fail the test if any outbound call is attempted

        $res = $this->actingAs($this->userWith(['Vira.Sessions.Create'], 'tenant-7'), 'api')
            ->postJson('ai/vira/token')
            ->assertOk()
            ->assertJson([
                'wsBaseUrl' => 'wss://vira.example.test/vira',
                'model' => 'gemini-live-1',
            ])
            ->assertJsonStructure(['token', 'expiresAt', 'wsBaseUrl', 'model', 'voice'])
            ->json();

        Http::assertNothingSent();

        $claims = $this->verify($res['token'], 'test-proxy-secret-shared-with-sidecar');
        $this->assertSame(1, $claims['sub']);
        $this->assertSame('tenant-7', $claims['tenant']);
        $this->assertSame('gemini-live-1', $claims['model']);
        $this->assertGreaterThan(time(), $claims['exp']);
        $this->assertGreaterThan(0, $claims['max_seconds']);
    }

    public function test_proxy_ticket_requires_authentication(): void
    {
        $this->postJson('ai/vira/token')->assertStatus(401);
    }

    public function test_a_tampered_proxy_ticket_fails_verification(): void
    {
        $res = $this->actingAs($this->userWith(['Vira.Sessions.Create']), 'api')
            ->postJson('ai/vira/token')->assertOk()->json();

        [$h, $p, $sig] = explode('.', $res['token']);
        $forgedPayload = rtrim(strtr(base64_encode(json_encode(['sub' => 999, 'exp' => time() + 999])), '+/', '-_'), '=');
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "$h.$forgedPayload", 'test-proxy-secret-shared-with-sidecar', true)), '+/', '-_'), '=');

        $this->assertFalse(hash_equals($expected, $sig), 'a tampered payload must not match the original signature');
    }
}
