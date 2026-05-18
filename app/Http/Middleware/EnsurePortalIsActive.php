<?php

namespace App\Http\Middleware;

use App\Services\PortalResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalIsActive
{
    /**
     * Routes that bypass portal resolution.
     * Keep in sync with EnsureProfileIsComplete for consistency.
     */
    private const EXEMPT_ROUTES = [
        'school.portal.switch',
        'school.logout',
        'school.passwordless.*',
        'school.social.*',
        'school.sso.*',
        'school.invitations.*',
        'profile.complete',
        'profile.complete.store',
        'school.profile.complete',
        'school.profile.complete.store',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Only resolve portal on tenant domains (tenancy must be initialized
        // and a tenant ID must be present before we can touch user_portals).
        if ($user && tenancy()->initialized && tenant('id') && ! $request->routeIs(...self::EXEMPT_ROUTES)) {
            $resolver = new PortalResolver($request);

            $activePortal     = $resolver->resolve($user);
            $availablePortals = $resolver->getAvailablePortals($user);

            // Stash on the request so HandleInertiaRequests can read without re-resolving
            $request->attributes->set('active_portal', $activePortal);
            $request->attributes->set('available_portals', $availablePortals);
        }

        return $next($request);
    }
}
