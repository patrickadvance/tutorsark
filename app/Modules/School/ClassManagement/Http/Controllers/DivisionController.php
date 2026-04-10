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
use Illuminate\Support\Facades\DB;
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

        $allowedSort   = ['name', 'code', 'order', 'created_at'];
        $sortField     = in_array($request->get('sort'), $allowedSort, true) ? $request->get('sort') : 'order';
        $sortDirection = $request->get('direction') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sortField, $sortDirection);

        $divisions = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/class-management/divisions/Index', [
            'divisions' => $divisions,
            'filters'   => $request->only(['search', 'sort', 'direction']),
        ]);
    }

    public function store(StoreDivisionRequest $request, CreateDivision $action): RedirectResponse
    {
        $this->authorize('create', Division::class);

        $created = DB::transaction(function () use ($request, $action): bool {
            if (Division::lockForUpdate()->count() >= 5) {
                return false;
            }
            $action->handle($request->validated());
            return true;
        });

        if (! $created) {
            return back()->with('error', 'A school cannot have more than 5 divisions.');
        }

        return redirect()->route('school.class-management.divisions.index')
            ->with('success', 'Division created successfully.');
    }

    public function show(Division $division): Response
    {
        $this->authorize('view', $division);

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
            'division' => [
                'id'          => $division->id,
                'uuid'        => $division->uuid,
                'name'        => $division->name,
                'code'        => $division->code,
                'description' => $division->description,
                'head_title'  => $division->head_title,
                'order'       => $division->order,
                'classes_count' => $division->classes_count,
                'arms_count'    => $division->arms_count,
            ],
            'heads' => $heads,
        ]);
    }

    public function classes(Division $division): Response
    {
        $this->authorize('view', $division);

        $division->load(['classes.arms']);
        $division->loadCount(['classes', 'arms']);

        return Inertia::render('school/modules/class-management/divisions/Classes', [
            'division' => [
                'id'   => $division->id,
                'uuid' => $division->uuid,
                'name' => $division->name,
                'code' => $division->code,
                'classes' => $division->classes->map(fn ($cls) => [
                    'uuid'  => $cls->uuid,
                    'name'  => $cls->name,
                    'code'  => $cls->code,
                    'level' => $cls->level,
                    'arms'  => $cls->arms->map(fn ($a) => ['uuid' => $a->uuid, 'name' => $a->name]),
                ]),
            ],
        ]);
    }

    public function update(
        UpdateDivisionRequest $request,
        Division              $division,
        UpdateDivision        $action
    ): RedirectResponse {
        $this->authorize('update', $division);

        $action->handle($division, $request->validated());

        return redirect()->back()
            ->with('success', 'Division updated successfully.');
    }
}
