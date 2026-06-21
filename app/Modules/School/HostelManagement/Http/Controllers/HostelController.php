<?php

namespace App\Modules\School\HostelManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\HostelManagement\Actions\CreateHostel;
use App\Modules\School\HostelManagement\Actions\UpdateHostel;
use App\Modules\School\HostelManagement\Enums\HostelGender;
use App\Modules\School\HostelManagement\Enums\HostelRoomStatus;
use App\Modules\School\HostelManagement\Enums\HostelStatus;
use App\Modules\School\HostelManagement\Http\Requests\StoreHostelRequest;
use App\Modules\School\HostelManagement\Http\Requests\UpdateHostelRequest;
use App\Modules\School\HostelManagement\Models\Hostel;
use App\Modules\School\HostelManagement\Permissions\HostelPermissions;
use App\Modules\School\HostelManagement\Permissions\HostelRoomPermissions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HostelController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Hostel::class);

        $query = Hostel::query()->withCount('rooms');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        $hostels = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('school/modules/hostel-management/hostels/Index', [
            'hostels' => $hostels,
            'statuses' => HostelStatus::options(),
            'genders' => HostelGender::options(),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function store(StoreHostelRequest $request, CreateHostel $action): RedirectResponse
    {
        $this->authorize('create', Hostel::class);

        $action->handle($request->validated());

        return redirect()->back()->with('success', 'Hostel created successfully.');
    }

    public function update(UpdateHostelRequest $request, Hostel $hostel, UpdateHostel $action): RedirectResponse
    {
        $this->authorize('update', $hostel);

        $action->handle($hostel, $request->validated());

        return redirect()->back()->with('success', 'Hostel updated successfully.');
    }

    public function destroy(Hostel $hostel): RedirectResponse
    {
        $this->authorize('delete', $hostel);

        $hostel->delete();

        return redirect()->back()->with('success', 'Hostel deleted successfully.');
    }

    public function changeStatus(Request $request, Hostel $hostel): RedirectResponse
    {
        $this->authorize('update', $hostel);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(HostelStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $hostel->changeStatus(
            HostelStatus::from($validated['status']),
            Auth::user(),
            $validated['reason'] ?? null,
        );

        return redirect()->back()->with('success', 'Hostel status updated successfully.');
    }

    public function show(Hostel $hostel): Response
    {
        $this->authorize('view', $hostel);

        $hostel->load('warden:id,name');

        return Inertia::render('school/modules/hostel-management/hostels/Show', [
            'hostel' => $hostel,
            'statuses' => HostelStatus::options(),
            'roomStatuses' => HostelRoomStatus::options(),
            'canEdit' => Auth::user()?->can(HostelPermissions::EDIT_HOSTELS->value),
            'canDelete' => Auth::user()?->can(HostelPermissions::DELETE_HOSTELS->value),
            'canManageRooms' => Auth::user()?->can(HostelRoomPermissions::CREATE_HOSTEL_ROOMS->value),
            'roomCount' => $hostel->rooms()->count(),
        ]);
    }
}
