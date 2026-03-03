<?php

namespace App\Modules\School\UserManagement\Actions;

use App\Models\User;
use App\Modules\School\UserManagement\Models\UserInvitation;
use App\Modules\School\UserManagement\Notifications\UserInvitationNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class SendUserInvitation
{
    /**
     * Send an invitation to the given email address.
     *
     * @param array $data  Validated data: email, name?, message?
     * @param User  $inviter The authenticated admin sending the invite
     */
    public function handle(array $data, User $inviter): UserInvitation
    {
        $email = $data['email'];

        // Cancel any existing pending invitations for this email in this school
        UserInvitation::where('email', $email)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        // Create the new invitation — school_id set automatically by BelongsToTenant
        $invitation = UserInvitation::create([
            'uuid'       => Str::uuid(),
            'email'      => $email,
            'name'       => $data['name'] ?? null,
            'token'      => Str::random(64),
            'status'     => 'pending',
            'invited_by' => $inviter->id,
            'message'    => $data['message'] ?? null,
            'expires_at' => now()->addDays(7),
        ]);

        // Send the invitation email
        Notification::route('mail', $email)
            ->notify(new UserInvitationNotification($invitation));

        return $invitation;
    }
}
