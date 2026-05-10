<?php

namespace App\Modules\Central\DeveloperAccess\Http\Controllers;

use App\Enums\DeveloperAccessApplicationStatus;
use App\Features\DeveloperAccess;
use App\Http\Controllers\Controller;
use App\Models\DeveloperAccessApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Pennant\Feature;

class DeveloperAccessApplicationController extends Controller
{
    /**
     * List all developer access applications for central admin review.
     */
    public function index(Request $request): Response
    {
        $query = DeveloperAccessApplication::with(['user', 'statusChangedBy'])
            ->when(
                $request->filled('status') && $request->status !== 'all',
                fn ($q) => $q->where('status', $request->status)
            )
            ->when(
                $request->filled('search'),
                fn ($q) => $q->whereHas('user', fn ($uq) =>
                    $uq->where('name', 'like', "%{$request->search}%")
                       ->orWhere('email', 'like', "%{$request->search}%")
                )
            )
            ->latest('applied_at');

        return Inertia::render('staff/developer-access-applications/Index', [
            'applications' => $query->paginate(20)->withQueryString(),
            'filters'      => $request->only(['status', 'search']),
            'statusCounts' => [
                'pending'  => DeveloperAccessApplication::pending()->count(),
                'approved' => DeveloperAccessApplication::approved()->count(),
                'rejected' => DeveloperAccessApplication::rejected()->count(),
            ],
        ]);
    }

    /**
     * Show a single developer access application with its full history.
     */
    public function show(DeveloperAccessApplication $application): Response
    {
        $application->load([
            'user',
            'statusChangedBy',
            'statusChanges' => fn ($q) => $q->with('changedBy')->orderByDesc('changed_at'),
        ]);

        return Inertia::render('staff/developer-access-applications/Show', [
            'application' => $application,
        ]);
    }

    /**
     * Approve a developer access application.
     */
    public function approve(DeveloperAccessApplication $application): RedirectResponse
    {
        $application->changeStatus(DeveloperAccessApplicationStatus::APPROVED);
        $application->update(['reason' => null]);

        Feature::for($application->user)->activate(DeveloperAccess::class);

        return back()->with('status', "{$application->user->name}'s developer access has been approved.");
    }

    /**
     * Reject a developer access application.
     */
    public function reject(Request $request, DeveloperAccessApplication $application): RedirectResponse
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $application->changeStatus(
            DeveloperAccessApplicationStatus::REJECTED,
            reason: $request->reason,
        );
        $application->update(['reason' => $request->reason]);

        Feature::for($application->user)->deactivate(DeveloperAccess::class);

        return back()->with('status', "{$application->user->name}'s developer access application has been rejected.");
    }
}
