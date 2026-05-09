<?php

namespace App\Features;

use App\Concerns\ChecksModuleSubscription;

class UserManagement
{
    use ChecksModuleSubscription;

    public string $name = 'user-management';
}
