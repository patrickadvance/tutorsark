<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Actions\CreateClassArm;
use App\Modules\School\ClassManagement\Actions\UpdateClassArm;
use App\Modules\School\ClassManagement\Http\Requests\StoreClassArmRequest;
use App\Modules\School\ClassManagement\Http\Requests\UpdateClassArmRequest;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClassArmController extends Controller
{
    use AuthorizesRequests;

    public function show(ClassArm $class_arm): Response
    {
        $this->authorize('view', $class_arm);

        $class_arm->load(['schoolClass.division', 'classRoom']);

        $assignedRoomIds = ClassArm::whereNotNull('class_room_id')
            ->where('id', '!=', $class_arm->id)
            ->pluck('class_room_id');

        $rooms = ClassRoom::orderBy('name')
            ->whereNotIn('id', $assignedRoomIds)
            ->get(['id', 'name', 'code']);

        return Inertia::render('school/modules/class-management/arms/Show', [
            'arm'   => $class_arm,
            'rooms' => $rooms,
        ]);
    }

    public function store(StoreClassArmRequest $request, CreateClassArm $action): RedirectResponse
    {
        $this->authorize('create', ClassArm::class);

        $action->handle($request->validated());

        return redirect()->back()->with('success', 'Class arm created successfully.');
    }

    public function update(
        UpdateClassArmRequest $request,
        ClassArm              $class_arm,
        UpdateClassArm        $action
    ): RedirectResponse {
        $this->authorize('update', $class_arm);

        $action->handle($class_arm, $request->validated());

        return redirect()->back()->with('success', 'Class arm updated successfully.');
    }

    public function destroy(ClassArm $class_arm): RedirectResponse
    {
        $this->authorize('delete', $class_arm);

        $class_arm->delete();

        return redirect()->back()->with('success', 'Class arm deleted successfully.');
    }
}
