<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Http\Requests\StoreAcademicClassRequest;
use App\Modules\School\ClassManagement\Http\Requests\UpdateAcademicClassRequest;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\ResultManagement\Models\GradingSystem;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AcademicClassController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, AcademicSession $session): Response
    {
        $this->authorize('viewAny', AcademicClass::class);

        $search = $request->input('search');
        $status = $request->input('status');

        $classes = AcademicClass::with(['arm.schoolClass', 'classRoom', 'gradingSystem', 'teacher'])
            ->where('academic_session_id', $session->id)
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($status && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderBy('name')
            ->get()
            ->map(fn (AcademicClass $c) => [
                'uuid'          => $c->uuid,
                'name'          => $c->name,
                'status'        => $c->status,
                'arm'           => [
                    'id'    => $c->arm->id,
                    'label' => $c->arm->schoolClass->name . ' — ' . $c->arm->name,
                ],
                'classRoom'     => $c->classRoom ? [
                    'id'   => $c->classRoom->id,
                    'name' => $c->classRoom->name,
                ] : null,
                'gradingSystem' => $c->gradingSystem ? [
                    'uuid' => $c->gradingSystem->uuid,
                    'name' => $c->gradingSystem->name,
                ] : null,
                'teacher'       => $c->teacher ? [
                    'id'   => $c->teacher->id,
                    'name' => $c->teacher->name,
                ] : null,
            ]);

        $arms = ClassArm::with('schoolClass')
            ->orderBy('id')
            ->get()
            ->map(fn (ClassArm $arm) => [
                'id'    => $arm->id,
                'label' => $arm->schoolClass->name . ' — ' . $arm->name,
            ]);

        $rooms = ClassRoom::orderBy('name')->get(['id', 'name']);
        $gradingSystems = GradingSystem::where('is_active', true)->orderBy('name')->get(['uuid', 'name']);

        $teachers = StaffProfile::with('user')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (StaffProfile $s) => [
                'id'   => $s->user->id,
                'name' => $s->user->name,
            ]);

        // IDs already assigned in this session (for frontend availability filtering)
        $usedArmIds  = AcademicClass::where('academic_session_id', $session->id)->pluck('class_arm_id');
        $usedRoomIds = AcademicClass::where('academic_session_id', $session->id)->whereNotNull('class_room_id')->pluck('class_room_id');

        return Inertia::render('school/modules/class-management/academic-classes/Index', [
            'session' => [
                'uuid' => $session->uuid,
                'name' => $session->name,
            ],
            'classes'         => $classes,
            'arms'            => $arms,
            'rooms'           => $rooms,
            'gradingSystems'  => $gradingSystems,
            'teachers'        => $teachers,
            'usedArmIds'      => $usedArmIds,
            'usedRoomIds'     => $usedRoomIds,
            'filters' => [
                'search' => $search ?? '',
                'status' => $status ?? 'all',
            ],
        ]);
    }

    public function show(AcademicClass $academicClass): Response
    {
        $this->authorize('view', $academicClass);

        $academicClass->load(['arm.schoolClass', 'session', 'classRoom', 'gradingSystem', 'teacher']);

        $subjectsCount   = SubjectAllocation::where('academic_class_id', $academicClass->id)->count();
        $studentsCount   = AcademicStudent::where('academic_class_id', $academicClass->id)->count();
        $scoreTypesCount = $academicClass->scoreTypes()->count();
        $feesCount       = $academicClass->applicableFeeStructures()->count();

        return Inertia::render('school/modules/class-management/academic-classes/Show', [
            'academicClass' => [
                'uuid'          => $academicClass->uuid,
                'name'          => $academicClass->name,
                'status'        => $academicClass->status,
                'session'       => $academicClass->session ? [
                    'uuid' => $academicClass->session->uuid,
                    'name' => $academicClass->session->name,
                ] : null,
                'arm'           => [
                    'label' => $academicClass->arm->schoolClass->name . ' — ' . $academicClass->arm->name,
                ],
                'classRoom'     => $academicClass->classRoom ? ['name' => $academicClass->classRoom->name] : null,
                'gradingSystem' => $academicClass->gradingSystem ? [
                    'uuid' => $academicClass->gradingSystem->uuid,
                    'name' => $academicClass->gradingSystem->name,
                ] : null,
                'teacher'       => $academicClass->teacher ? [
                    'id'   => $academicClass->teacher->id,
                    'name' => $academicClass->teacher->name,
                ] : null,
                'created_at'    => $academicClass->created_at,
                'updated_at'    => $academicClass->updated_at,
            ],
            'subjectsCount'   => $subjectsCount,
            'studentsCount'   => $studentsCount,
            'scoreTypesCount' => $scoreTypesCount,
            'feesCount'       => $feesCount,
        ]);
    }

    public function store(StoreAcademicClassRequest $request, AcademicSession $session): RedirectResponse
    {
        $this->authorize('create', AcademicClass::class);

        $arm  = ClassArm::with('schoolClass')->findOrFail($request->class_arm_id);
        $name = $arm->schoolClass->name . ' — ' . $arm->name;

        $gradingSystemId = $request->grading_system_uuid
            ? GradingSystem::where('uuid', $request->grading_system_uuid)->value('id')
            : null;

        AcademicClass::create([
            'academic_session_id' => $session->id,
            'class_arm_id'        => $arm->id,
            'school_class_id'     => $arm->school_class_id,
            'class_room_id'       => $request->class_room_id,
            'grading_system_id'   => $gradingSystemId,
            'teacher_id'          => $request->teacher_id,
            'name'                => $name,
            'status'              => 'draft',
        ]);

        return back()->with('success', "{$name} created successfully.");
    }

    public function update(UpdateAcademicClassRequest $request, AcademicClass $academicClass): RedirectResponse
    {
        $this->authorize('update', $academicClass);

        $arm  = ClassArm::with('schoolClass')->findOrFail($request->class_arm_id);
        $name = $arm->schoolClass->name . ' — ' . $arm->name;

        $gradingSystemId = $request->grading_system_uuid
            ? GradingSystem::where('uuid', $request->grading_system_uuid)->value('id')
            : null;

        $academicClass->update([
            'class_arm_id'      => $arm->id,
            'school_class_id'   => $arm->school_class_id,
            'class_room_id'     => $request->class_room_id,
            'grading_system_id' => $gradingSystemId,
            'teacher_id'        => $request->teacher_id,
            'name'              => $name,
        ]);

        return back()->with('success', 'Class updated successfully.');
    }

    public function destroy(AcademicClass $academicClass): RedirectResponse
    {
        $this->authorize('delete', $academicClass);

        $academicClass->delete();

        return back()->with('success', "{$academicClass->name} removed.");
    }
}
