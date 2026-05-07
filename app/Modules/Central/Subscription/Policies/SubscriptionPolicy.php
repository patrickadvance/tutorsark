<?php

namespace App\Modules\Central\Subscription\Policies;

use App\Models\Subscription;
use App\Models\User;
use App\Modules\Central\Subscription\Permissions\SubscriptionPermissions;

class SubscriptionPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo(SubscriptionPermissions::VIEW_SUBSCRIPTIONS->value); }
    public function view(User $user, Subscription $subscription): bool { return $user->hasPermissionTo(SubscriptionPermissions::VIEW_SUBSCRIPTIONS->value); }
    public function create(User $user): bool { return $user->hasPermissionTo(SubscriptionPermissions::CREATE_SUBSCRIPTIONS->value); }
    public function update(User $user, Subscription $subscription): bool { return $user->hasPermissionTo(SubscriptionPermissions::EDIT_SUBSCRIPTIONS->value); }
    public function delete(User $user, Subscription $subscription): bool { return $user->hasPermissionTo(SubscriptionPermissions::DELETE_SUBSCRIPTIONS->value); }
    public function restore(User $user, Subscription $subscription): bool { return false; }
    public function forceDelete(User $user, Subscription $subscription): bool { return false; }
}