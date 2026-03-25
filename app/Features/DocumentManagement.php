<?php

namespace App\Features;

use App\Models\School;

class DocumentManagement
{
    public string $name = 'document-management';

    public function resolve(School|null $school): bool
    {
        return true;
    }
}
