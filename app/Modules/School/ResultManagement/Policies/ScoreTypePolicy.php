<?php

namespace App\Modules\School\ResultManagement\Policies;

use App\Modules\School\ResultManagement\Permissions\ScoreTypePermissions;
use App\Models\User;
use App\Modules\School\ResultManagement\Models\ScoreType;

class ScoreTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(ScoreTypePermissions::VIEW_SCORE_TYPES->value);
    }

    public function view(User $user, ScoreType $scoreType): bool
    {
        return $user->hasPermissionTo(ScoreTypePermissions::VIEW_SCORE_TYPES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(ScoreTypePermissions::CREATE_SCORE_TYPES->value);
    }

    public function update(User $user, ScoreType $scoreType): bool
    {
        return $user->hasPermissionTo(ScoreTypePermissions::EDIT_SCORE_TYPES->value);
    }

    public function delete(User $user, ScoreType $scoreType): bool
    {
        return $user->hasPermissionTo(ScoreTypePermissions::DELETE_SCORE_TYPES->value);
    }

    public function restore(User $user, ScoreType $scoreType): bool
    {
        return $user->hasPermissionTo(ScoreTypePermissions::CREATE_SCORE_TYPES->value);
    }

    public function forceDelete(User $user, ScoreType $scoreType): bool
    {
        return false;
    }
}
