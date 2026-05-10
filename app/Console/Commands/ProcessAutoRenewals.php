<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Jobs\RenewSubscription;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Dispatches RenewSubscription jobs for every GRACE subscription with
 * auto_renew = true.
 *
 * GRACE is the correct trigger point: the school's billing period has ended
 * and they are in their grace window — the ideal moment to auto-renew before
 * access is cut off. ACTIVE subs are not yet expired; EXPIRED subs have
 * already lost access and need manual intervention.
 *
 * Run on a daily schedule: php artisan subscriptions:process-auto-renewals
 */
class ProcessAutoRenewals extends Command
{
    protected $signature   = 'subscriptions:process-auto-renewals';
    protected $description = 'Queue renewal jobs for auto-renewing subscriptions in their grace period';

    public function handle(): int
    {
        $dispatched = 0;

        Subscription::query()
            ->where('status', SubscriptionStatus::GRACE->value)
            ->where('auto_renew', true)
            ->with('plan.prices')
            ->each(function (Subscription $subscription) use (&$dispatched): void {
                RenewSubscription::dispatch($subscription);
                $dispatched++;
            });

        $this->info("Queued {$dispatched} auto-renewal job(s).");

        Log::channel('daily')->info('ProcessAutoRenewals completed', [
            'dispatched' => $dispatched,
        ]);

        return self::SUCCESS;
    }
}
