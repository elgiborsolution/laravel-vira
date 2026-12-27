<?php

namespace ElgiborSolution\Vira\Http\Controllers;

use ElgiborSolution\Vira\Tools\ToolRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * POST /ai/vira/tool — run a server-side data tool. Body: { tool: string, args: object }.
 * Gated by the group's auth middleware + permission vira.permissions.tools.run.
 *
 * The tool name must be in the allow-list registry; args are validated against the tool's rules().
 * The tool then runs its own fixed, tenant-scoped query — the request never carries SQL, table,
 * column or tenant id.
 */
final class ToolController
{
    public function __invoke(Request $request, ToolRegistry $registry): JsonResponse
    {
        Gate::authorize((string) config('vira.permissions.tools.run'));

        $request->validate([
            'tool' => ['required', 'string'],
            'args' => ['sometimes', 'array'],
        ]);

        $tool = $registry->get((string) $request->input('tool'));
        if ($tool === null) {
            return response()->json(['message' => 'Unknown tool.'], 422);
        }

        $validator = validator((array) $request->input('args', []), $tool->rules());
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid tool arguments.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $tool->handle($validator->validated(), $request->user());

        return response()->json(['tool' => $tool->name(), 'result' => $result]);
    }
}
