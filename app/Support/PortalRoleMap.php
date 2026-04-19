<?php

namespace App\Support;

use App\Enums\PortalEnum;
use App\Enums\SchoolRoleEnum;

/**
 * Maps Spatie role names to their portal.
 *
 * A user's available portals are derived by collecting all distinct
 * portals that their assigned roles map to.
 */
class PortalRoleMap
{
    /**
     * Full map of role name → PortalEnum.
     *
     * @return array<string, PortalEnum>
     */
    public static function map(): array
    {
        return [
            // ── Admin portal ──────────────────────────────────────
            SchoolRoleEnum::SCHOOL_ADMIN->value => PortalEnum::ADMIN,
            SchoolRoleEnum::ADMIN->value        => PortalEnum::ADMIN,
            SchoolRoleEnum::BURSAR->value       => PortalEnum::ADMIN,
            SchoolRoleEnum::SECRETARY->value    => PortalEnum::ADMIN,

            // ── Teacher portal ────────────────────────────────────
            SchoolRoleEnum::HOD->value                     => PortalEnum::TEACHER,
            SchoolRoleEnum::DIVISION_HEAD->value           => PortalEnum::TEACHER,
            SchoolRoleEnum::CLASS_TEACHER->value           => PortalEnum::TEACHER,
            SchoolRoleEnum::SUBJECT_HEAD->value            => PortalEnum::TEACHER,
            SchoolRoleEnum::SUBJECT_TEACHER->value         => PortalEnum::TEACHER,
            SchoolRoleEnum::ASSISTANT_CLASS_TEACHER->value => PortalEnum::TEACHER,
            SchoolRoleEnum::COUNSELOR->value               => PortalEnum::TEACHER,
            SchoolRoleEnum::LIBRARIAN->value               => PortalEnum::TEACHER,
            SchoolRoleEnum::STAFF->value                   => PortalEnum::TEACHER,

            // ── Student portal ────────────────────────────────────
            SchoolRoleEnum::STUDENT->value => PortalEnum::STUDENT,

            // ── Guardian portal ───────────────────────────────────
            SchoolRoleEnum::GUARDIAN->value => PortalEnum::GUARDIAN,
        ];
    }

    /**
     * Resolve the portal for a single role name.
     * Returns null for unmapped / custom roles.
     */
    public static function portalForRole(string $roleName): ?PortalEnum
    {
        return static::map()[$roleName] ?? null;
    }

    /**
     * Get all distinct portals available for a set of role names,
     * ordered by the canonical portal priority.
     *
     * @param  array<string>  $roleNames
     * @return array<PortalEnum>
     */
    public static function portalsForRoles(array $roleNames): array
    {
        $seen    = [];
        $portals = [];

        foreach ($roleNames as $roleName) {
            $portal = static::portalForRole($roleName);

            if ($portal && ! in_array($portal->value, $seen, true)) {
                $seen[]    = $portal->value;
                $portals[] = $portal;
            }
        }

        // Sort by defined display priority
        $order = [
            PortalEnum::ADMIN->value,
            PortalEnum::TEACHER->value,
            PortalEnum::STUDENT->value,
            PortalEnum::GUARDIAN->value,
        ];

        usort($portals, fn ($a, $b) =>
            array_search($a->value, $order) - array_search($b->value, $order)
        );

        return $portals;
    }
}
