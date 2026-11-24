<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tenant membership check for authenticated API requests.
 *
 * A Sanctum token belongs to a user, not a school, and users may belong to several
 * schools. Presenting a valid token on another school's domain must therefore be
 * rejected here, before any role or policy check runs (experiment E1: token tampering).
 */
class EnsureUserBelongsToSchool
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! tenancy()->initialized || ! $user->belongsToCurrentSchool()) {
            abort(Response::HTTP_FORBIDDEN, 'You are not a member of this school.');
        }

        return $next($request);
    }
}
