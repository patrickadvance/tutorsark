<?php

namespace App\Modules\School\SessionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\SessionManagement\Actions\CreateAcademicSession;
use App\Modules\School\SessionManagement\Actions\UpdateAcademicSession;
use App\Modules\School\SessionManagement\Enums\TermEnum;
use App\Modules\School\SessionManagement\Http\Requests\StoreAcademicSessionRequest;
use App\Modules\School\SessionManagement\Http\Requests\UpdateAcademicSessionRequest;
use App\Modules\School\SessionManagement\Models\AcademicSession;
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
            $query->where('is_current', $request->status === 'current');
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

        return Inertia::render('school/modules/session-management/sessions/Form');
    }

    public function store(StoreAcademicSessionRequest $request, CreateAcademicSession $action): RedirectResponse
    {
        $this->authorize('create', AcademicSession::class);

        $action->handle($request->validated());

        return redirect()->route('school.session-management.sessions.index')
            ->with('success', 'Academic session created successfully.');
    }

    public function show(AcademicSession $session): Response
    {
        $this->authorize('view', $session);

        $session->load('terms');
        $session->append(['start_date', 'end_date']);

        return Inertia::render('school/modules/session-management/sessions/Show', [
            'session'   => $session,
            'termNames' => TermEnum::names(),
        ]);
    }

    public function edit(AcademicSession $session): Response
    {
        $this->authorize('update', $session);

        return Inertia::render('school/modules/session-management/sessions/Form', [
            'session' => $session,
        ]);
    }

    public function update(
        UpdateAcademicSessionRequest $request,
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

        if ($session->is_current) {
            return back()->with('error', 'Cannot delete the current academic session.');
        }

        $session->delete();

        return redirect()->route('school.session-management.sessions.index')
            ->with('success', 'Academic session deleted successfully.');
    }

    public function setCurrent(AcademicSession $session): RedirectResponse
    {
        $this->authorize('activate', $session);

        $session->makeCurrent();

        return back()->with('success', "\u201c{$session->name}\u201d is now the current academic session.");
    }
}
