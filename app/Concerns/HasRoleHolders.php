<?php

namespace App\Concerns;

use App\Enums\SchoolRole;
use App\Models\Role;
use App\Models\User;
use App\Modules\School\StaffManagement\Models\Appointment;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

/**
 * Provides HasOneThrough relationships to the currently active holder of a
 * school role within the context of the model that uses this trait.
 */
trait HasRoleHolders
{
    /**
     * Build a HasOneThrough to the active User holding the given role in this model's context.
     *
     * @return HasOneThrough<User, Appointment, self>
     */
    protected function contextRoleHolder(SchoolRole $role): HasOneThrough
    {
        return $this->hasOneThrough(User::class, Appointment::class, 'context_id', 'id', 'id', 'user_id')
            ->where('appointments.context_type', $role->contextType())
            ->where('appointments.is_active', true)
            ->whereIn('appointments.role_id', Role::where('name', $role->value)->select('id'))
            ->latest('appointments.start_at');
    }
}
