<?php

namespace App\Modules\School\SystemSettings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SchoolInfoController extends Controller
{
    public function index(): Response
    {
        /** @var School $school */
        $school = tenant();

        return Inertia::render('school/modules/system-settings/SchoolInfo', [
            'schoolInfo' => [
                'name'    => $school->name,
                'phone'   => $school->phone,
                'email'   => $school->email,
                'address' => $school->address,
                'logo'    => $school->logo,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:50'],
            'email'   => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'logo'    => ['nullable', 'image', 'max:2048', 'mimes:jpg,jpeg,png,svg,webp'],
        ]);

        /** @var School $school */
        $school = tenant();

        if ($request->hasFile('logo')) {
            // Delete old logo if it exists
            if ($school->logo) {
                $oldPath = parse_url($school->logo, PHP_URL_PATH);
                $oldPath = ltrim(preg_replace('#^/storage/#', '', $oldPath ?? ''), '/');
                Storage::disk('public')->delete($oldPath);
            }

            $path = $request->file('logo')->store('school-logos', 'public');
            $validated['logo'] = asset('storage/' . $path);
        } else {
            unset($validated['logo']);
        }

        $school->update($validated);

        return redirect()
            ->route('school.system-settings.school-info.index')
            ->with('success', 'School information updated successfully.');
    }
}
