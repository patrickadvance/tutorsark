<?php

namespace App\Modules\School\SessionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\AdmissionManagement\Models\AdmissionSchedule;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\ClassManagement\Models\DivisionHead;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use App\Modules\School\ResultManagement\Models\GradingSystem;
use App\Modules\School\SessionManagement\Actions\CreateAcademicSession;
use App\Modules\School\SessionManagement\Actions\UpdateAcademicSession;
use App\Modules\School\SessionManagement\Enums\TermEnum;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Http\Requests\AcademicSessionRequest;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AcademicSessionController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', AcademicSession::class);

        $query = AcademicSession::withCount('terms');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $sortField     = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $sessions = $query->paginate(15)->withQueryString();

        // Append computed dates from terms so the frontend doesn't need extra queries
        $sessions->getCollection()->each(function (AcademicSession $s) {
            $s->append(['start_date', 'end_date']);
        });

        return Inertia::render('school/modules/session-management/sessions/Index', [
            'sessions'                   => $sessions,
            'filters'                    => $request->only(['search', 'status', 'sort', 'direction']),
            'multiple_academic_sessions' => (bool) config('school.multiple_academic_sessions', false),
        ]);
    }

    public function store(AcademicSessionRequest $request, CreateAcademicSession $action): RedirectResponse
    {
        $this->authorize('create', AcademicSession::class);

        $action->handle($request->validated());

        return redirect()->route('school.session-management.sessions.index')
            ->with('success', 'Academic session created successfully.');
    }

    public function show(AcademicSession $session): Response
    {
        $this->authorize('view', $session);

        $session->loadCount(['terms', 'academicClasses']);
        $session->append(['start_date', 'end_date']);

        $divisions = Division::orderBy('order')
            ->get()
            ->map(fn (Division $d) => [
                'id'         => $d->id,
                'uuid'       => $d->uuid,
                'name'       => $d->name,
                'head_title' => $d->head_title,
            ]);

        $staff = StaffProfile::with('user')
            ->where('is_active', true)
            ->get()
            ->map(fn (StaffProfile $sp) => [
                'id'   => $sp->user_id,
                'name' => $sp->user?->name ?? '—',
            ])
            ->sortBy('name')
            ->values();

        $heads = DivisionHead::where('academic_session_id', $session->id)
            ->with('user', 'division')
            ->get()
            ->keyBy('division_id')
            ->map(fn (DivisionHead $h) => [
                'id'      => $h->id,
                'user_id' => $h->user_id,
                'user'    => ['id' => $h->user?->id, 'name' => $h->user?->name],
            ]);

        return Inertia::render('school/modules/session-management/sessions/Show', [
            'session' => array_merge(
                $session->toArray(),
                [
                    'start_date'             => $session->start_date,
                    'end_date'               => $session->end_date,
                    'terms_count'            => $session->terms_count,
                    'academic_classes_count' => $session->academic_classes_count,
                ]
            ),
            'divisions'                  => $divisions,
            'staff'                      => $staff,
            'heads'                      => $heads,
            'terms'                      => $session->terms()->orderBy('position')->get(),
            'termNames'                  => TermEnum::names(),
            'academicClasses'            => AcademicClass::with(['arm.schoolClass', 'classRoom', 'teacher'])
                ->where('academic_session_id', $session->id)
                ->orderBy('name')
                ->get()
                ->map(fn (AcademicClass $c) => [
                    'uuid'      => $c->uuid,
                    'name'      => $c->name,
                    'status'    => $c->status,
                    'classRoom' => $c->classRoom ? ['name' => $c->classRoom->name] : null,
                    'teacher'   => $c->teacher   ? ['name' => $c->teacher->name]   : null,
                ]),
            'arms'                       => ClassArm::with('schoolClass')
                ->orderBy('id')
                ->get()
                ->map(fn (ClassArm $arm) => [
                    'id'    => $arm->id,
                    'label' => $arm->schoolClass->name . ' — ' . $arm->name,
                ]),
            'rooms'                      => ClassRoom::orderBy('name')->get(['id', 'name']),
            'gradingSystems'             => GradingSystem::where('is_active', true)->orderBy('name')->get(['uuid', 'name']),
            'teachers'                   => $staff,
            'usedArmIds'                 => AcademicClass::where('academic_session_id', $session->id)->pluck('class_arm_id'),
            'usedRoomIds'                => AcademicClass::where('academic_session_id', $session->id)->whereNotNull('class_room_id')->pluck('class_room_id'),
            'multiple_academic_sessions' => (bool) config('school.multiple_academic_sessions', false),
            'sessionSchoolClasses'       => AcademicClass::where('academic_session_id', $session->id)
                ->with('arm.schoolClass')
                ->get()
                ->map(fn (AcademicClass $c) => $c->arm?->schoolClass)
                ->filter()
                ->unique('id')
                ->sortBy('name')
                ->values()
                ->map(fn (SchoolClass $sc) => ['uuid' => $sc->uuid, 'name' => $sc->name]),
            'admissionSchedules'         => AdmissionSchedule::where('academic_session_id', $session->id)
                ->withCount('applications')
                ->orderByDesc('opens_at')
                ->get(['id', 'uuid', 'name', 'slug', 'opens_at', 'closes_at', 'is_active', 'requires_payment', 'applications_count']),
        ]);
    }

    public function update(
        AcademicSessionRequest $request,
        AcademicSession              $session,
        UpdateAcademicSession        $action
    ): RedirectResponse {
        $this->authorize('update', $session);

        $action->handle($session, $request->validated());

        return redirect()->back()
            ->with('success', 'Academic session updated successfully.');
    }

    public function destroy(AcademicSession $session): RedirectResponse
    {
        $this->authorize('delete', $session);

        if ($session->status === TermStatus::ACTIVE) {
            return back()->with('error', 'Cannot delete the active academic session.');
        }

        $session->delete();

        return redirect()->route('school.session-management.sessions.index')
            ->with('success', 'Academic session deleted successfully.');
    }
}
