<?php

namespace ElgiborSolution\Vira\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * In-memory test user: never persisted. `permissions` (array) and `tenant_id` are Eloquent
 * attributes set per test; the test Gates read $user->permissions.
 */
class User extends Authenticatable
{
    protected $guarded = [];

    public $timestamps = false;

    /** Declared property (not an Eloquent attribute) so the test Gates read it directly. */
    public array $permissions = [];
}
