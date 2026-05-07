<?php

namespace App\Modules\School\SubscriptionManagement\Policies;

use App\Models\Subscription;
use App\Models\User;
use App\Modules\School\SubscriptionManagement\Permissions\SchoolSubscriptionPermissions;

class SchoolSubscriptionPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo(SchoolSubscriptionPermissions::VIEW_SUBSCRIPTION->value); }
    public function view(User $user, Subscription $subscription): bool { return $user->hasPermissionTo(SchoolSubscriptionPermissions::VIEW_SUBSCRIPTION->value); }
    public function manage(User $user): bool { return $user->hasPermissionTo(SchoolSubscriptionPermissions::MANAGE_SUBSCRIPTION->value); }
}