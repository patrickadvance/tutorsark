<?php

namespace App\Jobs;

use App\Enums\SchoolRoleEnum;
use App\Models\School;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AssignSchoolOwnerRole implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected School $school
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Check if the school has an owner_id
        if (! $this->school->owner_id) {
            return;
        }

        // Run within the school's tenant context
        $this->school->run(function () {
            // Store current team_id to restore later
            $sessionTeamId = getPermissionsTeamId();

            // Set the school's ID as the current team context for permissions
            setPermissionsTeamId($this->school->id);

            try {
                // Find the owner user
                /** @var \App\Models\User|null $owner */
                $owner = User::query()->find($this->school->owner_id);

                if ($owner) {
                    // Remove any existing school-owner role from other users
                    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $existingOwners */
                    $existingOwners = User::role(SchoolRoleEnum::OWNER->value)->get();

                    // Revoke role from all other users except the designated owner
                    foreach ($existingOwners as $existingOwner) {
                        if ($existingOwner->id !== $owner->id) {
                            $existingOwner->removeRole(SchoolRoleEnum::OWNER->value);
                        }
                    }

                    // Assign the school-owner role to the designated owner
                    if (! $owner->hasRole(SchoolRoleEnum::OWNER->value)) {
                        $owner->assignRole(SchoolRoleEnum::OWNER->value);
                    }
                }
            } finally {
                // Always restore the original session team_id
                setPermissionsTeamId($sessionTeamId);
            }
        });
    }
}
