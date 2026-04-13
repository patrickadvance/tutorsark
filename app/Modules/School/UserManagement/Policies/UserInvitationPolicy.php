<?php

namespace App\Modules\School\UserManagement\Policies;

use App\Modules\School\UserManagement\Permissions\UserInvitationPermissions;
use App\Models\User;
use App\Modules\School\UserManagement\Models\UserInvitation;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserInvitationPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any invitations.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(UserInvitationPermissions::VIEW_INVITATIONS->value);
    }

    /**
     * Determine whether the user can view a specific invitation.
     */
    public function view(User $user, UserInvitation $userInvitation): bool
    {
        return $user->hasPermissionTo(UserInvitationPermissions::VIEW_INVITATIONS->value);
    }

    /**
     * Determine whether the user can send (create) invitations.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo(UserInvitationPermissions::SEND_INVITATIONS->value);
    }

    /**
     * Determine whether the user can update an invitation (not used).
     */
    public function update(User $user, UserInvitation $userInvitation): bool
    {
        return false;
    }

    /**
     * Determine whether the user can cancel an invitation.
     */
    public function delete(User $user, UserInvitation $userInvitation): bool
    {
        return $user->hasPermissionTo(UserInvitationPermissions::CANCEL_INVITATIONS->value);
    }

    /**
     * Determine whether the user can resend an invitation.
     */
    public function resend(User $user, UserInvitation $userInvitation): bool
    {
        return $user->hasPermissionTo(UserInvitationPermissions::RESEND_INVITATIONS->value);
    }

    /**
     * Determine whether the user can restore a soft-deleted invitation.
     */
    public function restore(User $user, UserInvitation $userInvitation): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete an invitation.
     */
    public function forceDelete(User $user, UserInvitation $userInvitation): bool
    {
        return false;
    }
}
