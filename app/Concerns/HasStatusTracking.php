<?php

namespace App\Concerns;

use App\Models\StatusChange;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

/**
 * @property mixed       $status
 * @property int|null    $status_by
 * @property \Illuminate\Support\Carbon|null $status_at
 */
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
     * The user who last changed the status.
     */
    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_by');
    }

    /**
     * Change the model's status, update columns, and record the change.
     *
     * @param  bool  $automated  Set to true for system/scheduled transitions so
     *                           status_by is stored as NULL rather than the
     *                           currently authenticated user.
     */
    public function changeStatus(
        string|\BackedEnum $newStatus,
        ?User $changedBy = null,
        ?string $reason = null,
        bool $automated = false,
    ): StatusChange {
        $fromStatus = $this->getRawOriginal('status') ?? $this->status;
        $resolvedStatus = $newStatus instanceof \BackedEnum ? $newStatus->value : $newStatus;
        $fromResolved = $fromStatus instanceof \BackedEnum ? $fromStatus->value : $fromStatus;

        // Automated/system changes always record NULL for the actor.
        // User-initiated changes fall back to the authenticated user when no actor is passed.
        $userId = $automated ? null : ($changedBy?->id ?? Auth::id());

        // Update the model's status columns
        $attributes = [
            'status' => $resolvedStatus,
            'status_by' => $userId,
            'status_at' => now(),
        ];

        // Sync is_active if the model supports it
        if ($this->getConnection()->getSchemaBuilder()->hasColumn($this->getTable(), 'is_active')) {
            if ($newStatus instanceof \BackedEnum) {
                $attributes['is_active'] = method_exists($newStatus, 'isActive')
                    ? call_user_func([$newStatus, 'isActive'])
                    : $newStatus->value === 'active';
            } else {
                $attributes['is_active'] = $newStatus === 'active';
            }
        }

        $this->update($attributes);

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
