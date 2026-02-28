<?php

namespace App\Modules\School\ClassManagement\Actions;

use App\Modules\School\ClassManagement\Models\SchoolClass;

class UpdateSchoolClass
{
    public function handle(SchoolClass $schoolClass, array $data): SchoolClass
    {
        $schoolClass->update($data);

        return $schoolClass->fresh();
    }
}
