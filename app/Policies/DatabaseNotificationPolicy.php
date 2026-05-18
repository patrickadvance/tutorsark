<?php

namespace App\Policies;

use App\Models\DatabaseNotification;
use App\Models\User;

class DatabaseNotificationPolicy
{
    /**
     * Verify the notification belongs to the given user.
     *
     * In the central app (tenancy not initialized), notifications have
     * school_id = null, so we only check ownership. In the tenant app we
     * additionally verify the notification belongs to the current school.
     */
    private function owns(User $user, DatabaseNotification $notification): bool
    {
        $ownsNotification = $notification->notifiable_id === $user->id
            && $notification->notifiable_type === User::class;

        if (! $ownsNotification) {
            return false;
        }

        // Central-app notifications have no school_id — ownership check is sufficient.
        if (is_null($notification->school_id)) {
            return true;
        }

        // Tenant context: verify the notification belongs to the currently initialized tenant.
        // We use tenant('id') rather than $user->current_school_id because the tenant is always
        // reliably set by InitializeTenancyByDomain middleware, whereas current_school_id is
        // updated by a queued listener and may be stale or null in production.
        return (int) $notification->school_id === (int) tenant('id');
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DatabaseNotification $databaseNotification): bool
    {
        return $this->owns($user, $databaseNotification);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, DatabaseNotification $databaseNotification): bool
    {
        return $this->owns($user, $databaseNotification);
    }

    public function delete(User $user, DatabaseNotification $databaseNotification): bool
    {
        return $this->owns($user, $databaseNotification);
    }

    public function restore(User $user, DatabaseNotification $databaseNotification): bool
    {
        return $this->owns($user, $databaseNotification);
    }

    public function forceDelete(User $user, DatabaseNotification $databaseNotification): bool
    {
        return $this->owns($user, $databaseNotification);
    }
}
