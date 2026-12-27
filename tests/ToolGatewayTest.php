<?php

namespace ElgiborSolution\Vira\Tests;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ToolGatewayTest extends TestCase
{
    // Runs during the migration phase (before RefreshDatabase's transaction), so the host-provided
    // demo table the example tool reads exists for every test in this class.
    protected function defineDatabaseMigrations(): void
    {
        Schema::create('vira_demo_customers', function ($table) {
            $table->id();
            $table->string('name');
            $table->integer('total_sales');
            $table->string('tenant_id')->nullable();
        });

        DB::table('vira_demo_customers')->insert([
            ['name' => 'Alpha', 'total_sales' => 300, 'tenant_id' => 't1'],
            ['name' => 'Bravo', 'total_sales' => 100, 'tenant_id' => 't1'],
            ['name' => 'OtherTenant', 'total_sales' => 999, 'tenant_id' => 't2'],
        ]);
    }

    public function test_requires_the_tools_run_permission(): void
    {
        $this->actingAs($this->userWith([]), 'api')
            ->postJson('ai/vira/tool', ['tool' => 'top_customers'])
            ->assertStatus(403);
    }

    public function test_rejects_an_unregistered_tool(): void
    {
        $this->actingAs($this->userWith(['Vira.Tools.Run']), 'api')
            ->postJson('ai/vira/tool', ['tool' => 'drop_everything'])
            ->assertStatus(422)
            ->assertJson(['message' => 'Unknown tool.']);
    }

    public function test_rejects_arguments_that_fail_the_tools_rules(): void
    {
        $this->actingAs($this->userWith(['Vira.Tools.Run']), 'api')
            ->postJson('ai/vira/tool', ['tool' => 'top_customers', 'args' => ['limit' => 999]])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Invalid tool arguments.');
    }

    public function test_runs_the_tool_scoped_to_the_users_tenant(): void
    {
        $this->actingAs($this->userWith(['Vira.Tools.Run'], 't1'), 'api')
            ->postJson('ai/vira/tool', ['tool' => 'top_customers', 'args' => ['limit' => 5]])
            ->assertOk()
            ->assertJsonPath('tool', 'top_customers')
            ->assertJsonCount(2, 'result')
            ->assertJsonPath('result.0.name', 'Alpha'); // highest sales for t1; t2 never leaks
    }

    public function test_tenant_filter_uses_a_bound_parameter_not_inlined_sql(): void
    {
        DB::enableQueryLog();

        $this->actingAs($this->userWith(['Vira.Tools.Run'], 't1'), 'api')
            ->postJson('ai/vira/tool', ['tool' => 'top_customers', 'args' => ['limit' => 5]])
            ->assertOk();

        $select = collect(DB::getQueryLog())
            ->first(fn ($q) => str_contains($q['query'], 'vira_demo_customers'));

        $this->assertNotNull($select);
        $this->assertStringContainsString('"tenant_id" = ?', $select['query']); // identifier fixed, value bound
        $this->assertContains('t1', $select['bindings']);
    }
}
