<?php

namespace App\Features;

use App\Models\School;

class StaffManagement
{
    /**
     * The stored name of the feature.
     */
    public string $name = 'staff-management';

    /**
     * Resolve the feature's initial value.
     *
     * Staff management is enabled for all schools by default.
     * Disable per-school programmatically:
     *   Feature::for($school)->deactivate(StaffManagement::class);
     */
    public function resolve(School|null $school): bool
    {
        return true;
    }
}
