<?php

namespace App\Modules\School\SessionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\ClassManagement\Models\DivisionHead;
use App\Modules\School\SessionManagement\Actions\CreateAcademicSession;
use App\Modules\School\SessionManagement\Actions\UpdateAcademicSession;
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
            'sessions' => $sessions,
            'filters'  => $request->only(['search', 'status', 'sort', 'direction']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', AcademicSession::class);

        return Inertia::render('school/modules/session-management/sessions/Form', [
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
                $session->only(['id', 'uuid', 'name', 'code', 'description', 'status', 'max_terms', 'admission_opens_at', 'admission_closes_at']),
                [
                    'start_date'             => $session->start_date,
                    'end_date'               => $session->end_date,
                    'terms_count'            => $session->terms_count,
                    'academic_classes_count' => $session->academic_classes_count,
                ]
            ),
            'divisions' => $divisions,
            'staff'     => $staff,
            'heads'     => $heads,
        ]);
    }

    public function edit(AcademicSession $session): Response
    {
        $this->authorize('update', $session);

        return Inertia::render('school/modules/session-management/sessions/Form', [
            'session'                    => $session,
            'multiple_academic_sessions' => (bool) config('school.multiple_academic_sessions', false),
        ]);
    }

    public function update(
        AcademicSessionRequest $request,
        AcademicSession              $session,
        UpdateAcademicSession        $action
    ): RedirectResponse {
        $this->authorize('update', $session);

        $action->handle($session, $request->validated());

        return redirect()->route('school.session-management.sessions.index')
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
