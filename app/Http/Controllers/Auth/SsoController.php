<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SsoController extends Controller
{
    /**
     * Handle SSO Authentication.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        // Decrypt the payload from the query parameter
        $payload = decrypt($request->query('payload'));

        // Find the user by email
        $user = User::whereEmail($payload['email'])->firstOrFail();

        // If tenancy is initialized, ensure the user belongs to the specified school
        if (
            tenancy()->initialized &&
            $user
                ->schools()
                ->where('schools.id', $payload['school_id'])
                ->doesntExist()
        ) {
            abort(403, 'Unauthorized, User does not belong to the specified school.');
        }

        // Log the user in
        Auth::login($user);

        // Regenerate the session to prevent session fixation attacks
        $request->session()->regenerate();

        // Redirect to the intended route after login
        return redirect()->intended('dashboard');
    }
}
