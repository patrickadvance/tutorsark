<?php

namespace App\Features;

use App\Models\School;

class AttendanceManagement
{
    /**
     * The stored name of the feature.
     */
    public string $name = 'attendance-management';

    /**
     * Resolve the feature's initial value.
     *
     * Attendance management is enabled for all schools by default.
     */
    public function resolve(School|null $school): bool
    {
        return true;
    }
}
