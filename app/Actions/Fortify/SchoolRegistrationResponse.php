<?php

namespace App\Actions\Fortify;

use Laravel\Fortify\Fortify;
use Laravel\Fortify\Contracts\RegisterResponse;

class SchoolRegistrationResponse implements RegisterResponse
{
    /**
     * Create a new class instance.
     */
    public function __construct() {}

    /**
     * Create an HTTP response that represents the object.
     */
    public function toResponse($request)
    {
        // Get the subdomain from the request
        $subdomain = $request->input('subdomain');

        if ($subdomain) {
            $domain = $subdomain . '.' . config('app.domain', 'localhost');
            $protocol = config('app.secure', false) ? 'https://' : 'http://';
            $redirectUrl = $protocol . $domain . '/dashboard';

            // For Inertia requests, return a response that triggers a full page redirect
            if ($request->header('X-Inertia')) {
                return response('', 409)
                    ->header('X-Inertia-Location', $redirectUrl);
            }

            // For regular requests, redirect normally
            return redirect()->away($redirectUrl)
                ->with('success', 'Welcome! Your school has been successfully set up.');
        }

        return redirect()->intended(Fortify::redirects('register', '/dashboard'));
    }
}
