<?php

namespace App\Observers;

use App\Enums\ChargeType;
use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;

class SubscriptionInvoiceObserver
{
    /**
     * When an invoice transitions to PAID:
     *  1. Set all billing dates (starts_at, ends_at, grace_period_ends_at) anchored to now().
     *  2. Handle prior subscription (cancel on upgrade, expire on renewal).
     *  3. Transition the subscription to ACTIVE.
     *
     * Billing dates are the single responsibility of this observer — subscribe() leaves
     * ends_at/grace_period_ends_at null, and SyncSubscriptionStatus/ProcessSubscriptionStatuses
     * are pure state machines that read dates without writing them.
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
            SubscriptionStatus::GRACE,
            SubscriptionStatus::PENDING,
        ];

        if (! in_array($subscription->status, $activatableStatuses, true)) {
            return;
        }

        $now = now();

        // Billing period always anchored to payment date.
        // For upgrades this means a fresh window on the new plan — the prorated
        // credit on the invoice already compensates for unused prior-cycle days.
        $subscription->loadMissing('plan.prices');
        $endsAt = $subscription->plan
            ? $subscription->plan->endsAt($subscription->billing_cycle, $now)
            : null;

        // Pre-compute grace_period_ends_at so SyncSubscriptionStatus and
        // ProcessSubscriptionStatuses never need to write dates — they are pure
        // state machines.
        $graceDays         = (int) ($subscription->plan?->grace_period_days ?? 0);
        $gracePeriodEndsAt = ($endsAt && $graceDays > 0)
            ? $endsAt->copy()->addDays($graceDays)
            : null;

        $dateUpdates = [
            'starts_at'            => $now,
            'trial_ends_at'        => null,
            'grace_period_ends_at' => $gracePeriodEndsAt,
        ];

        if ($endsAt) {
            $dateUpdates['ends_at'] = $endsAt;
        }

        $subscription->update($dateUpdates);

        $isUpgrade = $invoice->charge_type === ChargeType::UPGRADE;
        $isRenewal = $invoice->charge_type === ChargeType::RENEWAL;

        // Upgrade: cancel the prior subscription now that the new one is being activated.
        // The prior sub is terminated early — CANCELLED (not EXPIRED) is correct.
        if ($isUpgrade && $subscription->prior_subscription_id) {
            /** @var Subscription|null $prior */
            $prior = Subscription::query()->find($subscription->prior_subscription_id);

            if ($prior && in_array($prior->status, [SubscriptionStatus::ACTIVE, SubscriptionStatus::TRIAL, SubscriptionStatus::GRACE], true)) {
                $prior->changeStatus(
                    SubscriptionStatus::CANCELLED,
                    reason: 'Upgraded to ' . ($subscription->plan?->name ?? 'new plan'),
                    automated: true,
                );
            }
        }

        // Renewal: expire the prior subscription. It ran its full natural course
        // (that is what put it into GRACE or EXPIRED) — EXPIRED is the correct
        // terminal state, not CANCELLED.
        if ($isRenewal && $subscription->prior_subscription_id) {
            /** @var Subscription|null $prior */
            $prior = Subscription::query()->find($subscription->prior_subscription_id);

            if ($prior && in_array($prior->status, [SubscriptionStatus::GRACE, SubscriptionStatus::EXPIRED], true)) {
                $prior->changeStatus(
                    SubscriptionStatus::EXPIRED,
                    reason: 'Renewed — replaced by subscription ' . $subscription->id,
                    automated: true,
                );
            }
        }

        $subscription->changeStatus(SubscriptionStatus::ACTIVE, automated: true);
    }
}
