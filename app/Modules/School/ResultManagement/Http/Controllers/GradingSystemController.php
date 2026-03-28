<?php

namespace App\Modules\School\ResultManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ResultManagement\Actions\CreateGradingSystem;
use App\Modules\School\ResultManagement\Actions\UpdateGradingSystem;
use App\Modules\School\ResultManagement\Http\Requests\StoreGradingSystemRequest;
use App\Modules\School\ResultManagement\Http\Requests\UpdateGradingSystemRequest;
use App\Modules\School\ResultManagement\Models\GradingSystem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GradingSystemController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', GradingSystem::class);

        $query = GradingSystem::withCount('scales');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $sortField     = $request->get('sort', 'name');
        $sortDirection = $request->get('direction', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $gradingSystems = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/result-management/grading-systems/Index', [
            'gradingSystems' => $gradingSystems,
            'filters'        => $request->only(['search', 'status', 'sort', 'direction']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', GradingSystem::class);

        return Inertia::render('school/modules/result-management/grading-systems/Form');
    }

    public function store(StoreGradingSystemRequest $request, CreateGradingSystem $action): RedirectResponse
    {
        $this->authorize('create', GradingSystem::class);

        $action->handle($request->validated());

        return redirect()->route('school.result-management.grading-systems.index')
            ->with('success', 'Grading system created successfully.');
    }

    public function show(GradingSystem $gradingSystem): Response
    {
        $this->authorize('view', $gradingSystem);

        $gradingSystem->load('scales');

        return Inertia::render('school/modules/result-management/grading-systems/Show', [
            'gradingSystem' => $gradingSystem,
        ]);
    }

    public function edit(GradingSystem $gradingSystem): Response
    {
        $this->authorize('update', $gradingSystem);

        return Inertia::render('school/modules/result-management/grading-systems/Form', [
            'gradingSystem' => $gradingSystem,
        ]);
    }

    public function update(
        UpdateGradingSystemRequest $request,
        GradingSystem              $gradingSystem,
        UpdateGradingSystem        $action
    ): RedirectResponse {
        $this->authorize('update', $gradingSystem);

        $action->handle($gradingSystem, $request->validated());

        return redirect()->route('school.result-management.grading-systems.index')
            ->with('success', 'Grading system updated successfully.');
    }

    public function destroy(GradingSystem $gradingSystem): RedirectResponse
    {
        $this->authorize('delete', $gradingSystem);

        $gradingSystem->delete();

        return redirect()->route('school.result-management.grading-systems.index')
            ->with('success', 'Grading system deleted successfully.');
    }
}
