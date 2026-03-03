<?php

namespace App\Modules\School\UserManagement\Actions;

use App\Models\User;
use App\Modules\School\UserManagement\Models\UserInvitation;

class AcceptUserInvitation
{
    /**
     * Attach the user to the current school and mark the invitation as accepted.
     */
    public function handle(UserInvitation $invitation, User $user): void
    {
        // Attach user to the school using the trait method (idempotent)
        $user->attachCurrentSchool();

        // Mark invitation accepted
        $invitation->update([
            'status'    => 'accepted',
            'status_at' => now(),
            'status_by' => $user->id,
        ]);
    }
}
