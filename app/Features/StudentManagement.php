<?php

namespace App\Features;

use App\Models\School;

class StudentManagement
{
    public string $name = 'student-management';

    public function resolve(School|null $school): bool
    {
        return true;
    }
}
