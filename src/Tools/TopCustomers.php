<?php

namespace ElgiborSolution\Vira\Tools;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Example tool: the N customers with the highest sales for the caller's tenant.
 *
 * It proves the Tier-B pattern: the table and columns are fixed constants (never from input),
 * the tenant comes from the authenticated user (never from the model/browser), and the only
 * thing the caller controls is a bounded, integer `limit`. The query uses bindings only.
 *
 * It reads a host-provided `vira_demo_customers` table (id, name, total_sales, tenant_id). Replace
 * it with your own tool against your real schema; keep the same shape (fixed identifiers, server tenant).
 */
final class TopCustomers implements ViraTool
{
    /** Allow-list identifier: fixed table name, never built from request data. */
    private const TABLE = 'vira_demo_customers';

    private const MAX_LIMIT = 50;

    public function name(): string
    {
        return 'top_customers';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'limit' => [
                    'type' => 'integer',
                    'description' => 'How many customers to return (1-'.self::MAX_LIMIT.', default 10).',
                ],
            ],
        ];
    }

    public function rules(): array
    {
        return [
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_LIMIT],
        ];
    }

    public function handle(array $args, Authenticatable $user): mixed
    {
        $limit = (int) ($args['limit'] ?? 10);
        $tenant = data_get($user, (string) config('vira.tenant_attribute', 'tenant_id'));

        return DB::table(self::TABLE)
            ->when($tenant !== null, fn ($q) => $q->where('tenant_id', $tenant))
            ->orderByDesc('total_sales')
            ->limit($limit)
            ->get(['id', 'name', 'total_sales'])
            ->all();
    }
}
