<?php

namespace App\Subscribers;

use Illuminate\Events\Dispatcher;
use Laravel\Passport\Events\AccessTokenCreated;
use Laravel\Passport\Events\RefreshTokenCreated;

class PassportEventSubscriber
{
    /**
     * Register the listeners for the subscriber.
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            AccessTokenCreated::class => [
                [PassportEventSubscriber::class, 'handleRevokeOldTokens'],
            ],

            RefreshTokenCreated::class => [
                [PassportEventSubscriber::class, 'handlePruneOldTokens'],
            ],
        ];
    }

    /**
     * Handle the event.
     */
    public function handleRevokeOldTokens(AccessTokenCreated $event): void
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handlePruneOldTokens(RefreshTokenCreated $event): void
    {
        //
    }
}
