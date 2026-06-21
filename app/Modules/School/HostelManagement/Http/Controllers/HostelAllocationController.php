<?php

namespace App\Modules\School\HostelManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\HostelManagement\Actions\CreateHostelAllocation;
use App\Modules\School\HostelManagement\Actions\UpdateHostelAllocation;
use App\Modules\School\HostelManagement\Enums\HostelAllocationStatus;
use App\Modules\School\HostelManagement\Http\Requests\StoreHostelAllocationRequest;
use App\Modules\School\HostelManagement\Http\Requests\UpdateHostelAllocationRequest;
use App\Modules\School\HostelManagement\Models\Hostel;
use App\Modules\School\HostelManagement\Models\HostelAllocation;
use App\Modules\School\HostelManagement\Models\HostelRoom;
use App\Modules\School\HostelManagement\Permissions\HostelAllocationPermissions;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HostelAllocationController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, Hostel $hostel, HostelRoom $hostel_room): Response
    {
        $this->authorize('viewAny', HostelAllocation::class);

        $allocations = $hostel_room->allocations()
            ->with(['student:id,name,email', 'academicSession:id,name', 'term:id,name'])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $studentUserIds = StudentProfile::where('is_active', true)->pluck('user_id');

        $activeAllocationUserIds = HostelAllocation::where('status', HostelAllocationStatus::ACTIVE->value)
            ->pluck('user_id');

        $students = User::query()->whereKey($studentUserIds)
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_allocated' => $activeAllocationUserIds->contains($user->id),
            ]);

        return Inertia::render('school/modules/hostel-management/hostels/rooms/allocations/Index', [
            'hostel' => $hostel,
            'hostelRoom' => $hostel_room,
            'allocations' => $allocations,
            'allocationStatuses' => HostelAllocationStatus::options(),
            'students' => $students,
            'academicSessions' => AcademicSession::query()->select('id', 'uuid', 'name')->orderByDesc('id')->get(),
            'terms' => Term::query()->select('id', 'uuid', 'name', 'academic_session_id')->orderByDesc('id')->get(),
            'canCreate' => Auth::user()?->can(HostelAllocationPermissions::CREATE_HOSTEL_ALLOCATIONS->value),
            'canChangeStatus' => Auth::user()?->can(HostelAllocationPermissions::EDIT_HOSTEL_ALLOCATIONS->value),
        ]);
    }

    public function store(StoreHostelAllocationRequest $request, Hostel $hostel, HostelRoom $hostel_room, CreateHostelAllocation $action): RedirectResponse
    {
        $this->authorize('create', HostelAllocation::class);

        $action->handle($hostel_room, $request->validated());

        return redirect()->back()->with('success', 'Student allocated successfully.');
    }

    public function update(UpdateHostelAllocationRequest $request, Hostel $hostel, HostelRoom $hostel_room, HostelAllocation $allocation, UpdateHostelAllocation $action): RedirectResponse
    {
        $this->authorize('update', $allocation);

        $action->handle($allocation, $request->validated());

        return redirect()->back()->with('success', 'Allocation updated successfully.');
    }

    public function changeStatus(Request $request, HostelAllocation $allocation): RedirectResponse
    {
        $this->authorize('update', $allocation);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(HostelAllocationStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $allocation->changeStatus(
            HostelAllocationStatus::from($validated['status']),
            Auth::user(),
            $validated['reason'] ?? null,
        );

        if ($validated['status'] === HostelAllocationStatus::CHECKED_OUT->value) {
            $allocation->update(['checked_out_at' => now()]);
        }

        return redirect()->back()->with('success', 'Allocation status updated successfully.');
    }

    public function allAllocations(Request $request): Response
    {
        $this->authorize('viewAny', HostelAllocation::class);

        $query = HostelAllocation::with([
            'student:id,name,email',
            'room:id,uuid,hostel_id,room_number',
            'room.hostel:id,uuid,name',
            'academicSession:id,name',
            'term:id,name',
        ]);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->whereHas('student', fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('hostel_id') && $request->hostel_id !== 'all') {
            $query->whereHas('room', fn ($q) => $q->where('hostel_id', $request->integer('hostel_id')));
        }

        $allocations = $query
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('school/modules/hostel-management/hostel-allocations/Index', [
            'allocations' => $allocations,
            'allocationStatuses' => HostelAllocationStatus::options(),
            'hostels' => Hostel::query()->select('id', 'uuid', 'name')->orderBy('name')->get(),
            'canChangeStatus' => Auth::user()?->can(HostelAllocationPermissions::EDIT_HOSTEL_ALLOCATIONS->value),
            'filters' => $request->only(['search', 'status', 'hostel_id']),
        ]);
    }
}
