<?php

namespace ElgiborSolution\Vira\Tests;

use ElgiborSolution\Vira\Tests\Fixtures\User;
use ElgiborSolution\Vira\ViraServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Defined after the app is fully booted so the abilities live on the request's Gate instance
        // (gates defined earlier are dropped when the first HTTP test request re-bootstraps the app).
        // Stands in for laravel-authentication: resolves Vira.* from the acting user's permissions list.
        foreach (['Vira.Sessions.Create', 'Vira.Tools.Run'] as $ability) {
            Gate::define($ability, fn (User $user) => in_array($ability, $user->permissions, true));
        }
    }

    protected function getPackageProviders($app): array
    {
        return [ViraServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // auth:api backed by the session guard over the in-memory test user (no users table needed).
        // Default guard = api so the `can:` / Gate::authorize check resolves the same acting user.
        $app['config']->set('auth.defaults.guard', 'api');
        $app['config']->set('auth.guards.api', ['driver' => 'session', 'provider' => 'users']);
        $app['config']->set('auth.providers.users.model', User::class);

        $app['config']->set('vira.gemini.api_key', 'SECRET-TEST-KEY-should-never-leak');
        $app['config']->set('vira.proxy.secret', 'test-proxy-secret-shared-with-sidecar');
        $app['config']->set('vira.proxy.ws_url', 'wss://vira.example.test/vira');
    }

    /** @param  array<int, string>  $permissions */
    protected function userWith(array $permissions = [], ?string $tenant = null): User
    {
        return tap(new User, function (User $user) use ($permissions, $tenant) {
            $user->forceFill(['id' => 1, 'tenant_id' => $tenant]);
            $user->permissions = $permissions;
        });
    }
}
