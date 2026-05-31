<?php

namespace App\Features;

use App\Concerns\ChecksModuleSubscription;

class SystemSettings
{
    use ChecksModuleSubscription;

    /**
     * The stored name of the feature.
     */
    public string $name = 'school-system-settings';
}
