<?php

namespace App\Broadcasting;

use App\Models\User;

class SchoolChannel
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
    public function join(User $user, int $schoolId): array|bool
    {
        // Check if user belongs to this school
        return $user->schools()->where('schools.id', $schoolId)->exists();
    }
}
