<?php

namespace App\Modules\School\TransportManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\TransportManagement\Actions\CreateDriverProfile;
use App\Modules\School\TransportManagement\Actions\UpdateDriverProfile;
use App\Modules\School\TransportManagement\Http\Requests\StoreDriverProfileRequest;
use App\Modules\School\TransportManagement\Http\Requests\UpdateDriverProfileRequest;
use App\Modules\School\TransportManagement\Models\DriverProfile;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DriverProfileController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', DriverProfile::class);

        $query = DriverProfile::query()
            ->with(['user:id,name,email']);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');

            $query->where(function ($q) use ($search) {
                $q->where('license_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $driverProfiles = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('school/modules/transport-management/driver-profiles/Index', [
            'driverProfiles' => $driverProfiles,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function store(StoreDriverProfileRequest $request, CreateDriverProfile $action): RedirectResponse
    {
        $this->authorize('create', DriverProfile::class);

        $action->handle($request->validated());

        return redirect()->back()->with('success', 'Driver profile created successfully.');
    }

    public function update(UpdateDriverProfileRequest $request, DriverProfile $driver_profile, UpdateDriverProfile $action): RedirectResponse
    {
        $this->authorize('update', $driver_profile);

        $action->handle($driver_profile, $request->validated());

        return redirect()->back()->with('success', 'Driver profile updated successfully.');
    }

    public function destroy(DriverProfile $driver_profile): RedirectResponse
    {
        $this->authorize('update', $driver_profile);

        $driver_profile->update(['is_active' => false]);

        return redirect()->back()->with('success', 'Driver profile deactivated successfully.');
    }

    public function activate(DriverProfile $driver_profile): RedirectResponse
    {
        $this->authorize('update', $driver_profile);

        $driver_profile->update(['is_active' => true]);

        return redirect()->back()->with('success', 'Driver profile activated successfully.');
    }
}
