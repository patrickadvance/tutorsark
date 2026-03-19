<?php

namespace App\Modules\School\SessionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\SessionManagement\Http\Requests\StoreAcademicClassRequest;
use App\Modules\School\SessionManagement\Http\Requests\UpdateAcademicClassRequest;
use App\Modules\School\SessionManagement\Models\AcademicClass;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\SubjectManagement\Models\Subject;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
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

    public function show(AcademicSession $session, AcademicClass $academicClass): Response
    {
        $this->authorize('view', $academicClass);

        $academicClass->load(['arm.schoolClass', 'session', 'classRoom']);

        $subjects = SubjectAllocation::where('academic_class_id', $academicClass->id)
            ->with(['subject', 'teacher'])
            ->paginate(15)
            ->withQueryString()
            ->through(fn ($a) => [
                'uuid'    => $a->uuid,
                'subject' => [
                    'id'   => $a->subject->id,
                    'uuid' => $a->subject->uuid,
                    'name' => $a->subject->name,
                    'code' => $a->subject->code,
                    'type' => $a->subject->type,
                ],
                'teacher' => $a->teacher ? ['id' => $a->teacher->id, 'name' => $a->teacher->name] : null,
            ]);

        $allocatedSubjectIds = SubjectAllocation::where('academic_class_id', $academicClass->id)
            ->pluck('subject_id');

        $availableSubjects = Subject::where('is_active', true)
            ->whereNotIn('id', $allocatedSubjectIds)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type']);

        $teachers = StaffProfile::with('user')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (StaffProfile $s) => [
                'id'   => $s->user->id,
                'name' => $s->user->name,
            ]);

        return Inertia::render('school/modules/session-management/sessions/academic-classes/Show', [
            'session'       => $session->only(['uuid', 'name']),
            'academicClass' => [
                'uuid'       => $academicClass->uuid,
                'name'       => $academicClass->name,
                'status'     => $academicClass->status,
                'arm'        => [
                    'label' => $academicClass->arm->schoolClass->name . ' — ' . $academicClass->arm->name,
                ],
                'classRoom'  => $academicClass->classRoom
                    ? ['name' => $academicClass->classRoom->name]
                    : null,
                'created_at' => $academicClass->created_at,
                'updated_at' => $academicClass->updated_at,
            ],
            'subjects'          => $subjects,
            'availableSubjects' => $availableSubjects,
            'teachers'          => $teachers,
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
