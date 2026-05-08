<?php

namespace App\Observers;

use App\Jobs\GenerateSubscriptionInvoice;
use App\Models\Subscription;

class SubscriptionObserver
{
    public bool $afterCommit = true;

    public function created(Subscription $subscription): void
    {
        if (! $subscription->plan_id) {
            return;
        }

        GenerateSubscriptionInvoice::dispatch($subscription);
    }
}
