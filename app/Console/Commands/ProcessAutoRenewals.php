<?php

namespace App\Console\Commands;

use App\Jobs\RenewSubscription;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Dispatches RenewSubscription jobs for every active subscription with
 * auto_renew = true that is expiring within the next 24 hours.
 *
 * Run on a daily schedule: php artisan subscriptions:process-auto-renewals
 */
class ProcessAutoRenewals extends Command
{
    protected $signature   = 'subscriptions:process-auto-renewals';
    protected $description = 'Queue renewal jobs for auto-renewing subscriptions expiring within 24 hours';

    public function handle(): int
    {
        $dispatched = 0;

        Subscription::query()
            ->recurring()                        // ACTIVE + auto_renew = true
            ->expiringWithin(1)                  // ends_at within next 24 hours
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
