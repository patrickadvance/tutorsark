<?php

namespace App\Observers;

use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Models\SubscriptionInvoice;

class SubscriptionInvoiceObserver
{
    /**
     * When an invoice transitions to PAID, activate the subscription
     * if it is currently on trial or in grace period (past due).
     */
    public function updated(SubscriptionInvoice $invoice): void
    {
        if (! $invoice->wasChanged('status')) {
            return;
        }

        if ($invoice->status !== InvoiceStatus::PAID) {
            return;
        }

        $subscription = $invoice->subscription;

        if (! $subscription) {
            return;
        }

        $activatableStatuses = [
            SubscriptionStatus::TRIAL,
            SubscriptionStatus::PAST_DUE,
        ];

        if (in_array($subscription->status, $activatableStatuses, true)) {
            $subscription->update([
                'status' => SubscriptionStatus::ACTIVE->value,
            ]);
        }
    }
}
