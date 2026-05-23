<?php

namespace App\Modules\School\TransportManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\TransportManagement\Actions\CreateTransportRoute;
use App\Modules\School\TransportManagement\Actions\UpdateTransportRoute;
use App\Modules\School\TransportManagement\Enums\TransportRouteStatus;
use App\Modules\School\TransportManagement\Http\Requests\StoreTransportRouteRequest;
use App\Modules\School\TransportManagement\Http\Requests\UpdateTransportRouteRequest;
use App\Modules\School\TransportManagement\Models\TransportRoute;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TransportRouteController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', TransportRoute::class);

        $query = TransportRoute::query();

        if ($request->filled('search')) {
            $search = (string) $request->string('search');

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('start_location', 'like', "%{$search}%")
                    ->orWhere('end_location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        $transportRoutes = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('school/modules/transport-management/transport-routes/Index', [
            'transportRoutes' => $transportRoutes,
            'statuses' => TransportRouteStatus::options(),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function store(StoreTransportRouteRequest $request, CreateTransportRoute $action): RedirectResponse
    {
        $this->authorize('create', TransportRoute::class);

        $action->handle($request->validated());

        return redirect()->back()->with('success', 'Transport route created successfully.');
    }

    public function update(UpdateTransportRouteRequest $request, TransportRoute $transport_route, UpdateTransportRoute $action): RedirectResponse
    {
        $this->authorize('update', $transport_route);

        $action->handle($transport_route, $request->validated());

        return redirect()->back()->with('success', 'Transport route updated successfully.');
    }

    public function destroy(TransportRoute $transport_route): RedirectResponse
    {
        $this->authorize('delete', $transport_route);

        $transport_route->delete();

        return redirect()->back()->with('success', 'Transport route deleted successfully.');
    }

    public function changeStatus(Request $request, TransportRoute $transport_route): RedirectResponse
    {
        $this->authorize('update', $transport_route);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TransportRouteStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $transport_route->changeStatus(
            TransportRouteStatus::from($validated['status']),
            Auth::user(),
            $validated['reason'] ?? null,
        );

        return redirect()->back()->with('success', 'Transport route status updated successfully.');
    }
}
