<?php

namespace App\Features;

use App\Models\School;

class ResultManagement
{
    public string $name = 'result-management';

    public function resolve(School|null $school): bool
    {
        return true;
    }
}
