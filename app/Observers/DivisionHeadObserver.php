<?php

namespace App\Observers;

use App\Enums\SchoolRole;
use App\Models\User;
use App\Modules\School\ClassManagement\Models\DivisionHead;

class DivisionHeadObserver
{
    public function created(DivisionHead $divisionHead): void
    {
        $divisionHead->user?->assignRole(SchoolRole::DIVISION_HEAD->value);
    }

    public function updated(DivisionHead $divisionHead): void
    {
        if (! $divisionHead->wasChanged('user_id')) {
            return;
        }

        $oldUserId = $divisionHead->getOriginal('user_id');
        $newUserId = $divisionHead->user_id;

        // Assign role to the newly assigned head
        if ($newUserId) {
            /** @var User|null $newHead */
            $newHead = User::query()->find($newUserId);
            $newHead?->assignRole(SchoolRole::DIVISION_HEAD->value);
        }

        // Remove role from the old head only if they are no longer a head on any division
        if ($oldUserId && $oldUserId !== $newUserId) {
            $stillAssigned = DivisionHead::where('user_id', $oldUserId)
                ->where('id', '!=', $divisionHead->id)
                ->exists();

            if (! $stillAssigned) {
                /** @var User|null $oldHead */
                $oldHead = User::query()->find($oldUserId);
                $oldHead?->removeRole(SchoolRole::DIVISION_HEAD->value);
            }
        }
    }

    public function deleted(DivisionHead $divisionHead): void
    {
        if (! $divisionHead->user_id) {
            return;
        }

        $stillAssigned = DivisionHead::where('user_id', $divisionHead->user_id)
            ->where('id', '!=', $divisionHead->id)
            ->exists();

        if (! $stillAssigned) {
            $divisionHead->user?->removeRole(SchoolRole::DIVISION_HEAD->value);
        }
    }
}
