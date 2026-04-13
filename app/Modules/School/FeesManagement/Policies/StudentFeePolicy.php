<?php

namespace App\Modules\School\FeesManagement\Policies;

use App\Modules\School\FeesManagement\Permissions\StudentFeePermissions;
use App\Models\User;
use App\Modules\School\FeesManagement\Models\StudentFee;

class StudentFeePolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo(StudentFeePermissions::VIEW_STUDENT_FEES->value); }
    public function view(User $user, StudentFee $studentFee): bool { return $user->hasPermissionTo(StudentFeePermissions::VIEW_STUDENT_FEES->value); }
    public function create(User $user): bool { return $user->hasPermissionTo(StudentFeePermissions::CREATE_STUDENT_FEES->value); }
    public function update(User $user, StudentFee $studentFee): bool { return $user->hasPermissionTo(StudentFeePermissions::EDIT_STUDENT_FEES->value); }
    public function delete(User $user, StudentFee $studentFee): bool { return false; }
    public function restore(User $user, StudentFee $studentFee): bool { return false; }
    public function forceDelete(User $user, StudentFee $studentFee): bool { return false; }
}
