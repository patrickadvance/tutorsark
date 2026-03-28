<?php

namespace App\Modules\School\ResultManagement\Policies;

use App\Models\User;
use App\Modules\School\ResultManagement\Models\Score;

class ScorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('scores.view');
    }

    public function view(User $user, Score $score): bool
    {
        return $user->hasPermissionTo('scores.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('scores.create');
    }

    public function update(User $user, Score $score): bool
    {
        return $user->hasPermissionTo('scores.edit');
    }

    public function delete(User $user, Score $score): bool
    {
        return $user->hasPermissionTo('scores.delete');
    }
}
