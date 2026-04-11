<?php

namespace App\Modules\Central\DeveloperAccess\Http\Controllers;

use App\Enums\DeveloperAccessApplicationStatus;
use App\Features\DeveloperAccess;
use App\Http\Controllers\Controller;
use App\Models\DeveloperAccessApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Pennant\Feature;

class DeveloperAccessController extends Controller
{
    /**
     * Show the developer access landing page.
     */
    public function index(): Response
    {
        $application = DeveloperAccessApplication::where('user_id', Auth::id())->first();

        return Inertia::render('settings/developer/Index', [
            'hasDeveloperAccess' => Feature::for(Auth::user())->active(DeveloperAccess::class),
            'application'        => $application ? [
                'status'     => $application->status->value,
                'reason'     => $application->reason,
                'applied_at' => $application->applied_at?->toISOString(),
            ] : null,
        ]);
    }

    /**
     * Submit a developer access application (or re-apply after rejection).
     */
    public function apply(): RedirectResponse
    {
        $existing = DeveloperAccessApplication::where('user_id', Auth::id())->first();

        // Already approved — nothing to do
        if ($existing?->status === DeveloperAccessApplicationStatus::APPROVED) {
            return back()->with('status', 'You already have developer access.');
        }

        DeveloperAccessApplication::updateOrCreate(
            ['user_id' => Auth::id()],
            [
                'status'     => DeveloperAccessApplicationStatus::PENDING->value,
                'is_active'  => false,
                'status_by'  => null,
                'status_at'  => null,
                'reason'     => null,
                'applied_at' => now(),
            ]
        );

        return redirect()
            ->route('school.settings.developer.index')
            ->with('status', 'Your application has been submitted and is pending review.');
    }
}
