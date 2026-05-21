<?php

namespace App\Features;

use App\Concerns\ChecksModuleSubscription;

class PaymentManagement
{
    use ChecksModuleSubscription;

    public string $name = 'payment-management';
}
