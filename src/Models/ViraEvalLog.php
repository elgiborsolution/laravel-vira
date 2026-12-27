<?php

namespace ElgiborSolution\Vira\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A flagged Vira interaction ("Lapor Bug/Data") for offline eval. Append-only; created_at only.
 *
 * @property int $id
 * @property int|string|null $user_id
 * @property string|null $tenant
 * @property string|null $session_id
 * @property string|null $tool
 * @property array<mixed>|null $args
 * @property array<mixed>|null $result
 * @property bool $flagged
 */
final class ViraEvalLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'vira_eval_logs';

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'args' => 'array',
            'result' => 'array',
            'flagged' => 'boolean',
        ];
    }
}
