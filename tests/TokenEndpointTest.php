<?php

namespace ElgiborSolution\Vira\Tests;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TokenEndpointTest extends TestCase
{
    private function fakeGoogleOk(): void
    {
        Http::fake([
            '*/auth_tokens' => Http::response(['name' => 'auth_tokens/ABC123'], 200),
        ]);
    }

    public function test_requires_authentication(): void
    {
        $this->fakeGoogleOk();

        $this->postJson('ai/vira/token')->assertStatus(401);
    }

    public function test_requires_the_sessions_create_permission(): void
    {
        $this->fakeGoogleOk();

        $this->actingAs($this->userWith([]), 'api')
            ->postJson('ai/vira/token')
            ->assertStatus(403);
    }

    public function test_mints_a_token_and_returns_the_session_shape(): void
    {
        config(['vira.driver' => 'ephemeral']);
        $this->fakeGoogleOk();

        $this->actingAs($this->userWith(['Vira.Sessions.Create']), 'api')
            ->postJson('ai/vira/token')
            ->assertOk()
            ->assertJson([
                'token' => 'auth_tokens/ABC123',
                'model' => config('vira.model'),
                'wsBaseUrl' => config('vira.ws_base_url'),
                'voice' => config('vira.voice'),
            ])
            ->assertJsonStructure(['token', 'expiresAt', 'model', 'wsBaseUrl', 'voice']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/auth_tokens')
                && $request->hasHeader('x-goog-api-key', 'SECRET-TEST-KEY-should-never-leak')
                && $request['uses'] === 1
                && isset($request['expireTime'], $request['newSessionExpireTime'])
                && isset($request['bidiGenerateContentSetup']['model']) // accepted field, not liveConnectConstraints
                && ! str_contains($request->url(), 'SECRET-TEST-KEY'); // key never in the URL
        });
    }

    public function test_does_not_retry_on_failure_and_never_logs_the_key(): void
    {
        config(['vira.driver' => 'ephemeral']);
        Log::spy();
        Http::fake(['*/auth_tokens' => Http::response(['error' => 'boom'], 500)]);

        $this->actingAs($this->userWith(['Vira.Sessions.Create']), 'api')
            ->postJson('ai/vira/token')
            ->assertStatus(500);

        // non-idempotent mint: exactly one outbound attempt, no retry.
        Http::assertSentCount(1);

        // the server key must never reach the logs, even on error.
        Log::shouldNotHaveReceived('error', [\Mockery::pattern('/SECRET-TEST-KEY/')]);
        Log::shouldNotHaveReceived('warning', [\Mockery::pattern('/SECRET-TEST-KEY/')]);
    }
}
