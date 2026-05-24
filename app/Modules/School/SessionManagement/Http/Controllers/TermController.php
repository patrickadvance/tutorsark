<?php

namespace App\Modules\School\SessionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\SessionManagement\Actions\CreateTerm;
use App\Modules\School\SessionManagement\Actions\UpdateTerm;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Http\Requests\TermRequest;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TermController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Term::class);

        $query = Term::with('session:id,uuid,name')
            ->withCount(['transportSchedules'])
            ->latest('id');

        if ($request->filled('search')) {
            $search = (string) $request->input('search');
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('session') && $request->input('session') !== 'all') {
            $query->whereHas('session', fn ($q) => $q->where('uuid', $request->input('session')));
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        $terms = $query->paginate(20)->withQueryString();

        $sessions = AcademicSession::orderByDesc('id')
            ->get(['id', 'uuid', 'name']);

        return Inertia::render('school/modules/session-management/terms/Index', [
            'terms'    => $terms,
            'sessions' => $sessions,
            'statuses' => TermStatus::options(),
            'filters'  => $request->only(['search', 'session', 'status']),
        ]);
    }

    public function show(Term $term): Response
    {
        $this->authorize('view', $term);

        $term->load('session:id,uuid,name,status');
        $term->loadCount(['transportSchedules']);

        return Inertia::render('school/modules/session-management/terms/Show', [
            'term' => array_merge($term->toArray(), [
                'transport_schedules_count' => $term->transport_schedules_count,
            ]),
        ]);
    }

    public function store(TermRequest $request, CreateTerm $action): RedirectResponse
    {
        $this->authorize('create', Term::class);

        $action->handle($request->validated());

        return redirect()->back()->with('success', 'Term created successfully.');
    }

    public function update(
        TermRequest       $request,
        AcademicSession   $session,
        Term              $term,
        UpdateTerm        $action
    ): RedirectResponse {
        $this->authorize('update', $term);

        $action->handle($term, $request->validated());

        return redirect()->back()->with('success', 'Term updated successfully.');
    }

    public function destroy(AcademicSession $session, Term $term): RedirectResponse
    {
        $this->authorize('delete', $term);

        if ($term->status === TermStatus::ACTIVE) {
            return back()->with('error', 'Cannot delete the active term.');
        }

        $term->delete();

        return redirect()->back()->with('success', 'Term deleted successfully.');
    }
}
