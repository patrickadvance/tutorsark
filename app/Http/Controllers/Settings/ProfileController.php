<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\School;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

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

    /**
     * Show the profile completion page (shown once after first login).
     */
    public function complete(Request $request): Response
    {
        return Inertia::render('profile/Complete', [
            'profile' => $request->user()->load('profile')->profile,
        ]);
    }

    /**
     * Save the completed profile and continue into the app.
     */
    public function completeStore(Request $request): SymfonyResponse
    {
        $validated = $request->validate([
            'avatar'        => ['nullable', 'file', 'image', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
            'first_name'    => ['required', 'string', 'max:255'],
            'last_name'     => ['required', 'string', 'max:255'],
            'phone'         => ['required', 'string', 'max:50'],
            'gender'        => ['required', 'string', 'in:' . implode(',', \App\Enums\Gender::values())],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'religion'      => ['required', 'string', 'in:' . implode(',', \App\Enums\Religion::values())],
            'address'       => ['required', 'string', 'max:255'],
            'city'          => ['required', 'string', 'max:100'],
            'state'         => ['required', 'string', 'max:100'],
            'country'       => ['required', 'string', 'max:100'],
            'postal_code'   => ['nullable', 'string', 'max:20'],
        ]);

        // Handle avatar file upload
        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $validated['avatar'] = asset('storage/' . $path);
        } else {
            unset($validated['avatar']);
        }

        $request->user()->profile()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated,
        );

        // Sync the display name if it still looks like a raw email/placeholder
        $user = $request->user();
        if (! $user->name || $user->name === $user->email) {
            $user->update([
                'name' => trim($validated['first_name'] . ' ' . $validated['last_name'])
            ]);
        }

        // Redirect back to wherever the user came from (stored by the middleware),
        // falling back to the school dashboard (school domain) or the main dashboard.
        if (tenancy()->initialized) {
            // School domain: stay on same domain — plain redirect, no CORS concern.
            $fallback = route('school.dashboard');
            $target   = session()->pull('url.intended', $fallback);

            return redirect()->to($target);
        }

        // Central domain: cross-domain redirect to school requires Inertia::location()
        // so the browser performs a full-page navigation (XHR redirects are CORS-blocked).
        $fallback = route('dashboard');

        if ($user->current_school_id) {
            $school = School::query()->find($user->current_school_id);
            $domain = $school?->domains()->first();

            if ($domain) {
                $scheme   = config('app.secure') ? 'https' : 'http';
                $fallback = "{$scheme}://{$domain->domain}/dashboard";
            }
        }

        $target = session()->pull('url.intended', $fallback);

        return Inertia::location($target);
    }
}
