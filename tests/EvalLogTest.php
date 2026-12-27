<?php

namespace ElgiborSolution\Vira\Tests;

use ElgiborSolution\Vira\Models\ViraEvalLog;

class EvalLogTest extends TestCase
{
    public function test_requires_authentication(): void
    {
        $this->postJson('ai/vira/eval', ['session_id' => 's1'])->assertStatus(401);
    }

    public function test_writes_a_flagged_row_scoped_to_the_user_and_tenant(): void
    {
        $this->actingAs($this->userWith([], 't1'), 'api')
            ->postJson('ai/vira/eval', [
                'session_id' => 'sess-42',
                'tool' => 'top_customers',
                'args' => ['limit' => 5],
                'result' => ['rows' => 2],
                'flagged' => true,
            ])
            ->assertStatus(201)
            ->assertJson(['flagged' => true]);

        $log = ViraEvalLog::sole();
        $this->assertSame('1', (string) $log->user_id);
        $this->assertSame('t1', $log->tenant);
        $this->assertSame('sess-42', $log->session_id);
        $this->assertTrue($log->flagged);
        $this->assertSame(['limit' => 5], $log->args);
    }

    public function test_does_not_persist_the_server_api_key(): void
    {
        $this->actingAs($this->userWith([], 't1'), 'api')
            ->postJson('ai/vira/eval', [
                'tool' => 'top_customers',
                'result' => ['answer' => 'the top customer is Alpha'],
            ])
            ->assertStatus(201);

        $row = (string) json_encode(ViraEvalLog::sole()->toArray());
        $this->assertStringNotContainsString(config('vira.gemini.api_key'), $row);
    }

    public function test_caps_an_oversized_result_payload(): void
    {
        $huge = str_repeat('x', 50000);

        $this->actingAs($this->userWith([], 't1'), 'api')
            ->postJson('ai/vira/eval', ['result' => ['blob' => $huge]])
            ->assertStatus(201);

        $result = ViraEvalLog::sole()->result;
        $this->assertTrue($result['_truncated'] ?? false);
        $this->assertLessThan(strlen($huge), strlen((string) json_encode($result)));
    }
}
