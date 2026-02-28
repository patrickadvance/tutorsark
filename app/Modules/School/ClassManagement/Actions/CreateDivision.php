<?php

namespace App\Modules\School\ClassManagement\Actions;

use App\Modules\School\ClassManagement\Models\Division;

class CreateDivision
{
    public function handle(array $data): Division
    {
        return Division::create($data);
    }
}
