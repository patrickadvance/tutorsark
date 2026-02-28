<?php

namespace App\Modules\School\ClassManagement\Actions;

use App\Modules\School\ClassManagement\Models\SchoolClass;

class CreateSchoolClass
{
    public function handle(array $data): SchoolClass
    {
        return SchoolClass::create($data);
    }
}
