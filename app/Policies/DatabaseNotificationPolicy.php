<?php

namespace App\Policies;

use App\Enums\MorphAlias;
use App\Models\DatabaseNotification;
use App\Models\User;

class DatabaseNotificationPolicy
{
    /**
     * Verify the notification belongs to the given user.
     *
     * Tenant isolation is already enforced at query time by TenantScope
     * (BelongsToTenant adds WHERE school_id = ? when tenancy is active),
     * so the only thing the policy needs to verify is user ownership.
     * Using == (loose) for notifiable_id guards against string/int type
     * differences across PHP/PDO versions.
     */
    private function owns(User $user, DatabaseNotification $notification): bool
    {
        return $notification->notifiable_id == $user->id
            && $notification->notifiable_type === MorphAlias::User->value;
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
