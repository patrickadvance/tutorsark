<?php

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;
use App\Permissions\SubscriptionPermissions;

class SubscriptionPolicy
{
    // Platform staff — manage all subscriptions
    public function viewAny(User $user): bool { return $user->hasAnyPermission([SubscriptionPermissions::VIEW_SUBSCRIPTIONS->value, SubscriptionPermissions::VIEW_SUBSCRIPTION->value]); }
    public function view(User $user, Subscription $subscription): bool { return $user->hasAnyPermission([SubscriptionPermissions::VIEW_SUBSCRIPTIONS->value, SubscriptionPermissions::VIEW_SUBSCRIPTION->value]); }
    public function create(User $user): bool { return $user->hasPermissionTo(SubscriptionPermissions::CREATE_SUBSCRIPTIONS->value); }
    public function update(User $user, Subscription $subscription): bool { return $user->hasPermissionTo(SubscriptionPermissions::EDIT_SUBSCRIPTIONS->value); }
    public function delete(User $user, Subscription $subscription): bool { return $user->hasPermissionTo(SubscriptionPermissions::DELETE_SUBSCRIPTIONS->value); }
    public function restore(User $user, Subscription $subscription): bool { return false; }
    public function forceDelete(User $user, Subscription $subscription): bool { return false; }

    // School users — manage their own subscription
    public function manage(User $user): bool { return $user->hasPermissionTo(SubscriptionPermissions::MANAGE_SUBSCRIPTION->value); }
}
