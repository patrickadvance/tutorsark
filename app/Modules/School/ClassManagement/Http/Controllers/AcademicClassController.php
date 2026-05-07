<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Models\Subscription;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Http\Requests\StoreAcademicClassRequest;
use App\Modules\School\ClassManagement\Http\Requests\UpdateAcademicClassRequest;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\ResultManagement\Models\GradingSystem;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AcademicClassController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', AcademicClass::class);

        $search      = $request->input('search');
        $status      = $request->input('status');
        $sessionUuid = $request->input('session');

        $classes = AcademicClass::with(['arm.schoolClass', 'classRoom', 'teacher', 'session'])
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($status && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($sessionUuid, fn ($q) => $q->whereHas('session', fn ($sq) => $sq->where('uuid', $sessionUuid)))
            ->orderBy('name')
            ->paginate(20)
            ->through(fn (AcademicClass $c) => [
                'uuid'      => $c->uuid,
                'name'      => $c->name,
                'status'    => $c->status,
                'session'   => $c->session ? [
                    'uuid' => $c->session->uuid,
                    'name' => $c->session->name,
                ] : null,
                'classRoom' => $c->classRoom ? ['name' => $c->classRoom->name] : null,
                'teacher'   => $c->teacher   ? ['name' => $c->teacher->name]   : null,
            ]);

        $sessions = AcademicSession::orderByDesc('year')
            ->orderBy('name')
            ->get(['uuid', 'name'])
            ->map(fn ($s) => ['uuid' => $s->uuid, 'name' => $s->name]);

        return Inertia::render('school/modules/class-management/academic-classes/Index', [
            'classes'  => $classes,
            'sessions' => $sessions,
            'filters'  => [
                'search'  => $search      ?? '',
                'status'  => $status      ?? 'all',
                'session' => $sessionUuid ?? '',
            ],
        ]);
    }

    public function show(AcademicClass $academicClass): Response
    {
        $this->authorize('view', $academicClass);

        $academicClass->load(['arm.schoolClass', 'session', 'classRoom', 'gradingSystem', 'teacher']);

        $academicClass->loadCount(['subjectAllocations as subjects_count', 'scoreTypes', 'students']);

        $arms = ClassArm::with('schoolClass')
            ->join('school_classes', 'class_arms.school_class_id', '=', 'school_classes.id')
            ->orderBy('school_classes.name')
            ->orderBy('class_arms.name')
            ->select('class_arms.*')
            ->get()
            ->map(fn (ClassArm $arm) => [
                'id'    => $arm->id,
                'label' => ($arm->schoolClass?->name ?? 'Unknown') . ' — ' . $arm->name,
            ]);

        $rooms = ClassRoom::active()->orderBy('name')->get(['id', 'name']);
        $gradingSystems = GradingSystem::where('is_active', true)->orderBy('name')->get(['uuid', 'name']);

        $teachers = StaffProfile::with('user')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (StaffProfile $s) => [
                'id'   => $s->user->id,
                'name' => $s->user->name,
            ]);

        $sessionId   = $academicClass->academic_session_id;
        $usedArmIds  = AcademicClass::where('academic_session_id', $sessionId)->where('id', '!=', $academicClass->id)->pluck('class_arm_id');
        $usedRoomIds = AcademicClass::where('academic_session_id', $sessionId)->whereNotNull('class_room_id')->where('id', '!=', $academicClass->id)->pluck('class_room_id');

        $terms = Term::where('academic_session_id', $sessionId)
            ->orderBy('position')
            ->get(['uuid', 'name']);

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
                    'id'    => $academicClass->arm->id,
                    'label' => $academicClass->arm->schoolClass->name . ' — ' . $academicClass->arm->name,
                ],
                'classRoom'     => $academicClass->classRoom ? [
                    'id'   => $academicClass->classRoom->id,
                    'name' => $academicClass->classRoom->name,
                ] : null,
                'gradingSystem' => $academicClass->gradingSystem ? [
                    'uuid' => $academicClass->gradingSystem->uuid,
                    'name' => $academicClass->gradingSystem->name,
                ] : null,
                'teacher'          => $academicClass->teacher ? [
                    'id'   => $academicClass->teacher->id,
                    'name' => $academicClass->teacher->name,
                ] : null,
                'assistantTeacher' => $academicClass->assistantTeacher ? [
                    'id'   => $academicClass->assistantTeacher->id,
                    'name' => $academicClass->assistantTeacher->name,
                ] : null,
                'created_at'       => $academicClass->created_at,
                'updated_at'    => $academicClass->updated_at,
            ],
            'subjectsCount'   => $academicClass->subjects_count,
            'studentsCount'   => $academicClass->students_count,
            'scoreTypesCount' => $academicClass->score_types_count,
            'arms'            => $arms,
            'rooms'           => $rooms,
            'gradingSystems'  => $gradingSystems,
            'teachers'        => $teachers,
            'usedArmIds'      => $usedArmIds,
            'usedRoomIds'     => $usedRoomIds,
            'terms'           => $terms,
        ]);
    }

    public function store(StoreAcademicClassRequest $request, AcademicSession $session): RedirectResponse
    {
        $this->authorize('create', AcademicClass::class);

        // Enforce subscription class arm cap
        $subscription = Subscription::query()
            ->where('school_id', $session->school_id)
            ->where(function ($q) {
                $q->where('status', SubscriptionStatus::ACTIVE->value)
                  ->orWhere('status', SubscriptionStatus::TRIAL->value);
            })
            ->where('ends_at', '>', now())
            ->with('plan')
            ->latest()
            ->first();

        if ($subscription && $subscription->plan) {
            $maxArms   = $subscription->plan->limit('class_arms');
            $usedCount = AcademicClass::where('academic_session_id', $session->id)->count();
            if ($maxArms !== null && $usedCount >= $maxArms) {
                return back()->with('error',
                    "Your {$subscription->plan->name} plan allows a maximum of {$maxArms} class arms per session. Upgrade to add more."
                );
            }
        }

        $arm  = ClassArm::with('schoolClass')->findOrFail($request->class_arm_id);
        $name = $arm->schoolClass->name . ' — ' . $arm->name;

        $gradingSystemId = $request->grading_system_uuid
            ? GradingSystem::where('uuid', $request->grading_system_uuid)->value('id')
            : null;

        AcademicClass::create([
            'academic_session_id'  => $session->id,
            'class_arm_id'         => $arm->id,
            'school_class_id'      => $arm->school_class_id,
            'class_room_id'        => $request->class_room_id,
            'grading_system_id'    => $gradingSystemId,
            'teacher_id'           => $request->teacher_id,
            'assistant_teacher_id' => $request->assistant_teacher_id,
            'name'                 => $name,
            'status'               => 'draft',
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
            'class_arm_id'         => $arm->id,
            'school_class_id'      => $arm->school_class_id,
            'class_room_id'        => $request->class_room_id,
            'grading_system_id'    => $gradingSystemId,
            'teacher_id'           => $request->teacher_id,
            'assistant_teacher_id' => $request->assistant_teacher_id,
            'name'                 => $name,
        ]);

        return back()->with('success', 'Class updated successfully.');
    }

    public function destroy(AcademicClass $academicClass): RedirectResponse
    {
        $this->authorize('delete', $academicClass);

        $sessionUuid = $academicClass->session?->uuid;
        $name        = $academicClass->name;

        $academicClass->delete();

        if ($sessionUuid) {
            return redirect()
                ->route('school.session-management.sessions.show', ['session' => $sessionUuid])
                ->with('success', "{$name} removed.");
        }

        return redirect()
            ->route('school.session-management.sessions.index')
            ->with('success', "{$name} removed.");
    }
}
