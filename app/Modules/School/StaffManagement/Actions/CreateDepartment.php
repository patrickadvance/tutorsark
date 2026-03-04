<?php

namespace App\Modules\School\StaffManagement\Actions;

use App\Modules\School\StaffManagement\Models\Department;

class CreateDepartment
{
    public function handle(array $data): Department
    {
        return Department::create($data);
    }
}
