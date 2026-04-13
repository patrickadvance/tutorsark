<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class PlatformPermissionScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * In tenant context: exclude platform-only permissions (is_platform = true).
     * In central context: no filter — all permissions are visible.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (tenancy()->initialized) {
            $builder->where('is_platform', false);
        }
    }
}
