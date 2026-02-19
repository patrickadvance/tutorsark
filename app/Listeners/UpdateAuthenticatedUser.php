<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Auth;

class UpdateAuthenticatedUser implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Login $event): void
    {
        // Only update if we're in a tenant context and user is a User model
        if ($tenantId = tenant('id')) {
            if ($event->user instanceof User) {
                $event->user->update([
                    'current_school_id' => $tenantId,
                ]);
            }
        }
    }
}
