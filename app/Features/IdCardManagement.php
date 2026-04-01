<?php

namespace App\Features;

use App\Models\School;

class IdCardManagement
{
    public string $name = 'id-card-management';

    public function resolve(School|null $school): bool
    {
        return true;
    }
}
