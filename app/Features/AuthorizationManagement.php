<?php

namespace App\Features;

use App\Concerns\ChecksModuleSubscription;

class AuthorizationManagement
{
    use ChecksModuleSubscription;

    public string $name = 'authorization-management';
}
