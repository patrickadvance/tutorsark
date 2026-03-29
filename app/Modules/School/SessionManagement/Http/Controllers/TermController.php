<?php

namespace App\Modules\School\SessionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\SessionManagement\Actions\CreateTerm;
use App\Modules\School\SessionManagement\Actions\UpdateTerm;
use App\Modules\School\SessionManagement\Enums\TermEnum;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Http\Requests\TermRequest;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TermController extends Controller
{
    use AuthorizesRequests;

    public function index(AcademicSession $session): Response
    {
        $this->authorize('viewAny', Term::class);

        $session->append(['start_date', 'end_date']);

        return Inertia::render('school/modules/session-management/sessions/terms/Index', [
            'session'   => $session->only(['id', 'uuid', 'name', 'status', 'max_terms']),
            'terms'     => $session->terms()->orderBy('position')->get(),
            'termNames' => TermEnum::names(),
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
