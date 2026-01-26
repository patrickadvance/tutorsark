<?php

namespace App\Policies;

use App\Models\DatabaseNotification;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DatabaseNotificationPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, DatabaseNotification $databaseNotification): bool
    {
        return $databaseNotification->notifiable_id === $user->id 
            && $databaseNotification->notifiable_type === User::class
            && $databaseNotification->school_id === $user->current_school_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, DatabaseNotification $databaseNotification): bool
    {
        return $databaseNotification->notifiable_id === $user->id 
            && $databaseNotification->notifiable_type === User::class
            && $databaseNotification->school_id === $user->current_school_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, DatabaseNotification $databaseNotification): bool
    {
        return $databaseNotification->notifiable_id === $user->id 
            && $databaseNotification->notifiable_type === User::class
            && $databaseNotification->school_id === $user->current_school_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, DatabaseNotification $databaseNotification): bool
    {
        return $databaseNotification->notifiable_id === $user->id 
            && $databaseNotification->notifiable_type === User::class
            && $databaseNotification->school_id === $user->current_school_id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, DatabaseNotification $databaseNotification): bool
    {
        return $databaseNotification->notifiable_id === $user->id 
            && $databaseNotification->notifiable_type === User::class
            && $databaseNotification->school_id === $user->current_school_id;
    }
}
