<?php

namespace App\Modules\School\SessionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\SessionManagement\Http\Requests\StoreAcademicClassRequest;
use App\Modules\School\SessionManagement\Http\Requests\UpdateAcademicClassRequest;
use App\Modules\School\SessionManagement\Models\AcademicClass;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AcademicClassController extends Controller
{
    use AuthorizesRequests;

    public function index(AcademicSession $session): Response
    {
        $this->authorize('viewAny', AcademicClass::class);

        $session->load('academicClasses.arm.schoolClass', 'academicClasses.classRoom');

        $assignedArmIds  = $session->academicClasses->pluck('class_arm_id');
        $assignedRoomIds = $session->academicClasses->pluck('class_room_id')->filter();

        $availableArms = ClassArm::with('schoolClass')
            ->whereNotIn('id', $assignedArmIds)
            ->orderBy('id')
            ->get()
            ->map(fn (ClassArm $arm) => [
                'id'    => $arm->id,
                'label' => $arm->schoolClass->name . ' — ' . $arm->name,
            ]);

        $availableRooms = ClassRoom::whereNotIn('id', $assignedRoomIds)
            ->orderBy('name')
            ->get()
            ->map(fn (ClassRoom $room) => [
                'id'   => $room->id,
                'name' => $room->name,
            ]);

        return Inertia::render('school/modules/session-management/sessions/academic-classes/Index', [
            'session'        => $session->only(['id', 'uuid', 'name', 'status', 'max_terms']),
            'classes'        => $session->academicClasses->map(fn (AcademicClass $c) => [
                'uuid'      => $c->uuid,
                'name'      => $c->name,
                'status'    => $c->status,
                'arm'       => [
                    'id'    => $c->arm->id,
                    'label' => $c->arm->schoolClass->name . ' — ' . $c->arm->name,
                ],
                'classRoom' => $c->classRoom ? [
                    'id'   => $c->classRoom->id,
                    'name' => $c->classRoom->name,
                ] : null,
            ]),
            'availableArms'  => $availableArms,
            'availableRooms' => $availableRooms,
        ]);
    }

    public function store(StoreAcademicClassRequest $request, AcademicSession $session): RedirectResponse
    {
        $this->authorize('create', AcademicClass::class);

        $arm  = ClassArm::with('schoolClass')->findOrFail($request->class_arm_id);
        $name = $arm->schoolClass->name . ' — ' . $arm->name;

        $session->academicClasses()->create([
            'class_arm_id'  => $arm->id,
            'class_room_id' => $request->class_room_id,
            'name'          => $name,
            'status'        => 'draft',
        ]);

        return back()->with('success', "{$name} added to {$session->name}.");
    }

    public function update(UpdateAcademicClassRequest $request, AcademicSession $session, AcademicClass $academicClass): RedirectResponse
    {
        $this->authorize('update', $academicClass);

        $arm  = ClassArm::with('schoolClass')->findOrFail($request->class_arm_id);
        $name = $arm->schoolClass->name . ' — ' . $arm->name;

        $academicClass->update([
            'class_arm_id'  => $arm->id,
            'class_room_id' => $request->class_room_id,
            'name'          => $name,
        ]);

        // The arm we just freed up needs to be returned to available — handled client-side.
        return back()->with('success', 'Class updated successfully.');
    }

    public function destroy(AcademicSession $session, AcademicClass $academicClass): RedirectResponse
    {
        $this->authorize('delete', $academicClass);

        $academicClass->delete();

        return back()->with('success', "{$academicClass->name} removed.");
    }
}
