<?php

namespace App\Modules\School\TransportManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\TransportManagement\Actions\CreateVehicle;
use App\Modules\School\TransportManagement\Actions\UpdateVehicle;
use App\Modules\School\TransportManagement\Enums\VehicleStatus;
use App\Modules\School\TransportManagement\Http\Requests\StoreVehicleRequest;
use App\Modules\School\TransportManagement\Http\Requests\UpdateVehicleRequest;
use App\Modules\School\TransportManagement\Models\Vehicle;
use App\Modules\School\TransportManagement\Permissions\VehiclePermissions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class VehicleController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Vehicle::class);

        $query = Vehicle::query();

        if ($request->filled('search')) {
            $search = (string) $request->string('search');

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('plate_number', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        $vehicles = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('school/modules/transport-management/vehicles/Index', [
            'vehicles' => $vehicles,
            'statuses' => VehicleStatus::options(),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function store(StoreVehicleRequest $request, CreateVehicle $action): RedirectResponse
    {
        $this->authorize('create', Vehicle::class);

        $payload = $request->validated();
        $payload['seat_capacity'] = $payload['seat_capacity'] ?? 0;
        $payload['fuel_capacity'] = $payload['fuel_capacity'] ?? 0;

        $action->handle($payload);

        return redirect()->back()->with('success', 'Vehicle created successfully.');
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle, UpdateVehicle $action): RedirectResponse
    {
        $this->authorize('update', $vehicle);

        $payload = $request->validated();
        $payload['seat_capacity'] = $payload['seat_capacity'] ?? 0;
        $payload['fuel_capacity'] = $payload['fuel_capacity'] ?? 0;

        $action->handle($vehicle, $payload);

        return redirect()->back()->with('success', 'Vehicle updated successfully.');
    }

    public function changeStatus(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->authorize('update', $vehicle);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(VehicleStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $vehicle->changeStatus(
            VehicleStatus::from($validated['status']),
            Auth::user(),
            $validated['reason'] ?? null,
        );

        return redirect()->back()->with('success', 'Vehicle status updated successfully.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $this->authorize('delete', $vehicle);

        $vehicle->delete();

        return redirect()->back()->with('success', 'Vehicle deleted successfully.');
    }

    public function show(Vehicle $vehicle): Response
    {
        $this->authorize('view', $vehicle);

        return Inertia::render('school/modules/transport-management/vehicles/Show', [
            'vehicle'      => $vehicle,
            'statuses'     => VehicleStatus::options(),
            'canEdit'      => Auth::user()?->can(VehiclePermissions::EDIT_VEHICLES->value),
            'canDelete'    => Auth::user()?->can(VehiclePermissions::DELETE_VEHICLES->value),
            'fuelLogCount' => $vehicle->fuelLogs()->count(),
            'maintenanceCount' => $vehicle->maintenances()->count(),
        ]);
    }
}
