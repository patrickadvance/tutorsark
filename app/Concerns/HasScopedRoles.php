<?php

namespace App\Concerns;

use App\Models\Role;
use App\Models\ScopedRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Attach this trait to the **User** model to enable model-scoped roles.
 *
 * A user can hold different Spatie roles in the context of different models:
 *   $user->assignScopedRole('teacher', $department);
 *   $user->assignScopedRole('hod',     $otherDepartment);
 *   $user->hasScopedRole('teacher', $department);          // true
 *   $user->hasScopedPermission('edit articles', $department); // checks via role→permissions
 *
 * The target model **must** use Spatie's HasRoles trait so that it can
 * own a set of roles. Only roles the model itself holds (via Spatie)
 * can be assigned to a user for that model.
 *
 * Role assignments are never hard-deleted — they are deactivated
 * (is_active = false) so the full history is preserved.
 */
trait HasScopedRoles
{
    // ──────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────

    /**
     * All scoped role assignments for this user (active and inactive).
     */
    public function scopedRoleEntries(): HasMany
    {
        return $this->hasMany(ScopedRole::class);
    }

    /**
     * Active Spatie roles through the scoped_roles pivot table.
     */
    public function scopedRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'scoped_roles')
            ->withPivot(['roleable_type', 'roleable_id', 'is_active', 'status'])
            ->wherePivot('is_active', true);
    }

    // ──────────────────────────────────────────────
    // Assign / Revoke
    // ──────────────────────────────────────────────

    /**
     * Assign one or more roles to the user for a specific model.
     *
     * If the assignment already exists but was revoked, it is reactivated.
     * Only roles that the model itself holds (via Spatie HasRoles) are
     * allowed. An InvalidArgumentException is thrown otherwise.
     *
     * @param  string|int|Role|array  $roles  Role name(s), id(s) or model(s)
     * @param  Model                  $model  The contextual model (Department, AcademicClass …)
     * @return $this
     *
     * @throws \LogicException          If the model does not use HasRoles.
     * @throws \InvalidArgumentException If a role is not held by the model.
     */
    public function assignScopedRole(string|int|Role|array $roles, Model $model): static
    {
        $this->ensureModelSupportsRoles($model);

        foreach ($this->resolveRoles($roles) as $role) {
            if (! $model->hasRole($role)) {
                throw new \InvalidArgumentException(
                    "Cannot assign role '{$role->name}' — "
                    . class_basename($model) . " does not have this role."
                );
            }

            $entry = ScopedRole::firstOrCreate([
                'user_id'       => $this->getKey(),
                'role_id'       => $role->getKey(),
                'roleable_type' => $model->getMorphClass(),
                'roleable_id'   => $model->getKey(),
            ]);

            if (! $entry->is_active) {
                $entry->update([
                    'is_active' => true,
                    'status' => \App\Enums\ScopedRoleStatus::ACTIVE,
                    'status_by' => null,
                    'status_at' => now(),
                ]);
            }
        }

        return $this;
    }

    /**
     * Revoke (deactivate) one or more scoped roles from the user.
     *
     * The record is preserved for audit — only is_active is set to false.
     *
     * @param  string|int|Role|array  $roles
     * @param  Model                  $model
     * @return $this
     */
    public function revokeScopedRole(string|int|Role|array $roles, Model $model): static
    {
        $roleIds = $this->resolveRoles($roles)->pluck('id');

        ScopedRole::where('user_id', $this->getKey())
            ->where('roleable_type', $model->getMorphClass())
            ->where('roleable_id', $model->getKey())
            ->whereIn('role_id', $roleIds)
            ->active()
            ->update(['is_active' => false]);

        return $this;
    }

    /**
     * Sync scoped roles: activate the supplied set, revoke the rest.
     *
     * @param  string|int|Role|array  $roles
     * @param  Model                  $model
     * @return $this
     */
    public function syncScopedRoles(string|int|Role|array $roles, Model $model): static
    {
        $this->ensureModelSupportsRoles($model);

        $desiredRoleIds = empty($roles)
            ? collect()
            : $this->resolveRoles($roles)->pluck('id');

        // Revoke any currently active roles that are NOT in the desired set
        ScopedRole::where('user_id', $this->getKey())
            ->where('roleable_type', $model->getMorphClass())
            ->where('roleable_id', $model->getKey())
            ->active()
            ->when($desiredRoleIds->isNotEmpty(), fn ($q) => $q->whereNotIn('role_id', $desiredRoleIds))
            ->update(['is_active' => false]);

        // Assign (create or reactivate) the desired roles
        if ($desiredRoleIds->isNotEmpty()) {
            $this->assignScopedRole(
                Role::whereIn('id', $desiredRoleIds)->get()->all(),
                $model
            );
        }

        return $this;
    }

    // ──────────────────────────────────────────────
    // Query / Check
    // ──────────────────────────────────────────────

    /**
     * Get all active Spatie Role models the user holds for a given model.
     *
     * @param  Model  $model
     * @return Collection<int, Role>
     */
    public function getScopedRoles(Model $model): Collection
    {
        return $this->scopedRoles()
            ->wherePivot('roleable_type', $model->getMorphClass())
            ->wherePivot('roleable_id', $model->getKey())
            ->get();
    }

    /**
     * Check whether the user holds **any** of the given active role(s) for a model.
     *
     * @param  string|int|Role|array  $roles
     * @param  Model                  $model
     * @return bool
     */
    public function hasScopedRole(string|int|Role|array $roles, Model $model): bool
    {
        $roleIds = $this->resolveRoles($roles)->pluck('id');

        return ScopedRole::where('user_id', $this->getKey())
            ->where('roleable_type', $model->getMorphClass())
            ->where('roleable_id', $model->getKey())
            ->whereIn('role_id', $roleIds)
            ->active()
            ->exists();
    }

    /**
     * Check whether the user holds **all** of the given active role(s) for a model.
     *
     * @param  array  $roles
     * @param  Model  $model
     * @return bool
     */
    public function hasAllScopedRoles(array $roles, Model $model): bool
    {
        $roleIds = $this->resolveRoles($roles)->pluck('id');

        $assignedCount = ScopedRole::where('user_id', $this->getKey())
            ->where('roleable_type', $model->getMorphClass())
            ->where('roleable_id', $model->getKey())
            ->whereIn('role_id', $roleIds)
            ->active()
            ->distinct('role_id')
            ->count('role_id');

        return $assignedCount === $roleIds->count();
    }

    /**
     * Check whether the user has a permission (through any of their
     * active scoped roles) for a specific model.
     *
     * @param  string  $permission  Permission name (or wildcard)
     * @param  Model   $model
     * @return bool
     */
    public function hasScopedPermission(string $permission, Model $model): bool
    {
        return $this->getScopedRoles($model)
            ->contains(fn (Role $role) => $role->hasPermissionTo($permission));
    }

    /**
     * Alias for hasScopedPermission.
     */
    public function hasPermissionFor(string $permission, Model $model): bool
    {
        return $this->hasScopedPermission($permission, $model);
    }

    /**
     * Get all model instances (of a given class) where this user holds an active role.
     *
     * Usage: $user->getModelsWithScopedRole('hod', Department::class)
     *
     * @param  string|int|Role  $role
     * @param  string           $modelClass  Fully-qualified class name
     * @return Collection
     */
    public function getModelsWithScopedRole(string|int|Role $role, string $modelClass): Collection
    {
        $role = $this->resolveRoles($role)->first();

        if (! $role) {
            return collect();
        }

        $ids = ScopedRole::where('user_id', $this->getKey())
            ->where('role_id', $role->getKey())
            ->where('roleable_type', (new $modelClass)->getMorphClass())
            ->active()
            ->pluck('roleable_id');

        return $modelClass::whereIn((new $modelClass)->getKeyName(), $ids)->get();
    }

    // ──────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────

    /**
     * Ensure the target model uses Spatie's HasRoles trait.
     *
     * @throws \LogicException
     */
    protected function ensureModelSupportsRoles(Model $model): void
    {
        if (! method_exists($model, 'hasRole')) {
            throw new \LogicException(
                class_basename($model)
                . ' must use the HasRoles trait to support scoped role assignment.'
            );
        }
    }

    /**
     * Resolve mixed role input into a collection of Role models.
     *
     * @param  string|int|Role|array  $roles
     * @return Collection<int, Role>
     */
    protected function resolveRoles(string|int|Role|array $roles): Collection
    {
        $roles = is_array($roles) ? $roles : [$roles];

        return collect($roles)->map(function ($role) {
            if ($role instanceof Role) {
                return $role;
            }

            if (is_int($role)) {
                return Role::findById($role);
            }

            return Role::findByName($role);
        })->filter();
    }
}
