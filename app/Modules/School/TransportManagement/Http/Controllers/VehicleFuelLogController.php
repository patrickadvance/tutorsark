<?php

namespace App\Modules\School\TransportManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\TransportManagement\Actions\CreateVehicleFuelLog;
use App\Modules\School\TransportManagement\Actions\UpdateVehicleFuelLog;
use App\Modules\School\TransportManagement\Http\Requests\StoreVehicleFuelLogRequest;
use App\Modules\School\TransportManagement\Http\Requests\UpdateVehicleFuelLogRequest;
use App\Modules\School\TransportManagement\Models\Vehicle;
use App\Modules\School\TransportManagement\Models\VehicleFuelLog;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class VehicleFuelLogController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, Vehicle $vehicle): Response
    {
        $this->authorize('viewAny', VehicleFuelLog::class);

        $query = $vehicle->fuelLogs()
            ->with('recordedBy:id,name');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('fuel_station', 'like', "%{$search}%")
                    ->orWhere('fuel_type', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $logs = $query->latest('fueled_at')->latest('id')->paginate(20)->withQueryString();

        $stats = [
            'total_cost'     => (float) $vehicle->fuelLogs()->sum('total_cost'),
            'total_liters'   => (float) $vehicle->fuelLogs()->sum('quantity'),
            'avg_cost_liter' => $vehicle->fuelLogs()->whereNotNull('unit_price')->avg('unit_price'),
            'last_logged_at' => $vehicle->fuelLogs()->latest('fueled_at')->value('fueled_at'),
        ];

        return Inertia::render('school/modules/transport-management/vehicles/fuel-logs/Index', [
            'vehicle' => $vehicle,
            'logs'    => $logs,
            'stats'   => $stats,
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(StoreVehicleFuelLogRequest $request, Vehicle $vehicle, CreateVehicleFuelLog $action): RedirectResponse
    {
        $this->authorize('create', VehicleFuelLog::class);

        $data = $request->validated();
        $data['recorded_by'] = Auth::id();

        $action->handle($vehicle, $data);

        return redirect()->back()->with('success', 'Fuel log added successfully.');
    }

    public function update(UpdateVehicleFuelLogRequest $request, Vehicle $vehicle, VehicleFuelLog $fuelLog, UpdateVehicleFuelLog $action): RedirectResponse
    {
        $this->authorize('update', $fuelLog);

        $action->handle($fuelLog, $request->validated());

        return redirect()->back()->with('success', 'Fuel log updated successfully.');
    }

    public function destroy(Vehicle $vehicle, VehicleFuelLog $fuelLog): RedirectResponse
    {
        $this->authorize('delete', $fuelLog);

        $fuelLog->delete();

        return redirect()->back()->with('success', 'Fuel log deleted.');
    }
}
