<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Actions\CreateDivision;
use App\Modules\School\ClassManagement\Actions\UpdateDivision;
use App\Modules\School\ClassManagement\Http\Requests\StoreDivisionRequest;
use App\Modules\School\ClassManagement\Http\Requests\UpdateDivisionRequest;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\ClassManagement\Models\DivisionHead;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DivisionController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Division::class);

        $query = Division::withCount(['classes', 'arms']);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        $sortField     = $request->get('sort', 'order');
        $sortDirection = $request->get('direction', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $divisions = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/class-management/divisions/Index', [
            'divisions' => $divisions,
            'filters'   => $request->only(['search', 'sort', 'direction']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Division::class);

        return Inertia::render('school/modules/class-management/divisions/Form');
    }

    public function store(StoreDivisionRequest $request, CreateDivision $action): RedirectResponse
    {
        $this->authorize('create', Division::class);

        $action->handle($request->validated());

        return redirect()->route('school.class-management.divisions.index')
            ->with('success', 'Division created successfully.');
    }

    public function show(Division $division): Response
    {
        $this->authorize('view', $division);

        $division->load(['classes.arms']);
        $division->loadCount(['classes', 'arms']);

        $heads = DivisionHead::where('division_id', $division->id)
            ->with('user', 'session')
            ->get()
            ->map(fn (DivisionHead $h) => [
                'id'         => $h->id,
                'session_id' => $h->academic_session_id,
                'session'    => ['id' => $h->session?->id, 'name' => $h->session?->name],
                'user_id'    => $h->user_id,
                'user'       => ['id' => $h->user?->id, 'name' => $h->user?->name],
            ]);

        return Inertia::render('school/modules/class-management/divisions/Show', [
            'division' => $division,
            'heads'    => $heads,
        ]);
    }

    public function edit(Division $division): Response
    {
        $this->authorize('update', $division);

        return Inertia::render('school/modules/class-management/divisions/Form', [
            'division' => $division,
        ]);
    }

    public function update(
        UpdateDivisionRequest $request,
        Division              $division,
        UpdateDivision        $action
    ): RedirectResponse {
        $this->authorize('update', $division);

        $action->handle($division, $request->validated());

        return redirect()->route('school.class-management.divisions.index')
            ->with('success', 'Division updated successfully.');
    }

    public function destroy(Division $division): RedirectResponse
    {
        $this->authorize('delete', $division);

        if ($division->classes()->count() > 0) {
            return back()->with('error', 'Cannot delete a division that has classes assigned to it.');
        }

        $division->delete();

        return redirect()->route('school.class-management.divisions.index')
            ->with('success', 'Division deleted successfully.');
    }
}
