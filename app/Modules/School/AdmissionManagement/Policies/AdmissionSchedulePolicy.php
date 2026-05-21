<?php

namespace App\Modules\School\AdmissionManagement\Policies;

use App\Models\User;
use App\Modules\School\AdmissionManagement\Models\AdmissionSchedule;
use App\Modules\School\AdmissionManagement\Permissions\AdmissionSchedulePermissions;

class AdmissionSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(AdmissionSchedulePermissions::VIEW_ADMISSION_SCHEDULES->value);
    }

    public function view(User $user, AdmissionSchedule $schedule): bool
    {
        return $user->hasPermissionTo(AdmissionSchedulePermissions::VIEW_ADMISSION_SCHEDULES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(AdmissionSchedulePermissions::CREATE_ADMISSION_SCHEDULES->value);
    }

    public function update(User $user, AdmissionSchedule $schedule): bool
    {
        return $user->hasPermissionTo(AdmissionSchedulePermissions::EDIT_ADMISSION_SCHEDULES->value);
    }

    public function delete(User $user, AdmissionSchedule $schedule): bool
    {
        return $user->hasPermissionTo(AdmissionSchedulePermissions::DELETE_ADMISSION_SCHEDULES->value);
    }
}
