<?php

namespace App\Features;

use App\Models\School;

class TimetableManagement
{
    public string $name = 'timetable-management';

    public function resolve(School|null $school): bool
    {
        return true;
    }
}
