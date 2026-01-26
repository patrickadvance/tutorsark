<?php

namespace App\Broadcasting;

use App\Models\User;

class SchoolUserChannel
{
    /**
     * Create a new channel instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Authenticate the user's access to the channel.
     */
    public function join(User $user, int $schoolId, int $userId): array|bool
    {
        // User can only listen to their own notifications within their school
        return (int) $user->id === (int) $userId 
            && $user->schools()->where('schools.id', $schoolId)->exists();
    }
}
