<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Actions\CreateClassRoom;
use App\Modules\School\ClassManagement\Actions\UpdateClassRoom;
use App\Modules\School\ClassManagement\Http\Requests\StoreClassRoomRequest;
use App\Modules\School\ClassManagement\Http\Requests\UpdateClassRoomRequest;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $sortField     = $request->get('sort', 'name');
        $sortDirection = $request->get('direction', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $rooms = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/class-management/rooms/Index', [
            'rooms'   => $rooms,
            'filters' => $request->only(['search', 'sort', 'direction']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', ClassRoom::class);

        return Inertia::render('school/modules/class-management/rooms/Form');
    }

    public function store(StoreClassRoomRequest $request, CreateClassRoom $action): RedirectResponse
    {
        $this->authorize('create', ClassRoom::class);

        $action->handle($request->validated());

        return redirect()->route('school.class-management.class-rooms.index')
            ->with('success', 'Classroom created successfully.');
    }

    public function show(ClassRoom $classRoom): Response
    {
        $this->authorize('view', $classRoom);

        return Inertia::render('school/modules/class-management/rooms/Show', [
            'room' => $classRoom,
        ]);
    }

    public function edit(ClassRoom $classRoom): Response
    {
        $this->authorize('update', $classRoom);

        return Inertia::render('school/modules/class-management/rooms/Form', [
            'room' => $classRoom,
        ]);
    }

    public function update(
        UpdateClassRoomRequest $request,
        ClassRoom              $classRoom,
        UpdateClassRoom        $action
    ): RedirectResponse {
        $this->authorize('update', $classRoom);

        $action->handle($classRoom, $request->validated());

        return redirect()->route('school.class-management.class-rooms.index')
            ->with('success', 'Classroom updated successfully.');
    }

    public function destroy(ClassRoom $classRoom): RedirectResponse
    {
        $this->authorize('delete', $classRoom);

        $classRoom->delete();

        return redirect()->route('school.class-management.class-rooms.index')
            ->with('success', 'Classroom deleted successfully.');
    }
}
