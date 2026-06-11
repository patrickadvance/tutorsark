<?php

namespace App\Modules\School\StaffManagement\Actions;

use App\Modules\School\StaffManagement\Models\StaffProfile;

class CreateStaffProfile
{
    public function handle(array $data, ?int $departmentId = null): StaffProfile
    {
        if ($departmentId) {
            $data['primary_department_id'] = $departmentId;
        }

        $staffProfile = StaffProfile::create($data);

        if ($departmentId) {
            $staffProfile->user->departments()->syncWithoutDetaching([$departmentId]);
        }

        return $staffProfile;
    }
}
