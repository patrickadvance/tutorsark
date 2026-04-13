<?php

namespace App\Policies;

use App\Permissions\DomainPermissions;
use App\Models\Domain;
use App\Models\User;

class DomainPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(DomainPermissions::VIEW_DOMAINS->value);
    }

    public function view(User $user, Domain $domain): bool
    {
        return $user->hasPermissionTo(DomainPermissions::VIEW_DOMAINS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(DomainPermissions::CREATE_DOMAINS->value);
    }

    public function update(User $user, Domain $domain): bool
    {
        return $user->hasPermissionTo(DomainPermissions::EDIT_DOMAINS->value);
    }

    public function delete(User $user, Domain $domain): bool
    {
        return $user->hasPermissionTo(DomainPermissions::DELETE_DOMAINS->value);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Domain $domain): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Domain $domain): bool
    {
        return false;
    }
}
