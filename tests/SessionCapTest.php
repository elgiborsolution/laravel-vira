<?php

namespace ElgiborSolution\Vira\Tests;

use Illuminate\Support\Facades\Http;

class SessionCapTest extends TestCase
{
    public function test_denies_minting_past_the_per_hour_cap(): void
    {
        config(['vira.session_caps.per_hour' => 2]);
        Http::fake(['*/auth_tokens' => Http::response(['name' => 'auth_tokens/X'], 200)]);

        $user = $this->userWith(['Vira.Sessions.Create']);

        $this->actingAs($user, 'api')->postJson('ai/vira/token')->assertOk();
        $this->actingAs($user, 'api')->postJson('ai/vira/token')->assertOk();

        $this->actingAs($user, 'api')->postJson('ai/vira/token')
            ->assertStatus(429)
            ->assertJsonStructure(['message', 'retryAfter']);
    }
}
