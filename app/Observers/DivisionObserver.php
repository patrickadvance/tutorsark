<?php

namespace App\Observers;

use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\StaffManagement\Models\RoleAssignment;

class DivisionObserver
{
    public function deleted(Division $division): void
    {
        RoleAssignment::where('context_type', 'division')
            ->where('context_id', $division->id)
            ->where('is_active', true)
            ->update(['is_active' => false, 'end_at' => now()]);
    }
}
