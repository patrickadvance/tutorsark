<?php

namespace App\Modules\School\ResultManagement\Policies;

use App\Modules\School\ResultManagement\Permissions\ScorePermissions;
use App\Models\User;
use App\Modules\School\ResultManagement\Models\Score;

class ScorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(ScorePermissions::VIEW_SCORES->value);
    }

    public function view(User $user, Score $score): bool
    {
        return $user->hasPermissionTo(ScorePermissions::VIEW_SCORES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(ScorePermissions::CREATE_SCORES->value);
    }

    public function update(User $user, Score $score): bool
    {
        return $user->hasPermissionTo(ScorePermissions::EDIT_SCORES->value);
    }

    public function delete(User $user, Score $score): bool
    {
        return $user->hasPermissionTo(ScorePermissions::DELETE_SCORES->value);
    }
}
