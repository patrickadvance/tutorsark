<?php

namespace App\Features;

use App\Models\School;

class ClassManagement
{
    /**
     * The stored name of the feature.
     */
    public string $name = 'class-management';

    /**
     * Resolve the feature's initial value.
     *
     * Class management is enabled for all schools by default.
     * Disable per-school programmatically:
     *   Feature::for($school)->deactivate(ClassManagement::class);
     */
    public function resolve(School|null $school): bool
    {
        return true;
    }
}
