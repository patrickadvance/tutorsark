<?php

namespace App\Modules\School\StaffManagement\Actions;

use App\Modules\School\StaffManagement\Models\Department;

class UpdateDepartment
{
    public function handle(Department $department, array $data): Department
    {
        $department->update($data);

        return $department->fresh();
    }
}
