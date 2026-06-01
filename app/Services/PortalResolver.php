<?php

namespace App\Services;

use App\Enums\PortalEnum;
use App\Models\User;
use App\Models\UserPortal;
use App\Support\PortalRoleMap;
use Illuminate\Http\Request;

/**
 * Resolves and persists the active portal for a user within the current tenant.
 *
 * Resolution order:
 *   1. Session cache (namespaced per school to prevent cross-tenant bleed)
 *   2. user_portals DB record for this user + school
 *   3. First portal derived from user's Spatie roles → persisted to DB + session
 *
 * Fallback: PortalEnum::ADMIN if no roles map to any portal.
 */
class PortalResolver
{
    public function __construct(private readonly Request $request) {}

    /**
     * Resolve the active portal, setting session + DB as needed.
     */
    public function resolve(User $user): PortalEnum
    {
        $available = $this->getAvailablePortals($user);
        $sessionKey = $this->sessionKey();

        // 1. Session cache hit — validate it's still available for this user
        $fromSession = $this->request->session()->get($sessionKey);
        if ($fromSession) {
            $portal = PortalEnum::tryFrom($fromSession);
            if ($portal && in_array($portal, $available, true)) {
                return $portal;
            }
        }

        // 2. DB record
        $record = UserPortal::query()
            ->where('user_id', '=', $user->id)
            ->where('school_id', '=', tenant('id'))
            ->first();

        if ($record && in_array($record->portal, $available, true)) {
            $this->setSession($record->portal->value);

            return $record->portal;
        }

        // 3. Derive from roles and persist
        $portal = $available[0] ?? PortalEnum::GENERAL;
        $this->persist($user, $portal);

        return $portal;
    }

    /**
     * Switch the user to a different portal.
     * Aborts with 403 if the portal is not in the user's available set.
     */
    public function switchTo(User $user, PortalEnum $portal): void
    {
        $available = $this->getAvailablePortals($user);

        abort_unless(
            in_array($portal, $available, true),
            403,
            "You do not have access to the {$portal->label()} portal."
        );

        $this->persist($user, $portal);
    }

    /**
     * All portals this user can access in the current tenant,
     * derived from their Spatie role assignments.
     *
     * @return array<PortalEnum>
     */
    public function getAvailablePortals(User $user): array
    {
        $roleNames = $user->roles->pluck('name')->toArray();
        $portals = PortalRoleMap::portalsForRoles($roleNames);

        return empty($portals) ? [PortalEnum::GENERAL] : $portals;
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function persist(User $user, PortalEnum $portal): void
    {
        UserPortal::updateOrCreate(
            [
                'user_id' => $user->id,
                'school_id' => tenant('id'),
            ],
            ['portal' => $portal->value]
        );

        $this->setSession($portal->value);
    }

    private function setSession(string $portalValue): void
    {
        $this->request->session()->put($this->sessionKey(), $portalValue);
    }

    /**
     * Namespace the session key per school so switching tenants
     * does not bleed a stale portal from a previous school.
     */
    private function sessionKey(): string
    {
        return 'portal.'.tenant('id');
    }
}
