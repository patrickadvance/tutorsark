<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class UserImpersonationController extends Controller
{
    /**
     * Generate an impersonation token and redirect to the tenant domain.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\School  $school
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function __invoke(Request $request, School $school, User $user): RedirectResponse
    {
        // Authorize the impersonation action
        $this->authorize('impersonateUsers', $school);

        // Ensure the user belongs to the school
        if (!$user->schools()->where('schools.id', $school->id)->exists()) {
            abort(403, 'User does not belong to this school.');
        }

        // Set the redirect URL (dashboard by default, or you can customize)
        $redirectUrl = '/dashboard';

        // Generate the impersonation token
        $token = tenancy()->impersonate($school, $user->id, $redirectUrl);

        // Get the primary domain for the school
        $domain = $school->domains()->first();

        if (!$domain) {
            return back()->with('error', 'School does not have a domain configured.');
        }

        // Build the impersonation URL
        $protocol = $request->secure() ? 'https' : 'http';
        $impersonationUrl = "{$protocol}://{$domain->domain}/impersonate/{$token->token}";

        // Redirect to the impersonation route on the tenant domain
        return redirect()->away($impersonationUrl);
    }
}
