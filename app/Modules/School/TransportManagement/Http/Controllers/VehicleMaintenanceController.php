<?php

namespace App\Modules\School\TransportManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\TransportManagement\Actions\CreateVehicleMaintenance;
use App\Modules\School\TransportManagement\Actions\UpdateVehicleMaintenance;
use App\Modules\School\TransportManagement\Enums\MaintenanceStatus;
use App\Modules\School\TransportManagement\Enums\MaintenanceType;
use App\Modules\School\TransportManagement\Http\Requests\StoreVehicleMaintenanceRequest;
use App\Modules\School\TransportManagement\Http\Requests\UpdateVehicleMaintenanceRequest;
use App\Modules\School\TransportManagement\Models\Vehicle;
use App\Modules\School\TransportManagement\Models\VehicleMaintenance;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class VehicleMaintenanceController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, Vehicle $vehicle): Response
    {
        $this->authorize('viewAny', VehicleMaintenance::class);

        $query = $vehicle->maintenances()->with('recordedBy:id,name');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('service_provider', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('maintenance_type', (string) $request->string('type'));
        }

        $records = $query->latest('maintenance_date')->latest('id')->paginate(20)->withQueryString();

        $stats = [
            'total_cost'   => (float) $vehicle->maintenances()->sum('cost'),
            'open_count'   => $vehicle->maintenances()->whereIn('status', [MaintenanceStatus::SCHEDULED->value, MaintenanceStatus::IN_PROGRESS->value])->count(),
            'last_service' => $vehicle->maintenances()->where('status', MaintenanceStatus::COMPLETED->value)->latest('completed_date')->value('completed_date'),
            'next_due'     => $vehicle->maintenances()->whereNotNull('next_maintenance_date')->orderBy('next_maintenance_date')->value('next_maintenance_date'),
        ];

        return Inertia::render('school/modules/transport-management/vehicles/maintenance/Index', [
            'vehicle'            => $vehicle,
            'records'            => $records,
            'stats'              => $stats,
            'maintenanceTypes'   => MaintenanceType::options(),
            'maintenanceStatuses'=> MaintenanceStatus::options(),
            'filters'            => $request->only(['search', 'status', 'type']),
        ]);
    }

    public function store(StoreVehicleMaintenanceRequest $request, Vehicle $vehicle, CreateVehicleMaintenance $action): RedirectResponse
    {
        $this->authorize('create', VehicleMaintenance::class);

        $data = $request->validated();
        $data['recorded_by'] = Auth::id();

        $action->handle($vehicle, $data);

        return redirect()->back()->with('success', 'Maintenance record added successfully.');
    }

    public function update(UpdateVehicleMaintenanceRequest $request, Vehicle $vehicle, VehicleMaintenance $maintenance, UpdateVehicleMaintenance $action): RedirectResponse
    {
        $this->authorize('update', $maintenance);

        $action->handle($maintenance, $request->validated());

        return redirect()->back()->with('success', 'Maintenance record updated successfully.');
    }

    public function destroy(Vehicle $vehicle, VehicleMaintenance $maintenance): RedirectResponse
    {
        $this->authorize('delete', $maintenance);

        $maintenance->delete();

        return redirect()->back()->with('success', 'Maintenance record deleted.');
    }
}
