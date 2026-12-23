<?php

namespace App\Models\Concerns;

use App\Models\Scopes\SaccoScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Scopes the model to the current SACCO (see SaccoScope).
 *
 * Use allSaccos() for the rare queries that must look across every SACCO,
 * such as generating numbers that are unique in the whole database.
 */
trait BelongsToSacco
{
    public static function bootBelongsToSacco(): void
    {
        static::addGlobalScope(new SaccoScope());
    }

    public static function allSaccos(): Builder
    {
        return static::withoutGlobalScope(SaccoScope::class);
    }
}
