<?php

namespace App\Modules\School\HostelManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\HostelManagement\Actions\CreateHostelRoom;
use App\Modules\School\HostelManagement\Actions\UpdateHostelRoom;
use App\Modules\School\HostelManagement\Enums\HostelAllocationStatus;
use App\Modules\School\HostelManagement\Enums\HostelRoomStatus;
use App\Modules\School\HostelManagement\Http\Requests\StoreHostelRoomRequest;
use App\Modules\School\HostelManagement\Http\Requests\UpdateHostelRoomRequest;
use App\Modules\School\HostelManagement\Models\Hostel;
use App\Modules\School\HostelManagement\Models\HostelRoom;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HostelRoomController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, Hostel $hostel): Response
    {
        $this->authorize('viewAny', HostelRoom::class);

        $query = $hostel->rooms()
            ->withCount(['activeAllocations as occupants_count']);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');

            $query->where(function ($q) use ($search) {
                $q->where('room_number', 'like', "%{$search}%")
                    ->orWhere('floor', 'like', "%{$search}%")
                    ->orWhere('room_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        $rooms = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('school/modules/hostel-management/hostels/rooms/Index', [
            'hostel' => $hostel,
            'rooms' => $rooms,
            'statuses' => HostelRoomStatus::options(),
            'allocationStatuses' => HostelAllocationStatus::options(),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function store(StoreHostelRoomRequest $request, Hostel $hostel, CreateHostelRoom $action): RedirectResponse
    {
        $this->authorize('create', HostelRoom::class);

        $action->handle($hostel, $request->validated());

        return redirect()->back()->with('success', 'Hostel room created successfully.');
    }

    public function update(UpdateHostelRoomRequest $request, Hostel $hostel, HostelRoom $hostel_room, UpdateHostelRoom $action): RedirectResponse
    {
        $this->authorize('update', $hostel_room);

        $action->handle($hostel_room, $request->validated());

        return redirect()->back()->with('success', 'Hostel room updated successfully.');
    }

    public function destroy(Hostel $hostel, HostelRoom $hostel_room): RedirectResponse
    {
        $this->authorize('delete', $hostel_room);

        $hostel_room->delete();

        return redirect()->back()->with('success', 'Hostel room deleted successfully.');
    }

    public function changeStatus(Request $request, Hostel $hostel, HostelRoom $hostel_room): RedirectResponse
    {
        $this->authorize('update', $hostel_room);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(HostelRoomStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $hostel_room->changeStatus(
            HostelRoomStatus::from($validated['status']),
            Auth::user(),
            $validated['reason'] ?? null,
        );

        return redirect()->back()->with('success', 'Hostel room status updated successfully.');
    }
}
