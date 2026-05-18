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
            $url = route('school.profile.complete');

            session()->put('url.intended', $request->fullUrl());

            if ($request->header('X-Inertia')) {
                return Inertia::location($url);
            }

            return redirect()->to($url);
        }

        return $next($request);
    }

    private function isIncomplete($user): bool
    {
        $profile = $user->profile()->first();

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
        ] as $field) {
            if (empty($profile->$field)) {
                return true;
            }
        }

        return false;
    }
}
