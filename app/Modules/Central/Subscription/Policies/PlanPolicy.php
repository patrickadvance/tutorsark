<?php

namespace App\Modules\Central\Subscription\Policies;

use App\Models\Plan;
use App\Models\User;
use App\Modules\Central\Subscription\Permissions\PlanPermissions;

class PlanPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo(PlanPermissions::VIEW_PLANS->value); }
    public function view(User $user, Plan $plan): bool { return $user->hasPermissionTo(PlanPermissions::VIEW_PLANS->value); }
    public function create(User $user): bool { return $user->hasPermissionTo(PlanPermissions::CREATE_PLANS->value); }
    public function update(User $user, Plan $plan): bool { return $user->hasPermissionTo(PlanPermissions::EDIT_PLANS->value); }
    public function delete(User $user, Plan $plan): bool { return $user->hasPermissionTo(PlanPermissions::DELETE_PLANS->value); }
    public function restore(User $user, Plan $plan): bool { return false; }
    public function forceDelete(User $user, Plan $plan): bool { return false; }
}