<?php

namespace App\Features;

use App\Models\School;

class UserManagement
{
    /**
     * The stored name of the feature.
     */
    public string $name = 'user-management';

    /**
     * Resolve the feature's initial value.
     *
     * User management is enabled for all schools by default.
     * Disable per-school programmatically:
     *   Feature::for($school)->deactivate(UserManagement::class);
     */
    public function resolve(School|null $school): bool
    {
        return true;
    }
}
