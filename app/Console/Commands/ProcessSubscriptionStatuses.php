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
 *  1. ACTIVE / TRIAL → ends_at has passed  →  PAST_DUE (if plan has grace days) or EXPIRED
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

        $toGrace      = 0;
        $toExpired    = 0;
        $directExpire = 0;

        DB::transaction(function () use ($now, &$toGrace, &$toExpired, &$directExpire): void {

            // ── Step 1: ACTIVE / TRIAL → ends_at passed ──────────────────────
            $ended = Subscription::query()
                ->where(function ($q) {
                    $q->where('status', SubscriptionStatus::ACTIVE->value)
                      ->orWhere('status', SubscriptionStatus::TRIAL->value);
                })
                ->where('ends_at', '<=', $now)
                ->with('plan')
                ->get();

            foreach ($ended as $subscription) {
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

        $this->info("Transitioned to past_due (grace):  {$toGrace}");
        $this->info("Expired directly (no grace):       {$directExpire}");
        $this->info("Expired after grace period:        {$toExpired}");

        Log::channel('daily')->info('ProcessSubscriptionStatuses completed', [
            'past_due'      => $toGrace,
            'direct_expire' => $directExpire,
            'expired'       => $toExpired,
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
