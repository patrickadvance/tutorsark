<?php

namespace App\Features;

use App\Models\School;

class SessionManagement
{
    /**
     * The stored name of the feature.
     */
    public string $name = 'session-management';

    /**
     * Resolve the feature's initial value.
     *
     * Session management is enabled for all schools by default.
     * Disable per-school programmatically:
     *   Feature::for($school)->deactivate(SessionManagement::class);
     */
    public function resolve(School|null $school): bool
    {
        return true;
    }
}
