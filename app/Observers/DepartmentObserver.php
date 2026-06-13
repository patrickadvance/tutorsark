<?php

namespace App\Observers;

use App\Modules\School\StaffManagement\Models\Department;
use App\Modules\School\StaffManagement\Models\RoleAssignment;

class DepartmentObserver
{
    public function deleted(Department $department): void
    {
        RoleAssignment::where('context_type', 'department')
            ->where('context_id', $department->id)
            ->where('is_active', true)
            ->update(['is_active' => false, 'end_at' => now()]);
    }
}
