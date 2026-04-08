<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Actions\CreateClassRoom;
use App\Modules\School\ClassManagement\Actions\UpdateClassRoom;
use App\Modules\School\ClassManagement\Enums\ClassRoomStatus;
use App\Modules\School\ClassManagement\Http\Requests\StoreClassRoomRequest;
use App\Modules\School\ClassManagement\Http\Requests\UpdateClassRoomRequest;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClassRoomController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ClassRoom::class);

        $query = ClassRoom::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('code', 'like', '%' . $request->search . '%')
                  ->orWhere('location', 'like', '%' . $request->search . '%');
            });
        }

        $allowedSort   = ['name', 'code', 'capacity', 'created_at'];
        $sortField     = in_array($request->get('sort'), $allowedSort, true) ? $request->get('sort') : 'name';
        $sortDirection = $request->get('direction') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sortField, $sortDirection);

        $rooms = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/class-management/rooms/Index', [
            'rooms'       => $rooms,
            'statuses'    => ClassRoomStatus::options(),
            'maxCapacity' => (int) config('school.max_students_per_class', 30),
            'filters'     => $request->only(['search', 'sort', 'direction']),
        ]);
    }

    public function store(StoreClassRoomRequest $request, CreateClassRoom $action): RedirectResponse
    {
        $this->authorize('create', ClassRoom::class);

        $action->handle($request->validated());

        return redirect()->back()
            ->with('success', 'Classroom created successfully.');
    }

    public function changeStatus(Request $request, ClassRoom $classRoom): RedirectResponse
    {
        $this->authorize('update', $classRoom);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ClassRoomStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $classRoom->changeStatus($validated['status'], Auth::user(), $validated['reason'] ?? null);

        return redirect()->back()->with('success', 'Classroom status updated successfully.');
    }

    public function update(
        UpdateClassRoomRequest $request,
        ClassRoom              $classRoom,
        UpdateClassRoom        $action
    ): RedirectResponse {
        $this->authorize('update', $classRoom);

        $action->handle($classRoom, $request->validated());

        return redirect()->back()
            ->with('success', 'Classroom updated successfully.');
    }
}
