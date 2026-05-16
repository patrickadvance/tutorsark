<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileIsComplete
{
    /**
     * Routes exempt from the profile-completion check.
     * Listed as route name patterns (prefix-matched with routeIs).
     */
    private const EXEMPT_ROUTES = [
        'profile.complete',
        'profile.complete.store',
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
            // Redirect to profile completion page. We use the 'intended' URL in the session to ensure that after completing their profile, the user is redirected to where they originally intended to go.
            $url = route('profile.complete');

            // For Inertia requests, we must use the session to persist the intended URL across the redirect.
            session()->put('url.intended', $request->fullUrl());

            // Use Inertia::location() for XHR requests so the browser performs a
            // full-page navigation cross-domain (bypasses CORS on XHR redirects).
            if ($request->header('X-Inertia')) {
                return Inertia::location($url);
            }

            return redirect()->to($url);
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
