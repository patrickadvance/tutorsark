<?php

namespace App\Features;

use App\Models\School;

class AuthorizationManagement
{
    /**
     * The stored name of the feature.
     */
    public string $name = 'authorization-management';

    /**
     * Resolve the feature's initial value.
     *
     * Authorization management is enabled for all schools by default.
     * Disable per-school programmatically:
     *   Feature::for($school)->deactivate(AuthorizationManagement::class);
     */
    public function resolve(School|null $school): bool
    {
        return true;
    }
}
