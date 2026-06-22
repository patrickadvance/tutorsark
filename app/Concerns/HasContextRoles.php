<?php

namespace App\Concerns;

use App\Enums\SchoolRole;
use App\Models\Role;
use App\Models\User;
use App\Modules\School\StaffManagement\Enums\RoleAssignmentStatus;
use App\Modules\School\StaffManagement\Models\RoleAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Provides context-scoped role management for models that can be assigned roles.
 *
 * Usage: add `use HasContextRoles;` to User (or any assignable model).
 *
 * This trait wraps Spatie's role methods to maintain a full assignment history
 * via the RoleAssignment model.
 */
trait HasContextRoles
{
    /**
     * All context role assignment history records for this model.
     */
    public function contextRoles(): HasMany
    {
        return $this->hasMany(RoleAssignment::class, 'user_id');
    }

    /**
     * Currently active context role assignments.
     */
    public function activeContextRoles(): HasMany
    {
        return $this->hasMany(RoleAssignment::class, 'user_id')
            ->where('is_active', true);
    }

    /**
     * Assign a role to this model within a given context.
     *
     * Creates a RoleAssignment history record and grants the Spatie role.
     *
     * @param  Role|int|string  $role  The role to grant.
     * @param  Model  $context  The contextual model (e.g. Department, ClassArm).
     * @param  User|null  $assignedBy  Defaults to the authenticated user.
     */
    public function assignContextRole(
        Role|int|string $role,
        Model $context,
        ?User $assignedBy = null,
    ): RoleAssignment {
        $resolvedRole = $this->resolveRole($role);
        $actorId = $assignedBy?->id ?? Auth::id();

        /** @var RoleAssignment $assignment */
        $assignment = $this->contextRoles()->create([
            'role_id' => $resolvedRole->id,
            'context_type' => $context->getMorphClass(),
            'context_id' => $context->getKey(),
            'is_active' => true,
            'assigned_by' => $actorId,
            'start_at' => now(),
        ]);

        $assignment->changeStatus(RoleAssignmentStatus::ACTIVE, $assignedBy);

        // Grant the Spatie role on the model if it supports it
        if (method_exists($this, 'assignRole')) {
            $this->assignRole($resolvedRole);
        }

        $this->syncHolderColumn($resolvedRole, $context, $this->getKey());

        return $assignment;
    }

    /**
     * Remove (terminate) all active context role assignments for a role within a context.
     *
     * Marks matching records inactive and revokes the Spatie role only if no other
     * active assignments for the same role remain across any context.
     *
     * @param  Role|int|string  $role  The role to revoke.
     * @param  Model  $context  The context in which the role was assigned.
     * @param  User|null  $terminatedBy  Defaults to the authenticated user.
     * @param  \DateTimeInterface|string|null  $endAt  Defaults to today.
     */
    public function removeContextRole(
        Role|int|string $role,
        Model $context,
        ?User $terminatedBy = null,
        \DateTimeInterface|string|null $endAt = null,
        ?string $reason = null,
    ): void {
        $resolvedRole = $this->resolveRole($role);
        $actorId = $terminatedBy?->id ?? Auth::id();

        $assignments = $this->activeContextRoles()
            ->where('role_id', $resolvedRole->id)
            ->where('context_type', $context->getMorphClass())
            ->where('context_id', $context->getKey())
            ->get();

        foreach ($assignments as $assignment) {
            $assignment->update([
                'is_active' => false,
                'terminated_by' => $actorId,
                'end_at' => $endAt ?? $assignment->end_at ?? now(),
            ]);

            $assignment->changeStatus(RoleAssignmentStatus::REVOKED, $terminatedBy, $reason);
        }

        // Revoke the Spatie role only if no active assignments for this role remain
        if (method_exists($this, 'removeRole') && $assignments->isNotEmpty()) {
            $hasOther = $this->activeContextRoles()
                ->where('role_id', $resolvedRole->id)
                ->exists();

            if (! $hasOther) {
                $this->removeRole($resolvedRole);
            }
        }

        if ($assignments->isNotEmpty()) {
            $this->syncHolderColumn($resolvedRole, $context, null);
        }
    }

    /**
     * Mirror the current holder onto the context model's denormalized FK column,
     * if the role defines one and the context model has that column.
     */
    private function syncHolderColumn(Role $role, Model $context, ?int $userId): void
    {
        $column = SchoolRole::tryFrom($role->name)?->holderColumn();

        if ($column === null || ! Schema::hasColumn($context->getTable(), $column)) {
            return;
        }

        $context->forceFill([$column => $userId])->save();
    }

    /**
     * Determine whether the model has an active context role.
     */
    public function hasContextRole(Role|int|string $role, Model $context): bool
    {
        $resolvedRole = $this->resolveRole($role);

        return $this->activeContextRoles()
            ->where('role_id', $resolvedRole->id)
            ->where('context_type', $context->getMorphClass())
            ->where('context_id', $context->getKey())
            ->exists();
    }

    /**
     * Determine whether the model has at least one of the given active context roles.
     *
     * @param  array<Role|int|string>  $roles
     */
    public function hasAnyContextRole(array $roles, Model $context): bool
    {
        $roleIds = $this->resolveContextRoleIds($roles);

        return $this->activeContextRoles()
            ->whereIn('role_id', $roleIds)
            ->where('context_type', $context->getMorphClass())
            ->where('context_id', $context->getKey())
            ->exists();
    }

    /**
     * Determine whether the model has all of the given active context roles.
     *
     * @param  array<Role|int|string>  $roles
     */
    public function hasAllContextRoles(array $roles, Model $context): bool
    {
        $roleIds = $this->resolveContextRoleIds($roles);

        return $this->activeContextRoles()
            ->whereIn('role_id', $roleIds)
            ->where('context_type', $context->getMorphClass())
            ->where('context_id', $context->getKey())
            ->distinct('role_id')
            ->count('role_id') === count($roleIds);
    }

    /**
     * Determine whether the model's active context roles exactly match the given
     * roles — no more and no less — within a given context.
     *
     * @param  array<Role|int|string>  $roles
     */
    public function hasExactContextRoles(array $roles, Model $context): bool
    {
        $roleIds = $this->resolveContextRoleIds($roles);

        $activeRoleIds = $this->activeContextRoles()
            ->where('context_type', $context->getMorphClass())
            ->where('context_id', $context->getKey())
            ->distinct('role_id')
            ->pluck('role_id')
            ->sort()
            ->values();

        $givenRoleIds = collect($roleIds)->sort()->values();

        return $activeRoleIds->toArray() === $givenRoleIds->toArray();
    }

    /**
     * Resolve an array of Role|int|string values to an array of role IDs.
     *
     * @param  array<Role|int|string>  $roles
     * @return array<int>
     */
    private function resolveContextRoleIds(array $roles): array
    {
        return array_map(
            fn (Role|int|string $role): int => $this->resolveRole($role)->id,
            $roles,
        );
    }

    private function resolveRole(Role|int|string $role): Role
    {
        if ($role instanceof Role) {
            return $role;
        }

        return is_int($role) ? Role::findById($role) : Role::findByName($role);
    }
}
