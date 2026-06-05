<?php

namespace App\Concerns;

use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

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
    public function contextRoles(): MorphMany
    {
        return $this->morphMany(RoleAssignment::class, 'assignable');
    }

    /**
     * Currently active context role assignments.
     */
    public function activeContextRoles(): MorphMany
    {
        return $this->morphMany(RoleAssignment::class, 'assignable')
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
        $resolvedRole = $role instanceof Role ? $role : Role::findById($role);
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

        // Grant the Spatie role on the model if it supports it
        if (method_exists($this, 'assignRole')) {
            $this->assignRole($resolvedRole);
        }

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
    ): void {
        $resolvedRole = $role instanceof Role ? $role : Role::findById($role);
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
    }

    /**
     * Determine whether the model has an active context role.
     *
     * @param  Model|null  $context  Optionally scope the check to a specific context.
     */
    public function hasContextRole(Role|int|string $role, ?Model $context = null): bool
    {
        $resolvedRole = $role instanceof Role ? $role : Role::findById($role);

        $query = $this->activeContextRoles()
            ->where('role_id', $resolvedRole->id);

        if ($context !== null) {
            $query->where('context_type', $context->getMorphClass())
                ->where('context_id', $context->getKey());
        }

        return $query->exists();
    }

    /**
     * Determine whether the model has at least one of the given active context roles.
     *
     * @param  array<Role|int|string>  $roles
     * @param  Model|null  $context  Optionally scope the check to a specific context.
     */
    public function hasAnyContextRole(array $roles, ?Model $context = null): bool
    {
        $roleIds = $this->resolveContextRoleIds($roles);

        $query = $this->activeContextRoles()
            ->whereIn('role_id', $roleIds);

        if ($context !== null) {
            $query->where('context_type', $context->getMorphClass())
                ->where('context_id', $context->getKey());
        }

        return $query->exists();
    }

    /**
     * Determine whether the model has all of the given active context roles.
     *
     * @param  array<Role|int|string>  $roles
     * @param  Model|null  $context  Optionally scope the check to a specific context.
     */
    public function hasAllContextRoles(array $roles, ?Model $context = null): bool
    {
        $roleIds = $this->resolveContextRoleIds($roles);

        $query = $this->activeContextRoles()
            ->whereIn('role_id', $roleIds);

        if ($context !== null) {
            $query->where('context_type', $context->getMorphClass())
                ->where('context_id', $context->getKey());
        }

        return $query->distinct('role_id')->count('role_id') === count($roleIds);
    }

    /**
     * Determine whether the model's active context roles exactly match the given
     * roles — no more and no less.
     *
     * @param  array<Role|int|string>  $roles
     * @param  Model|null  $context  Optionally scope the check to a specific context.
     */
    public function hasExactContextRoles(array $roles, ?Model $context = null): bool
    {
        $roleIds = $this->resolveContextRoleIds($roles);

        $query = $this->activeContextRoles();

        if ($context !== null) {
            $query->where('context_type', $context->getMorphClass())
                ->where('context_id', $context->getKey());
        }

        $activeRoleIds = $query->distinct('role_id')->pluck('role_id')->sort()->values();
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
            static fn (Role|int|string $role): int => $role instanceof Role
                ? $role->id
                : Role::findById($role)->id,
            $roles,
        );
    }
}
