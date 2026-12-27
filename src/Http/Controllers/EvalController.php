<?php

namespace ElgiborSolution\Vira\Http\Controllers;

use ElgiborSolution\Vira\Models\ViraEvalLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /ai/vira/eval — "Lapor Bug/Data": flag a bad answer for later review.
 * Gated by middleware: auth (no extra permission — any signed-in user may report).
 *
 * user_id and tenant are taken from the server; args/result come from the client and are capped
 * in size so a runaway transcript can't bloat the row. Never store server secrets here.
 */
final class EvalController
{
    private const MAX_JSON_CHARS = 20000;

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => ['sometimes', 'nullable', 'string', 'max:191'],
            'tool' => ['sometimes', 'nullable', 'string', 'max:191'],
            'args' => ['sometimes', 'nullable', 'array'],
            'result' => ['sometimes', 'nullable', 'array'],
            'flagged' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        $log = ViraEvalLog::create([
            'user_id' => $user->getAuthIdentifier(),
            'tenant' => $this->tenant($user),
            'session_id' => $data['session_id'] ?? null,
            'tool' => $data['tool'] ?? null,
            'args' => $this->cap($data['args'] ?? null),
            'result' => $this->cap($data['result'] ?? null),
            'flagged' => (bool) ($data['flagged'] ?? true),
        ]);

        return response()->json(['id' => $log->getKey(), 'flagged' => $log->flagged], 201);
    }

    private function tenant(mixed $user): ?string
    {
        $tenant = data_get($user, (string) config('vira.tenant_attribute', 'tenant_id'));

        return is_scalar($tenant) ? (string) $tenant : null;
    }

    /**
     * @param  array<mixed>|null  $value
     * @return array<mixed>|null
     */
    private function cap(?array $value): ?array
    {
        if ($value === null) {
            return null;
        }

        $json = (string) json_encode($value);
        if (strlen($json) <= self::MAX_JSON_CHARS) {
            return $value;
        }

        return ['_truncated' => true, 'preview' => substr($json, 0, self::MAX_JSON_CHARS)];
    }
}
