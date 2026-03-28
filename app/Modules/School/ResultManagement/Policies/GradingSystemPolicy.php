<?php

namespace App\Modules\School\ResultManagement\Policies;

use App\Models\User;
use App\Modules\School\ResultManagement\Models\GradingSystem;

class GradingSystemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('grading-systems.view');
    }

    public function view(User $user, GradingSystem $gradingSystem): bool
    {
        return $user->hasPermissionTo('grading-systems.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('grading-systems.create');
    }

    public function update(User $user, GradingSystem $gradingSystem): bool
    {
        return $user->hasPermissionTo('grading-systems.edit');
    }

    public function delete(User $user, GradingSystem $gradingSystem): bool
    {
        return $user->hasPermissionTo('grading-systems.delete');
    }

    public function restore(User $user, GradingSystem $gradingSystem): bool
    {
        return $user->hasPermissionTo('grading-systems.create');
    }

    public function forceDelete(User $user, GradingSystem $gradingSystem): bool
    {
        return false;
    }
}
