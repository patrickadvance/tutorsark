<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $schools = $user->schools()
            ->with('domains')
            ->orderBy('name')
            ->get()
            ->map(fn ($school) => [
                'id'     => $school->id,
                'name'   => $school->name,
                'logo'   => $school->logo,
                'domain' => optional($school->domains()->first())->domain,
            ]);

        return Inertia::render('Dashboard', [
            'schools' => $schools,
        ]);
    }
}
