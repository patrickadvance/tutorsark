<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SchoolScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Only apply the scope if we're in a tenant context
        if (tenancy()->initialized) {
            // Get the current tenant ID
            $currentSchool = tenant('id');

            // If there's a current school, filter the query by the school's ID
            if ($currentSchool) {
                $builder->whereHas('schools', function (Builder $query) use ($currentSchool) {
                    $query->where('schools.id', $currentSchool);
                });
            }
        }
    }

    /**
     * Extend the query builder with the needed functions.
     */
    public function extend(Builder $builder): void
    {
        // Add a macro to the builder to allow skipping the school scope
        $builder->macro('withoutSchoolScope', function (Builder $builder) {
            return $builder->withoutGlobalScope(SchoolScope::class);
        });
    }
}
