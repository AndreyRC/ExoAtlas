<?php

namespace App\Models;

use App\Enums\ImportRunStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One NASA import, manual or scheduled.
 *
 * @see docs/database.md (Synchronization)
 */
#[Fillable([
    'source',
    'status',
    'started_at',
    'finished_at',
    'rows_read',
    'systems',
    'stars',
    'planets',
    'planets_created',
    'stale_planets',
    'skipped_count',
    'skipped_rows',
    'error',
])]
class ImportRun extends Model
{
    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'status' => ImportRunStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'rows_read' => 'integer',
            'systems' => 'integer',
            'stars' => 'integer',
            'planets' => 'integer',
            'planets_created' => 'integer',
            'stale_planets' => 'integer',
            'skipped_count' => 'integer',
            'skipped_rows' => 'array',
        ];
    }
}
