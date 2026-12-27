<?php

namespace ElgiborSolution\Vira\Tools;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * A server-side data tool Vira may call. The model/browser supplies only the tool name
 * and validated args; the tool itself owns the SQL, the table/column identifiers and the
 * tenant scope. Never build a query, table or column name from $args.
 */
interface ViraTool
{
    /** Stable tool name the model calls (snake_case). Must be unique in the registry. */
    public function name(): string;

    /**
     * Gemini function-declaration parameter schema (JSON-schema subset) for this tool.
     *
     * @return array<string, mixed>
     */
    public function schema(): array;

    /**
     * Laravel validation rules for the incoming args. Keys are arg names.
     *
     * @return array<string, mixed>
     */
    public function rules(): array;

    /**
     * Run the fixed, parameterised, tenant-scoped query and return a JSON-serialisable result.
     *
     * @param  array<string, mixed>  $args  already validated against rules()
     * @return mixed
     */
    public function handle(array $args, Authenticatable $user): mixed;
}
