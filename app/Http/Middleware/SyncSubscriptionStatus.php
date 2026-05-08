<?php

namespace App\Http\Middleware;

use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the current school's subscription status in sync on every request.
 *
 * Runs only on tenant-initialised (school domain) requests.
 * Transitions:
 *   ACTIVE / TRIAL  +  ends_at <= now  →  PAST_DUE (if plan has grace days) or EXPIRED
 *   PAST_DUE        +  grace_period_ends_at <= now  →  EXPIRED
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

        $subscription = Subscription::query()
            ->where('school_id', $schoolId)
            ->where(function ($q) {
                $q->where('status', SubscriptionStatus::ACTIVE->value)
                  ->orWhere('status', SubscriptionStatus::TRIAL->value)
                  ->orWhere('status', SubscriptionStatus::PAST_DUE->value);
            })
            ->with('plan')
            ->latest()
            ->first();

        if (! $subscription) {
            return;
        }

        $status = $subscription->status;

        // ── ACTIVE / TRIAL: check if ends_at has passed ───────────────────
        if (
            in_array($status, [SubscriptionStatus::ACTIVE, SubscriptionStatus::TRIAL], true)
            && $subscription->ends_at
            && $subscription->ends_at->lte($now)
        ) {
            $graceDays = (int) ($subscription->plan?->grace_period_days ?? 0);

            if ($graceDays > 0) {
                $subscription->update([
                    'grace_period_ends_at' => Carbon::parse($subscription->ends_at)->addDays($graceDays),
                ]);
                $subscription->changeStatus(SubscriptionStatus::PAST_DUE, automated: true);
            } else {
                $subscription->changeStatus(SubscriptionStatus::EXPIRED, automated: true);
                $this->markInvoicesOverdue($subscription, $now);
            }

            return;
        }

        // ── PAST_DUE: check if grace period has elapsed ───────────────────
        if (
            $status === SubscriptionStatus::PAST_DUE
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
