<?php

namespace App\Features;

use App\Models\School;

class FormManagement
{
    /**
     * The stored name of the feature.
     */
    public string $name = 'form-management';

    /**
     * Resolve the feature's initial value.
     *
     * Form management is enabled for all schools by default.
     * Disable per-school programmatically:
     *   Feature::for($school)->deactivate(FormManagement::class);
     */
    public function resolve(School|null $school): bool
    {
        return true;
    }
}
