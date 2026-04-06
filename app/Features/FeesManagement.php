<?php

namespace App\Features;

use App\Models\School;

class FeesManagement
{
    public string $name = 'fees-management';

    public function resolve(School|null $school): bool
    {
        return true;
    }
}
