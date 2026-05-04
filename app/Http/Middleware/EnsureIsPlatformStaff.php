<?php

namespace App\Http\Middleware;

use App\Enums\PlatformRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsPlatformStaff
{
    /**
     * Only users that hold at least one platform role (e.g. super-admin,
     * platform-admin, billing-manager, etc.) may access the staff domain.
     *
     * Any other authenticated user — including school admins and students
     * that share the central database — is redirected to the main site.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $platformRoles = collect(PlatformRole::cases())->map(fn (PlatformRole $r) => $r->value);

        // Check if the user has at least one of the platform roles.
        $hasRole = $user->roles()->whereIn('name', $platformRoles)->exists();

        if (! $hasRole) {
            abort(403, 'Access restricted to TutorsArk staff.');
        }

        return $next($request);
    }
}
