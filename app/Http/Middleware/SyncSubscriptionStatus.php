<?php

namespace App\Http\Middleware;

use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the current school's subscription status in sync on every request.
 *
 * Runs only on tenant-initialised (school domain) requests.
 * Transitions:
 *   TRIAL           +  trial_ends_at <= now  →  EXPIRED
 *   ACTIVE          +  ends_at <= now        →  GRACE (if plan has grace days) or EXPIRED
 *   GRACE           +  grace_period_ends_at <= now  →  EXPIRED
 *
 * Because this runs before EnsureSchoolIsSubscribed, that middleware always
 * sees an up-to-date status without needing a scheduled job.
 */
class SyncSubscriptionStatus
{
    public function handle(Request $request, Closure $next): Response
    {
        if (tenancy()->initialized && tenant('id')) {
            $this->sync((int) tenant('id'));
        }

        return $next($request);
    }

    private function sync(int $schoolId): void
    {
        $now = now();

        // ── PENDING subscriptions: cancel when invoice due_date has passed ───
        // Applies to all PENDING types (new, renewal, upgrade).
        // For upgrades the prior subscription keeps running; for new/renewal
        // there is nothing running, so cancellation simply cleans up the record.
        $pendingSubscriptions = Subscription::query()
            ->where('school_id', $schoolId)
            ->where('status', SubscriptionStatus::PENDING->value)
            ->whereHas('invoices', fn ($q) => $q
                ->where('due_date', '<', $now)
                ->where('status', InvoiceStatus::PENDING->value)
            )
            ->get();

        foreach ($pendingSubscriptions as $pending) {
            /** @var Subscription $pending */
            // Mark the overdue invoice FIRST so the SubscriptionObserver (which
            // cancels PENDING invoices on cancellation) cannot inadvertently cancel it.
            $pending->invoices()
                ->where('status', InvoiceStatus::PENDING->value)
                ->where('due_date', '<', $now)
                ->update(['status' => InvoiceStatus::OVERDUE->value]);

            $pending->changeStatus(SubscriptionStatus::CANCELLED, automated: true);
        }

        $subscription = Subscription::query()
            ->where('school_id', $schoolId)
            ->where(function ($q) {
                $q->where('status', SubscriptionStatus::ACTIVE->value)
                  ->orWhere('status', SubscriptionStatus::TRIAL->value)
                  ->orWhere('status', SubscriptionStatus::GRACE->value);
            })
            ->latest()
            ->first();

        if (! $subscription) {
            return;
        }

        $status = $subscription->status;

        // ── TRIAL: expires directly to EXPIRED — school has never paid ────
        if (
            $status === SubscriptionStatus::TRIAL
            && $subscription->trial_ends_at
            && $subscription->trial_ends_at->lte($now)
        ) {
            $subscription->changeStatus(SubscriptionStatus::EXPIRED, automated: true);
            $this->markInvoicesOverdue($subscription, $now);

            return;
        }

        // ── ACTIVE: grace_period_ends_at was pre-computed by the invoice observer ─
        if (
            $status === SubscriptionStatus::ACTIVE
            && $subscription->ends_at
            && $subscription->ends_at->lte($now)
        ) {
            if ($subscription->grace_period_ends_at !== null) {
                $subscription->changeStatus(SubscriptionStatus::GRACE, automated: true);
            } else {
                $subscription->changeStatus(SubscriptionStatus::EXPIRED, automated: true);
                $this->markInvoicesOverdue($subscription, $now);
            }

            return;
        }

        // ── GRACE: check if grace period has elapsed ───────────────────────
        if (
            $status === SubscriptionStatus::GRACE
            && $subscription->grace_period_ends_at
            && $subscription->grace_period_ends_at->lte($now)
        ) {
            $subscription->changeStatus(SubscriptionStatus::EXPIRED, automated: true);
            $this->markInvoicesOverdue($subscription, $now);
        }
    }

    private function markInvoicesOverdue(Subscription $subscription, \Carbon\CarbonInterface $now): void
    {
        $subscription->invoices()
            ->where('status', InvoiceStatus::PENDING->value)
            ->where('due_date', '<=', $now)
            ->update(['status' => InvoiceStatus::OVERDUE->value]);
    }
}
