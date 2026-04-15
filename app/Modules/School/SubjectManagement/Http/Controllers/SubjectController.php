<?php

namespace App\Modules\School\SubjectManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\SubjectManagement\Actions\CreateSubject;
use App\Modules\School\SubjectManagement\Actions\UpdateSubject;
use App\Modules\School\SubjectManagement\Http\Requests\StoreSubjectRequest;
use App\Modules\School\SubjectManagement\Http\Requests\UpdateSubjectRequest;
use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubjectController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Subject::class);

        $query = Subject::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $sortField     = $request->get('sort', 'name');
        $sortDirection = $request->get('direction', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $subjects = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/subject-management/subjects/Index', [
            'subjects' => $subjects->through(fn ($s) => [
                'uuid'        => $s->uuid,
                'name'        => $s->name,
                'code'        => $s->code,
                'description' => $s->description,
                'type'        => $s->type,
                'is_active'   => $s->is_active,
                'is_system'   => $s->is_system,
            ]),
            'types'    => Subject::types(),
            'filters'  => $request->only(['search', 'type', 'status', 'sort', 'direction']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Subject::class);

        return Inertia::render('school/modules/subject-management/subjects/Form', [
            'types' => Subject::types(),
        ]);
    }

    public function store(StoreSubjectRequest $request, CreateSubject $action): RedirectResponse
    {
        $this->authorize('create', Subject::class);

        $action->handle($request->validated());

        return redirect()->back()
            ->with('success', 'Subject created successfully.');
    }

    public function show(Subject $subject, Request $request): Response
    {
        $this->authorize('view', $subject);

        $allocationsQuery = $subject->allocations()
            ->with(['academicClass.session', 'teacher']);

        if ($request->filled('search')) {
            $search = $request->search;
            $allocationsQuery->where(function ($q) use ($search) {
                $q->whereHas('academicClass', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('academicClass.session', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('teacher', fn ($t) => $t->where('name', 'like', "%{$search}%"));
            });
        }

        $allocations = $allocationsQuery
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($a) => [
                'uuid'          => $a->uuid,
                'academicClass' => [
                    'uuid'    => $a->academicClass->uuid,
                    'name'    => $a->academicClass->name,
                    'session' => $a->academicClass->session
                        ? ['name' => $a->academicClass->session->name]
                        : null,
                ],
                'teacher' => $a->teacher ? ['name' => $a->teacher->name] : null,
            ]);

        return Inertia::render('school/modules/subject-management/subjects/Show', [
            'subject'     => $subject,
            'allocations' => $allocations,
            'types'       => Subject::types(),
            'filters'     => $request->only(['search']),
        ]);
    }

    public function edit(Subject $subject): Response
    {
        $this->authorize('update', $subject);

        return Inertia::render('school/modules/subject-management/subjects/Form', [
            'subject' => $subject,
            'types'   => Subject::types(),
        ]);
    }

    public function update(
        UpdateSubjectRequest $request,
        Subject              $subject,
        UpdateSubject        $action
    ): RedirectResponse {
        $this->authorize('update', $subject);

        $action->handle($subject, $request->validated());

        return redirect()->back()
            ->with('success', 'Subject updated successfully.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        $this->authorize('delete', $subject);

        $subject->delete();

        return redirect()->route('school.subject-management.subjects.index')
            ->with('success', 'Subject deleted successfully.');
    }
}
