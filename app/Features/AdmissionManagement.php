<?php

namespace App\Features;

use App\Models\School;

class AdmissionManagement
{
    public string $name = 'admission-management';

    public function resolve(School|null $school): bool
    {
        return true;
    }
}
