<?php

namespace App\Features;

use App\Models\School;

class SubscriptionManagement
{
    public string $name = 'subscription-management';

    public function resolve(School|null $school): bool
    {
        return true;
    }
}