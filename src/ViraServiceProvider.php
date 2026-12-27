<?php

namespace ElgiborSolution\Vira;

use ElgiborSolution\Vira\Tools\ToolRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ViraServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/vira.php', 'vira');

        $this->app->singleton(ToolRegistry::class, fn ($app) => new ToolRegistry($app));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if (! $this->app->routesAreCached()) {
            Route::group([
                'prefix' => config('vira.prefix'),
                'middleware' => config('vira.middleware'),
            ], function () {
                $this->loadRoutesFrom(__DIR__.'/../routes/vira.php');
            });
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/vira.php' => config_path('vira.php')], 'vira-config');
            $this->publishes([__DIR__.'/../database/migrations' => database_path('migrations')], 'vira-migrations');
        }
    }
}
