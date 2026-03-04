<?php

namespace App\Concerns;

use App\Models\StatusChange;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

trait HasStatusTracking
{
    /**
     * All status change records for this model.
     */
    public function statusChanges(): MorphMany
    {
        return $this->morphMany(StatusChange::class, 'statusable')
            ->orderByDesc('changed_at');
    }

    /**
     * Change the model's status, update columns, and record the change.
     */
    public function changeStatus(
        string|\BackedEnum $newStatus,
        ?User $changedBy = null,
        ?string $reason = null,
    ): StatusChange {
        $fromStatus = $this->getRawOriginal('status') ?? $this->status;
        $resolvedStatus = $newStatus instanceof \BackedEnum ? $newStatus->value : $newStatus;
        $fromResolved = $fromStatus instanceof \BackedEnum ? $fromStatus->value : $fromStatus;
        $userId = $changedBy?->id ?? Auth::id();

        // Update the model's status columns
        $this->update([
            'status' => $resolvedStatus,
            'status_by' => $userId,
            'status_at' => now(),
        ]);

        // Record the status change
        return $this->statusChanges()->create([
            'from_status' => $fromResolved,
            'to_status' => $resolvedStatus,
            'changed_by' => $userId,
            'reason' => $reason,
            'changed_at' => now(),
        ]);
    }

    /**
     * Get the latest status change record.
     */
    public function latestStatusChange(): ?StatusChange
    {
        return $this->statusChanges()->first();
    }
}
