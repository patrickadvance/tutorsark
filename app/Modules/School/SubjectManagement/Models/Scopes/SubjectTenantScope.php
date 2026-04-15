<?php

namespace App\Modules\School\SubjectManagement\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SubjectTenantScope implements Scope
{
    /**
     * In a tenant context, show both the global system catalog and the
     * school's own custom subjects. Outside tenant context (e.g. seeding),
     * all subjects are visible.
     */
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
