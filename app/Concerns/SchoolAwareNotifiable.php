<?php

namespace App\Concerns;

use App\Models\DatabaseNotification;
use Illuminate\Notifications\Notifiable;


trait SchoolAwareNotifiable
{
   use Notifiable;

    /**
     * Get the entity's notifications.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphMany<DatabaseNotification, $this>
     */
    public function notifications()
    {
        return $this->morphMany(DatabaseNotification::class, 'notifiable')->latest();
    }
    
    /**
     * The channels the user receives notification broadcasts on.
     */
    public function receivesBroadcastNotificationsOn(): string
    {
        if(tenancy()->initialized){
            return 'School.' . tenancy()->tenant->id . '.User.' . $this->id;
        }

        return 'App.Models.User.' . $this->id;
    }   
}