<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MagicLinkRequest;
use App\Models\User;
use App\Notifications\Auth\MagicLinkNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class MagicLinkController extends Controller
{
    /**
     * Send a magic link to the user's email.
     */
    public function store(MagicLinkRequest $request)
    {
        // Get the user by email from the request
        $user = User::where('email', $request->validated('email'))->first();

        // If no user is found, return an error message
        if (! $user) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // Generate a magic link token and send it to the user
        $magicLinkUrl = $user->createMagicLink();

        // Notify the user with the magic link
        $user->notify(new MagicLinkNotification($magicLinkUrl));

        // Redirect back with a success message
        return back()->with('status', 'A magic link has been sent to your email address.');
    }

    /**
     * Verify the magic link and log the user in.
     */
    public function verify(User $user)
    {
        // Log the user in
        Auth::login($user, true); // Remember the user

        // Regenerate the session to prevent session fixation attacks
        request()->session()->regenerate();

        // Redirect to the intended route after login
        return redirect()->intended(config('fortify.home'));
    }
}
