<?php

namespace App\Modules\School\StaffManagement\Actions;

use App\Modules\School\StaffManagement\Models\StaffProfile;

class UpdateStaffProfile
{
    public function handle(StaffProfile $staffProfile, array $data, ?array $departmentIds = null): StaffProfile
    {
        $staffProfile->update($data);

        if ($departmentIds !== null) {
            $staffProfile->user->departments()->syncWithoutDetaching($departmentIds);
        }

        return $staffProfile;
    }
}
