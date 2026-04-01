<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'profile' => $request->user()->load('profile')->profile,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Update the user's display name
        $request->user()->fill(['name' => $validated['name']]);
        $request->user()->save();

        // Upsert the extended profile
        $profileFields = array_filter(
            array_intersect_key($validated, array_flip([
                'first_name', 'last_name', 'other_names',
                'bio', 'phone', 'address', 'city', 'state',
                'country', 'postal_code', 'date_of_birth', 'gender', 'religion',
            ])),
            fn ($v) => $v !== null,
        );

        $request->user()->profile()
            ->updateOrCreate(['user_id' => $request->user()->id], $profileFields);

        return back();
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
