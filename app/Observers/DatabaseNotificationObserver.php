<?php

namespace App\Observers;

use App\Models\DatabaseNotification;

class DatabaseNotificationObserver
{
    /**
     * Handle the DatabaseNotification "created" event.
     */
    public function creating(DatabaseNotification $databaseNotification): void
    {
        if (tenancy()->initialized && ! $databaseNotification->school_id) {
            $databaseNotification->school_id = tenancy()->tenant->getKey();
        }
    }

    /**
     * Handle the DatabaseNotification "created" event.
     */
    public function created(DatabaseNotification $databaseNotification): void
    {
        //
    }

    /**
     * Handle the DatabaseNotification "updated" event.
     */
    public function updated(DatabaseNotification $databaseNotification): void
    {
        //
    }

    /**
     * Handle the DatabaseNotification "deleted" event.
     */
    public function deleted(DatabaseNotification $databaseNotification): void
    {
        //
    }

    /**
     * Handle the DatabaseNotification "restored" event.
     */
    public function restored(DatabaseNotification $databaseNotification): void
    {
        //
    }

    /**
     * Handle the DatabaseNotification "force deleted" event.
     */
    public function forceDeleted(DatabaseNotification $databaseNotification): void
    {
        //
    }
}
