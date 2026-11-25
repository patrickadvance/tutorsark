<?php

namespace App\Observers;

use App\Enums\SchoolRole;
use App\Modules\School\StaffManagement\Models\StaffProfile;

class StaffProfileObserver
{
    public function created(StaffProfile $staffProfile): void
    {
        $context = $staffProfile->primaryDepartment ?? tenant();
        $staffProfile->user->assignContextRole(SchoolRole::STAFF->value, $context);
    }
}
