<?php

namespace App\Modules\School\ResultManagement\Policies;

use App\Models\User;
use App\Modules\School\ResultManagement\Models\ScoreType;

class ScoreTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('score-types.view');
    }

    public function view(User $user, ScoreType $scoreType): bool
    {
        return $user->hasPermissionTo('score-types.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('score-types.create');
    }

    public function update(User $user, ScoreType $scoreType): bool
    {
        return $user->hasPermissionTo('score-types.edit');
    }

    public function delete(User $user, ScoreType $scoreType): bool
    {
        return $user->hasPermissionTo('score-types.delete');
    }

    public function restore(User $user, ScoreType $scoreType): bool
    {
        return $user->hasPermissionTo('score-types.create');
    }

    public function forceDelete(User $user, ScoreType $scoreType): bool
    {
        return false;
    }
}
