<?php

namespace App\Features;

use App\Models\School;

class SubjectManagement
{
    /**
     * The stored name of the feature.
     */
    public string $name = 'subject-management';

    /**
     * Resolve the feature's initial value.
     *
     * Subject management is enabled for all schools by default.
     */
    public function resolve(School|null $school): bool
    {
        return true;
    }
}
