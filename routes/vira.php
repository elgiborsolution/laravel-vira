<?php

use ElgiborSolution\Vira\Http\Controllers\EvalController;
use ElgiborSolution\Vira\Http\Controllers\TokenController;
use ElgiborSolution\Vira\Http\Controllers\ToolController;
use Illuminate\Support\Facades\Route;

// Wrapped by ViraServiceProvider in a group with config('vira.prefix') + config('vira.middleware').
// Permission guards live in the controllers (Gate::authorize), resolved from config at request time
// so a renamed permission takes effect without rebuilding the route's middleware string.
Route::post('token', TokenController::class);
Route::post('tool', ToolController::class);
Route::post('eval', EvalController::class);
