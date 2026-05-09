<?php

namespace App\Concerns;

use App\Models\School;

/**
 * Pennant feature trait for school-module subscription gating.
 *
 * Include this trait in any feature class whose `$name` matches a module slug.
 * The `before()` hook runs in-memory on every check, bypassing the stored value,
 * so access always reflects the school's current subscription — no cache clearing needed.
 *
 * Usage:
 *   class ClassManagement
 *   {
 *       use ChecksModuleSubscription;
 *       public string $name = 'class-management';
 *   }
 */
trait ChecksModuleSubscription
{
    /**
     * Always-in-memory gate: runs before the Pennant store is consulted.
     *
     * Returns null for non-school scopes, letting resolve() act as the fallback.
     * Returns false when the school has no valid subscription or the plan
     * does not include this module.
     * Returns true when the school's active plan includes the module.
     */
    public function before(School|null $school): ?bool
    {
        if (! $school instanceof School) {
            return null;
        }

        return $school->subscribedToModule($this->name);
    }

    /**
     * Safe fallback for non-school scopes (e.g. null scope).
     * before() always short-circuits for School instances, so this
     * is only reached for non-School or null scopes.
     */
    public function resolve(School|null $school): bool
    {
        return false;
    }
}
