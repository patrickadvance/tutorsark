<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Reusable scope for "hybrid tenant" models — those that carry both a
 * platform-managed system catalog (is_system = true, school_id = null) and
 * school-specific records (is_system = false, school_id = <tenant>).
 *
 * When tenancy is initialised, only the system catalog rows and the current
 * school's own rows are visible. Outside a tenant context (e.g. central
 * seeders) all rows are visible.
 *
 * Usage: add #[ScopedBy(HybridTenantScope::class)] to the model class.
 */
class HybridTenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (tenancy()->initialized) {
            $builder->where(function (Builder $q) {
                $q->where('is_system', true)
                  ->orWhere('school_id', tenant('id'));
            });
        }
    }
}
