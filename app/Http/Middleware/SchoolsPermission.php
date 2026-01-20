<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SchoolsPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // School Id
        $schoolId = tenant('id');

        // Permission Id
        $permissionId = getPermissionsTeamId();

        // Compare both and perform tasks if it differs.
        if ($schoolId != $permissionId) {

            // Store school_id in the session
            session(['school_id' => $schoolId]);

            // Session value set on login
            setPermissionsTeamId($schoolId);

            // Check if their is an authenticated user.
            if (! empty($request->user())) {

                // Get the authenticated user
                $user = $request->user();

                // unset cached model relations so new team relations will get reloaded
                $user->unsetRelation('roles')->unsetRelation('permissions');

                // Reload the roles and permissions from the database
                $roles = $user->roles;
                $permissions = $user->permissions;

                // Set the relationships back
                $user->setRelation('roles', $roles)->setRelation('permissions', $permissions);
            }
        }

        return $next($request);
    }
}
