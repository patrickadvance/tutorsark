<?php

namespace App\Modules\School\StaffManagement\Models;

use App\Concerns\Auditable;
use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\Role;
use App\Models\User;
use App\Modules\School\StaffManagement\Enums\RoleAssignmentStatus;
use Database\Factories\RoleAssignmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class RoleAssignment extends Model
{
    /** @use HasFactory<RoleAssignmentFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasStatusTracking, HasUuids;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'status' => RoleAssignmentStatus::class,
            'status_at' => 'datetime',
            'start_at' => 'datetime:Y-m-d H:i:s',
            'end_at' => 'datetime:Y-m-d H:i:s',
            'created_at' => 'datetime:Y-m-d H:i:s',
        ];
    }

    /**
     * Get the route key name for route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    /**
     * The user assigned the role.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The context in which the role applies (e.g. Department, ClassArm).
     */
    public function context(): MorphTo
    {
        return $this->morphTo('context');
    }

    /**
     * The Spatie role assigned.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * The user who created the assignment.
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * The user who terminated the assignment.
     */
    public function terminatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'terminated_by');
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    /**
     * Only active assignments.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Only terminated assignments.
     */
    public function scopeTerminated(Builder $query): void
    {
        $query->where('is_active', false);
    }

    /**
     * Assignments for a specific context model.
     */
    public function scopeForContext(Builder $query, Model $context): void
    {
        $query->where('context_type', $context->getMorphClass())
            ->where('context_id', $context->getKey());
    }
}
