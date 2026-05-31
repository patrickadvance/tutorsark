<?php

namespace App\Features;

use App\Models\School;

class SubscriptionManagement
{
    public string $name = 'subscription-management';


    public function resolve(School|null $school): bool
    {
        /** This feature is available to all schools. 
         * The subscription management module will handle access 
         * control for its features internally. 
         */
        return true;
    }
}