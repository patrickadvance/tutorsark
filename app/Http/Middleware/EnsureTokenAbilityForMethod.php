<?php

namespace App\Http\Middleware;

use App\Enums\ApiTokenAbility;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maps the HTTP method to the Sanctum token ability it requires:
 * safe methods (GET/HEAD/OPTIONS) need `read`, everything else needs `write`.
 *
 * First-party browser (session) requests carry a transient token that has every
 * ability, so this only restricts personal access tokens.
 */
class EnsureTokenAbilityForMethod
{
    public function handle(Request $request, Closure $next): Response
    {
        $ability = $request->isMethodSafe() ? ApiTokenAbility::READ : ApiTokenAbility::WRITE;

        if (! $request->user()?->tokenCan($ability->value)) {
            abort(Response::HTTP_FORBIDDEN, "This token does not have the [{$ability->value}] ability.");
        }

        return $next($request);
    }
}
