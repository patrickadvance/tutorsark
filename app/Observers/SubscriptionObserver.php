<?php

namespace App\Observers;

use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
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

    public function updated(Subscription $subscription): void
    {
        if (! $subscription->wasChanged('status')) {
            return;
        }

        if ($subscription->status !== SubscriptionStatus::CANCELLED) {
            return;
        }

        $subscription->invoices()
            ->whereIn('status', [InvoiceStatus::PENDING->value, InvoiceStatus::OVERDUE->value])
            ->update(['status' => InvoiceStatus::CANCELLED->value]);
    }
}
