<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * One read of the shared STAG reference cache.
 */
class CacheLookup extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $fillable = ['dataset', 'outcome'];

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays((int) config('telemetry.retention_days')));
    }
}
