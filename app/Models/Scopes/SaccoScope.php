<?php

namespace App\Models\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Restricts every query on a tenant model to the current SACCO.
 *
 * - A SACCO is resolved for the request: only its rows are returned.
 * - The request is "denied" (authenticated user without SACCO who is not
 *   a super admin): no rows are returned.
 * - No tenant context at all (console, queue, guest, super admin without a
 *   selected SACCO): no filter is applied.
 *
 * Only reads the container (TenantContext), never Auth, so it is safe to
 * use while the authenticated user is still being resolved.
 */
class SaccoScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (TenantContext::isDenied()) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $saccoId = TenantContext::id();

        if ($saccoId !== null) {
            $builder->where($model->qualifyColumn('sacco_id'), $saccoId);
        }
    }
}
