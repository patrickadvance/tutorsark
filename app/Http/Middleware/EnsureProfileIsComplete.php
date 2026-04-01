<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileIsComplete
{
    /**
     * Routes exempt from the profile-completion check.
     * Listed as route name patterns (prefix-matched with routeIs).
     */
    private const EXEMPT_ROUTES = [
        'school.profile.complete',
        'school.profile.complete.store',
        'school.logout',
        'school.passwordless.*',
        'school.social.*',
        'school.sso.*',
        'school.invitations.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $this->isIncomplete($user) && ! $request->routeIs(...self::EXEMPT_ROUTES)) {
            // For Inertia requests tell it to redirect rather than returning a partial
            return redirect()->route('school.profile.complete');
        }

        return $next($request);
    }

    private function isIncomplete($user): bool
    {
        $profile = $user->loadMissing('profile')->profile;

        if (! $profile) {
            return true;
        }

        foreach ([
            'first_name',
            'last_name',
            'phone',
            'gender',
            'date_of_birth',
            'religion',
            'address',
            'city',
            'state',
            'country',
            'postal_code',
            'avatar',
        ] as $field) {
            if (empty($profile->$field)) {
                return true;
            }
        }

        return false;
    }
}
