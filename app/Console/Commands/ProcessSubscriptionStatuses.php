<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Transitions subscription statuses based on lifecycle rules:
 *
 *  1. TRIAL → trial_ends_at has passed  →  EXPIRED (no grace — school hasn't paid)
 *  2. PAST_DUE → grace_period_ends_at has passed  →  EXPIRED
 *
 * Run manually if needed: php artisan subscriptions:process-statuses
 * Status transitions are handled in real-time by SyncSubscriptionStatus middleware.
 */
class ProcessSubscriptionStatuses extends Command
{
    protected $signature   = 'subscriptions:process-statuses';
    protected $description = 'Transition subscription statuses: active→past_due→expired based on end dates';

    public function handle(): int
    {
        $now = now();

        $toGrace           = 0;
        $toExpired         = 0;
        $directExpire      = 0;
        $pendingCancelled  = 0;

        DB::transaction(function () use ($now, &$toGrace, &$toExpired, &$directExpire, &$pendingCancelled): void {

            // ── Step 0: PENDING subscriptions with overdue invoice → CANCELLED ─────
            // Applies to all PENDING types (new, renewal, upgrade).
            $pendingSubscriptions = Subscription::query()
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
                $pendingCancelled++;
            }

            // ── Step 1a: TRIAL → EXPIRED (no grace — school hasn't paid yet) ─────
            $trialEnded = Subscription::query()
                ->where('status', SubscriptionStatus::TRIAL->value)
                ->where('trial_ends_at', '<=', $now)
                ->get();

            foreach ($trialEnded as $subscription) {
                /** @var Subscription $subscription */
                $subscription->changeStatus(SubscriptionStatus::EXPIRED, automated: true);
                $this->expireInvoices($subscription, $now);
                $directExpire++;
            }

            // ── Step 1b: ACTIVE → ends_at passed ─────────────────────────────────
            $activeEnded = Subscription::query()
                ->where('status', SubscriptionStatus::ACTIVE->value)
                ->where('ends_at', '<=', $now)
                ->with('plan')
                ->get();

            foreach ($activeEnded as $subscription) {
                /** @var Subscription $subscription */
                $graceDays = (int) ($subscription->plan?->grace_period_days ?? 0);

                if ($graceDays > 0) {
                    $subscription->update([
                        'grace_period_ends_at' => Carbon::parse($subscription->ends_at)->addDays($graceDays),
                    ]);
                    $subscription->changeStatus(SubscriptionStatus::PAST_DUE, automated: true);
                    $toGrace++;
                } else {
                    $subscription->changeStatus(SubscriptionStatus::EXPIRED, automated: true);
                    $this->expireInvoices($subscription, $now);
                    $directExpire++;
                }
            }

            // ── Step 2: PAST_DUE → EXPIRED (grace period elapsed) ────────────
            $pastDue = Subscription::query()
                ->where('status', SubscriptionStatus::PAST_DUE->value)
                ->where('grace_period_ends_at', '<=', $now)
                ->get();

            foreach ($pastDue as $subscription) {
                /** @var Subscription $subscription */
                $subscription->changeStatus(SubscriptionStatus::EXPIRED, automated: true);
                $this->expireInvoices($subscription, $now);
                $toExpired++;
            }
        });

        $this->info("Pending subscriptions cancelled:   {$pendingCancelled}");
        $this->info("Transitioned to past_due (grace):  {$toGrace}");
        $this->info("Expired directly (no grace):       {$directExpire}");
        $this->info("Expired after grace period:        {$toExpired}");

        Log::channel('daily')->info('ProcessSubscriptionStatuses completed', [
            'pending_cancelled' => $pendingCancelled,
            'past_due'          => $toGrace,
            'direct_expire'     => $directExpire,
            'expired'           => $toExpired,
        ]);

        return self::SUCCESS;
    }

    private function expireInvoices(Subscription $subscription, \Carbon\Carbon $now): void
    {
        $subscription->invoices()
            ->where('status', InvoiceStatus::PENDING->value)
            ->where('due_date', '<=', $now)
            ->update(['status' => InvoiceStatus::OVERDUE->value]);
    }
}
