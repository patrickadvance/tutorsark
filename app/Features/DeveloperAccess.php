<?php

namespace App\Features;

use App\Models\User;

class DeveloperAccess
{
    /**
     * The stored name of the feature.
     */
    public string $name = 'developer-access';

    /**
     * Resolve the feature's initial value.
     *
     * Developer access is disabled for all users by default.
     * Users must explicitly apply to enable it for their account:
     *   Feature::for($user)->activate(DeveloperAccess::class);
     */
    public function resolve(User $user): bool
    {
        return false;
    }
}
