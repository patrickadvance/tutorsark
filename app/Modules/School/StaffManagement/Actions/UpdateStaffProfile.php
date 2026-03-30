<?php

namespace App\Modules\School\StaffManagement\Actions;

use App\Modules\School\StaffManagement\Models\StaffProfile;

class UpdateStaffProfile
{
    public function handle(StaffProfile $staffProfile, array $data, ?array $departmentIds = null): StaffProfile
    {
        // If primary department is changing, ensure they are a member of it
        if (isset($data['primary_department_id']) && $data['primary_department_id']) {
            $staffProfile->user->departments()->syncWithoutDetaching([$data['primary_department_id']]);
        }

        $staffProfile->update($data);

        if ($departmentIds !== null) {
            $staffProfile->user->departments()->syncWithoutDetaching($departmentIds);
        }

        return $staffProfile;
    }
}
