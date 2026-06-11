<?php

namespace App\Observers;

use App\Modules\School\StaffManagement\Models\Appointment;
use App\Modules\School\StaffManagement\Models\Department;

class DepartmentObserver
{
    public function deleted(Department $department): void
    {
        Appointment::where('context_type', 'department')
            ->where('context_id', $department->id)
            ->where('is_active', true)
            ->update(['is_active' => false, 'end_at' => now()]);
    }
}
